<?php

namespace Modules\Auth\Tests\Feature\Filament;

use App\Models\Setting;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Auth\Enums\MemberReportActionEnum;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Filament\MemberMeasureThread;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ViewMemberReport;
use Modules\Auth\Filament\Resources\UserResource\Pages\EditUser;
use Modules\Auth\Models\BlockedIdentifier;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Auth\Services\SuspensionService;

/**
 * Les mesures d'un signalement qui agissent (contrat 2026-12-21-mesures-d-un-signalement) : un fil par mesure pour le
 * membre signalé, la règle enfreinte, le message de l'équipe ; la suspension et la fermeture préviennent le membre et
 * bloquent ses identifiants.
 */
class MemberMeasureTest extends AuthFilamentTestCase
{
    private function api(User $user): static
    {
        Filament::setServingStatus(false);
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    private function backOffice(): void
    {
        $this->app['auth']->forgetGuards();
        Auth::shouldUse('web');
        Filament::setServingStatus();
        $this->actingAsSuperAdmin();
    }

    private function report(array $reported = []): MemberReport
    {
        Setting::current()->update(['partner_notify_user_id' => User::factory()->create(['locale' => 'fr'])->getKey()]);

        return MemberReport::query()->create([
            'reporter_id' => User::factory()->create(['locale' => 'fr'])->getKey(),
            'reported_id' => User::factory()->create(['locale' => 'fr', 'name' => 'paul.etoa', ...$reported])->getKey(),
            'reason' => MemberReportReasonEnum::FRAUD,
            'message' => 'Il demande un acompte hors de l\'app.',
        ]);
    }

    public function test_a_member_report_no_longer_offers_content_removed(): void
    {
        $this->assertSame(['none', 'warning', 'suspended', 'deleted'], array_keys(MemberReportActionEnum::optionsFor(aboutOffer: false, offerDeactivatable: false)));
        // Pour une annonce : pas de suppression du compte ; déjà désactivée, elle ne l'est pas deux fois.
        $this->assertSame(['none', 'warning', 'offer_deactivated', 'suspended'], array_keys(MemberReportActionEnum::optionsFor(aboutOffer: true, offerDeactivatable: true)));
        $this->assertSame(['none', 'warning', 'suspended'], array_keys(MemberReportActionEnum::optionsFor(aboutOffer: true, offerDeactivatable: false)));
        // L'ancien traitement garde son libellé.
        $this->assertSame('Contenu retiré', MemberReportActionEnum::CONTENT_REMOVED->label());
    }

    public function test_a_warning_opens_a_thread_with_the_rule_and_the_team_message(): void
    {
        Notification::fake();
        $report = $this->report();
        $this->backOffice();

        // Le bouton qui ouvre le panneau et celui qui l'envoie : « Traiter ».
        $this->assertSame('Traiter', Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])->instance()->getAction('handle')->getModalSubmitActionLabel());
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->callAction('handle', data: ['action' => 'warning'])
            ->assertHasNoActionErrors();

        $measure = MemberMeasure::query()->sole();
        $this->assertSame([MemberMeasure::WARNING, (int) $report->reported_id, 'fraud'], [$measure->kind, (int) $measure->user_id, $measure->reason]);
        $member = $report->reported;
        Notification::assertSentTo($member, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->subject === "Avertissement de l'équipe Stay" && ! $notice->forced);

        // Son fil : « Avertissement », le motif, la règle ; le seul message automatique ; il peut répondre.
        $thread = $measure->conversationFor();
        $page = $this->api($member)->getJson('/api/v1/conversations/'.$thread->uuid)->assertOk()->json('data');
        $this->assertSame(['Avertissement', 'Fraude ou arnaque', 'Avertissement', 'Écrire'], [$page['title'], $page['type_label'], $page['tag']['label'], $page['link_label']]);
        $this->assertStringContainsString("on ne demande jamais de paiement, d'acompte", $page['history'][0]['message']);
        $this->assertCount(1, $page['history']);
        $this->assertSame("Avertissement · Stay\nFraude ou arnaque", $measure->conversationCard(MemberMeasure::TOPIC, $member)['context']);

        // L'auteur du signalement ne voit pas ce fil ; il a son « Signalement traité ».
        $this->api($report->reporter)->getJson('/api/v1/conversations/'.$thread->uuid)->assertNotFound();
        $this->api($report->reporter)->postJson("/api/v1/member-measures/{$measure->getKey()}/messages", ['message' => 'Moi ?'])->assertNotFound();

        // Il répond ; l'équipe lui répond depuis la page du signalement.
        $this->api($member)->postJson("/api/v1/member-measures/{$measure->getKey()}/messages", ['message' => "C'est un malentendu."])->assertNoContent();
        $this->backOffice();
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->assertActionVisible('measureMessages')
            ->callAction('measureMessages', data: ['reply' => 'Merci, nous en prenons note.']);
        $history = $this->api($member)->getJson('/api/v1/conversations/'.$thread->uuid)->assertOk()->json('data.history');
        $this->assertSame(["C'est un malentendu.", 'Merci, nous en prenons note.'], [$history[1]['message'], $history[2]['message']]);
        // Lue par l'équipe en ouvrant « Messages » (décision 2026-12-22-lu-par-l-equipe).
        $this->assertSame('read', $history[1]['delivery']);

        // « j'ai l'annonce id 47 qui a toujours 1 message » : son « merci » compte jusqu'à ce que l'équipe ouvre « Messages »,
        // sans avoir à répondre (décision 2026-12-22-messages-non-lus-par-l-equipe) ; un nouveau message recompte.
        $this->travel(1)->minutes();
        $this->api($member)->postJson("/api/v1/member-measures/{$measure->getKey()}/messages", ['message' => "C'est noté, merci."])->assertNoContent();
        $this->backOffice();
        $page = Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()]);
        $this->assertSame(1, MemberMeasureThread::unread($measure));
        $page->mountAction('measureMessages')->unmountAction();
        $this->assertSame(0, MemberMeasureThread::unread($measure));
        $this->travel(1)->minutes();
        $this->api($member)->postJson("/api/v1/member-measures/{$measure->getKey()}/messages", ['message' => 'Encore une question.'])->assertNoContent();
        $this->assertSame(1, MemberMeasureThread::unread($measure));
    }

    public function test_a_suspension_warns_the_member_even_without_preferences_and_blocks_his_identifiers(): void
    {
        Notification::fake();
        $report = $this->report(['phone' => '+237690000011', 'phone_verified_at' => null, 'notification_settings' => ['account_activity' => [], 'messages' => []]]);
        $this->backOffice();

        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->callAction('handle', data: ['action' => 'suspended'])
            ->assertHasNoActionErrors();

        $member = $report->reported->fresh();
        $this->assertTrue($member->isSuspended());
        Notification::assertSentTo($member, MemberNotice::class, fn (MemberNotice $notice, array $channels): bool => $notice->forced && $channels !== [] && ! str_contains($notice->text, 'acompte'));
        $measure = MemberMeasure::query()->where('kind', MemberMeasure::SUSPENDED)->sole();
        $this->assertSame('Compte suspendu · Fraude ou arnaque', $measure->conversationStepLabel($measure->conversationFor()->messages()->first()));
        $this->assertSame(['label' => 'Suspendu', 'tone' => 'danger'], $measure->statusTag());

        // Son numéro et son e-mail ne servent à aucun autre compte.
        $this->assertTrue(BlockedIdentifier::isBlocked('phone', '+237690000011'));
        $this->assertTrue(BlockedIdentifier::isBlocked('email', $member->email));
        $this->assertFalse(BlockedIdentifier::isBlocked('email', $member->email, (int) $member->getKey()));

        // Réactivé : la fin dans son fil, et ses identifiants libres.
        app(SuspensionService::class)->reactivate($member);
        $this->assertSame(['label' => 'Réactivé', 'tone' => 'success'], $measure->fresh()->statusTag());
        $this->assertSame('Compte réactivé', $measure->conversationStepLabel($measure->conversationFor()->messages()->reorder()->latest('id')->first()));
        $this->assertFalse(BlockedIdentifier::isBlocked('phone', '+237690000011'));
    }

    public function test_deleting_closes_the_account_after_confirmation_and_only_the_team_restores_it(): void
    {
        Notification::fake();
        $report = $this->report(['email' => 'paul@example.test']);
        $member = $report->reported;
        $member->createToken('iPhone');
        $this->backOffice();

        // Sans la confirmation : refusé.
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->callAction('handle', data: ['action' => 'deleted', 'confirm_deletion' => false])
            ->assertHasActionErrors(['confirm_deletion']);
        $this->assertNotSoftDeleted($member);

        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->callAction('handle', data: ['action' => 'deleted', 'confirm_deletion' => true])
            ->assertHasNoActionErrors();

        $member = User::withTrashed()->findOrFail($member->getKey());
        $this->assertTrue($member->trashed() && $member->isClosed());
        $this->assertSame(0, $member->tokens()->count());
        Notification::assertSentTo($member, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->forced && $notice->subject === 'Votre compte Stay a été fermé' && str_contains($notice->text, 'dans les 30 jours'));
        $this->assertTrue(BlockedIdentifier::isBlocked('email', 'paul@example.test'));

        // Restauré par l'équipe : ses identifiants libres, son fil le dit.
        $member->restore();
        $member->refresh();
        $this->assertFalse($member->isClosed());
        $this->assertFalse(BlockedIdentifier::isBlocked('email', 'paul@example.test'));
        Notification::assertSentTo($member, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->subject === "Compte restauré par l'équipe");
        $measure = MemberMeasure::query()->where('kind', MemberMeasure::CLOSED)->sole();
        $this->assertSame("Compte restauré par l'équipe", $measure->conversationStepLabel($measure->conversationFor()->messages()->reorder()->latest('id')->first()));
    }

    public function test_the_team_warns_and_suspends_from_the_account_page_without_a_report(): void
    {
        // Contrat 2026-12-21-mesures-sans-signalement.
        Notification::fake();
        Setting::current()->update(['partner_notify_user_id' => User::factory()->create(['locale' => 'fr'])->getKey()]);
        $member = User::factory()->create(['locale' => 'fr']);
        $this->backOffice();

        // « Avertir » : la règle est obligatoire.
        Livewire::test(EditUser::class, ['record' => $member->getKey()])
            ->callAction('warn', data: ['rule' => null])
            ->assertHasActionErrors(['rule']);
        Livewire::test(EditUser::class, ['record' => $member->getKey()])
            ->callAction('warn', data: ['rule' => 'behavior'])
            ->assertHasNoActionErrors();
        $measure = MemberMeasure::query()->sole();
        $this->assertSame([MemberMeasure::WARNING, 'behavior', null], [$measure->kind, $measure->reason, $measure->report_id]);
        $first = $measure->conversationFor()->messages()->first()->body;
        $this->assertStringStartsWith("L'équipe Stay a constaté un manquement à nos règles sur votre compte : « Comportement inapproprié ».", $first);
        $this->assertStringNotContainsString('signalé', $first);
        Notification::assertSentTo($member, MemberNotice::class);

        // Il répond ; l'équipe lui répond depuis sa fiche.
        $this->api($member)->postJson("/api/v1/member-measures/{$measure->getKey()}/messages", ['message' => 'Désolé.'])->assertNoContent();
        $this->backOffice();
        Livewire::test(EditUser::class, ['record' => $member->getKey()])
            ->assertActionVisible('measureMessages')
            ->callAction('measureMessages', data: ['reply' => 'Merci.']);
        $this->assertSame('Merci.', $measure->conversationFor()->messages()->reorder()->latest('created_at')->latest('id')->first()->body);

        // « Suspendre » avec une règle : le fil la rappelle ; le motif interne n'y est pas.
        Livewire::test(EditUser::class, ['record' => $member->getKey()])
            ->callAction('suspend', data: ['reason' => 'Note interne', 'rule' => 'fraud'])
            ->assertHasNoActionErrors();
        $suspension = MemberMeasure::query()->where('kind', MemberMeasure::SUSPENDED)->sole();
        $text = $suspension->conversationFor()->messages()->first()->body;
        $this->assertStringContainsString('« Fraude ou arnaque »', $text);
        $this->assertStringNotContainsString('Note interne', $text);
    }
}
