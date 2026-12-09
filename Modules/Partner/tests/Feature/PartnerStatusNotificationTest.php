<?php

namespace Modules\Partner\Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Mockery\MockInterface;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Events\PartnerStatusChanged;
use Modules\Partner\Events\PartnerSubmitted;
use Modules\Partner\Listeners\NotifyPartnerUsersOfStatus;
use Modules\Partner\Listeners\NotifyPartnerUsersOfSubmission;
use Modules\Partner\Models\Partner;
use Modules\Partner\Notifications\PartnerNotification;
use Modules\Partner\Notifications\PartnerPending;
use Modules\Partner\Notifications\PartnerPublished;
use Modules\Partner\Services\PartnerNotifierService;
use Tests\TestCase;

/**
 * Un changement de statut prévient les comptes du partenaire, administrateurs ou non, sauf celui qui le fait
 * (décision 2026-11-24-partenaires-notifications).
 */
class PartnerStatusNotificationTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cameroon = Country::factory()->create(['code' => 'CM']);
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    /**
     * @return array{Partner, User, User}
     */
    private function partner(PartnerStatusEnum $status): array
    {
        $admin = $this->member();
        $helper = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create(['name' => ['fr' => 'Déménageurs du Wouri'], 'status' => $status]);
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partner->users()->attach($helper->getKey(), ['is_admin' => false]);

        return [$partner, $admin, $helper];
    }

    /** Le compte du back-office de la configuration, prévenu des demandes depuis l'app. */
    private function team(): User
    {
        $team = User::factory()->create(['locale' => 'fr']);
        Setting::current()->update(['partner_notify_user_id' => $team->getKey()]);

        return $team;
    }

    /** Le nombre de non lues de `$user` dans la conversation de validation du partenaire. */
    private function unread(Partner $partner, User $user): int
    {
        return (int) $partner->conversation(Conversation::TOPIC_VALIDATION)->participants()->newPivotQuery()->where('user_id', $user->getKey())->value('unread_count');
    }

    /** @return list<array{0: string, 1: int|null}> les étapes de sa conversation de validation : leur événement, leur auteur */
    private function steps(Partner $partner): array
    {
        return $partner->conversation(Conversation::TOPIC_VALIDATION)->messages()->get()
            ->map(fn ($step): array => [(string) $step->event, $step->user_id === null ? null : (int) $step->user_id])->all();
    }

    /** `$author` a fait une demande depuis l'app : son étape est dans la conversation de validation du partenaire. */
    private function submittedBy(Partner $partner, User $author): void
    {
        // L'auteur se lit dans la conversation de validation (chantier 2026-12-08-conversations).
        app(MessageService::class)->record(app(ConversationService::class)->for($partner, Conversation::TOPIC_VALIDATION), $author, 'submitted_updated');
    }

    public function test_a_status_change_by_the_team_notifies_the_author_of_the_request(): void
    {
        // Décision 2026-11-24-notifications-fil-de-groupe : l'auteur de la dernière demande depuis l'app, lui seul.
        [$partner, $admin, $helper] = $this->partner(PartnerStatusEnum::PENDING);
        $this->submittedBy($partner, $helper);
        $adminUnread = $this->unread($partner, $admin);
        Notification::fake();

        $partner->update(['status' => PartnerStatusEnum::PUBLISHED]);

        // « Accepté » (décision 2026-11-24-partenaires-validation-notifications), par ses canaux (décision
        // 2026-12-09-contrat-sans-notifications).
        Notification::assertSentTo($helper, PartnerPublished::class, fn (PartnerPublished $notification): bool => $notification->toSms($helper) === "Votre partenaire « Déménageurs du Wouri » a été accepté par l'équipe.");
        // Dans sa conversation de validation, sans auteur (l'équipe), non lue chez l'auteur de la demande seul.
        $this->assertSame(['published', null], $this->steps($partner)[1]);
        $this->assertSame([1, $adminUnread], [$this->unread($partner, $helper), $this->unread($partner, $admin)]);
        // Ses administrateurs : e-mail et SMS aussi, jamais dans une base (décision 2026-11-24-partenaire-admins-email-sms).
        Notification::assertSentTo($admin, PartnerPublished::class, fn ($notification, array $channels): bool => ! in_array('database', $channels, true));
    }

    public function test_validating_at_the_back_office_marks_the_request_read(): void
    {
        // Décision 2026-12-05-validation-demande-lue : la demande, chez le compte prévenu, est lue une fois traitée. Dans
        // les conversations, toute sa conversation de validation l'est (décision 2026-12-09-contrat-sans-notifications).
        [$partner, , $helper] = $this->partner(PartnerStatusEnum::PENDING);
        $team = $this->team();
        $conversation = app(ConversationService::class)->for($partner, Conversation::TOPIC_VALIDATION);
        app(MessageService::class)->record($conversation, $helper, 'submitted_created', null, null, [$team]);
        app(MessageService::class)->send($conversation, $helper, 'Bonjour', [$team], alert: false);
        $this->assertSame(2, $this->unread($partner, $team));

        $partner->update(['status' => PartnerStatusEnum::PUBLISHED]);

        $this->assertSame(0, $this->unread($partner, $team));
        // L'auteur de la demande, lui, a l'étape « accepté » à lire.
        $this->assertSame(1, $this->unread($partner, $helper));
    }

    public function test_a_member_editing_notifies_the_back_office_account_only(): void
    {
        // Décision 2026-11-24-notifications-fil-de-groupe.
        $team = $this->team();
        Notification::fake();
        [$partner, $admin, $helper] = $this->partner(PartnerStatusEnum::PUBLISHED);
        // Seul un administrateur modifie (décision 2026-11-27-partenaire-modifier-admin) : l'autre compte le devient.
        $partner->users()->updateExistingPivot($helper->getKey(), ['is_admin' => true]);

        $this->withToken($helper->createToken('iPhone')->plainTextToken)->withHeader('Accept-Language', 'fr')
            ->patchJson("/api/v1/partners/{$partner->getKey()}", ['name' => 'Wouri Express', 'description' => 'Texte.'])->assertNoContent();

        // Le statut ne change pas : affiché, il reste en ligne (décision 2026-11-24-partenaire-modification-sans-validation).
        $this->assertSame(PartnerStatusEnum::PUBLISHED, $partner->fresh()->status);
        // Pour le destinataire : le partenaire, sans qui l'a modifié (décision 2026-11-26-partenaire-modifie-destinataires).
        Notification::assertSentTo($team, PartnerPublished::class, fn (PartnerPublished $notification): bool => $notification->toSms($team) === 'Le partenaire « Wouri Express » a été modifié.');
        // Dans sa conversation de validation, l'étape de son auteur, non lue chez le compte du back-office.
        $this->assertSame([['submitted_updated', (int) $helper->getKey()]], $this->steps($partner));
        $this->assertSame(1, $this->unread($partner, $team));
        // Ni ses comptes ni son auteur ; une seule notification, pas de « statut changé ».
        Notification::assertSentToTimes($team, PartnerPublished::class, 1);
        // Ses administrateurs : e-mail et SMS, sans notification dans l'onglet ; celui qui agit, rien (décision
        // 2026-11-24-partenaire-admins-email-sms).
        Notification::assertSentTo($admin, PartnerPublished::class, fn ($notification, array $channels): bool => ! in_array('database', $channels, true));
        Notification::assertNotSentTo($helper, PartnerPublished::class);
        Notification::assertNotSentTo([$admin, $helper, $team], PartnerPending::class);
    }

    public function test_adding_a_partner_notifies_the_back_office_account_not_its_author(): void
    {
        $team = $this->team();
        Notification::fake();
        $member = $this->member();

        $this->withToken($member->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->postJson('/api/v1/partners', ['name' => 'Wouri Express', 'description' => 'Texte.'])->assertNoContent();

        Notification::assertSentTo($team, PartnerPending::class, fn (PartnerPending $notification): bool => $notification->action === PartnerNotification::CREATED && (string) $notification->actorId === (string) $member->getKey());
        // L'ajout, étape de son auteur dans la conversation de validation, non lue chez le compte du back-office.
        $partner = Partner::query()->sole();
        $this->assertSame([['submitted_created', (int) $member->getKey()]], $this->steps($partner));
        $this->assertSame(1, $this->unread($partner, $team));
        // Celui qui agit, administrateur du partenaire qu'il propose, ne reçoit rien.
        Notification::assertNotSentTo($member, PartnerPending::class);

        // Sans compte configuré : personne.
        Setting::current()->update(['partner_notify_user_id' => null]);
        $this->withToken($member->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->postJson('/api/v1/partners', ['name' => 'Autre', 'description' => 'Texte.'])->assertNoContent();
        Notification::assertSentToTimes($team, PartnerPending::class, 1);
    }

    public function test_the_submission_listener_hears_the_event_and_calls_the_notifier(): void
    {
        Event::fake();
        Event::assertListening(PartnerSubmitted::class, NotifyPartnerUsersOfSubmission::class);

        $partner = new Partner;
        $this->mock(PartnerNotifierService::class, fn (MockInterface $notifier) => $notifier->shouldReceive('submitted')->once()->with($partner, 7, true, []));

        app(NotifyPartnerUsersOfSubmission::class)->handle(new PartnerSubmitted($partner, 7, true));
    }

    public function test_nothing_is_sent_when_the_status_does_not_change(): void
    {
        Notification::fake();
        [$partner] = $this->partner(PartnerStatusEnum::PUBLISHED);

        $partner->update(['position' => 9, 'status' => PartnerStatusEnum::PUBLISHED]);

        Notification::assertNothingSent();
    }

    public function test_the_listener_hears_the_event_and_calls_the_notifier(): void
    {
        Event::fake();
        Event::assertListening(PartnerStatusChanged::class, NotifyPartnerUsersOfStatus::class);

        $partner = new Partner(['status' => PartnerStatusEnum::PUBLISHED]);
        $this->mock(PartnerNotifierService::class, fn (MockInterface $notifier) => $notifier->shouldReceive('statusChanged')->once()->with($partner, 7));

        app(NotifyPartnerUsersOfStatus::class)->handle(new PartnerStatusChanged($partner, PartnerStatusEnum::PENDING, 7));
    }

    public function test_each_status_has_its_notification_class(): void
    {
        // Décision 2026-11-24-partenaire-notification-par-statut.
        [$partner, $admin] = $this->partner(PartnerStatusEnum::PUBLISHED);
        $this->submittedBy($partner, $admin);
        Notification::fake();

        foreach ([PartnerStatusEnum::REJECTED, PartnerStatusEnum::AWAITING_PAYMENT, PartnerStatusEnum::PUBLISHED] as $status) {
            $partner->update(['status' => $status]);
            Notification::assertSentTo($admin, $status->notification(), fn (PartnerNotification $notification): bool => $notification::status() === $status);
            $this->assertSame($status->value, $this->steps($partner)[array_key_last($this->steps($partner))][0]);
        }
        $this->assertSame(PartnerStatusEnum::REJECTED, PartnerStatusEnum::fromNotification(PartnerStatusEnum::REJECTED->notification()));
        $this->assertNull(PartnerStatusEnum::fromNotification('Autre'));
    }
}
