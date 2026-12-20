<?php

namespace Modules\Partner\Tests\Feature\Api;

use Bza\Form\Models\FormUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\UserSubscription;
use Tests\Concerns\MakesFormUploads;
use Tests\TestCase;

/**
 * « Mes partenaires » : un membre propose, modifie et retire ses partenaires ; plusieurs comptes par partenaire,
 * `is_admin` pour celui qui le propose (décision 2026-11-24-partenaires-par-les-membres).
 */
class MyPartnerApiTest extends TestCase
{
    use MakesFormUploads, RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        // Le seul pays actif : l'espace pays courant.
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

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeader('Accept-Language', 'fr');
    }

    public function test_an_admin_makes_or_unmakes_another_admin_never_himself_and_others_may_not(): void
    {
        // Décision 2026-11-27-membre-administrateur.
        $admin = $this->member();
        $helper = $this->member();
        $stranger = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partner->users()->attach($helper->getKey(), ['is_admin' => false]);
        $url = fn (User $user): string => "/api/v1/partners/{$partner->getKey()}/members/{$user->getKey()}";

        // La fiche le dit, membre par membre : l'administrateur peut changer l'autre, pas lui-même ; l'autre compte, rien.
        $page = $this->asUser($admin)->getJson("/api/v1/partners/{$partner->getKey()}")->json('data');
        $this->assertSame([true, false], array_column($page['members'], 'is_admin'));
        $this->assertSame([false, true], array_column($page['members'], 'can_change_admin'));
        $this->assertSame([false, false], array_column($this->asUser($helper)->getJson("/api/v1/partners/{$partner->getKey()}")->json('data.members'), 'can_change_admin'));

        // Un compte rattaché qui n'est pas administrateur : 403 ; un étranger : 404.
        $this->asUser($helper)->patchJson($url($admin), ['is_admin' => false])->assertForbidden();
        $this->asUser($stranger)->patchJson($url($helper), ['is_admin' => true])->assertNotFound();
        // Un compte qui n'est pas rattaché : 404 ; une valeur manquante : 422.
        $this->asUser($admin)->patchJson($url($stranger), ['is_admin' => true])->assertNotFound();
        $this->asUser($admin)->patchJson($url($helper), [])->assertUnprocessable()->assertJsonValidationErrors('is_admin');

        // Jamais son propre rôle.
        $this->asUser($admin)->patchJson($url($admin), ['is_admin' => false])
            ->assertUnprocessable()->assertJsonPath('errors.is_admin.0', "Vous ne pouvez pas changer votre propre rôle d'administrateur.");
        $this->assertTrue($partner->hasAdmin($admin->getKey()));

        // L'administrateur fait de l'autre un administrateur, puis le défait.
        $this->asUser($admin)->patchJson($url($helper), ['is_admin' => true])->assertNoContent();
        $this->assertTrue($partner->hasAdmin($helper->getKey()));
        $this->asUser($admin)->patchJson($url($helper), ['is_admin' => false])->assertNoContent();
        $this->assertFalse($partner->hasAdmin($helper->getKey()));
    }

    public function test_an_admin_removes_another_member_never_himself_and_others_may_not(): void
    {
        // Décision 2026-11-27-membre-retirer.
        $admin = $this->member();
        $helper = $this->member();
        $stranger = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partner->users()->attach($helper->getKey(), ['is_admin' => false]);
        $url = fn (User $user): string => "/api/v1/partners/{$partner->getKey()}/members/{$user->getKey()}";

        // La fiche le dit, membre par membre : l'administrateur peut retirer l'autre, pas lui-même ; l'autre compte, rien.
        $this->assertSame([false, true], array_column($this->asUser($admin)->getJson("/api/v1/partners/{$partner->getKey()}")->json('data.members'), 'can_remove'));
        $this->assertSame([false, false], array_column($this->asUser($helper)->getJson("/api/v1/partners/{$partner->getKey()}")->json('data.members'), 'can_remove'));

        // Un compte rattaché qui n'est pas administrateur : 403 ; un étranger : 404 ; un compte pas rattaché : 404.
        $this->asUser($helper)->deleteJson($url($admin))->assertForbidden();
        $this->asUser($stranger)->deleteJson($url($helper))->assertNotFound();
        $this->asUser($admin)->deleteJson($url($stranger))->assertNotFound();
        // Jamais lui-même.
        $this->asUser($admin)->deleteJson($url($admin))->assertUnprocessable()->assertJsonPath('errors.member.0', 'Vous ne pouvez pas vous retirer vous-même.');

        // Retiré : il n'est plus rattaché ; l'administrateur, si.
        $this->asUser($admin)->deleteJson($url($helper))->assertNoContent();
        $this->assertFalse($partner->isAdministeredBy($helper->getKey()));
        $this->assertTrue($partner->isAdministeredBy($admin->getKey()));
    }

    public function test_the_menu_links_to_my_partners(): void
    {
        // Dans le menu de l'onglet `space` (demande du 2026-12-01).
        $menu = $this->asUser($this->member())->getJson('/api/v1/auth/me/menu/space')->assertOk()->json('data');
        $entry = collect($menu)->firstWhere('key', 'partners');

        $this->assertSame(['Mes partenaires', 'partner.mine', 'Espace partenaire'], [$entry['label'], $entry['list'], $entry['group']['label']]);
        // Juste après, « Tarifs », les abonnements des partenaires (décision 2026-12-14-tarifs-partenaires-espace-partenaire).
        $keys = array_column($menu, 'key');
        $this->assertSame(array_search('partners', $keys, true) + 1, array_search('partner_pricing', $keys, true));
        $pricing = collect($menu)->firstWhere('key', 'partner_pricing');
        $this->assertSame(['Abonnements', 'subscription.pricing.partner', 'Espace partenaire'], [$pricing['label'], $pricing['list'], $pricing['group']['label']]);
        // Sans formule de partenaire, pas de deuxième ligne.
        $this->assertNull($pricing['description']);
    }

    public function test_the_pricing_link_says_the_lowest_monthly_price_or_the_free_trial(): void
    {
        // Décision 2026-12-14-tarifs-ligne-a-partir-de.
        $this->cameroon->update(['currency' => 'XAF']);
        $plan = fn (int $months, int $price, string $type = 'partner', bool $active = true): Subscription => Subscription::factory()->create(['type' => $type, 'country_id' => $this->cameroon->getKey(), 'months' => $months, 'price' => $price, 'active' => $active]);
        $line = fn (): ?string => collect($this->asUser($this->member())->withHeader('X-Country', 'CM')->getJson('/api/v1/auth/me/menu/space')->assertOk()->json('data'))->firstWhere('key', 'partner_pricing')['description'];
        $plan(3, 27000);
        $plan(12, 90000);
        // Ni une formule d'offre, ni une formule retirée.
        $plan(1, 1000, 'offer');
        $plan(6, 6000, active: false);

        // Le plus bas prix par mois : 90 000 / 12 = 7 500, plus bas que 27 000 / 3 et que 10 000 pour un mois.
        $plan(1, 10000);
        $this->assertSame('À partir de '.UserSubscription::formatAmount(7500, 'XAF', 'fr').' par mois', $line());
        // Une formule gratuite : l'essai, la plus longue.
        $plan(2, 0);
        $plan(4, 0);
        $this->assertSame('Essai gratuit pendant 4 mois', $line());
    }

    public function test_a_logo_smaller_than_the_largest_conversion_is_refused(): void
    {
        // Au moins la conversion `list` (720 px) sur le plus grand côté (décisions 2026-11-24-logo-taille-minimale et
        // 2026-11-24-image-taille-minimale-enregistree).
        Storage::fake(FormUpload::DISK);
        $user = $this->member();
        $send = fn (int $width, int $height) => $this->asUser($user)->post('/api/v1/forms/partner.partner/uploads/logo', ['file' => UploadedFile::fake()->image('logo.png', $width, $height)], ['Accept' => 'application/json']);

        $send(719, 719)->assertUnprocessable()->assertJsonPath('errors.file.0', "L'image doit mesurer au moins 720 px sur son plus grand côté.");
        // Un bandeau ou un logo en hauteur : son grand côté suffit.
        $send(1600, 400)->assertCreated();
        $send(400, 720)->assertCreated();

        $logo = collect($this->asUser($user)->getJson('/api/v1/forms/partner.partner')->json('data.fields'))->firstWhere('name', 'logo');
        $this->assertSame('Logo carré, au moins 720 × 720 px.', $logo['help']);
    }

    public function test_a_member_proposes_a_partner_waiting_for_review_and_administers_it(): void
    {
        $user = $this->member();
        $form = $this->asUser($user)->getJson('/api/v1/forms/partner.partner')->assertOk()->json('data');
        $this->assertSame(['name', 'slogan', 'description', 'contact_phone', 'contact_email', 'website', 'cta_label', 'logo'], array_column($form['fields'], 'name'));
        // En étapes, sans « Langue » à la création (décision 2026-11-24-mes-partenaires-cartes) ; le logo, son étape à lui,
        // en dernier (décisions 2026-12-05-etape-logo et 2026-12-09-logo-derniere-etape).
        $this->assertSame([['Présentation', ['name', 'slogan', 'description']], ['Contact', ['contact_phone', 'contact_email', 'website', 'cta_label']], ['Logo', ['logo']]], array_map(fn (array $step): array => [$step['title'], $step['fields']], $form['steps']));
        $this->assertSame('Ajouter un partenaire', $form['title']);
        $this->assertSame('center', $form['title_align']);
        // Un seul logo, son propre bouton (décision 2026-11-24-champ-fichier-libelle-ajout).
        $this->assertSame(['max_files' => 1, 'add_label' => 'Ajouter un logo'], array_intersect_key(collect($form['fields'])->firstWhere('name', 'logo')['upload'], ['max_files' => 0, 'add_label' => 0]));

        $this->asUser($user)->postJson('/api/v1/partners', [
            'name' => 'Déménageurs du Wouri',
            'slogan' => 'On porte, vous respirez.',
            'logo' => [$this->pendingUpload($user, 'logo', 'partner.partner')],
            'description' => 'Déménagement clés en main.',
            'website' => 'https://wouri.test',
            'cta_label' => 'Demander un devis',
            'contact_email' => 'commercial@wouri.test',
            'contact_phone' => '6 70 00 00 05',
            'contact_phone_country' => 'CM',
        ])->assertNoContent();

        $partner = Partner::query()->sole();
        // Dans le pays courant, la langue du compte, pas publié ; le compte en est administrateur.
        $this->assertSame([$this->cameroon->getKey(), 'Déménageurs du Wouri', 'https://wouri.test', PartnerStatusEnum::PENDING], [$partner->country_id, $partner->getTranslation('name', 'fr'), $partner->getTranslation('website', 'fr'), $partner->status]);
        $this->assertNotNull($partner->logoUrl());
        // Le téléphone : l'indicatif du pays, seul proposé et verrouillé ; enregistré au format international, lu
        // lisible (décision 2026-11-24-partenaire-telephone-pays).
        $phone = collect($form['fields'])->firstWhere('name', 'contact_phone');
        $this->assertSame(['phone', true, ['CM']], [$phone['type'], $phone['locked'], array_column($phone['options'], 'value')]);
        $this->assertSame('CM', $phone['default']['country']);
        $this->assertSame('+237670000005', $partner->contact_phone);
        $this->asUser($user)->getJson("/api/v1/partners/{$partner->getKey()}")->assertJsonPath('data.contact_phone', '+237 6 70 00 00 05');
        // Un autre pays est refusé ; un numéro qui n'est pas camerounais aussi.
        $this->asUser($user)->postJson('/api/v1/partners', ['name' => 'X', 'description' => 'Y', 'contact_phone' => '6 70 00 00 05', 'contact_phone_country' => 'FR'])
            ->assertUnprocessable()->assertJsonValidationErrors(['contact_phone_country']);
        $this->asUser($user)->postJson('/api/v1/partners', ['name' => 'X', 'description' => 'Y', 'contact_phone' => '12', 'contact_phone_country' => 'CM'])
            ->assertUnprocessable()->assertJsonValidationErrors(['contact_phone']);
        // Le slogan, facultatif (décision 2026-11-24-partenaire-slogan).
        $this->assertSame('On porte, vous respirez.', $partner->getTranslation('slogan', 'fr'));
        $this->asUser($user)->getJson("/api/v1/partners/{$partner->getKey()}")->assertJsonPath('data.slogan', 'On porte, vous respirez.');
        $this->assertTrue($partner->hasAdmin($user->getKey()));
        // Pas visible dans l'app, sans compte, tant que l'équipe ne l'a pas publié.
        $this->app['auth']->forgetGuards();
        $this->flushHeaders()->withHeader('X-Country', 'CM')->getJson("/api/v1/partners/{$partner->getKey()}")->assertNotFound();

        // « Mes partenaires » : « 1 partenaire » ; le statut sur le logo, la description sur une ligne ; la carte
        // ouvre sa page, « Modifier » et « Retirer » dans le menu (décision 2026-11-24-mes-partenaires-cartes).
        $list = $this->asUser($user)->getJson('/api/v1/lists/partner.mine')->assertOk()->json('data');
        $item = $list['items'][0];
        $this->assertSame('1 partenaire', $list['heading']['title']);
        $this->assertTrue($list['menu']);
        // Le statut au-dessus du nom, pas sur le logo (décision 2026-11-24-mes-partenaires-comme-partenaires).
        $this->assertSame(['Déménageurs du Wouri', 'En validation', 'warning', false], [$item['title'], $item['tag']['label'], $item['tag']['tone'], $item['tag']['on_image'] ?? false]);
        // Sur la première ligne de la carte, sans position imposée (décision 2026-12-17-mes-partenaires-pastilles-premiere-ligne).
        $this->assertNull($item['tag']['position'] ?? null);
        // La carte ouvre la page du partenaire (décision 2026-12-05-page-partenaire).
        $this->assertSame([1, '/pages/partner.'.$partner->getKey()], [$item['subtitle_lines'], $item['link']]);
        // Le logo en entier, à gauche, comme la page « Partenaires » (décision 2026-11-24-mes-partenaires-comme-partenaires).
        $this->assertSame(['contain', 'side'], [$item['image_fit'], $item['image_layout']]);
        // Sous le nom, ni slogan ni description (décision 2026-12-14-mes-partenaires-sans-slogan).
        $this->assertNull($item['subtitle']);
        // Plus de « Modifier » sur la carte : « Informations » de la page du partenaire (décision
        // 2026-12-05-carte-partenaire-sans-modifier-abonnement).
        $this->assertNull($item['edit']);
        // Plus de « Supprimer » sur la carte : il est en bas de la page du partenaire (décision
        // 2026-12-05-carte-partenaire-sans-supprimer).
        $this->assertNull($item['delete']);
        // « Historique » dans le menu : la page de la dernière notification de son fil (décision
        // 2026-11-27-mes-partenaires-historique).
        // Plus de « Voir » : « Page publique » est sur la page du partenaire (décision 2026-12-05-page-partenaire-page-publique) ;
        // pas encore publié : pas de « Prolonger » ; la carte n'a plus de menu.
        $this->assertSame([], $item['actions']);
        // Avec sa conversation de validation (ouverte par sa demande), toucher la carte ouvre la page du partenaire, dont « Validation » ouvre le fil (décision
        // 2026-12-05-page-partenaire) ; plus de « Messages » dans le menu de la carte.
        $card = $this->asUser($user)->getJson('/api/v1/lists/partner.mine')->json('data.items.0');
        $this->assertSame('/pages/partner.'.$partner->getKey(), $card['link']);
        $page = collect($this->asUser($user)->withHeader('X-Country', 'CM')->getJson('/api/v1/auth/me/menu/partner.'.$partner->getKey())->assertOk()->json('data'))->keyBy('key');
        // « Validation » (décision 2026-12-05-lien-validation) : son statut en deuxième ligne.
        // Sa conversation de validation (chantier 2026-12-08-conversations).
        $this->assertSame(['Validation', $partner->conversation(Conversation::TOPIC_VALIDATION)->appLink()], [$page['validation']['label'], $page['validation']['link']]);
        $this->assertStringStartsWith($partner->refresh()->statusTag()['label'], $page['validation']['description']);
        $this->assertSame([], $card['actions']);
        // Sa page publique : dans le menu ⋮ de la page du partenaire, plus dans la liste (décision 2026-12-05-page-partenaire-menu).
        $this->assertArrayNotHasKey('public', $page->all());
        // Sa page, pas encore publiée : pour ses comptes seulement.
        // Ni « Membres » ni « Statistiques » sur sa page (décision 2026-12-03-partenaire-page-sans-membres-statistiques).
        $this->asUser($user)->getJson("/api/v1/partners/{$partner->getKey()}")->assertOk()->assertJsonPath('data.name', 'Déménageurs du Wouri')
            ->assertJsonMissingPath('data.panels');
        $this->asUser($this->member())->getJson("/api/v1/partners/{$partner->getKey()}")->assertNotFound();
        // « Ajouter » ouvre le formulaire d'ajout, dans le menu ⋮ de la barre du haut, plus en bas (décisions
        // 2026-11-24-devenir-partenaire et 2026-12-03-mes-partenaires-ajouter-en-menu).
        $mine = $this->asUser($user)->getJson('/api/v1/lists/partner.mine')->assertOk();
        $this->assertNull($mine->json('data.footer'));
        // Le « + » de la barre, en page (décision 2026-12-19-mes-packs-icone-plus) ; plus dans le menu ⋮.
        $this->assertSame(['Ajouter un partenaire', 'partner.partner', 'page'], [$mine->json('data.bar_action.label'), $mine->json('data.bar_action.form.form'), $mine->json('data.bar_action.opens_in')]);
        $this->assertNull($mine->json('data.header_actions'));

        // Invalides : un nom ou une description manquants, un lien qui n'en est pas un ; le logo est facultatif
        // (décision 2026-11-24-partenaire-description-obligatoire).
        $this->asUser($user)->postJson('/api/v1/partners', ['website' => 'pas un lien'])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'description', 'website'])->assertJsonMissingValidationErrors(['logo']);
        $this->asUser($user)->postJson('/api/v1/partners', ['name' => 'Sans logo', 'description' => 'Facultatif.'])->assertNoContent();
        // Le nom : 30 caractères au plus (décision 2026-12-20-nom-partenaire-30) ; le slogan : 50 (décision
        // 2026-11-24-partenaire-nom-slogan-50).
        $this->asUser($user)->postJson('/api/v1/partners', ['name' => str_repeat('n', 31), 'slogan' => str_repeat('s', 51), 'description' => 'Texte.'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'slogan']);
        $this->asUser($user)->postJson('/api/v1/partners', ['name' => str_repeat('n', 30), 'slogan' => str_repeat('s', 50), 'description' => 'Texte.'])->assertNoContent();
    }

    public function test_the_note_tells_the_review_when_adding_and_the_state_when_editing(): void
    {
        // Décision 2026-11-24-partenaire-note-creation.
        $user = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create();
        $partner->users()->attach($user->getKey(), ['is_admin' => true]);
        $notice = fn (string $query = ''): ?string => $this->asUser($user)->getJson('/api/v1/forms/partner.partner'.$query)->assertOk()->json('data.notice');

        $this->assertSame("Nous allons d'abord valider vos données avant d'afficher ce partenaire sur l'application.", $notice());
        // Modifier : son état selon son statut (décision 2026-11-24-partenaire-attente-paiement).
        $record = "?record={$partner->getKey()}";
        // Validé, dans la période de son abonnement (celle de la fabrique, décision 2026-12-05-sans-abonnement-gratuit) :
        // jusqu'à quand.
        $this->assertSame("Ce partenaire est affiché sur l'application jusqu'au ".today()->addMonths(3)->locale('fr')->isoFormat('LL').'.', $notice($record));
        $partner->update(['status' => PartnerStatusEnum::PENDING]);
        $this->assertSame("Ce partenaire est encore en cours de validation et n'est pas affiché sur l'application.", $notice($record));
        $partner->update(['status' => PartnerStatusEnum::REJECTED]);
        $this->assertSame("Ce partenaire a été refusé et n'est pas affiché sur l'application.", $notice($record));
        $partner->update(['status' => PartnerStatusEnum::AWAITING_PAYMENT]);
        // Une ancienne attente de paiement se lit comme une validation (décision 2026-12-04-partenaire-pastille-sans-paiement).
        $this->assertSame("Ce partenaire est encore en cours de validation et n'est pas affiché sur l'application.", $notice($record));
        // Publié mais pas affiché (campagne pas commencée) : aucune note.
        $partner->update(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => now()->addWeek()]);
        $this->assertNull($notice($record));
        // Plus de note sur le paiement (décision 2026-12-03-sans-paiement-partenaires).
        $this->assertSame("Nous allons d'abord valider vos données avant d'afficher ce partenaire sur l'application.", $notice());
        // Affiché avec une date de fin : jusqu'à elle.
        $partner->update(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => today()->subDay(), 'expires_at' => '2027-03-15']);
        $this->assertSame("Ce partenaire est affiché sur l'application jusqu'au 15 mars 2027.", $notice("?record={$partner->getKey()}"));
    }

    public function test_editing_prefills_and_saves_the_language_without_changing_the_status(): void
    {
        $user = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create(['name' => ['fr' => 'Avant', 'en' => 'Before'], 'status' => PartnerStatusEnum::PUBLISHED]);
        $partner->users()->attach($user->getKey(), ['is_admin' => true]);

        $form = $this->asUser($user)->getJson("/api/v1/forms/partner.partner?record={$partner->getKey()}")->assertOk()->json('data');
        $fields = collect($form['fields'])->keyBy('name');
        $this->assertSame('Avant', $fields['name']['default']);
        // L'étape « Langue » d'abord, comme une offre (décision 2026-11-24-mes-partenaires-cartes).
        $this->assertSame(['Langue', ['content_locale']], [$form['steps'][0]['title'], $form['steps'][0]['fields']]);
        $this->assertSame('fr', $fields['content_locale']['default']);
        $this->assertTrue($fields['content_locale']['reloads']);

        // En anglais : le formulaire pré-rempli en anglais, l'envoi n'écrit que l'anglais.
        $english = collect($this->asUser($user)->getJson("/api/v1/forms/partner.partner?record={$partner->getKey()}&content_locale=en")->json('data.fields'))->keyBy('name');
        $this->assertSame('Before', $english['name']['default']);
        $this->asUser($user)->patchJson("/api/v1/partners/{$partner->getKey()}", ['content_locale' => 'en', 'name' => 'After', 'description' => 'Text.', 'logo' => []])->assertNoContent();
        $this->assertSame(['Avant', 'After'], [$partner->fresh()->getTranslation('name', 'fr'), $partner->fresh()->getTranslation('name', 'en')]);

        $this->asUser($user)->patchJson("/api/v1/partners/{$partner->getKey()}", ['name' => 'Après', 'description' => 'Texte.', 'logo' => []])->assertNoContent();
        $partner->refresh();
        // Seule la langue du compte change ; son statut ne change pas (décision 2026-11-24-partenaire-modification-sans-validation).
        $this->assertSame(['Après', 'After', PartnerStatusEnum::PUBLISHED], [$partner->getTranslation('name', 'fr'), $partner->getTranslation('name', 'en'), $partner->status]);
    }

    public function test_only_admins_edit_and_remove_and_others_do_not_see_it(): void
    {
        $admin = $this->member();
        $helper = $this->member();
        $stranger = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partner->users()->attach($helper->getKey(), ['is_admin' => false]);

        // Un compte étranger : le partenaire n'existe pas pour lui.
        $this->asUser($stranger)->getJson("/api/v1/forms/partner.partner?record={$partner->getKey()}")->assertNotFound();
        $this->asUser($stranger)->patchJson("/api/v1/partners/{$partner->getKey()}", ['name' => 'Pirate'])->assertNotFound();
        $this->asUser($stranger)->deleteJson("/api/v1/partners/{$partner->getKey()}")->assertNotFound();
        $this->assertSame([], $this->asUser($stranger)->getJson('/api/v1/lists/partner.mine')->json('data.items'));

        // Un compte rattaché sans être administrateur : il voit le partenaire, sans le modifier ni le retirer (décision
        // 2026-11-27-partenaire-modifier-admin) ; ni « Modifier » ni « Retirer » sur sa carte.
        $this->asUser($helper)->getJson("/api/v1/forms/partner.partner?record={$partner->getKey()}")->assertForbidden();
        $this->asUser($helper)->patchJson("/api/v1/partners/{$partner->getKey()}", ['name' => 'Modifié', 'description' => 'Texte.'])->assertForbidden();
        $this->asUser($helper)->deleteJson("/api/v1/partners/{$partner->getKey()}")->assertForbidden();
        $card = $this->asUser($helper)->getJson('/api/v1/lists/partner.mine')->json('data.items.0');
        $this->assertNull($card['edit']);
        $this->assertNull($card['delete']);

        // L'administrateur modifie, puis retire ; ni « Modifier » ni « Supprimer » sur sa carte, ils sont sur la page du
        // partenaire (décisions 2026-12-05-carte-partenaire-sans-supprimer et 2026-12-05-carte-partenaire-sans-modifier-abonnement).
        $card = $this->asUser($admin)->getJson('/api/v1/lists/partner.mine')->json('data.items.0');
        $this->assertNull($card['edit']);
        $this->assertNull($card['delete']);
        // Le dernier lien du contenu (décision 2026-12-16-supprimer-partenaire-dans-le-contenu).
        $this->assertSame('Supprimer', collect($this->asUser($admin)->withHeader('X-Country', 'CM')->getJson('/api/v1/auth/me/menu/partner.'.$partner->getKey())->json('data'))->last()['label']);
        $this->asUser($admin)->patchJson("/api/v1/partners/{$partner->getKey()}", ['name' => 'Modifié', 'description' => 'Texte.'])->assertNoContent();
        $this->asUser($admin)->deleteJson("/api/v1/partners/{$partner->getKey()}")->assertNoContent();
        $this->assertNull(Partner::query()->find($partner->getKey()));
        // En corbeille, avec ses membres : le back-office peut le restaurer (décision 2026-12-03-partenaire-corbeille).
        $this->assertSoftDeleted($partner);
        $partner->restore();
        $this->assertTrue($partner->users()->whereKey($admin->getKey())->exists());
        $this->asUser($admin)->getJson("/api/v1/partners/{$partner->getKey()}")->assertOk();
    }

    public function test_my_partners_cards_show_their_views_and_clicks(): void
    {
        // Décision 2026-12-03-mes-partenaires-vues-expiration : ses vues, un œil et le nombre ; pas de membres ni de pastille d'expiration.
        $user = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create(['status' => PartnerStatusEnum::PUBLISHED, 'views_count' => 12, 'clicks_count' => 3, 'expires_at' => null]);
        $partner->users()->attach($user->getKey(), ['is_admin' => true]);
        $card = fn (): array => $this->asUser($user)->getJson('/api/v1/lists/partner.mine')->assertOk()->json('data.items.0');

        $this->assertSame(['count' => 12, 'label' => '12 vues', 'beside_rating' => true], $card()['views']);
        // Sans logo : pas d'image ; l'app montre une icône d'image vide (décision 2026-12-03-logo-vide-icone).
        $this->assertNull($card()['image']);
        $this->assertArrayNotHasKey('image_initials', $card());
        // Deux pastilles (décision 2026-12-05-deux-pastilles) : « Validé », et validé sans dates, plus de période posée à
        // sa validation (décision 2026-12-05-sans-abonnement-gratuit) : « Pas affiché », en gris ; pas de ligne de période.
        // Validé : plus de « Validé », son affichage seul (décision 2026-12-14-mes-partenaires-sans-valide).
        $this->assertSame(['Pas affiché', 'neutral', null], [$card()['tag']['label'], $card()['tag']['tone'], $card()['tag']['position'] ?? null]);
        $this->assertNull($card()['second_tag'] ?? null);
        $this->assertNull($card()['detail'] ?? null);
        // Un abonnement choisi qui attend son paiement : « Paiement en attente », en orange, à côté de son affichage, comme sur
        // sa page (décision 2026-12-17-mes-partenaires-paiement-en-attente).
        $plan = Subscription::factory()->create(['type' => 'partner', 'country_id' => $this->cameroon->getKey(), 'months' => 3, 'price' => 27000, 'active' => true]);
        $this->asUser($user)->postJson("/api/v1/partners/{$partner->getKey()}/extend", ['subscription' => [(string) $plan->getKey()]])->assertOk();
        $this->assertSame(['Pas affiché', 'Paiement en attente', 'warning'], [$card()['tag']['label'], $card()['second_tag']['label'], $card()['second_tag']['tone']]);
        UserSubscription::query()->delete();
        // Ses clics, une main et le nombre (décision 2026-12-03-mes-partenaires-clics).
        $this->assertSame(['count' => 3, 'label' => '3 clics', 'beside_rating' => true], $card()['clicks']);
        $this->assertSame([], $card()['counters'] ?? []);
        // Affiché, sa fin d'affichage dans la seconde pastille ; plus de pastille rouge « Expire dans … » (décision
        // 2026-12-03-sans-pastille-expire).
        // Les 7 derniers jours, un compte à rebours (décision 2026-12-03-statut-compte-a-rebours).
        $until = fn (int $days): string => 'Expire le '.today()->addDays($days)->locale('fr')->isoFormat('ll');
        // Sa fin passée, il n'est plus affiché : « Expiré le … », comme une offre (décisions 2026-12-03-periode-affichage-toujours
        // et 2026-12-04-partenaire-pastille-sans-paiement).
        foreach ([0 => "Expire aujourd'hui", 1 => 'Expire demain', 5 => 'Expire dans 5 jours', 7 => 'Expire dans 7 jours', 8 => $until(8), -1 => 'Expiré le '.today()->subDay()->locale('fr')->isoFormat('ll')] as $days => $label) {
            $partner->update(['expires_at' => today()->addDays($days)]);
            $this->assertSame([$label, $days < 0 ? 'neutral' : 'success'], [$card()['tag']['label'], $card()['tag']['tone']]);
            $this->assertNull($card()['second_tag'] ?? null);
            $this->assertSame([], $card()['counters'] ?? []);
        }
    }

    public function test_my_partners_show_their_status(): void
    {
        // Décision 2026-11-24-partenaires-statuts.
        $user = $this->member();
        $partners = [
            'Refusé' => ['status' => PartnerStatusEnum::REJECTED],
            'Paiement' => ['status' => PartnerStatusEnum::AWAITING_PAYMENT],
            'Affiché' => ['status' => PartnerStatusEnum::PUBLISHED],
            'À venir' => ['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => now()->addMonth(), 'expires_at' => now()->addMonths(2)],
        ];
        foreach ($partners as $name => $attributes) {
            Partner::factory()->for($this->cameroon)->create(['name' => ['fr' => $name], ...$attributes])->users()->attach($user->getKey(), ['is_admin' => true]);
        }

        $items = collect($this->asUser($user)->getJson('/api/v1/lists/partner.mine')->assertOk()->json('data.items'))->keyBy('title');
        $tags = $items->map(fn (array $item): array => [$item['tag']['label'], $item['tag']['tone']])->all();
        $displays = $items->map(fn (array $item): ?array => $item['second_tag'] ?? null)->all();

        // Deux pastilles (décision 2026-12-05-deux-pastilles) : sa validation ; validé, son affichage à côté.
        $this->assertSame(['Refusé', 'danger'], $tags['Refusé']);
        // Plus de paiement dans la pastille : une ancienne attente se lit « En validation » (décision
        // 2026-12-04-partenaire-pastille-sans-paiement).
        $this->assertSame(['En validation', 'warning'], $tags['Paiement']);
        // Validé : plus de « Validé », son affichage à sa place (décision 2026-12-14-mes-partenaires-sans-valide).
        $this->assertSame(['Expire le '.today()->addMonths(3)->locale('fr')->isoFormat('ll'), 'success'], $tags['Affiché']);
        $this->assertSame(['Affiché à partir du '.now()->addMonth()->locale('fr')->isoFormat('ll'), 'neutral'], $tags['À venir']);
        // Plus de seconde pastille.
        $this->assertSame([null, null, null, null], array_values($displays));
        // Plus d'« Abonnement » sur les cartes : il est sur la page du partenaire, une fois validé (décision
        // 2026-12-05-carte-partenaire-sans-modifier-abonnement).
        $actions = collect($this->asUser($user)->getJson('/api/v1/lists/partner.mine')->json('data.items'))
            ->mapWithKeys(fn (array $item): array => [$item['title'] => array_column($item['actions'], 'label')])->all();
        $this->assertNotContains('Abonnement', $actions['Refusé']);
        $this->assertNotContains('Abonnement', $actions['Paiement']);
        $this->assertNotContains('Abonnement', $actions['Affiché']);
    }
}
