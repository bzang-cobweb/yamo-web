<?php

namespace Modules\Partner\Tests\Feature;

use App\Models\Setting;
use Bza\Form\Support\DisplayTime;
use Filament\Facades\Filament;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Filament\Resources\PartnerResource\Pages\EditPartner;
use Modules\Partner\Models\Partner;
use Modules\Partner\Notifications\PartnerPending;
use Modules\Partner\Notifications\PartnerPublished;
use Modules\Partner\Services\PartnerService;
use Modules\Partner\Support\PartnerChangeLines;

/**
 * Le fil des notifications d'un partenaire, lu par tous ses comptes ; une notification par action : au compte du
 * back-office de la configuration pour une demande depuis l'app, à l'auteur de la demande pour une action au
 * back-office, jamais à celui qui agit (décision 2026-11-24-notifications-fil-de-groupe).
 */
class PartnerThreadTest extends AuthFilamentTestCase
{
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
     * Un appel de l'app, hors du back-office.
     *
     * @param  array<string, mixed>  $data
     */
    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        Filament::setServingStatus(false);
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->json($method, '/api/v1'.$uri, $data);
    }

    public function test_an_edit_records_only_what_changed_and_an_edit_without_change_notifies_nobody(): void
    {
        // Décision 2026-11-26-partenaire-modifications.
        $team = User::factory()->create(['locale' => 'fr']);
        Setting::current()->update(['partner_notify_user_id' => $team->getKey()]);
        $author = $this->member();
        $fields = ['name' => 'Déménageurs du Wouri', 'slogan' => 'Vos meubles en sécurité.', 'description' => 'Texte.'];
        $this->api($author, 'POST', '/partners', $fields)->assertNoContent();
        $partner = Partner::query()->where('name->fr', 'Déménageurs du Wouri')->sole();

        $this->travel(1)->minutes();
        // Le slogan retiré, le lien ajouté : deux changements ; le nom et la description, pareils, n'y sont pas.
        $this->api($author, 'PATCH', "/partners/{$partner->getKey()}", [...$fields, 'slogan' => '', 'website' => 'https://wouri.test'])->assertNoContent();
        // Gardée sur le partenaire, avec qui l'a faite (décision 2026-11-26-partenaire-dernieres-modifications).
        $partner->refresh();
        $this->assertSame([
            ['field' => 'slogan', 'old' => 'Vos meubles en sécurité.', 'new' => ''],
            ['field' => 'website', 'old' => '', 'new' => 'https://wouri.test'],
        ], $partner->last_changes['changes']);
        $this->assertSame($author->getKey(), $partner->last_changes['by']);
        $edit = $team->notifications()->latest()->first();
        $this->assertArrayNotHasKey('changes', $edit->data);
        // « Historique » (sur la page du partenaire, décision 2026-12-05-fil-partenaire-sans-menu) les montre en lignes :
        // d'abord quand et par qui (décision 2026-11-26-modifications-date-auteur), puis les champs changés.
        $this->assertSame([
            ['key' => 'changed_at', 'label' => 'Dernière modification', 'value' => DisplayTime::date($partner->last_changes['at'], 'll LT', 'fr')],
            // Son nom seul, sans lien (décision 2026-12-05-historique-modifie-par-sans-lien).
            ['key' => 'changed_by', 'label' => 'Modifié par', 'value' => $author->full_name],
            ['key' => 'slogan_before', 'label' => 'Slogan (avant)', 'value' => 'Vos meubles en sécurité.'],
            ['key' => 'slogan_after', 'label' => 'Slogan (après)', 'value' => '(vide)'],
            ['key' => 'website_before', 'label' => 'Lien (avant)', 'value' => '(vide)'],
            ['key' => 'website_after', 'label' => 'Lien (après)', 'value' => 'https://wouri.test'],
        ], $this->changeLines($partner));

        // Un auteur qui n'existe plus : pas de ligne « Modifié par ».
        $kept = $partner->last_changes;
        $partner->forceFill(['last_changes' => [...$kept, 'by' => 999999]])->save();
        $this->assertSame(['changed_at', 'slogan_before', 'slogan_after', 'website_before', 'website_after'], array_column($this->changeLines($partner), 'key'));
        $partner->forceFill(['last_changes' => $kept])->save();

        // La description, changée avec un autre champ, vient toujours en dernier (décision 2026-11-26-description-en-dernier).
        $this->travel(1)->minutes();
        $this->api($author, 'PATCH', "/partners/{$partner->getKey()}", [...$fields, 'description' => 'Nouveau texte.', 'slogan' => '', 'website' => 'https://wouri.test', 'cta_label' => 'Écrire'])->assertNoContent();
        $this->assertSame(['cta_label', 'description'], array_column($partner->refresh()->last_changes['changes'], 'field'));
        $fields = [...$fields, 'description' => 'Nouveau texte.', 'cta_label' => 'Écrire'];

        // Rien de changé : aucune notification de plus.
        $this->api($author, 'PATCH', "/partners/{$partner->getKey()}", [...$fields, 'slogan' => '', 'website' => 'https://wouri.test'])->assertNoContent();
        $this->assertSame(3, $team->notifications()->count());
    }

    public function test_a_partner_thread_is_read_by_all_its_accounts(): void
    {
        $team = User::factory()->create(['locale' => 'fr']);
        Setting::current()->update(['partner_notify_user_id' => $team->getKey()]);
        $author = $this->member();
        $this->api($author, 'POST', '/partners', ['name' => 'Déménageurs du Wouri', 'slogan' => 'Vos meubles en sécurité.', 'description' => 'Texte.'])->assertNoContent();
        $partner = Partner::query()->where('name->fr', 'Déménageurs du Wouri')->sole();
        $helper = $this->member();
        // Administrateur : seul un administrateur modifie (décision 2026-11-27-partenaire-modifier-admin).
        $partner->users()->attach($helper->getKey(), ['is_admin' => true]);
        $stranger = $this->member();

        // Ajouté par l'auteur, modifié par l'autre compte, accepté, modifié de nouveau. Une minute entre les étapes.
        $this->travel(1)->minutes();
        $this->api($helper, 'PATCH', "/partners/{$partner->getKey()}", ['name' => 'Déménageurs du Wouri', 'slogan' => 'Vos meubles en sécurité.', 'description' => 'Autre texte.'])->assertNoContent();
        // L'équipe valide au back-office (l'action « Valider » appelle `accept()`, testée dans PartnerResourceTest).
        $this->travel(1)->minutes();
        Filament::setServingStatus();
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS);
        app(PartnerService::class)->accept($partner->fresh());
        $this->travel(1)->minutes();
        $this->api($author, 'PATCH', "/partners/{$partner->getKey()}", ['name' => 'Déménageurs du Wouri', 'slogan' => 'Vos meubles en sécurité.', 'description' => 'Encore.'])->assertNoContent();

        // Une notification par action : trois au compte du back-office, la réponse à l'auteur de la dernière demande.
        $this->assertSame(3, $team->notifications()->count());
        $this->assertSame(['Partenaire'], $helper->notifications()->pluck('data')->pluck('title')->all());
        $this->assertSame(0, $author->notifications()->count());
        $this->assertSame($partner->groupThread(), $team->notifications()->value('thread'));

        // Sa conversation de validation aussi : l'étape de l'équipe, sans auteur, y est « Administrateur » (chantier
        // 2026-12-08-conversations).
        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        $history = $this->api($author, 'GET', '/conversations/'.$conversation->uuid)->assertOk()->json('data.history');
        $accepted = collect($history)->firstWhere('label', 'Partenaire accepté');
        $this->assertSame(['Administrateur', ''], [$accepted['actor']['name'] ?? null, $accepted['actor']['link'] ?? null]);

        // Chaque compte du partenaire lit tout son fil, une carte, quel que soit le destinataire (décision
        // 2026-11-24-notifications-fil-de-groupe), rédigé pour lui.
        $labels = ['Partenaire ajouté', 'Partenaire modifié', 'Partenaire accepté', 'Partenaire modifié'];
        foreach ([$author, $helper] as $reader) {
            $cards = $this->api($reader, 'GET', '/notifications')->assertOk()->json('data.items');
            $this->assertCount(1, $cards);
            $page = $this->api($reader, 'GET', '/notifications/'.$cards[0]['id'])->assertOk()->json('data');
            $this->assertSame($labels, array_column($page['history'], 'label'));
            // L'étape de l'équipe : « Administrateur » en tête de sa bulle, sans page (décision 2026-12-05-fil-equipe-administrateur).
            $accepted = collect($page['history'])->firstWhere('label', 'Partenaire accepté');
            $this->assertSame(['Administrateur', ''], [$accepted['actor']['name'], $accepted['actor']['link']]);
            // Le fil d'un groupe, sur la carte et sur la page (décision 2026-11-27-notification-group).
            $this->assertTrue($cards[0]['group']);
            $this->assertTrue($page['group']);
            // Le menu ⋮ : « Info » seul, la fiche du partenaire (décisions 2026-11-27-info-partenaire-en-panneau et
            // 2026-12-05-fil-partenaire-menu-info) ; « Membres » et « Historique » sont sur la page du partenaire, la dernière
            // modification reste gardée sur lui.
            $this->assertSame([['key' => 'partner', 'label' => 'Info', 'link' => null, 'record' => (string) $partner->getKey(), 'empty' => null]], $page['menu']);
            $this->assertNull($page['lines']);
            $this->assertSame(['changed_at', 'changed_by', 'description_before', 'description_after'], array_column($this->changeLines($partner), 'key'));
            // Même pour un administrateur, pas de « Modifier » : il est sur la carte de « Mes partenaires » (décision
            // 2026-12-03-messages-sans-modifier).
            $this->assertNull($page['lines_title']);
            // Sa page de gestion : en tête, validé, son affichage ; ni vues ni clics (décisions
            // 2026-12-03-partenaire-page-de-gestion, 2026-12-03-encadre-sans-vues-clics et 2026-12-05-deux-pastilles).
            // Son statut sous le titre de la barre du haut, plus d'encadré (décision 2026-12-03-statut-sous-le-titre).
            // Le statut de sa validation, pas son affichage (décision 2026-12-05-fil-partenaire-statut-validation).
            $this->assertNull($partner->fresh()->expires_at);
            // En tête, comme une demande ou un abonnement (décision 2026-12-05-statut-notification-partout).
            $this->assertSame(['top', ['label' => 'Validé', 'tone' => 'success'], true, true], [$page['boxes'][0]['position'], $page['boxes'][0]['tag'], $page['boxes'][0]['attached'], $page['boxes'][0]['filled']]);
            $this->assertCount(1, $page['boxes']);
            // Sous le titre, le type puis « Validation », comme « Abonnement · 12 mois » (décision 2026-12-05-fil-partenaire-sous-titre).
            $this->assertSame('Partenaire · Validation', $page['type_label']);
            $this->assertSame($author->full_name, $this->changeLines($partner)[1]['value']);
            $this->assertSame([
                ['key' => 'description_before', 'label' => 'Description (avant)', 'value' => 'Autre texte.'],
                ['key' => 'description_after', 'label' => 'Description (après)', 'value' => 'Encore.'],
            ], array_slice($this->changeLines($partner), 2));
            $this->assertSame([null, null, null, null], array_column($page['history'], 'message'));
            // L'en-tête du partenaire : son nom vers sa page, sans slogan (décision 2026-11-26-entete-partenaire-sans-slogan).
            $this->assertSame([
                'title' => (string) $partner->getTranslation('name', 'fr'),
                'subtitle' => null,
                'link' => '/partners/'.$partner->getKey(),
            ], $page['heading']);
        }
        // L'en-tête de l'auteur : l'étape de sa carte, sa dernière modification, dans ses mots (décision
        // 2026-11-24-entete-etape-ouverte).
        $cards = $this->api($author, 'GET', '/notifications')->json('data.items');
        $this->assertSame('Votre partenaire « Déménageurs du Wouri » a été modifié.', $this->api($author, 'GET', '/notifications/'.$cards[0]['id'])->json('data.body'));
        // Rien de reçu : rien de non lu ; l'autre compte a reçu la réponse.
        $this->assertTrue($cards[0]['read']);
        $this->assertSame(1, $this->api($helper, 'GET', '/notifications/unread-count')->json('data.unread'));
        // Le filtre « Non lues » dit la même chose (décision 2026-11-24-filtre-non-lues-lecteur) : le fil n'est non lu
        // que pour celui qui en a reçu une notification qu'il n'a pas lue.
        $this->assertSame([], $this->api($author, 'GET', '/notifications?filter[unread]=yes')->json('data.items'));
        $this->assertCount(1, $this->api($author, 'GET', '/notifications?filter[unread]=no')->json('data.items'));
        $this->assertCount(1, $this->api($helper, 'GET', '/notifications?filter[unread]=yes')->json('data.items'));

        // Le compte du back-office ne lit que ce qu'il a reçu ; un étranger, rien.
        $cards = $this->api($team, 'GET', '/notifications')->json('data.items');
        // Pas un de ses comptes : pas de statut en tête, pas de « Modifier ».
        $teamPage = $this->api($team, 'GET', '/notifications/'.$cards[0]['id'])->json('data');
        $this->assertArrayNotHasKey('tag', $teamPage['heading']);
        $this->assertNotContains('edit', array_column($teamPage['menu'], 'key'));
        $this->assertSame(['Partenaire ajouté', 'Partenaire modifié', 'Partenaire modifié'], array_column($this->api($team, 'GET', '/notifications/'.$cards[0]['id'])->json('data.history'), 'label'));
        $this->assertSame([], $this->api($stranger, 'GET', '/notifications')->json('data.items'));
        $this->api($stranger, 'GET', '/notifications/'.$cards[0]['id'])->assertNotFound();
    }

    public function test_the_management_box_shows_the_validation_status(): void
    {
        // Décision 2026-12-05-fil-partenaire-statut-validation : sous le titre, le statut de sa validation seul, quel que
        // soit son affichage (il est dans « Abonnement »).
        Setting::current()->update(['partner_notify_user_id' => User::factory()->create(['locale' => 'fr'])->getKey()]);
        $author = $this->member();
        $this->api($author, 'POST', '/partners', ['name' => 'Meubles Akwa', 'description' => 'Texte.'])->assertNoContent();
        $partner = Partner::query()->where('name->fr', 'Meubles Akwa')->sole();
        $id = $this->api($author, 'GET', '/notifications')->json('data.items.0.id');
        $tag = fn (): string => $this->api($author, 'GET', '/notifications/'.$id)->json('data.boxes.0.tag.label');

        $partner->update(['starts_at' => today(), 'expires_at' => today()->addDays(30)]);
        $this->assertSame('En validation', $tag());
        $partner->update(['status' => PartnerStatusEnum::PUBLISHED]);
        $this->assertSame('Validé', $tag());
        $partner->update(['expires_at' => null]);
        $this->assertSame('Validé', $tag());
        $partner->update(['status' => PartnerStatusEnum::REJECTED]);
        $this->assertSame('Refusé', $tag());
    }

    public function test_the_group_threads_of_a_reader_are_read_once_per_request(): void
    {
        // Une page de notifications lit les partenaires du lecteur une fois, malgré la sous-requête de `latestOnly()`.
        $member = $this->member();
        foreach ([1, 2] as $index) {
            Partner::factory()->for($this->cameroon)->create()->users()->attach($member->getKey(), ['is_admin' => true]);
        }
        $queries = 0;
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            if (str_contains($query->sql, 'partner_users')) {
                $queries++;
            }
        });

        $this->api($member, 'GET', '/notifications')->assertOk();
        // Une fois par groupe : ses partenaires, et les fils d'abonnement de ceux qu'il administre (décision
        // 2026-12-04-fil-abonnement-partenaire-a-part).
        $this->assertSame(2, $queries);
    }

    public function test_back_office_edits_notify_the_author_but_not_the_back_office_user(): void
    {
        $team = $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS);
        $admin = $this->member();
        $helper = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create(['name' => ['fr' => 'Meubles Akwa'], 'status' => PartnerStatusEnum::PUBLISHED]);
        $partner->users()->attach([$admin->getKey() => ['is_admin' => true], $helper->getKey() => ['is_admin' => false], $team->getKey() => ['is_admin' => true]]);
        // La dernière demande depuis l'app : celle de l'autre compte.
        DatabaseNotification::query()->create([
            'id' => (string) Str::uuid(), 'type' => PartnerPending::class, 'notifiable_type' => $team->getMorphClass(), 'notifiable_id' => $team->getKey(),
            'user_id' => $helper->getKey(), 'thread' => $partner->groupThread(), 'data' => ['title' => 'Partenaire modifié', 'body' => 'Texte'],
        ]);
        // L'auteur se lit dans la conversation de validation (chantier 2026-12-08-conversations).
        app(MessageService::class)->record(app(ConversationService::class)->for($partner, Conversation::TOPIC_VALIDATION), $helper, 'submitted_updated');
        Notification::fake();

        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->fillForm(['name' => ['fr' => 'Meubles Akwa Plus']])
            ->call('save')
            ->assertHasNoFormErrors();

        Notification::assertSentTo($helper, PartnerPublished::class, function (PartnerPublished $notification) use ($helper, $partner): bool {
            $data = $notification->toArray($helper);

            return $data['title'] === 'Partenaire'
                && $data['body'] === "Votre partenaire « Meubles Akwa Plus » a été modifié par l'équipe."
                && $notification->notificationThread($helper) === $partner->groupThread()
                && $notification->notificationUserId($helper) === null;
        });
        // Ses administrateurs : e-mail et SMS seulement ; l'utilisateur du back-office, administrateur lui aussi, rien.
        Notification::assertSentTo($admin, PartnerPublished::class, fn ($notification, array $channels): bool => ! in_array('database', $channels, true));
        Notification::assertNotSentTo($team, PartnerPublished::class);

        // Un changement de statut à l'enregistrement : la seule notification de statut, pas « modifié » en plus.
        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->fillForm(['status' => PartnerStatusEnum::REJECTED->value])
            ->call('save')
            ->assertHasNoFormErrors();
        Notification::assertSentToTimes($helper, PartnerPublished::class, 1);
        Notification::assertSentTo($helper, PartnerStatusEnum::REJECTED->notification(), fn ($notification): bool => $notification->toArray($helper)['title'] === 'Partenaire');
        Notification::assertSentTo($admin, PartnerStatusEnum::REJECTED->notification(), fn ($notification, array $channels): bool => ! in_array('database', $channels, true));
        Notification::assertNotSentTo($team, PartnerStatusEnum::REJECTED->notification());
    }

    /**
     * L'« Historique » du partenaire, en français : sa dernière modification (décision 2026-12-05-fil-partenaire-sans-menu).
     *
     * @return list<array<string, string>>
     */
    private function changeLines(Partner $partner): array
    {
        app()->setLocale('fr');

        return PartnerChangeLines::for($partner->fresh());
    }
}
