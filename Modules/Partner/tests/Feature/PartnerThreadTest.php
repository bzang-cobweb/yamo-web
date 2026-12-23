<?php

namespace Modules\Partner\Tests\Feature;

use App\Models\Setting;
use Bza\Form\Support\DisplayTime;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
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

        // Rien de changé : aucune étape de plus dans sa conversation de validation, rien de plus à lire pour le compte du
        // back-office (décision 2026-12-09-contrat-sans-notifications).
        $this->api($author, 'PATCH', "/partners/{$partner->getKey()}", [...$fields, 'slogan' => '', 'website' => 'https://wouri.test'])->assertNoContent();
        $this->assertSame(['submitted_created', 'submitted_updated', 'submitted_updated'], $this->events($partner));
        $this->assertSame(3, $this->unread($partner, $team));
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

        // Une étape par action dans sa conversation de validation (décision 2026-12-09-contrat-sans-notifications) : chez le
        // compte du back-office, la dernière demande seule (la validation a lu les précédentes, décision
        // 2026-12-05-validation-demande-lue) ; chez l'autre
        // compte, la réponse et la modification de l'auteur ; l'auteur a lu en écrivant.
        $this->assertSame(['submitted_created', 'submitted_updated', 'published', 'submitted_updated'], $this->events($partner));
        $this->assertSame([1, 2, 0], [$this->unread($partner, $team), $this->unread($partner, $helper), $this->unread($partner, $author)]);
        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);

        // Chaque compte du partenaire lit toute sa conversation, quel que soit le destinataire (décision
        // 2026-11-24-notifications-fil-de-groupe).
        $labels = ['Partenaire ajouté', 'Partenaire modifié', 'Partenaire accepté', 'Partenaire modifié'];
        foreach ([$author, $helper] as $reader) {
            $page = $this->api($reader, 'GET', '/conversations/'.$conversation->uuid)->assertOk()->json('data');
            $this->assertSame($labels, array_column($page['history'], 'label'));
            // L'étape de l'équipe : « Administrateur » en tête de sa bulle, sans page (décision 2026-12-05-fil-equipe-administrateur).
            $accepted = collect($page['history'])->firstWhere('label', 'Partenaire accepté');
            $this->assertSame(['Stay', ''], [$accepted['actor']['name'], $accepted['actor']['link']]);
            // Un membre touché dans le fil : son panneau de membre, sans actions (décision 2026-12-14-fil-partenaire-panneau-membre).
            $this->assertSame('/forms/partner.member.card?record='.$partner->getKey().'.'.$author->getKey(), $page['history'][0]['actor']['link']);
            // Une conversation de groupe (décision 2026-11-27-notification-group).
            $this->assertTrue($page['group']);
            // Le menu ⋮ : « Voir le partenaire » seul, sa page (décision 2026-12-18-fil-voir-le-partenaire) ; « Membres » et
            // « Historique » sont sur la page du partenaire, la dernière modification reste gardée sur lui.
            $this->assertSame([['key' => 'partner_page', 'label' => 'Voir le partenaire', 'link' => '/pages/partner.'.$partner->getKey(), 'record' => null, 'empty' => null, 'opens_in' => 'page']], $page['menu']);
            $this->assertNull($page['lines']);
            $this->assertSame(['changed_at', 'changed_by', 'description_before', 'description_after'], array_column($this->changeLines($partner), 'key'));
            // Même pour un administrateur, pas de « Modifier » : il est sur la carte de « Mes partenaires » (décision
            // 2026-12-03-messages-sans-modifier).
            $this->assertNull($page['lines_title']);
            // Sa page de gestion : en tête, le statut de sa validation (décisions 2026-12-03-partenaire-page-de-gestion,
            // 2026-12-05-fil-partenaire-statut-validation et 2026-12-05-statut-notification-partout) ; sans fond (décision
            // 2026-12-09-statut-sans-fond).
            $this->assertNull($partner->fresh()->expires_at);
            $this->assertSame(['top', ['label' => 'Validé', 'tone' => 'success'], true, false], [$page['boxes'][0]['position'], $page['boxes'][0]['tag'], $page['boxes'][0]['attached'], $page['boxes'][0]['filled']]);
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
                'opens_in' => 'page',
            ], $page['heading']);
        }
        // Ouverte : lue (l'autre compte avait la réponse à lire).
        $this->assertSame(0, $this->unread($partner, $helper));

        // Le compte du back-office la lit aussi, sans être l'un de ses comptes : pas de statut en tête, pas de « Modifier » ;
        // un étranger, rien.
        $teamPage = $this->api($team, 'GET', '/conversations/'.$conversation->uuid)->assertOk()->json('data');
        $this->assertSame([], $teamPage['boxes']);
        $this->assertNotContains('edit', array_column($teamPage['menu'], 'key'));
        $this->assertSame($labels, array_column($teamPage['history'], 'label'));
        // Lui n'est pas un membre : pas de panneau de membre.
        $this->assertStringStartsNotWith('/profile/', (string) $teamPage['history'][0]['actor']['link']);
        $this->api($stranger, 'GET', '/conversations/'.$conversation->uuid)->assertNotFound();
    }

    public function test_the_management_box_shows_the_validation_status(): void
    {
        // Décision 2026-12-05-fil-partenaire-statut-validation : sous le titre, le statut de sa validation seul, quel que
        // soit son affichage (il est dans « Abonnement »).
        Setting::current()->update(['partner_notify_user_id' => User::factory()->create(['locale' => 'fr'])->getKey()]);
        $author = $this->member();
        $this->api($author, 'POST', '/partners', ['name' => 'Meubles Akwa', 'description' => 'Texte.'])->assertNoContent();
        $partner = Partner::query()->where('name->fr', 'Meubles Akwa')->sole();
        $uuid = $partner->conversation(Conversation::TOPIC_VALIDATION)->uuid;
        $tag = fn (): string => $this->api($author, 'GET', '/conversations/'.$uuid)->json('data.boxes.0.tag.label');

        $partner->update(['starts_at' => today(), 'expires_at' => today()->addDays(30)]);
        $this->assertSame('En validation', $tag());
        $partner->update(['status' => PartnerStatusEnum::PUBLISHED]);
        $this->assertSame('Validé', $tag());
        $partner->update(['expires_at' => null]);
        $this->assertSame('Validé', $tag());
        $partner->update(['status' => PartnerStatusEnum::REJECTED]);
        $this->assertSame('Refusé', $tag());
    }

    public function test_back_office_edits_notify_the_author_but_not_the_back_office_user(): void
    {
        $team = $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS);
        $admin = $this->member();
        $helper = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create(['name' => ['fr' => 'Meubles Akwa'], 'status' => PartnerStatusEnum::PUBLISHED]);
        $partner->users()->attach([$admin->getKey() => ['is_admin' => true], $helper->getKey() => ['is_admin' => false], $team->getKey() => ['is_admin' => true]]);
        // La dernière demande depuis l'app : celle de l'autre compte. L'auteur se lit dans la conversation de validation (chantier 2026-12-08-conversations).
        app(MessageService::class)->record(app(ConversationService::class)->for($partner, Conversation::TOPIC_VALIDATION), $helper, 'submitted_updated');
        Notification::fake();

        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->fillForm(['name' => ['fr' => 'Meubles Akwa Plus']])
            ->call('save')
            ->assertHasNoFormErrors();

        Notification::assertSentTo($helper, PartnerPublished::class, fn (PartnerPublished $notification): bool => $notification->toSms($helper) === "Votre partenaire « Meubles Akwa Plus » a été modifié par l'équipe.");
        // Dans sa conversation de validation, l'étape de l'équipe (décision 2026-12-09-contrat-sans-notifications).
        $this->assertSame(['submitted_updated', 'team_updated'], $this->events($partner));
        // Ses administrateurs : e-mail et SMS seulement ; l'utilisateur du back-office, administrateur lui aussi, rien.
        Notification::assertSentTo($admin, PartnerPublished::class, fn ($notification, array $channels): bool => ! in_array('database', $channels, true));
        Notification::assertNotSentTo($team, PartnerPublished::class);

        // Un changement de statut à l'enregistrement : la seule notification de statut, pas « modifié » en plus.
        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->fillForm(['status' => PartnerStatusEnum::REJECTED->value])
            ->call('save')
            ->assertHasNoFormErrors();
        Notification::assertSentToTimes($helper, PartnerPublished::class, 1);
        Notification::assertSentTo($helper, PartnerStatusEnum::REJECTED->notification());
        $this->assertSame(['submitted_updated', 'team_updated', 'rejected'], $this->events($partner));
        Notification::assertSentTo($admin, PartnerStatusEnum::REJECTED->notification(), fn ($notification, array $channels): bool => ! in_array('database', $channels, true));
        Notification::assertNotSentTo($team, PartnerStatusEnum::REJECTED->notification());
    }

    /** @return list<string> les étapes de sa conversation de validation */
    private function events(Partner $partner): array
    {
        return $partner->conversation(Conversation::TOPIC_VALIDATION)->messages()->pluck('event')->map(fn ($event): string => (string) $event)->all();
    }

    private function unread(Partner $partner, User $user): int
    {
        return (int) $partner->conversation(Conversation::TOPIC_VALIDATION)->participants()->newPivotQuery()->where('user_id', $user->getKey())->value('unread_count');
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

    public function test_the_team_reads_and_answers_the_validation_thread_from_the_back_office(): void
    {
        // « pareil pour tous les autres comme validation partenaire » : « Messages » sur la fiche d'un partenaire.
        $author = $this->member();
        $this->api($author, 'POST', '/partners', ['name' => 'Imprimerie du Wouri', 'slogan' => 'Vite.', 'description' => 'Texte.'])->assertNoContent();
        $partner = Partner::query()->where('name->fr', 'Imprimerie du Wouri')->sole();

        Filament::setServingStatus();
        $this->app['auth']->forgetGuards();
        Auth::shouldUse('web');
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS);
        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->assertActionVisible('messages')
            ->callAction('messages', data: ['reply' => ''])
            ->assertHasFormErrors(['reply' => 'required']);
        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])
            ->callAction('messages', data: ['reply' => 'Il manque votre logo.'])
            ->assertHasNoFormErrors();

        // Dans le fil de l'app : le message, signé « Stay ».
        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        $history = $this->api($author, 'GET', '/conversations/'.$conversation->uuid)->assertOk()->json('data.history');
        $last = end($history);
        $this->assertSame(['Il manque votre logo.', 'Stay'], [$last['message'], $last['actor']['name']]);

        // Sans le droit de modifier le partenaire, ni sa fiche ni « Messages ».
        Filament::setServingStatus();
        $this->app['auth']->forgetGuards();
        Auth::shouldUse('web');
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS);
        Livewire::test(EditPartner::class, ['record' => $partner->getKey()])->assertForbidden();
    }
}
