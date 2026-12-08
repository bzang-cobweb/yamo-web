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
use Modules\Partner\Notifications\PartnerMemberJoined;
use Modules\Partner\Services\PartnerNotifierService;

/**
 * Les invitations à rejoindre un partenaire (décision 2026-12-05-invitations-partenaire) : la réponse ne dit jamais si
 * un compte existe ; l'invité lit sa seule invitation dans le fil, les membres ne la voient pas ; accepter le rend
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

        // L'invité : une carte, sa seule invitation ; ni nom ni contact dans ce qu'il lit ; « Accepter » et « Refuser ».
        $cards = $this->api($invitee, 'GET', '/notifications')->assertOk()->json('data.items');
        $this->assertCount(1, $cards);
        $page = $this->api($invitee, 'GET', '/notifications/'.$cards[0]['id'])->assertOk()->json('data');
        $this->assertSame(['Partenaire invitation'], array_column($page['history'], 'label'));
        $this->assertSame('Partenaire invitation', $cards[0]['title']);
        // Son texte en bulle, pas seulement « Invitation ».
        $this->assertSame(['Vous êtes invité·e à rejoindre le partenaire « Peinture Akwa ».'], array_column($page['history'], 'message'));
        $this->assertSame('Partenaire · Invitation', $page['type_label']);
        $this->assertSame('En attente', $page['boxes'][0]['tag']['label']);
        // « Info » : la fiche du partenaire, pour le voir avant de répondre (décision 2026-12-05-invitation-texte-court-info).
        $this->assertSame([['key' => 'partner', 'label' => 'Info', 'link' => null, 'record' => (string) $partner->getKey(), 'empty' => null]], $page['menu']);
        $this->api($invitee, 'GET', '/partners/'.$partner->getKey())->assertOk();
        // Pas encore visible du public : pas de fiche, pas d'« Info ».
        $partner->update(['status' => PartnerStatusEnum::PENDING]);
        $this->assertSame([], $this->api($invitee, 'GET', '/notifications/'.$cards[0]['id'])->json('data.menu'));
        $partner->update(['status' => PartnerStatusEnum::PUBLISHED]);
        $invitation = PartnerInvitation::query()->sole();
        $this->assertSame('/profile/partner.invitation.accept?record='.$invitation->getKey(), $page['link']);
        $this->assertSame('/profile/partner.invitation.decline?record='.$invitation->getKey(), $page['secondary_link']);

        // Les membres ne voient pas l'invitation : leur fil reste au message.
        foreach ([$admin, $other] as $reader) {
            $id = $this->api($reader, 'GET', '/notifications')->json('data.items.0.id');
            $history = $this->api($reader, 'GET', '/notifications/'.$id)->json('data.history');
            $this->assertNotContains('Partenaire invitation', array_column($history, 'label'));
        }

        // Le formulaire d'un autre compte : 404 ; accepter : membre, pas administrateur, et tout le fil.
        $this->api($other, 'GET', '/forms/partner.invitation.accept?record='.$invitation->getKey())->assertNotFound();
        $this->api($invitee, 'GET', '/forms/partner.invitation.accept?record='.$invitation->getKey())->assertOk();
        $this->api($invitee, 'POST', '/partner-invitations/'.$invitation->getKey().'/answer', ['answer' => 'accept'])->assertNoContent();
        $this->assertTrue($partner->isAdministeredBy($invitee->getKey()));
        $this->assertFalse($partner->hasAdmin($invitee->getKey()));
        $this->assertSame(PartnerInvitationStatusEnum::ACCEPTED, $invitation->fresh()->status);
        // Toute la conversation de validation (chantier 2026-12-08-conversations).
        $uuid = $partner->conversation(Conversation::TOPIC_VALIDATION)->uuid;
        $this->assertContains('Réunion demain', array_column($this->api($invitee, 'GET', '/conversations/'.$uuid)->json('data.history'), 'message'));

        // Traitée : plus de réponse possible.
        $this->api($invitee, 'POST', '/partner-invitations/'.$invitation->getKey().'/answer', ['answer' => 'decline'])->assertUnprocessable();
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
        $this->assertSame(PartnerInvitationStatusEnum::DECLINED, $invitation->fresh()->status);

        // Une nouvelle invitation, expirée : plus de boutons, plus de réponse ; une minute plus tard, pour qu'elle soit la
        // dernière du fil.
        $this->travel(1)->minutes();
        $this->invite($admin, $partner, 'awa@example.test');
        $expired = PartnerInvitation::query()->latest('id')->first();
        $expired->forceFill(['expires_at' => now()->subDay()])->save();
        $id = $this->api($invitee, 'GET', '/notifications')->json('data.items.0.id');
        $page = $this->api($invitee, 'GET', '/notifications/'.$id)->json('data');
        $this->assertSame('Expirée', $page['boxes'][0]['tag']['label']);
        $this->assertArrayNotHasKey('secondary_link', array_filter($page));
        $this->api($invitee, 'POST', '/partner-invitations/'.$expired->getKey().'/answer', ['answer' => 'accept'])->assertUnprocessable();
        $this->assertFalse($partner->isAdministeredBy($invitee->getKey()));
    }

    public function test_a_contact_without_account_gets_the_invitation_once_verified(): void
    {
        $admin = $this->member();
        $partner = $this->partner($admin);
        $this->invite($admin, $partner, 'nouveau@example.test')->assertNoContent();

        $newcomer = $this->member(['email' => 'nouveau@example.test', 'email_verified_at' => null]);
        $this->assertSame(0, $newcomer->notifications()->count());

        $newcomer->forceFill(['email_verified_at' => now()])->save();

        $this->assertSame([PartnerInvitationReceived::class], $newcomer->notifications()->pluck('type')->all());
        $this->assertSame($newcomer->getKey(), PartnerInvitation::query()->value('user_id'));
    }

    public function test_the_admins_are_told_when_an_invitee_accepts(): void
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

        // Dans l'onglet de celui qui a invité ; l'autre administrateur par ses canaux seulement ; ni le membre ni l'invité.
        Notification::assertSentTo($inviter, PartnerMemberJoined::class, fn (PartnerMemberJoined $joined, array $channels): bool => in_array('database', $channels, true)
            && $joined->toArray($inviter)['body'] === 'Awa Ngono a rejoint « Peinture Akwa » sur invitation de '.$inviter->full_name.'.');
        Notification::assertSentTo($otherAdmin, PartnerMemberJoined::class, fn (PartnerMemberJoined $joined, array $channels): bool => ! in_array('database', $channels, true));
        Notification::assertNotSentTo([$member, $invitee], PartnerMemberJoined::class);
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

        // L'administrateur : « Nouveau membre » ; tous les membres le lisent dans le fil, en bulle du nouveau membre.
        $card = $this->api($inviter, 'GET', '/notifications')->json('data.items.0');
        $this->assertSame('Nouveau membre', $card['title']);
        foreach ([$inviter, $member, $invitee] as $reader) {
            // « Membres », sous « Partenaire » (décision 2026-12-06-filtre-offre-ou-partenaire).
            $id = $this->api($reader, 'GET', '/notifications?filter[subject]=partner&filter[type]=partner_members')->json('data.items.0.id');
            $history = collect($this->api($reader, 'GET', '/notifications/'.$id)->json('data.history'));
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
        $this->assertSame('1 invitation en attente', $entry());
        $this->assertNull($note());
        $this->assertNull($footer());
        $this->assertSame(['label' => 'Invitations en attente', 'link' => '/profile/menu/invitations.received', 'icon' => ['ios' => 'envelope', 'android' => 'mail'], 'count' => 1], $topLink());

        // Le lien ouvre d'abord la liste : une ligne par invitation, le partenaire et son expiration, vers sa page
        // (décision 2026-12-05-invitations-en-attente-liste).
        $notification = $invitee->notifications()->where('type', PartnerInvitationReceived::class)->value('id');
        $menu = $this->api($invitee, 'GET', '/auth/me/menu/invitations.received')->assertOk()->json();
        $this->assertSame('Invitations en attente', $menu['title']);
        $this->assertSame([['Peinture Akwa', 'Expire le '.today()->addDays(14)->locale('fr')->isoFormat('ll'), '/notifications/'.$notification]], array_map(fn (array $row): array => [$row['label'], $row['description'], $row['link']], $menu['data']));

        // Répondue : plus rien.
        $this->api($invitee, 'POST', '/partner-invitations/'.PartnerInvitation::query()->value('id').'/answer', ['answer' => 'decline'])->assertNoContent();
        $this->assertNull($entry());
        $this->assertNull($note());
        $this->assertNull($topLink());
        $this->assertSame([['Aucune invitation en attente.', true]], array_map(fn (array $row): array => [$row['label'], $row['info']], $this->api($invitee, 'GET', '/auth/me/menu/invitations.received')->json('data')));
    }

    public function test_an_admin_lists_masked_pending_invitations_and_cancels_one(): void
    {
        $admin = $this->member();
        $other = $this->member();
        $invitee = $this->member(['email' => 'awa@example.test', 'first_name' => 'Awa']);
        $partner = $this->partner($admin, $other);
        $this->invite($admin, $partner, 'awa@example.test');
        $invitation = PartnerInvitation::query()->sole();

        // Le menu ⋮ de la liste des membres, pour un administrateur seulement.
        $members = $this->api($admin, 'GET', '/lists/partner.members?filter[partner]='.$partner->getKey())->assertOk()->json('data');
        $this->assertSame(['Inviter un membre', 'Invitations en attente'], array_column($members['header_actions'], 'label'));
        $this->assertArrayNotHasKey('header_actions', $this->api($other, 'GET', '/lists/partner.members?filter[partner]='.$partner->getKey())->json('data'));

        // Le contact masqué, jamais le nom ; un autre compte : aucune invitation.
        $items = $this->api($admin, 'GET', '/lists/partner.invitations?filter[partner]='.$partner->getKey())->assertOk()->json('data.items');
        $this->assertCount(1, $items);
        $this->assertSame($invitation->maskedContact(), $items[0]['title']);
        $this->assertStringNotContainsString('Awa', json_encode($items));
        $this->assertSame([], $this->api($other, 'GET', '/lists/partner.invitations?filter[partner]='.$partner->getKey())->json('data.items'));
        $this->api($other, 'GET', '/forms/partner.invitation?record='.$partner->getKey().'.'.$invitation->getKey())->assertNotFound();
        $this->api($admin, 'GET', '/forms/partner.invitation?record='.$partner->getKey().'.'.$invitation->getKey())->assertOk();

        $this->api($other, 'DELETE', '/partners/'.$partner->getKey().'/invitations/'.$invitation->getKey())->assertForbidden();
        $this->api($admin, 'DELETE', '/partners/'.$partner->getKey().'/invitations/'.$invitation->getKey())->assertNoContent();
        $this->assertSame(PartnerInvitationStatusEnum::CANCELLED, $invitation->fresh()->status);
        $this->api($invitee, 'POST', '/partner-invitations/'.$invitation->getKey().'/answer', ['answer' => 'accept'])->assertUnprocessable();
        $this->assertSame([], $this->api($admin, 'GET', '/lists/partner.invitations?filter[partner]='.$partner->getKey())->json('data.items'));
    }
}
