<?php

namespace Modules\Partner\Tests\Feature;

use App\Models\Setting;
use Filament\Facades\Filament;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerInvitationStatusEnum;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Partner\Notifications\PartnerInvitationReceived;
use Modules\Partner\Notifications\PartnerInvitationSent;
use Modules\Partner\Notifications\PartnerMemberDeclined;
use Modules\Partner\Notifications\PartnerMemberJoined;
use Modules\Partner\Services\PartnerNotifierService;

/**
 * Les invitations à rejoindre un partenaire (décision 2026-12-05-invitations-partenaire) : la réponse ne dit jamais si
 * un compte existe ; l'invité la lit dans « Invitations en attente », qui ouvre « Accepter » et « Refuser » (décision
 * 2026-12-09-contrat-sans-notifications), les membres ne la voient pas ; accepter le rend
 * membre ; un contact sans compte reçoit un e-mail et l'invitation se rattache quand il vérifie ce contact.
 */
class PartnerInvitationTest extends AuthFilamentTestCase
{
    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cameroon = Country::factory()->create(['code' => 'CM']);
    }

    private function member(array $attributes = []): User
    {
        $user = User::factory()->create(['locale' => 'fr', ...$attributes]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    /** @param  array<string, mixed>  $data */
    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        Filament::setServingStatus(false);
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->json($method, '/api/v1'.$uri, $data);
    }

    private function partner(User $admin, ?User $member = null): Partner
    {
        $partner = Partner::factory()->create(['country_id' => $this->cameroon->getKey(), 'name' => ['fr' => 'Peinture Akwa']]);
        $partner->users()->attach($admin, ['is_admin' => true]);
        if ($member !== null) {
            $partner->users()->attach($member, ['is_admin' => false]);
        }

        return $partner;
    }

    private function invite(User $admin, Partner $partner, string $email): TestResponse
    {
        return $this->api($admin, 'POST', '/partners/'.$partner->getKey().'/invitations', ['channel' => 'email', 'email' => $email]);
    }

    public function test_the_answer_never_tells_whether_an_account_exists(): void
    {
        Notification::fake();
        $admin = $this->member();
        $invitee = $this->member(['email' => 'awa@example.test']);
        $partner = $this->partner($admin, $this->member(['email' => 'deja@example.test']));

        foreach (['awa@example.test', 'personne@example.test', 'deja@example.test', 'awa@example.test'] as $email) {
            $this->invite($admin, $partner, $email)->assertNoContent();
        }

        // Le compte : dans l'onglet ; le contact sans compte : un e-mail ; le membre : rien ; réinviter : pas de doublon.
        Notification::assertSentToTimes($invitee, PartnerInvitationReceived::class, 1);
        Notification::assertSentOnDemand(PartnerInvitationSent::class, fn (PartnerInvitationSent $sent, array $channels, AnonymousNotifiable $to): bool => $to->routes === ['mail' => 'personne@example.test']);
        $this->assertSame(2, PartnerInvitation::query()->count());

        // Un membre qui n'administre pas, ou un étranger, ne peut pas inviter.
        $this->invite($partner->users()->wherePivot('is_admin', false)->first(), $partner, 'x@example.test')->assertForbidden();
        $this->invite($this->member(), $partner, 'x@example.test')->assertNotFound();
    }

    public function test_the_invitation_lasts_the_days_set_in_the_back_office(): void
    {
        // 14 jours sans réglage ; le réglage du back-office sinon, aussi dans le texte du formulaire « Inviter » (décision
        // 2026-12-06-invitation-partenaire-duree-reglage).
        Notification::fake();
        $admin = $this->member();
        $partner = $this->partner($admin);
        $this->invite($admin, $partner, 'awa@example.test')->assertNoContent();
        $this->assertSame(today()->addDays(14)->toDateString(), PartnerInvitation::query()->sole()->expires_at->toDateString());

        Setting::query()->firstOrCreate([])->update(['partner_invitation_days' => 30]);
        $this->invite($admin, $partner, 'bea@example.test')->assertNoContent();
        $this->assertSame(today()->addDays(30)->toDateString(), PartnerInvitation::query()->where('contact', 'like', '%bea%')->sole()->expires_at->toDateString());
        $form = $this->api($admin, 'GET', '/forms/partner.invite?record='.$partner->getKey())->assertOk()->json('data');
        $this->assertStringContainsString('30', (string) $form['description']);
        // « Inviter un membre » dans la barre, le nom du partenaire dessous (décision 2026-12-18-partenaire-nom-sous-la-barre).
        $this->assertSame(['Inviter un membre', $partner->getTranslation('name', 'fr'), null], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'] ?? null]);
        // Le texte à gauche (décision 2026-12-18-inviter-membre-a-gauche).
        $this->assertSame('start', $form['title_align']);
    }

    public function test_an_unverified_email_is_not_matched_to_its_account(): void
    {
        Notification::fake();
        $admin = $this->member();
        $unverified = $this->member(['email' => 'awa@example.test', 'email_verified_at' => null]);
        $partner = $this->partner($admin);

        $this->invite($admin, $partner, 'awa@example.test')->assertNoContent();

        Notification::assertNothingSentTo($unverified);
        // Il a déjà un compte : l'e-mail lui dit de s'inscrire ou de se connecter avec cette adresse.
        Notification::assertSentOnDemand(PartnerInvitationSent::class, fn (PartnerInvitationSent $sent, array $channels, AnonymousNotifiable $to): bool => str_contains(implode(' ', $sent->toMail($to)->introLines), 'Inscrivez-vous ou connectez-vous'));
        $this->assertNull(PartnerInvitation::query()->value('user_id'));
    }

    public function test_the_invitee_reads_only_the_invitation_and_accepting_makes_a_member(): void
    {
        $admin = $this->member();
        $other = $this->member();
        $invitee = $this->member(['email' => 'awa@example.test']);
        $partner = $this->partner($admin, $other);
        app(PartnerNotifierService::class)->message($partner, $admin, 'Réunion demain');

        $this->invite($admin, $partner, 'awa@example.test')->assertNoContent();

        // L'invité : son invitation dans « Invitations en attente », qui ouvre son sous-menu (décision
        // 2026-12-09-contrat-sans-notifications) : le nom du partenaire en titre ; « Voir la page publique », pour le voir
        // avant de répondre (décision 2026-12-05-invitation-texte-court-info) ; « Accepter » et « Refuser ».
        $invitation = PartnerInvitation::query()->sole();
        // Son formulaire « Accepter » dans un panneau (décision 2026-12-13-invitation-recue-formulaire) ; le sous-menu reste
        // pour les liens déjà envoyés.
        $row = $this->api($invitee, 'GET', '/auth/me/menu/invitations.received')->json('data.0');
        $this->assertSame(['partner.invitation.accept', (string) $invitation->getKey(), 'sheet'], [$row['form'], $row['record'], $row['opens_in']]);
        $menu = $this->api($invitee, 'GET', '/auth/me/menu/invitations.'.$invitation->getKey())->assertOk()->json();
        $this->assertSame('Peinture Akwa', $menu['title']);
        $this->assertSame([
            ['partner', 'Voir la page publique', '/partners/'.$partner->getKey()],
            ['accept', 'Accepter', '/forms/partner.invitation.accept?record='.$invitation->getKey()],
            ['decline', 'Refuser', '/forms/partner.invitation.decline?record='.$invitation->getKey()],
        ], array_map(fn (array $row): array => [$row['key'], $row['label'], $row['link']], $menu['data']));
        // « Accepter » et « Refuser » : leur formulaire par-dessus, en panneau.
        $this->assertSame([
            ['partner.invitation.accept', (string) $invitation->getKey(), 'sheet'],
            ['partner.invitation.decline', (string) $invitation->getKey(), 'sheet'],
        ], array_map(fn (array $row): array => [$row['form'], $row['record'], $row['opens_in']], array_slice($menu['data'], 1)));
        $this->api($invitee, 'GET', '/partners/'.$partner->getKey())->assertOk();
        // Pas encore visible du public : pas de page publique.
        $partner->update(['status' => PartnerStatusEnum::PENDING]);
        $this->assertSame(['accept', 'decline'], array_column($this->api($invitee, 'GET', '/auth/me/menu/invitations.'.$invitation->getKey())->json('data'), 'key'));
        $partner->update(['status' => PartnerStatusEnum::PUBLISHED]);
        // L'invitation d'un autre compte : introuvable.
        $this->api($other, 'GET', '/auth/me/menu/invitations.'.$invitation->getKey())->assertNotFound();

        // Les membres ne voient pas l'invitation : leur conversation reste au message ; l'invité ne la lit pas encore.
        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        foreach ([$admin, $other] as $reader) {
            $history = $this->api($reader, 'GET', '/conversations/'.$conversation->uuid)->assertOk()->json('data.history');
            $this->assertContains('Réunion demain', array_column($history, 'message'));
            $this->assertNotContains('Partenaire invitation', array_column($history, 'label'));
        }
        $this->api($invitee, 'GET', '/conversations/'.$conversation->uuid)->assertNotFound();

        // Le formulaire d'un autre compte : 404 ; accepter : membre, pas administrateur, et tout le fil.
        $this->api($other, 'GET', '/forms/partner.invitation.accept?record='.$invitation->getKey())->assertNotFound();
        $form = $this->api($invitee, 'GET', '/forms/partner.invitation.accept?record='.$invitation->getKey())->assertOk()->json('data');
        // « Invitation reçue » ; en tête le logo et le nom du partenaire, à sa hauteur ; « Accepter », puis le lien rouge
        // « Refuser », après confirmation (décision 2026-12-13-invitation-recue-formulaire).
        $this->assertSame(['Peinture Akwa', 'square', '', true], [$form['avatar']['name'], $form['avatar']['shape'], (string) $form['title'], $form['fit_content']]);
        $this->assertSame('Invitation reçue', $form['navigation_title']);
        // Sa date d'expiration sous le titre du panneau (décision 2026-12-13-panneau-sous-titre).
        $this->assertSame('Expire le '.$invitation->expires_at->copy()->locale('fr')->isoFormat('ll'), $form['navigation_subtitle']);
        $this->assertStringStartsWith('En acceptant de devenir membre, vous lirez ses messages', (string) $form['description']);
        // Son slogan sous son nom, s'il en a un.
        $this->assertSame($partner->getTranslation('slogan', 'fr') ?: null, $form['avatar']['subtitle']);
        $partner->setTranslation('slogan', 'fr', 'Peindre la ville')->save();
        $this->assertSame('Peindre la ville', $this->api($invitee, 'GET', '/forms/partner.invitation.accept?record='.$invitation->getKey())->json('data.avatar.subtitle'));
        // « Accepter » dans le contenu, pas dans la barre du bas.
        $this->assertSame(['Accepter', true], [$form['submit']['label'], $form['submit']['inline'] ?? false]);
        $decline = collect($form['after_submit'])->firstWhere('key', 'decline');
        $this->assertSame(['link', 'Refuser', true, ['answer' => 'decline']], [$decline['type'], $decline['label'], $decline['destructive'], $decline['submission']['body']]);
        $this->assertNotEmpty($decline['confirm']);
        $this->api($invitee, 'POST', '/partner-invitations/'.$invitation->getKey().'/answer', ['answer' => 'accept'])->assertNoContent();
        $this->assertTrue($partner->isAdministeredBy($invitee->getKey()));
        $this->assertFalse($partner->hasAdmin($invitee->getKey()));
        // Répondue : supprimée (décision 2026-12-13-invitations-supprimees).
        $this->assertNull($invitation->fresh());
        // Toute la conversation de validation (chantier 2026-12-08-conversations).
        $uuid = $partner->conversation(Conversation::TOPIC_VALIDATION)->uuid;
        $this->assertContains('Réunion demain', array_column($this->api($invitee, 'GET', '/conversations/'.$uuid)->json('data.history'), 'message'));

        // Traitée : plus de réponse possible, elle n'existe plus.
        $this->api($invitee, 'POST', '/partner-invitations/'.$invitation->getKey().'/answer', ['answer' => 'decline'])->assertNotFound();
    }

    public function test_declining_or_an_expired_invitation_leaves_the_partner_unchanged(): void
    {
        $admin = $this->member();
        $invitee = $this->member(['email' => 'awa@example.test']);
        $partner = $this->partner($admin);
        $this->invite($admin, $partner, 'awa@example.test');
        $invitation = PartnerInvitation::query()->sole();

        $this->api($invitee, 'POST', '/partner-invitations/'.$invitation->getKey().'/answer', ['answer' => 'decline'])->assertNoContent();
        $this->assertFalse($partner->isAdministeredBy($invitee->getKey()));
        // Refusée : supprimée ; son ancien lien ne mène plus à rien (décision 2026-12-13-invitations-supprimees).
        $this->assertNull($invitation->fresh());
        $this->api($invitee, 'GET', '/auth/me/menu/invitations.'.$invitation->getKey())->assertNotFound();

        // Une nouvelle invitation, expirée : plus de boutons, plus de réponse.
        $this->travel(1)->minutes();
        $this->invite($admin, $partner, 'awa@example.test');
        $expired = PartnerInvitation::query()->latest('id')->first();
        $expired->forceFill(['expires_at' => now()->subDay()])->save();
        // Son sous-menu : une ligne le dit, sans « Accepter » ni « Refuser » ; plus dans « Invitations en attente ».
        $menu = $this->api($invitee, 'GET', '/auth/me/menu/invitations.'.$expired->getKey())->assertOk()->json('data');
        $this->assertSame([['closed', "Cette invitation n'attend plus de réponse."]], array_map(fn (array $row): array => [$row['key'], $row['label']], $menu));
        $this->assertSame(['none'], array_column($this->api($invitee, 'GET', '/auth/me/menu/invitations.received')->json('data'), 'key'));
        $this->api($invitee, 'POST', '/partner-invitations/'.$expired->getKey().'/answer', ['answer' => 'accept'])->assertUnprocessable();
        $this->assertFalse($partner->isAdministeredBy($invitee->getKey()));
    }

    public function test_pending_invitations_are_searched_by_email_or_phone(): void
    {
        // Décision 2026-12-13-invitations-recherche.
        $admin = $this->member();
        $partner = $this->partner($admin);
        $this->invite($admin, $partner, 'awa@example.test');
        PartnerInvitation::query()->forceCreate(['partner_id' => $partner->getKey(), 'invited_by' => $admin->getKey(), 'channel' => PartnerInvitation::PHONE, 'contact' => '+237670000005', 'status' => PartnerInvitationStatusEnum::PENDING, 'expires_at' => now()->addDays(3)]);
        $search = fn (string $term): array => array_column($this->api($admin, 'GET', '/lists/partner.invitations?'.http_build_query(['search' => $term, 'filter' => ['partner' => (string) $partner->getKey()]]))->assertOk()->json('data.items'), 'title');

        $this->assertSame('Rechercher un e-mail ou un téléphone', $this->api($admin, 'GET', '/lists/partner.invitations?filter[partner]='.$partner->getKey())->json('data.search'));
        $this->assertSame(['awa@example.test'], $search('awa@'));
        // Leur nombre en tête, recherche comprise (décision 2026-12-13-invitations-nombre).
        $heading = fn (string $term): ?string => $this->api($admin, 'GET', '/lists/partner.invitations?'.http_build_query(['search' => $term, 'filter' => ['partner' => (string) $partner->getKey()]]))->json('data.heading.title');
        $this->assertSame('2 invitations en attente', $heading(''));
        $this->assertSame('1 invitation en attente', $heading('awa@'));
        $this->assertCount(1, $search('6 70 00'));
        $this->assertCount(1, $search('+237670'));
        $this->assertSame([], $search('inconnu'));
    }

    public function test_expired_and_answered_invitations_are_pruned(): void
    {
        // Décision 2026-12-14-purge-invitations : `partner:purge-invitations`, chaque jour, supprime les expirées (et les
        // anciennes répondues).
        $admin = $this->member();
        $partner = $this->partner($admin);
        $this->invite($admin, $partner, 'open@example.test');
        $this->invite($admin, $partner, 'expired@example.test');
        $this->invite($admin, $partner, 'old@example.test');
        PartnerInvitation::query()->where('contact', 'expired@example.test')->update(['expires_at' => now()->subMinute()]);
        PartnerInvitation::query()->where('contact', 'old@example.test')->update(['status' => PartnerInvitationStatusEnum::ACCEPTED->value]);

        $this->artisan('partner:purge-invitations')->expectsOutput('2 invitations expirées supprimées.')->assertSuccessful();

        $this->assertSame(['open@example.test'], PartnerInvitation::query()->pluck('contact')->all());
    }

    public function test_a_contact_without_account_gets_the_invitation_once_verified(): void
    {
        $admin = $this->member();
        $partner = $this->partner($admin);
        $this->invite($admin, $partner, 'nouveau@example.test')->assertNoContent();

        Notification::fake();
        $newcomer = $this->member(['email' => 'nouveau@example.test', 'email_verified_at' => null]);
        Notification::assertNothingSentTo($newcomer);

        $newcomer->forceFill(['email_verified_at' => now()])->save();

        // Prévenu par ses canaux (décision 2026-12-09-contrat-sans-notifications) ; l'invitation dans « Invitations en attente ».
        Notification::assertSentToTimes($newcomer, PartnerInvitationReceived::class, 1);
        $this->assertSame(['Peinture Akwa'], array_column($this->api($newcomer, 'GET', '/auth/me/menu/invitations.received')->json('data'), 'label'));
        $this->assertSame($newcomer->getKey(), PartnerInvitation::query()->value('user_id'));
    }

    public function test_every_member_is_told_when_an_invitee_accepts(): void
    {
        $inviter = $this->member();
        $otherAdmin = $this->member();
        $member = $this->member();
        $invitee = $this->member(['email' => 'awa@example.test', 'first_name' => 'Awa', 'last_name' => 'Ngono']);
        $partner = $this->partner($inviter, $member);
        $partner->users()->attach($otherAdmin, ['is_admin' => true]);
        $this->invite($inviter, $partner, 'awa@example.test');
        $invitation = PartnerInvitation::query()->sole();

        Notification::fake();
        $this->api($invitee, 'POST', '/partner-invitations/'.$invitation->getKey().'/answer', ['answer' => 'accept'])->assertNoContent();

        // Tous ceux qui lisent le fil, sauf l'invité lui-même (décision 2026-12-23-tout-lecteur-du-fil-averti).
        Notification::assertSentTo($inviter, PartnerMemberJoined::class, fn (PartnerMemberJoined $joined): bool => $joined->toMail($inviter)->introLines === ['Awa Ngono a rejoint « Peinture Akwa » sur invitation de '.$inviter->full_name.'.']);
        Notification::assertSentTo([$otherAdmin, $member], PartnerMemberJoined::class);
        Notification::assertNotSentTo($invitee, PartnerMemberJoined::class);
        // L'étape « Nouveau membre » dans la conversation de validation, de l'invité, non lue chez les autres.
        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        $joined = $conversation->messages()->where('event', 'member_joined')->sole();
        $this->assertSame((int) $invitee->getKey(), (int) $joined->user_id);
        $unread = fn (User $user): int => (int) $conversation->participants()->newPivotQuery()->where('user_id', $user->getKey())->value('unread_count');
        $this->assertSame([1, 1, 1], [$unread($inviter), $unread($otherAdmin), $unread($member)]);
        // Tous les membres lisent dans le fil « Nouveau membre » et sa phrase, le nouveau membre compris.
        foreach ([$member, $otherAdmin, $invitee] as $reader) {
            $row = collect($this->api($reader, 'GET', '/conversations/'.$conversation->uuid)->json('data.history'))->firstWhere('id', (string) $joined->getKey());
            $this->assertSame(['Nouveau membre', 'Awa Ngono a rejoint « Peinture Akwa » sur invitation de '.$inviter->full_name.'.'], [$row['label'], $row['message']]);
            // Comme dans les autres fils : pas d'initiales, l'icône d'utilisateur (décision 2026-12-14-fil-partenaire-icone).
            $this->assertSame('', $row['actor']['initials']);
            // « Prénom Nom », pas le nom d'utilisateur (décision 2026-12-14-fil-partenaire-prenom-nom).
            $this->assertSame('Awa Ngono', $row['actor']['name']);
        }
    }

    public function test_a_decline_is_reported_like_an_acceptance(): void
    {
        // Décision 2026-12-13-invitation-refusee-signalee.
        $inviter = $this->member();
        $otherAdmin = $this->member();
        $member = $this->member();
        $invitee = $this->member(['email' => 'awa@example.test', 'first_name' => 'Awa', 'last_name' => 'Ngono']);
        $partner = $this->partner($inviter, $member);
        $partner->users()->attach($otherAdmin, ['is_admin' => true]);
        $this->invite($inviter, $partner, 'awa@example.test');
        $invitation = PartnerInvitation::query()->sole();

        Notification::fake();
        $this->api($invitee, 'POST', '/partner-invitations/'.$invitation->getKey().'/answer', ['answer' => 'decline'])->assertNoContent();

        // Tous les membres ; pas d'« a rejoint ».
        Notification::assertSentTo($inviter, PartnerMemberDeclined::class, fn (PartnerMemberDeclined $declined): bool => $declined->toMail($inviter)->introLines === ['Awa Ngono a refusé de rejoindre « Peinture Akwa ».']
            && $declined->toSms($inviter) === config('app.name').' : Awa Ngono a refusé de rejoindre « Peinture Akwa ».');
        Notification::assertSentTo([$otherAdmin, $member], PartnerMemberDeclined::class);
        Notification::assertNotSentTo($invitee, PartnerMemberDeclined::class);
        Notification::assertNotSentTo($inviter, PartnerMemberJoined::class, fn ($notification): bool => ! $notification instanceof PartnerMemberDeclined);
        // L'étape « Invitation refusée » dans le fil, de l'invité, non lue chez tous les membres.
        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        $declined = $conversation->messages()->where('event', 'member_declined')->sole();
        $this->assertSame((int) $invitee->getKey(), (int) $declined->user_id);
        $this->assertSame('Invitation refusée', $partner->conversationStepLabel($declined));
        // Les membres lisent sa phrase dans le fil ; ouvert, il est lu.
        $row = collect($this->api($member, 'GET', '/conversations/'.$conversation->uuid)->json('data.history'))->firstWhere('id', (string) $declined->getKey());
        $this->assertSame('Awa Ngono a refusé de rejoindre « Peinture Akwa ».', $row['message']);
        $unread = fn (User $user): int => (int) $conversation->participants()->newPivotQuery()->where('user_id', $user->getKey())->value('unread_count');
        $this->assertSame([1, 1, 0], [$unread($inviter), $unread($otherAdmin), $unread($member)]);
        $this->assertFalse($partner->isAdministeredBy($invitee->getKey()));
    }

    public function test_the_new_member_bubble_comes_before_what_the_member_writes_next(): void
    {
        // Une vraie file : seul ce qui est écrit tout de suite arrive dans le fil.
        config(['queue.default' => 'database']);
        $inviter = $this->member();
        $invitee = $this->member(['email' => 'awa@example.test', 'first_name' => 'Awa', 'last_name' => 'Ngono']);
        $partner = $this->partner($inviter);
        $this->invite($inviter, $partner, 'awa@example.test');
        $this->api($invitee, 'POST', '/partner-invitations/'.PartnerInvitation::query()->value('id').'/answer', ['answer' => 'accept'])->assertNoContent();
        // Il écrit une seconde plus tard (le fil classe à la seconde) ; la file n'a encore rien envoyé.
        $this->travel(1)->seconds();
        $this->api($invitee, 'POST', '/partners/'.$partner->getKey().'/messages', ['message' => 'Bonjour tout le monde'])->assertNoContent();

        // Dans la conversation de validation (chantier 2026-12-08-conversations).
        $history = $this->api($inviter, 'GET', '/conversations/'.$partner->conversation(Conversation::TOPIC_VALIDATION)->uuid)->json('data.history');
        $this->assertSame(['Nouveau membre', 'Partenaire message'], array_slice(array_column($history, 'label'), -2));
    }

    public function test_the_new_member_message_is_read_in_the_thread(): void
    {
        $inviter = $this->member();
        $member = $this->member();
        $invitee = $this->member(['email' => 'awa@example.test', 'first_name' => 'Awa', 'last_name' => 'Ngono']);
        $partner = $this->partner($inviter, $member);
        $this->invite($inviter, $partner, 'awa@example.test');
        $this->api($invitee, 'POST', '/partner-invitations/'.PartnerInvitation::query()->value('id').'/answer', ['answer' => 'accept'])->assertNoContent();

        // Tous les membres lisent « Nouveau membre » dans la conversation de validation, en bulle du nouveau membre.
        $uuid = $partner->conversation(Conversation::TOPIC_VALIDATION)->uuid;
        foreach ([$inviter, $member, $invitee] as $reader) {
            $history = collect($this->api($reader, 'GET', '/conversations/'.$uuid)->assertOk()->json('data.history'));
            // Sa phrase, composée à la lecture : « … a rejoint … sur invitation de … » (décision
            // 2026-12-13-nouveau-membre-dans-le-fil, qui remplace l'étape sans corps de 2026-12-09-contrat-sans-notifications).
            $joined = $history->firstWhere('label', 'Nouveau membre');
            $this->assertSame('Awa Ngono a rejoint « Peinture Akwa » sur invitation de '.$inviter->full_name.'.', $joined['message']);
            $this->assertSame((string) $invitee->getKey(), $joined['actor']['id']);
        }
    }

    public function test_my_partners_shows_the_pending_invitations(): void
    {
        $admin = $this->member();
        $invitee = $this->member(['email' => 'awa@example.test']);
        $partner = $this->partner($admin);
        $entry = fn (): ?string => collect($this->api($invitee, 'GET', '/auth/me/menu/space')->json('data'))->firstWhere('key', 'partners')['description'];
        $note = fn (): ?string => $this->api($invitee, 'GET', '/lists/partner.mine')->json('data.heading.note');
        // Plus de note en tête de « Mes partenaires » (décision 2026-12-05-invitations-en-attente-mes-partenaires).

        // Sans invitation : rien.
        $this->assertNull($entry());
        $this->assertNull($note());

        $footer = fn (): ?array => $this->api($invitee, 'GET', '/lists/partner.mine')->json('data.footer');
        $topLink = fn (): ?array => $this->api($invitee, 'GET', '/lists/partner.mine')->json('data.top_link');
        $this->assertNull($footer());
        $this->assertNull($topLink());

        // Invité : la ligne grise sous « Mes partenaires » ; pas de note ni de bouton du bas dans sa liste ; sous la
        // recherche, le lien qui ouvre la liste des invitations (décision 2026-12-05-lien-sous-la-recherche).
        $this->invite($admin, $partner, 'awa@example.test');
        $this->assertSame('1 invitation reçue', $entry());
        $this->assertNull($note());
        $this->assertNull($footer());
        // Il ouvre leur liste, avec sa recherche (décision 2026-12-14-invitations-recues-liste).
        $this->assertSame(['label' => 'Invitations reçues', 'link' => '/lists/partner.invitations.received', 'icon' => ['ios' => 'tray.and.arrow.down', 'android' => 'move_to_inbox'], 'count' => 1], $topLink());

        // La liste : leur nombre en tête, la recherche sur le nom du partenaire ; une carte par invitation, le logo du
        // partenaire, son nom, qui a invité, l'expiration ; elle ouvre « Invitation reçue » en panneau (décision
        // 2026-12-14-invitations-recues-liste).
        $invitation = PartnerInvitation::query()->sole();
        $received = fn (string $search = ''): array => $this->api($invitee, 'GET', '/lists/partner.invitations.received?'.http_build_query(['search' => $search]))->assertOk()->json('data');
        $list = $received();
        $this->assertSame(['Invitations reçues', 'Rechercher un partenaire', '1 invitation reçue'], [$list['title'], $list['search'], $list['heading']['title']]);
        $card = $list['items'][0];
        $this->assertSame(['Peinture Akwa', 'Invitée par '.$admin->full_name."\nExpire le ".today()->addDays(14)->locale('fr')->isoFormat('ll'), 'side'], [$card['title'], $card['subtitle'], $card['image_layout']]);
        $this->assertSame(['Invitation reçue', ['form' => 'partner.invitation.accept', 'record' => (string) $invitation->getKey()], 'sheet'], [$card['tap']['label'], $card['tap']['form'], $card['tap']['opens_in']]);
        $this->assertCount(1, $received('peinture')['items']);
        $this->assertSame([], $received('inconnu')['items']);
        // L'ancien sous-menu reste pour les liens déjà envoyés.
        $menu = $this->api($invitee, 'GET', '/auth/me/menu/invitations.received')->assertOk()->json();
        $this->assertSame('Invitations reçues', $menu['title']);
        $this->assertSame([['Peinture Akwa', 'Expire le '.today()->addDays(14)->locale('fr')->isoFormat('ll'), 'partner.invitation.accept.'.$invitation->getKey()]], array_map(fn (array $row): array => [$row['label'], $row['description'], $row['form'].'.'.$row['record']], $menu['data']));

        // Répondue : plus rien.
        $this->api($invitee, 'POST', '/partner-invitations/'.PartnerInvitation::query()->value('id').'/answer', ['answer' => 'decline'])->assertNoContent();
        $this->assertNull($entry());
        $this->assertNull($note());
        $this->assertNull($topLink());
        $this->assertSame([[], 'Aucune invitation reçue.'], [$received()['items'], $received()['empty']]);
        $this->assertSame([['Aucune invitation reçue.', true]], array_map(fn (array $row): array => [$row['label'], $row['info']], $this->api($invitee, 'GET', '/auth/me/menu/invitations.received')->json('data')));
    }

    public function test_an_admin_lists_masked_pending_invitations_and_cancels_one(): void
    {
        $admin = $this->member();
        $other = $this->member();
        $invitee = $this->member(['email' => 'awa@example.test', 'first_name' => 'Awa']);
        $partner = $this->partner($admin, $other);
        $this->invite($admin, $partner, 'awa@example.test');
        $invitation = PartnerInvitation::query()->sole();

        // Plus de bloc « Invitations en attente » sur la page du partenaire : sous la recherche de « Membres », pour un
        // administrateur, « Invitations en attente », leur nombre en pastille, qui ouvre leur liste ; au menu ⋮, « Inviter
        // un membre » (décision 2026-12-17-membres-invitations-sous-la-recherche).
        $this->assertNull(collect($this->api($admin, 'GET', '/auth/me/menu/partner.'.$partner->getKey())->json('data'))->firstWhere('key', 'invitations'));
        // Sur la page du partenaire, « Membres » : « 2 membres · 1 en attente » pour un administrateur ; le nombre seul pour un
        // simple membre (décision 2026-12-17-membres-ligne-en-attente).
        $line = fn (User $user): ?string => collect($this->api($user, 'GET', '/auth/me/menu/partner.'.$partner->getKey())->json('data'))->firstWhere('key', 'members')['description'];
        $this->assertSame(['2 membres · 1 en attente', '2 membres'], [$line($admin), $line($other)]);
        $members = fn (User $user): array => $this->api($user, 'GET', '/lists/partner.members?filter[partner]='.$partner->getKey())->assertOk()->json('data');
        // Sous « Membres » et « Invitations en attente », le nom du partenaire (décision 2026-12-17-membres-nom-du-partenaire).
        $name = $partner->getTranslation('name', 'fr');
        $this->assertSame($name, $members($admin)['subtitle']);
        $this->assertSame($name, $this->api($admin, 'GET', '/lists/partner.invitations?filter[partner]='.$partner->getKey())->json('data.subtitle'));
        $link = $members($admin)['top_link'];
        $this->assertSame(['Invitations en attente', '/lists/partner.invitations', 1, 'partner.invitations', ['partner' => (string) $partner->getKey()], 'sheet'], [$link['label'], $link['link'], $link['count'], $link['list'], $link['filter'], $link['opens_in']]);
        $this->assertSame([['Inviter un membre', ['form' => 'partner.invite', 'record' => (string) $partner->getKey()]], ['Quitter le partenaire', ['form' => 'partner.leave', 'record' => (string) $partner->getKey()]]], array_map(fn (array $action): array => [$action['label'], $action['form']], $members($admin)['header_actions']));
        // Un simple membre : ni lien ni « Inviter un membre » ; « Quitter le partenaire » seul (décision
        // 2026-12-17-quitter-le-partenaire).
        $this->assertNull($members($other)['top_link'] ?? null);
        $this->assertSame(['Quitter le partenaire'], array_column($members($other)['header_actions'], 'label'));
        // La liste des invitations n'a plus « Inviter un membre ».
        $invitations = $this->api($admin, 'GET', '/lists/partner.invitations?filter[partner]='.$partner->getKey())->assertOk()->json('data');
        $this->assertNull($invitations['create'] ?? null);
        $this->assertArrayNotHasKey('header_actions', $invitations);

        // Le contact en entier, jamais le nom, sans pastille (décision 2026-12-13-invitations-contact-entier) ; un autre
        // compte : aucune invitation.
        $items = $this->api($admin, 'GET', '/lists/partner.invitations?filter[partner]='.$partner->getKey())->assertOk()->json('data.items');
        $this->assertCount(1, $items);
        $this->assertSame('awa@example.test', $items[0]['title']);
        // Qui l'a envoyée, puis son expiration (décision 2026-12-13-invitation-invitee-par).
        $this->assertSame('Invitée par '.$admin->full_name."\nExpire le ".$invitation->expires_at->copy()->locale('fr')->isoFormat('ll'), $items[0]['subtitle']);
        $this->assertNull($items[0]['tag'] ?? null);
        // Plus de panneau en touchant la carte : l'annulation est dessus (décision 2026-12-14-invitation-en-attente-sans-panneau).
        $this->assertArrayNotHasKey('tap', $items[0]);
        // « Annuler l'invitation » sur la carte : un lien rouge avec son icône (décision 2026-12-13-annuler-invitation-sur-la-carte),
        // qui ouvre son formulaire dans un panneau, plus une confirmation (décision 2026-12-17-annuler-invitation-en-panneau).
        $cancel = $items[0]['actions'][0];
        $this->assertSame(["Annuler l'invitation", 'destructive', ['ios' => 'xmark.circle', 'android' => 'cancel'], ['form' => 'partner.invitation.cancel', 'record' => (string) $invitation->getKey()], 'sheet'], [$cancel['label'], $cancel['style'], $cancel['icon'], $cancel['form'], $cancel['opens_in']]);
        $this->assertNull($cancel['confirm']);
        // Son formulaire : le contact, ce qui change, « Annuler l'invitation » en rouge ; envoyé, le panneau se ferme.
        $form = $this->api($admin, 'GET', '/forms/partner.invitation.cancel?record='.$invitation->getKey())->assertOk()->json('data');
        $this->assertSame(["Annuler l'invitation", 'awa@example.test', "Annuler l'invitation", 'DELETE', true, 'close', true], [$form['navigation_title'], $form['title'], $form['submit']['label'], $form['submit']['method'], $form['submit']['destructive'], $form['submit']['success']['action'], $form['fit_content']]);
        $this->assertStringStartsWith("La personne ne pourra plus l'accepter", $form['description']);
        // Un simple membre : pas son formulaire.
        $this->api($other, 'GET', '/forms/partner.invitation.cancel?record='.$invitation->getKey())->assertForbidden();
        $this->assertStringNotContainsString('Awa', json_encode($items));
        $this->assertSame([], $this->api($other, 'GET', '/lists/partner.invitations?filter[partner]='.$partner->getKey())->json('data.items'));
        $this->api($other, 'GET', '/forms/partner.invitation?record='.$partner->getKey().'.'.$invitation->getKey())->assertNotFound();
        $this->api($admin, 'GET', '/forms/partner.invitation?record='.$partner->getKey().'.'.$invitation->getKey())->assertOk();

        $this->api($other, 'DELETE', '/partners/'.$partner->getKey().'/invitations/'.$invitation->getKey())->assertForbidden();
        $this->api($admin, 'DELETE', '/partners/'.$partner->getKey().'/invitations/'.$invitation->getKey())->assertNoContent();
        // Annulée : supprimée (décision 2026-12-13-invitations-supprimees).
        $this->assertNull($invitation->fresh());
        $this->api($invitee, 'POST', '/partner-invitations/'.$invitation->getKey().'/answer', ['answer' => 'accept'])->assertNotFound();
        $this->assertSame([], $this->api($admin, 'GET', '/lists/partner.invitations?filter[partner]='.$partner->getKey())->json('data.items'));
        // Sans invitation ouverte, plus de lien sous la recherche de « Membres » ni « en attente » ; le menu ⋮ reste.
        $this->assertSame('2 membres', $line($admin));
        $this->assertNull($members($admin)['top_link'] ?? null);
        $this->assertCount(2, $members($admin)['header_actions']);
    }
}
