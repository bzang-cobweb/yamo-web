<?php

namespace Modules\Partner\Tests\Feature\Api;

use Bza\Form\Models\FormUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerService;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscribableTypes;
use Tests\TestCase;

/**
 * La page d'un partenaire, pour ses comptes rattachés (décision 2026-12-05-page-partenaire) : servie comme un sous-menu
 * du profil, son en-tête (logo, nom, slogan) puis « Informations », « Validation », « Abonnement » ; « Informations »
 * ouvre une étape du formulaire par lien.
 */
class PartnerSpaceApiTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cameroon = Country::factory()->create(['code' => 'CM']);
        Storage::fake(FormUpload::DISK);
        Storage::fake('public');
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    /** Une formule d'abonnement de partenaire, dans le pays, pour que « Prolonger » soit proposé. */
    private function plan(): void
    {
        Subscription::factory()->create(['type' => 'partner', 'country_id' => $this->cameroon->getKey(), 'months' => 3, 'price' => 27000, 'active' => true]);
    }

    private function partner(): Partner
    {
        return Partner::factory()->for($this->cameroon)->create([
            'status' => PartnerStatusEnum::PUBLISHED,
            'name' => ['fr' => 'Chez Awa'],
            'slogan' => ['fr' => 'Le goût du Wouri'],
            'description' => ['fr' => 'Cuisine.'],
            'website' => ['fr' => 'https://awa.test'],
            'contact_email' => 'awa@example.test',
            'contact_phone' => null,
        ]);
    }

    public function test_the_page_shows_the_header_and_its_links_to_attached_accounts_only(): void
    {
        $admin = $this->member();
        $helper = $this->member();
        $stranger = $this->member();
        $partner = $this->partner();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partner->users()->attach($helper->getKey(), ['is_admin' => false]);
        $menu = '/api/v1/auth/me/menu/partner.'.$partner->getKey();

        // L'en-tête, comme le profil : le logo, le nom, le slogan.
        $page = $this->asUser($admin)->getJson($menu)->assertOk()->json();
        // Dans la barre, « Partenaire » ; son nom dans l'en-tête (décision 2026-12-14-page-partenaire-titre).
        $this->assertSame('Partenaire', $page['title']);
        $this->assertSame('Chez Awa', $page['header']['title']);
        // Le logo dans un carré (décision 2026-12-14-page-partenaire-logo-carre).
        $this->assertSame('square', $page['header']['image_shape']);
        // Le slogan seul, sur une seule ligne (décisions 2026-12-05-page-partenaire-ligne et
        // 2026-12-05-page-partenaire-slogan-seul) ; sans slogan, rien, pas la description.
        $this->assertSame(['Le goût du Wouri', 1], [$page['header']['subtitle'], $page['header']['subtitle_lines']]);
        $partner->update(['slogan' => ['fr' => '']]);
        $this->assertNull($this->asUser($admin)->getJson($menu)->assertOk()->json('header.subtitle'));
        $partner->update(['slogan' => ['fr' => 'Le goût du Wouri']]);
        // Dans l'en-tête, comme sa carte : validé, son affichage seul, plus de « Validé » ; en validation, sa validation
        // seule (décision 2026-12-17-page-partenaire-pastilles-comme-la-carte).
        $this->assertSame([$partner->displayTag()], $page['header']['tags']);
        $pending = PartnerStatusEnum::PENDING;
        $partner->update(['status' => $pending]);
        $this->assertSame([$partner->statusTag()], $this->asUser($admin)->getJson($menu)->json('header.tags'));
        $partner->update(['status' => PartnerStatusEnum::PUBLISHED]);
        // Sans logo : ni cadre ni icône (décision 2026-12-20-page-partenaire-sans-cadre-logo) ; plus de lien dessous, le
        // logo se change dans « Informations » (décision 2026-12-05-sans-lien-sous-logo).
        $this->assertSame([null, false], [$page['header']['image'], $page['header']['image_placeholder']]);
        $this->assertArrayNotHasKey('link', $page['header']);
        // Un administrateur a « Informations » ; pas encore de fil : pas de « Validation ».
        $information = collect($page['data'])->firstWhere('key', 'information');
        $this->assertSame(['Informations', 'Présentation, contact et logo', 'partner.'.$partner->getKey().'.info'], [$information['label'], $information['description'], $information['menu']]);
        $this->assertNull(collect($page['data'])->firstWhere('key', 'validation'));
        // « Abonnement », validé, même sans fil encore : son affichage en deuxième ligne ; pour qui le gère, pas encore
        // prolongeable (affiché trois mois), la page « Abonnement » (décision 2026-12-05-page-partenaire-abonnement-toujours).
        $subscription = collect($page['data'])->firstWhere('key', 'subscription');
        // Toujours sa page « Abonnement » (décision 2026-12-17-abonnement-partenaire-toujours-en-page).
        $this->assertSame([$partner->displayTag()['label'], 'partner.'.$partner->getKey().'.subscription'], [$subscription['description'], $subscription['menu']]);
        $this->assertArrayNotHasKey('opens_in', $subscription);
        // Sans abonnement encore : son affichage en pastille, « Aucun abonnement pour l'instant » ; pas encore prolongeable.
        $none = $this->asUser($admin)->getJson($menu.'.subscription')->assertOk()->json();
        $this->assertSame(['Abonnement', $partner->getTranslation('name', 'fr'), [$partner->displayTag()], 'none', "Aucun abonnement pour l'instant", null], [$none['title'], $none['subtitle'], $none['header']['tags'], $none['data'][0]['key'], $none['data'][0]['label'], $none['footer']]);
        // Sans abonnement ni dates, prolongeable : les formules, pour en prendre un (décision 2026-12-05-abonnement-ouvre-les-formules) ;
        // « Choisir un abonnement », même avant son fil (décision 2026-12-16-partenaire-choisir-un-abonnement).
        $this->plan();
        $partner->update(['starts_at' => null, 'expires_at' => null]);
        $fresh = collect($this->asUser($admin)->getJson($menu)->assertOk()->json('data'))->firstWhere('key', 'subscription');
        // Un abonnement à choisir : la page « Abonnement » d'abord (décision 2026-12-17-abonnement-partenaire-toujours-en-page).
        $this->assertSame(['Pas affiché', 'partner.'.$partner->getKey().'.subscription'], [$fresh['description'], $fresh['menu']]);
        $this->assertArrayNotHasKey('opens_in', $fresh);
        // Sur sa page, en bas, « Choisir un abonnement » : les formules.
        // Dans un panneau (décision 2026-12-17-formules-partenaire-en-panneau).
        $this->assertSame(['Choisir un abonnement', 'subscription.extend', 'partner.'.$partner->getKey(), 'sheet'], array_values(array_intersect_key($this->asUser($admin)->getJson($menu.'.subscription')->json('footer'), array_flip(['label', 'form', 'record', 'opens_in']))));
        // Le bouton du bas, jamais affiché encore : « Choisir un abonnement » (décision 2026-12-05-choisir-un-abonnement).
        $this->assertSame('Choisir un abonnement', $this->asUser($admin)->getJson($menu)->json('footer.label'));
        // Les formules, sans note : son affichage est en pastille sur sa page (décision 2026-12-16-abonnement-partenaire-sans-note).
        $plans = $this->asUser($admin)->getJson('/api/v1/forms/subscription.extend?record=partner.'.$partner->getKey())->assertOk()->json('data');
        // Sans titre dans le contenu ; son nom sous le titre de la barre (décision 2026-12-17-abonnement-partenaire-sans-titre).
        $this->assertSame(['Abonnement', $partner->getTranslation('name', 'fr'), null], [$plans['navigation_title'], $plans['navigation_subtitle'], $plans['title']]);
        $this->assertNull($plans['notice']);
        // À gauche, et à quoi sert un abonnement, comme le texte de « Packs » (décision 2026-12-16-abonnement-partenaire-texte).
        $this->assertSame('start', $plans['title_align']);
        $this->assertStringStartsWith("Un abonnement permet d'afficher votre partenaire", $plans['description']);
        $partner->update(['starts_at' => today()->subMonth(), 'expires_at' => today()->addMonths(3)]);

        // Le formulaire du logo seul : le champ du logo, sans langue de saisie (le logo n'est pas traduit), titré « Logo ».
        $logo = $this->asUser($admin)->getJson('/api/v1/forms/partner.partner?record='.$partner->getKey().'.logo')->assertOk()->json('data');
        $this->assertSame(['Logo', ['logo'], '/v1/partners/'.$partner->getKey().'/logo'], [$logo['title'], collect($logo['fields'])->pluck('name')->all(), $logo['submit']['endpoint']]);
        // Le libellé du champ n'est pas affiché, le titre le dit déjà (décision 2026-12-14-logo-sans-libelle).
        $this->assertTrue($logo['fields'][0]['label_hidden'] ?? false);
        // Une seule étape : servie sans étapes, sans « Étape 1 sur 1 » (décision 2026-12-05-une-etape-sans-etapes).
        $this->assertSame([], $logo['steps']);

        // Le menu ⋮ de la barre (décision 2026-12-05-page-partenaire-menu) : « Voir la page publique » seul ; plus de bouton
        // en bas. Pas de « Prolonger » en bas : affiché encore trois mois (décision 2026-12-05-page-partenaire-prolonger).
        $this->assertNull($page['footer']);
        $this->assertSame(['public'], array_column($page['menu'], 'key'));
        $this->assertSame(['Voir la page publique', '/partners/'.$partner->getKey()], [$page['menu'][0]['label'], $page['menu'][0]['link']]);
        // « Supprimer », pour un administrateur : le dernier lien du contenu, en rouge, son formulaire en panneau (décision
        // 2026-12-16-supprimer-partenaire-dans-le-contenu).
        $remove = collect($page['data'])->firstWhere('key', 'remove');
        $this->assertSame(['remove', 'Supprimer', 'partner.delete', (string) $partner->getKey(), 'sheet', true], [$remove['key'], $remove['label'], $remove['form'], $remove['record'], $remove['opens_in'], $remove['destructive']]);
        $delete = $this->asUser($admin)->getJson('/api/v1/forms/partner.delete?record='.$partner->getKey())->assertOk()->json('data');
        $this->assertSame(['Supprimer le partenaire', $partner->getTranslation('name', 'fr'), 'Supprimer', 'DELETE', true, 'back', true], [$delete['navigation_title'], $delete['navigation_subtitle'], $delete['submit']['label'], $delete['submit']['method'], $delete['submit']['destructive'], $delete['submit']['success']['action'], $delete['fit_content']]);
        $this->assertNotSame('', $delete['description']);
        // Un compte rattaché sans être administrateur : « Voir la page publique » seul, ni « Supprimer », ni son formulaire.
        $this->assertSame(['public'], array_column($this->asUser($helper)->getJson($menu)->assertOk()->json('menu'), 'key'));
        $this->assertNull(collect($this->asUser($helper)->getJson($menu)->json('data'))->firstWhere('key', 'remove'));
        $this->asUser($helper)->getJson('/api/v1/forms/partner.delete?record='.$partner->getKey())->assertForbidden();

        // Un compte rattaché sans être administrateur : la page, sans « Informations » ; sa page « Informations » : 404.
        $helperLinks = collect($this->asUser($helper)->getJson($menu)->assertOk()->json('data'));
        $this->assertNull($helperLinks->firstWhere('key', 'information'));
        // Il ne gère pas l'abonnement : « Abonnement » se lit sans s'ouvrir.
        $this->assertSame([true, $partner->displayTag()['label']], [$helperLinks->firstWhere('key', 'subscription')['info'], $helperLinks->firstWhere('key', 'subscription')['description']]);
        $this->asUser($helper)->getJson($menu.'.info')->assertNotFound();
        // Un compte qui ne lui est pas rattaché : 404, comme un partenaire qui n'existe pas.
        $this->asUser($stranger)->getJson($menu)->assertNotFound();
        $this->asUser($admin)->getJson('/api/v1/auth/me/menu/partner.999999')->assertNotFound();
        $this->asUser($admin)->getJson($menu.'.other')->assertNotFound();
    }

    public function test_information_lists_each_step_with_its_values_and_opens_it_alone(): void
    {
        $admin = $this->member();
        $partner = $this->partner();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);

        // Une étape par lien, sa valeur actuelle en deuxième ligne ; il ouvre le formulaire sur cette étape.
        // Sous « Informations », le nom du partenaire (décision 2026-12-17-membres-nom-du-partenaire).
        $this->assertSame($partner->getTranslation('name', 'fr'), $this->asUser($admin)->getJson('/api/v1/auth/me/menu/partner.'.$partner->getKey().'.info')->json('subtitle'));
        $links = collect($this->asUser($admin)->getJson('/api/v1/auth/me/menu/partner.'.$partner->getKey().'.info')->assertOk()->json('data'))->keyBy('key');
        // « Présentation » sans le logo, le contact, puis le logo, son lien à lui (décisions 2026-12-05-etape-logo et
        // 2026-12-09-logo-derniere-etape).
        $this->assertSame(['presentation', 'contact', 'logo'], $links->keys()->all());
        // Sans icône, comme la page « Informations » d'une annonce (décision 2026-12-20-informations-partenaire-sans-icone).
        $this->assertSame([null, null, null], $links->pluck('icon')->values()->all());
        // Sans logo : « Non renseigné » (« logo 2ème ligne non renseigné si vide »).
        $this->assertSame(['Logo', 'Non renseigné', $partner->getKey().'.logo'], [$links['logo']['label'], $links['logo']['description'], $links['logo']['record']]);
        $presentation = $this->asUser($admin)->getJson('/api/v1/forms/partner.partner?record='.$partner->getKey().'.presentation')->assertOk()->json('data');
        $this->assertSame(['name', 'slogan', 'description'], collect($presentation['fields'])->pluck('name')->reject(fn (string $name): bool => $name === 'content_locale')->values()->all());
        $this->assertSame(['Présentation', 'Chez Awa · Le goût du Wouri'], [$links['presentation']['label'], $links['presentation']['description']]);
        // La langue de saisie en tête du formulaire, sans étape « Langue » avant lui : servi sans étapes (décision
        // 2026-12-06-partenaire-langue-dans-le-formulaire).
        $this->assertSame([], $presentation['steps']);
        $this->assertSame('content_locale', $presentation['fields'][0]['name']);
        // Contact : l'e-mail ; sans e-mail, le lien (décision 2026-12-05-contact-ligne).
        $this->assertSame('awa@example.test', $links['contact']['description']);
        $partner->update(['contact_email' => null]);
        $this->assertSame('https://awa.test', collect($this->asUser($admin)->getJson('/api/v1/auth/me/menu/partner.'.$partner->getKey().'.info')->json('data'))->firstWhere('key', 'contact')['description']);
        $partner->update(['contact_email' => 'awa@example.test']);
        $this->assertSame(['partner.partner', $partner->getKey().'.contact'], [$links['contact']['form'], $links['contact']['record']]);

        // Le formulaire d'une seule étape : ses champs seulement, son nom pour titre, envoyé avec l'étape.
        $form = $this->asUser($admin)->getJson('/api/v1/forms/partner.partner?record='.$partner->getKey().'.contact')->assertOk()->json('data');
        $this->assertSame('Contact', $form['title']);
        $names = collect($form['fields'])->pluck('name')->reject(fn (string $name): bool => $name === 'content_locale')->values()->all();
        $this->assertSame(['contact_phone', 'contact_email', 'website', 'cta_label'], $names);
        $this->assertSame([[], 'content_locale'], [$form['steps'], $form['fields'][0]['name']]);
        // Envoyé à `/v1/partners/{id}/contact` : une adresse sans requête, que l'app accepte.
        $this->assertSame('/v1/partners/'.$partner->getKey().'/contact', $form['submit']['endpoint']);
        // L'étape validée seule ne demande que ses champs.
        $this->asUser($admin)->postJson('/api/v1/forms/partner.partner/steps/1?record='.$partner->getKey().'.contact', ['contact_email' => 'contact@awa.test'])->assertNoContent();
        // Une étape inconnue : 404.
        $this->asUser($admin)->getJson('/api/v1/forms/partner.partner?record='.$partner->getKey().'.other')->assertNotFound();

        // Enregistrée seule, l'étape « Contact » ne touche ni au nom, ni à la description, ni au logo.
        $this->asUser($admin)->patchJson("/api/v1/partners/{$partner->getKey()}/contact", ['contact_email' => 'contact@awa.test', 'website' => 'https://awa2.test'])->assertNoContent();
        $partner->refresh();
        $this->assertSame(['Chez Awa', 'Cuisine.', 'contact@awa.test', 'https://awa2.test'], [$partner->getTranslation('name', 'fr'), $partner->getTranslation('description', 'fr'), $partner->contact_email, $partner->getTranslation('website', 'fr')]);
    }

    public function test_members_history_and_statistics(): void
    {
        // Décision 2026-12-05-page-partenaire-membres-historique-statistiques.
        $admin = $this->member();
        // Des noms d'utilisateur fixés : la recherche « Bertrand » ne doit trouver qu'un membre.
        $admin->update(['first_name' => 'Awa', 'last_name' => 'Diallo', 'name' => 'awa.diallo']);
        $helper = $this->member();
        $helper->update(['first_name' => 'Bertrand', 'last_name' => 'Mbia', 'name' => 'bertrand.mbia']);
        $stranger = $this->member();
        $partner = $this->partner();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partner->users()->attach($helper->getKey(), ['is_admin' => false]);
        $partner->forceFill(['views_count' => 63, 'clicks_count' => 4])->save();
        $menu = '/api/v1/auth/me/menu/partner.'.$partner->getKey();

        // Sur la page : « Membres » (la liste, ce partenaire choisi), « Historique », « Statistiques ».
        $links = collect($this->asUser($admin)->getJson($menu)->assertOk()->json('data'))->keyBy('key');
        $this->assertSame(['2 membres', 'partner.members', ['partner' => (string) $partner->getKey()]], [$links['members']['description'], $links['members']['list'], $links['members']['filter']]);
        $this->assertSame(['Historique', 'Aucune modification enregistrée.', 'partner.'.$partner->getKey().'.history'], [$links['history']['label'], $links['history']['description'], $links['history']['menu']]);
        $this->assertSame(['Statistiques', '63 vues · 4 clics', 'partner.'.$partner->getKey().'.stats'], [$links['statistics']['label'], $links['statistics']['description'], $links['statistics']['menu']]);
        // Dans un panneau (décision 2026-12-07-statistiques-en-panneau).
        $this->assertSame('sheet', $links['statistics']['opens_in']);
        // Historique aussi en panneau (décision 2026-12-09-historique-en-panneau).
        $this->assertSame('sheet', $links['history']['opens_in']);

        // La liste des membres : l'administrateur d'abord ; toucher un membre ouvre son panneau, celui du fil (décision
        // 2026-12-05-membres-panneau), plus de boutons sur la carte.
        $members = fn (User $reader): array => $this->asUser($reader)->getJson('/api/v1/lists/partner.members?'.http_build_query(['filter' => ['partner' => (string) $partner->getKey()]]))->assertOk()->json('data');
        $list = $members($admin);
        $this->assertSame(['2 membres', ['Awa Diallo', 'Bertrand Mbia']], [$list['heading']['title'], array_column($list['items'], 'title')]);
        // Sous le nom, depuis quand il est membre (décision 2026-12-14-membres-depuis).
        $this->assertSame('Depuis le '.now()->locale('fr')->isoFormat('ll'), $list['items'][0]['subtitle']);
        // Le nombre suit la recherche, comme toutes les listes (demande du 2026-12-10).
        $found = $this->asUser($admin)->getJson('/api/v1/lists/partner.members?'.http_build_query(['search' => 'Bertrand', 'filter' => ['partner' => (string) $partner->getKey()]]))->assertOk()->json('data');
        $this->assertSame(['1 membre', ['Bertrand Mbia']], [$found['heading']['title'], array_column($found['items'], 'title')]);
        // En bas, sous la date (décision 2026-12-14-pastille-administrateur-en-bas).
        $this->assertSame(['Administrateur', 'bottom'], [$list['items'][0]['tag']['label'], $list['items'][0]['tag']['position']]);
        // Sans photo : l'icône d'utilisateur, pas d'initiales (décision 2026-12-13-membres-partenaire-icone).
        $this->assertSame([null, 'avatar', ''], [$list['items'][0]['image'], $list['items'][0]['image_layout'], $list['items'][0]['initials']]);
        // Le panneau d'un membre : le formulaire servi `partner.member` (décision 2026-12-05-membre-formulaire-servi).
        $this->assertSame(['', 'form', '/forms/partner.member?record='.$partner->getKey().'.'.$helper->getKey()], [$list['items'][1]['tap']['label'], $list['items'][1]['tap']['panel']['name'], $list['items'][1]['tap']['panel']['record']]);
        $this->assertSame([[], null], [$list['items'][1]['actions'], $list['items'][1]['delete']]);
        // Un compte rattaché sans être administrateur : la liste aussi ; un autre compte : aucun membre.
        $this->assertCount(2, $members($helper)['items']);
        $this->assertSame([], $members($stranger)['items']);

        // « Historique » : la dernière modification, comme dans le menu ⋮ de son fil, en lignes qui montrent sans ouvrir.
        $this->assertSame([['none', 'Aucune modification enregistrée.', true]], array_map(fn (array $row): array => [$row['key'], $row['label'], $row['info']], $this->asUser($admin)->getJson($menu.'.history')->json('data')));
        $this->asUser($admin)->patchJson("/api/v1/partners/{$partner->getKey()}/presentation", ['name' => 'Chez Awa', 'slogan' => 'Nouveau slogan', 'description' => 'Cuisine.'])->assertNoContent();
        $rows = collect($this->asUser($admin)->getJson($menu.'.history')->assertOk()->json('data'))->keyBy('key');
        // « Modifié par » : son nom, une ligne qui ne s'ouvre pas (décision 2026-12-05-historique-modifie-par-sans-lien).
        $this->assertSame(['Modifié par', 'Awa Diallo', true], [$rows['changed_by']['label'], $rows['changed_by']['description'], $rows['changed_by']['info']]);
        $this->assertArrayNotHasKey('link', $rows['changed_by']);
        $this->assertTrue($rows['changed_at']['info']);
        $this->assertNotSame('Aucune modification enregistrée.', collect($this->asUser($admin)->getJson($menu)->json('data'))->firstWhere('key', 'history')['description']);

        // « Statistiques » : ses vues et ses clics.
        // Puis le carrousel de l'accueil, sur 30 jours (décision 2026-12-20-statistiques-carrousel-partenaires).
        $this->assertSame([['Vues', '63 au total · 0 sur 30 jours'], ['Clics', '4 au total · 0 sur 30 jours'], ["Carrousel de l'accueil sur 30 jours", 'Aucune apparition · aucune vue · aucun clic']], array_map(fn (array $row): array => [$row['label'], $row['description']], $this->asUser($admin)->getJson($menu.'.stats')->json('data')));
        // Son nom sous le titre des deux panneaux, à la hauteur de leurs lignes (décision 2026-12-18-partenaire-nom-sous-la-barre).
        foreach (['.history', '.stats'] as $page) {
            $panel = $this->asUser($admin)->getJson($menu.$page)->json();
            $this->assertSame([$partner->getTranslation('name', 'fr'), true], [$panel['subtitle'], $panel['fit_content']]);
        }
    }

    public function test_the_home_carousel_counts_appearances_and_openings_over_30_days(): void
    {
        // « faire la même chose pour les partenaires avec le carousel à l'accueil » (décision
        // 2026-12-20-statistiques-carrousel-partenaires).
        $admin = $this->member();
        $partner = $this->partner();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $service = app(PartnerService::class);
        // Tiré trois fois dans le carrousel, vu ou non (décision 2026-12-20-apparitions-et-vues) ; pas pour ses comptes.
        $service->shown();
        $service->shown();
        $service->shown();
        $service->shown($admin);
        // Deux vues dans le carrousel, une ailleurs (la page « Partenaires ») ; les siennes ne comptent pas.
        $service->countViews([$partner], null, home: true);
        $service->countViews([$partner], null, home: true);
        $service->countViews([$partner], null);
        $service->countViews([$partner], $admin, home: true);
        // Une ouverture depuis le carrousel, une d'ailleurs.
        $this->assertTrue($service->click($partner, null, fromHome: true));
        $this->assertTrue($service->click($partner, null));

        $stats = collect($this->asUser($admin)->getJson('/api/v1/auth/me/menu/partner.'.$partner->getKey().'.stats')->assertOk()->json('data'))->keyBy('key');
        $this->assertSame('3 apparitions · 2 vues · 1 clic', $stats['home_stats']['description']);
        // Toutes ses vues et tous ses clics, aussi par jour (décision 2026-12-20-statistiques-partenaires-par-jour) : 3 vues
        // (2 du carrousel, 1 d'ailleurs), 2 clics.
        $this->assertSame(['3 au total · 3 sur 30 jours', '2 au total · 2 sur 30 jours'], [$stats['views']['description'], $stats['clicks']['description']]);
        // Plus de 30 jours après : plus rien.
        $this->travel(31)->days();
        $stats = collect($this->asUser($admin)->getJson('/api/v1/auth/me/menu/partner.'.$partner->getKey().'.stats')->assertOk()->json('data'))->keyBy('key');
        $this->assertSame('Aucune apparition · aucune vue · aucun clic', $stats['home_stats']['description']);
    }

    public function test_an_admin_features_the_partner_with_a_subscription_without_touching_its_own(): void
    {
        // Contrat 2026-12-20-partenaire-en-vedette.
        $admin = $this->member();
        $helper = $this->member();
        $partner = $this->partner();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partner->users()->attach($helper->getKey(), ['is_admin' => false]);
        $plan = Subscription::factory()->create(['type' => Partner::FEATURED, 'country_id' => $this->cameroon->getKey(), 'months' => 2, 'price' => 15000, 'active' => true]);
        $menu = '/api/v1/auth/me/menu/partner.'.$partner->getKey();
        $links = fn (User $user): array => collect($this->asUser($user)->getJson($menu)->assertOk()->json('data'))->keyBy('key')->all();
        $record = Partner::FEATURED.'.'.$partner->getKey();

        // Sans abonnement : « En vedette », « Mettre en vedette », ses formules directement dans un panneau.
        $featured = $links($admin)['featured'];
        $this->assertSame(['En vedette', 'Mettre en vedette', 'subscription.extend', $record, 'sheet'], [$featured['label'], $featured['description'], $featured['form'], $featured['record'], $featured['opens_in']]);
        // Pas pour un membre qui ne l'administre pas.
        $this->assertArrayNotHasKey('featured', $links($helper));
        // Ses formules : l'explication en tête, la formule de deux mois proposée.
        $form = $this->asUser($admin)->getJson('/api/v1/forms/subscription.extend?record='.$record)->assertOk()->json('data');
        $this->assertSame((string) __('subscription::subscription.promotion.partner_featured.details'), $form['description']);
        $this->assertSame(['/v1/partners/'.$partner->getKey().'/promote'], [$form['submit']['endpoint']]);

        // La prendre : en attente de paiement ; sa page dit le paiement ; son abonnement à lui ne bouge pas.
        $displayUntil = $partner->fresh()->expires_at?->toDateString();
        $this->asUser($admin)->postJson('/api/v1/partners/'.$partner->getKey().'/promote', ['subscription' => (string) $plan->getKey()])->assertOk();
        $partner = $partner->fresh();
        $pack = $partner->featuredPack;
        $this->assertSame([Partner::FEATURED, false], [$pack->type, $partner->isFeatured()]);
        $this->assertSame($displayUntil, $partner->expires_at?->toDateString());
        $this->assertNotSame($pack->getKey(), $partner->subscription_pack_id);
        $this->assertSame('/pages/partner.'.$partner->getKey().'.featured', '/pages/'.$links($admin)['featured']['menu']);
        // Validée : en vedette, en tête du carrousel de l'accueil.
        app(SubscriptionService::class)->validate($pack->pendingSubscription(), null);
        $partner = $partner->fresh();
        $this->assertTrue($partner->isFeatured());
        $this->assertSame($displayUntil, $partner->expires_at?->toDateString());
        $home = array_column($this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->getJson('/api/v1/partners')->assertOk()->json('data'), 'id');
        $this->assertSame((string) $partner->getKey(), $home[0]);
        // Sa page « En vedette » : sa période, son paiement, ses statistiques du carrousel ; un autre administrateur la voit.
        $page = collect($this->asUser($admin)->getJson($menu.'.featured')->assertOk()->json('data'))->keyBy('key');
        $this->assertSame(['period', 'payment', 'home_stats'], array_values(array_intersect($page->keys()->all(), ['period', 'payment', 'home_stats'])));
        // Sa deuxième ligne : ses pastilles, « Expire le … » (décision 2026-12-20-mise-en-avant-ligne-expire).
        $this->assertStringStartsWith('Expire', $links($admin)['featured']['description']);
        // Son type à lui reste `partner` : son abonnement normal n'est pas une mise en avant.
        $this->assertSame('partner', app(SubscribableTypes::class)->typeOf($partner));
        $this->assertFalse(app(SubscribableTypes::class)->isPacked('partner'));
    }

    public function test_the_member_panel_is_a_served_form(): void
    {
        // Décision 2026-12-05-membre-formulaire-servi.
        $admin = $this->member();
        $admin->update(['first_name' => 'Awa', 'last_name' => 'Diallo']);
        $helper = $this->member();
        $helper->update(['first_name' => 'Bertrand', 'last_name' => 'Mbia', 'email' => 'bertrand@example.test', 'phone' => null]);
        $stranger = $this->member();
        $partner = $this->partner();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partner->users()->attach($helper->getKey(), ['is_admin' => false]);
        $form = fn (User $reader, User $member) => $this->asUser($reader)->getJson('/api/v1/forms/partner.member?record='.$partner->getKey().'.'.$member->getKey());

        // En tête : son nom et, sans photo, l'icône d'utilisateur ; à la hauteur de son contenu ; sans champ ni bouton d'envoi.
        $data = $form($admin, $helper)->assertOk()->json('data');
        // Pas de titre dans la barre : le nom est sous la photo (décision 2026-12-13-panneau-sans-titre).
        $this->assertSame('', (string) $data['title']);
        $this->assertSame(['Bertrand Mbia', '', null, true, true], [$data['avatar']['name'], $data['avatar']['initials'], $data['avatar']['photo'], $data['fit_content'], $data['submit']['hidden']]);
        // Sous son nom, son arrivée dans le partenaire (décision 2026-12-05-avatar-sous-titre).
        $this->assertSame('Depuis le '.now()->locale('fr')->isoFormat('ll'), $data['avatar']['subtitle']);
        $actions = collect($data['after_submit'])->keyBy('key');
        // Son e-mail en entier, qui ouvre l'e-mail ; pas de champ (décision 2026-12-13-membre-coordonnees-entieres) ;
        // pas de téléphone, il n'en a pas.
        $this->assertSame([], $data['fields']);
        // Sans libellé devant.
        $this->assertSame(['bertrand@example.test', null, 'mailto:bertrand@example.test'], [$actions['email']['label'], $actions['email']['prefix'] ?? null, $actions['email']['url']]);
        $this->assertFalse($actions->has('phone'));
        // Avec un téléphone : en entier, il ouvre l'appel.
        $helper->update(['phone' => '+237670000005']);
        $phone = collect($form($admin, $helper)->json('data.after_submit'))->firstWhere('key', 'phone');
        $this->assertSame([null, 'tel:+237670000005'], [$phone['prefix'] ?? null, $phone['url']]);
        $this->assertStringNotContainsString('•', (string) $phone['label']);
        // Pour un administrateur : « Attribuer rôle administrateur », un bouton (décision
        // 2026-12-18-membre-administrateur-en-bouton), enregistré aussitôt, puis rechargé.
        $this->assertSame(['button', 'Attribuer rôle administrateur', 'PATCH', ['is_admin' => true], 'reload'], [$actions['admin']['type'], $actions['admin']['label'], $actions['admin']['submission']['method'], $actions['admin']['submission']['body'], $actions['admin']['submission']['success']['action']]);
        // « Retirer membre » : en rouge, après confirmation, puis le panneau se ferme.
        $this->assertSame(['Retirer membre', 'Retirer ce membre du groupe ?', true, 'DELETE', 'back'], [$actions['remove']['label'], $actions['remove']['confirm'], $actions['remove']['destructive'], $actions['remove']['submission']['method'], $actions['remove']['submission']['success']['action']]);

        // Fait administrateur : « Retirer rôle administrateur ».
        $this->asUser($admin)->patchJson('/api'.$actions['admin']['submission']['endpoint'], $actions['admin']['submission']['body'])->assertNoContent();
        $unmake = collect($form($admin, $helper)->json('data.after_submit'))->firstWhere('key', 'admin');
        // Un bouton, comme « Attribuer rôle administrateur », plus en rouge (décision 2026-12-18-membre-administrateur-en-bouton).
        $this->assertSame(['Retirer rôle administrateur', 'button', false], [$unmake['label'], $unmake['type'], $unmake['destructive'] ?? false]);
        $this->assertFalse($actions['admin']['destructive'] ?? false);

        // Son propre panneau, ou celui d'un compte qui n'est pas administrateur : ni « Administrateur » ni « Retirer ».
        $this->assertSame([], collect($form($admin, $admin)->json('data.after_submit'))->whereIn('key', ['admin', 'remove'])->all());
        $partner->users()->updateExistingPivot($helper->getKey(), ['is_admin' => false]);
        $this->assertSame([], collect($form($helper, $admin)->json('data.after_submit'))->whereIn('key', ['admin', 'remove'])->all());
        // Un compte qui ne lui est pas rattaché, ou un membre qui n'en est pas un : 404.
        $form($stranger, $helper)->assertNotFound();
        $form($admin, $stranger)->assertNotFound();

        // Depuis le fil : le même panneau, sans actions, même pour un administrateur (décision
        // 2026-12-14-fil-partenaire-panneau-membre).
        $partner->users()->updateExistingPivot($admin->getKey(), ['is_admin' => true]);
        $card = $this->asUser($admin)->getJson('/api/v1/forms/partner.member.card?record='.$partner->getKey().'.'.$helper->getKey())->assertOk()->json('data');
        $this->assertSame(['Bertrand Mbia', 'Depuis le '.now()->locale('fr')->isoFormat('ll')], [$card['avatar']['name'], $card['avatar']['subtitle']]);
        $this->assertSame(['phone', 'email'], array_column($card['after_submit'], 'key'));
        $this->asUser($stranger)->getJson('/api/v1/forms/partner.member.card?record='.$partner->getKey().'.'.$helper->getKey())->assertNotFound();
    }
}
