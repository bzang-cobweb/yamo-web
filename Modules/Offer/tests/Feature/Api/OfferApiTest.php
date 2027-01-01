<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Bza\Form\Models\FormUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Auth\Models\UserAddress;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Location\Models\Region;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferAddress;
use Modules\Offer\Models\OfferCategory;
use Modules\Offer\Models\OfferInformation;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Tests\Concerns\MakesFormUploads;
use Tests\TestCase;

/**
 * Offres d'un membre dans l'app, domaine « location » (décision
 * 2026-11-18-offres-et-domaines) : menu, liste, formulaire, envois.
 */
class OfferApiTest extends TestCase
{
    use MakesFormUploads, RefreshDatabase;

    /** L'id (texte) d'une case de « Règles » ou « Caractéristiques », par son nom français. */
    private function flag(string $name): string
    {
        return (string) OfferCategory::query()->whereNotNull('parent_id')->where('name->fr', $name)->value('id');
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        // L'espace pays des tests : la Suisse, seul pays actif (décision 2026-11-18-espace-pays).
        Country::factory()->create(['code' => 'CH', 'currency' => 'CHF']);
        $this->seed(OfferDatabaseSeeder::class);
        Storage::fake(FormUpload::DISK);
        Storage::fake('public');
    }

    private function member(): User
    {
        // Identifié : seul un membre identifié ajoute une offre (décision 2026-11-29-offres-des-membres-identifies).
        $user = User::factory()->create(['locale' => 'fr', 'identified_at' => now()]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function asUser(User $user): static
    {
        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeader('Accept-Language', 'fr');
    }

    /**
     * @return array<string, mixed>
     */
    private function input(User $user, array $overrides = []): array
    {

        return [
            'title' => 'Appartement lumineux',
            'description' => 'Proche du lac.',
            'price' => '1850',
            'street' => 'Rue du Lac 4',
            'zip' => '1200',
            'city' => 'Genève',
            // Obligatoire (décision 2026-11-25-region-de-l-adresse).
            'region' => (string) $this->regionOf((int) Country::query()->where('code', 'CH')->value('id')),
            'status' => 'published',
            'property_type' => 'apartment',
            'cancel_days' => '1', 'rental_type' => 'furnished',
            'surface' => '64',
            'rooms' => '3.5',
            'bedrooms' => '2',
            'available_from' => '2026-12-01',
            'charges' => '180',
            // Au moins une photo (décision 2026-11-19-contrat-champ-upload-photos).
            'photos' => [$this->pendingUpload($user)],
            ...$overrides,
        ];
    }

    /** Un prix, jamais 0, à louer comme à vendre ; les charges, jusqu'au maximum du loyer (décision 2027-01-02-saisie-d-une-annonce). */
    public function test_a_price_is_above_zero_and_large_charges_are_accepted(): void
    {
        $user = $this->member();
        $send = fn (array $values): TestResponse => $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, $values));
        $sale = ['rental_type' => 'sale', 'price' => null, 'charges' => null, 'available_from' => null];
        $send(['price' => '0'])->assertUnprocessable()->assertJsonValidationErrors('price');
        $send([...$sale, 'sale_price' => '0'])->assertUnprocessable()->assertJsonValidationErrors('sale_price');
        $send([...$sale, 'sale_price' => '1'])->assertNoContent();

        $send(['rental_type' => 'long_term', 'charges' => '150000'])->assertNoContent();
        $this->assertSame(150000, Offer::query()->orderByDesc('id')->first()->detail('charges'));
        $send(['rental_type' => 'long_term', 'charges' => '100000001'])->assertUnprocessable()->assertJsonValidationErrors('charges');
    }

    /** Un mois ne coûte jamais plus que 27 jours pour une réduction mal saisie (décision 2027-01-02-saisie-d-une-annonce). */
    public function test_the_monthly_discount_is_not_below_the_weekly_one(): void
    {
        $user = $this->member();
        $send = fn (?string $weekly, ?string $monthly): TestResponse => $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['weekly_discount' => $weekly, 'monthly_discount' => $monthly]));
        $send('20', '5')->assertUnprocessable()->assertJsonValidationErrors(['monthly_discount' => "La réduction au mois doit être d'au moins 20 %, celle à la semaine."]);
        // Égale, plus grande, seule, ou absente (celle de la semaine vaut alors).
        foreach ([['20', '20'], ['20', '30'], [null, '5'], ['20', null], ['20', '0']] as [$weekly, $monthly]) {
            $send($weekly, $monthly)->assertNoContent();
        }
        // Une seule étape, « Prix et disponibilité », applique la même règle.
        $offer = Offer::query()->orderByDesc('id')->first();
        $section = collect(range(1, 4))->first(fn (int $number): bool => in_array('monthly_discount', array_column($this->asUser($user)->getJson("/api/v1/forms/offer.offer?record={$offer->getKey()}.{$number}")->json('data.fields'), 'name'), true));
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}/{$section}", ['price' => '1850', 'status' => 'published', 'cancel_days' => '1', 'weekly_discount' => '20', 'monthly_discount' => '5'])
            ->assertUnprocessable()->assertJsonValidationErrors('monthly_discount');
    }

    public function test_the_space_tab_links_to_my_bookings_favorites_and_offers(): void
    {
        $user = $this->member();
        $space = $this->asUser($user)->getJson('/api/v1/auth/me/menu/space')->assertOk()->json();
        $menu = $space['data'];

        // Le menu de l'onglet à l'icône du logo, après Recherche (demande du 2026-12-01) : les groupes « Voyageur »
        // (réservations, favoris) puis « Hôte » (offres) ; plus de « Réservations reçues » (décision
        // 2026-11-19-contrat-reservations-logements-profil).
        $this->assertSame('Mon espace', $space['title']);
        // Titré par groupe (décision 2026-12-10-mon-espace-groupes).
        $this->assertTrue($space['grouped']);
        $traveler = ['key' => 'traveler', 'label' => 'Espace client'];
        $this->assertSame([
            ['key' => 'bookings', 'label' => 'Mes réservations', 'icon' => ['ios' => 'calendar', 'android' => 'event'], 'description' => null, 'list' => 'offer.bookings', 'group' => $traveler],
            // « Mes avis », toujours là, ouvert sur « Donnés » sans avis à donner (contrat 2026-12-10-mes-avis).
            ['key' => 'reviews', 'label' => 'Avis', 'icon' => ['ios' => 'star.bubble', 'android' => 'reviews'], 'description' => null, 'list' => 'offer.my_reviews', 'group' => $traveler, 'filter' => ['role' => 'client', 'view' => 'given']],
            ['key' => 'favorites', 'label' => 'Mes favoris', 'icon' => ['ios' => 'heart', 'android' => 'favorite'], 'description' => null, 'list' => 'offer.wishlists', 'group' => $traveler],
            ['key' => 'offers', 'label' => 'Mes annonces', 'icon' => ['ios' => 'building.2', 'android' => 'apartment'], 'description' => null, 'list' => 'offer.mine', 'group' => ['key' => 'host', 'label' => 'Espace annonceur']],
        ], array_slice($menu, 0, 4));
        // Puis « Partenaire » (décision 2026-11-24-partenaires-par-les-membres) ; plus de « Tarifs » (décision
        // 2026-12-05-tarifs-hors-mon-espace).
        // « Mes packs » sous « Mes offres », toujours (contrat 2026-12-14-acheter-un-pack) ; plus de lien « Packs » : on
        // prend un pack depuis « Mes packs » (« Oui, fais les trois avec l'accroche reportée ») ; « Tarifs » pour les partenaires.
        $this->assertSame(['bookings', 'reviews', 'favorites', 'offers', 'my_packs', 'partners', 'partner_pricing'], array_column($menu, 'key'));
        // « Abonnements » (décision 2026-12-17-tarifs-partenaires-abonnements).
        $this->assertSame('Abonnements', array_column($menu, 'label', 'key')['partner_pricing']);
        // Le menu du profil ne les a plus.
        $profile = $this->asUser($user)->getJson('/api/v1/auth/me/menu')->assertOk()->json('data');
        $this->assertSame([], array_values(array_intersect(['bookings', 'favorites', 'offers', 'received_bookings', 'partners', 'pricing'], array_column($profile, 'key'))));

        // « Demandes reçues », après « Mes offres », dès une demande reçue ; ses demandes en attente dessous (décision
        // 2026-12-08-mon-espace-demandes-recues).
        $offer = Offer::factory()->for($user)->create(['status' => 'published']);
        Booking::factory()->for($offer)->count(2)->create();
        $menu = $this->asUser($user)->getJson('/api/v1/auth/me/menu/space')->assertOk()->json('data');
        $this->assertSame(['bookings', 'reviews', 'favorites', 'offers', 'my_packs', 'received_bookings', 'advertiser_reviews', 'partners', 'partner_pricing'], array_column($menu, 'key'));
        $this->assertSame(
            ['key' => 'received_bookings', 'label' => 'Réservations reçues', 'icon' => ['ios' => 'calendar.badge.clock', 'android' => 'event_available'], 'description' => '2 en attente', 'list' => 'offer.bookings.received', 'group' => ['key' => 'host', 'label' => 'Espace annonceur'], 'filter' => ['offer' => '']],
            $menu[5],
        );
    }

    public function test_the_form_has_the_common_fields_then_the_domain_attributes(): void
    {
        $user = $this->member();
        UserAddress::factory()->for($user)->create();

        $data = $this->asUser($user)->getJson('/api/v1/forms/offer.offer')->assertOk()
            ->assertJsonPath('data.title', 'Ajouter une annonce')
            ->assertJsonPath('data.submit.endpoint', '/v1/offers')
            ->json('data.fields');

        $fields = array_column($data, null, 'name');
        $this->assertSame(
            // Sans catégorie créée, pas de champ « Catégorie » (décision 2026-11-20-type-de-location-garder-categories).
            // Louer ou vendre, le prix de vente, le titre foncier et « Négociable » (décision 2026-12-06-contrat-vente).
            ['title', 'description', 'price', 'sale_price', 'street', 'zip', 'region', 'city', 'indication', 'address_visibility', 'show_taken_dates', 'phone', 'status', 'property_type', 'rental_type', 'surface', 'rooms', 'bedrooms', 'max_guests', 'bathrooms', 'kitchens', 'feature_flags', 'land_title', 'negotiable', 'available_from', 'charges', 'deposit_months', 'advance_months', 'deposit', 'min_days', 'cancel_days', 'weekly_discount', 'monthly_discount', 'check_in_from', 'check_out_until', 'arrival_instructions', 'rule_flags', 'documents', 'informations', 'photos'],
            array_keys($fields),
        );
        $this->assertSame('Loyer', $fields['price']['label']);
        // L'unité suit le type de location pendant la saisie.
        $this->assertSame('CHF / mois', $fields['price']['suffix']);
        $this->assertSame(['field' => 'rental_type', 'suffixes' => ['furnished' => 'CHF / jour', 'long_term' => 'CHF / mois', 'shared' => 'CHF / mois']], $fields['price']['suffix_when']);
        // Le type de location, obligatoire, avec ses trois valeurs.
        $this->assertTrue($fields['rental_type']['required']);
        $this->assertSame(['Location', 'Location meublée', 'Vente', 'Colocation'], array_column($fields['rental_type']['options'], 'label'));
        $this->assertSame('Surface', $fields['surface']['label']);
        $this->assertSame('m²', $fields['surface']['suffix']);
        // La rue propose des adresses ; le code postal est facultatif (décision 2026-11-19-contrat-adresse-offre-recherche).
        $this->assertSame('/v1/addresses/suggestions', $fields['street']['suggestions']);
        $this->assertTrue($fields['street']['required']);
        $this->assertFalse($fields['zip']['required']);
        $this->assertSame('draft', $fields['status']['default']);
        // Les charges : un montant mensuel dans la devise du pays.
        $this->assertSame('CHF / mois', $fields['charges']['suffix']);
        // « Documents demandés » en cases dans un cadre, comme « Règles » (décision 2026-12-01-documents-en-cases).
        $this->assertSame(['checkbox_group', 'checkbox_group'], [$fields['rule_flags']['type'], $fields['documents']['type']]);
    }

    public function test_amenities_are_a_multiselect_saved_and_validated(): void
    {
        $user = $this->member();

        // Les anciens équipements sont des cases de « Équipements », en tête (décision 2026-11-25-equipements-en-categories).
        $fields = array_column($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.fields'), null, 'name');
        $this->assertArrayNotHasKey('amenities', $fields);
        $labels = array_column($fields['feature_flags']['options'], 'label');
        $this->assertCount(15, $labels);
        // « Parking gratuit » juste après « Parking » (décision 2026-11-26-parking-gratuit).
        $this->assertSame(['Wifi', 'Parking', 'Parking gratuit'], array_slice($labels, 0, 3));
        $this->assertSame(['Caméras de surveillance', 'Groupe électrogène'], array_slice($labels, -2));
        // Sans « Forage », en double avec « Réserve d'eau / forage » (décision 2026-11-25-forage-en-double).
        $this->assertNotContains('Forage', $labels);

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['feature_flags' => ['999999']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('feature_flags.0');
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['feature_flags' => [$this->flag('Wifi'), $this->flag('Parking')]]))->assertNoContent();
        $this->assertSame([$this->flag('Wifi'), $this->flag('Parking')], Offer::query()->sole()->detail('feature_flags'));
    }

    public function test_the_owner_chooses_when_the_address_is_shown(): void
    {
        // Décision 2026-11-29-consentements : toujours, après une demande acceptée (le défaut), ou jamais.
        $user = $this->member();
        $field = collect($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.fields'))->firstWhere('name', 'address_visibility');
        $this->assertSame(['radio', 'accepted'], [$field['type'], $field['default']]);
        $this->assertSame(['always', 'accepted', 'never'], array_column($field['options'], 'value'));

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['address_visibility' => 'never']))->assertNoContent();
        $offer = Offer::query()->sole();
        $this->assertSame('never', $offer->address_visibility);
        $this->assertFalse($offer->show_address);
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", $this->input($user, ['address_visibility' => 'always']))->assertNoContent();
        $this->assertTrue($offer->fresh()->showsAddressPublicly());
        $this->assertTrue($offer->fresh()->show_address);
    }

    public function test_rules_and_characteristics_are_ticked_boxes_from_their_categories_stored_as_before(): void
    {
        // décision 2026-11-25-cases-par-categories.
        $user = $this->member();
        $fields = collect($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->assertOk()->json('data.fields'))->keyBy('name');
        $this->assertSame('checkbox_group', $fields['rule_flags']['type']);
        $this->assertSame('Règles', $fields['rule_flags']['label']);
        // Les cases : les catégories enfants, par leur id, sous leur nom (décision 2026-11-25-categories-slug-traduit).
        $this->assertSame(['Animaux acceptés', 'Fumeurs acceptés', 'Fêtes et événements autorisés'], array_column($fields['rule_flags']['options'], 'label'));
        $this->assertSame([$this->flag('Animaux acceptés'), $this->flag('Fumeurs acceptés'), $this->flag('Fêtes et événements autorisés')], array_column($fields['rule_flags']['options'], 'value'));
        $this->assertSame('Équipements', $fields['feature_flags']['label']);
        $this->assertSame(['Caméras de surveillance', 'Groupe électrogène'], array_slice(array_column($fields['feature_flags']['options'], 'label'), -2));
        // La catégorie d'une offre ne propose ni l'une ni l'autre.
        $this->assertArrayNotHasKey('category_id', $fields->all());

        $pets = $this->flag('Animaux acceptés');
        [$borehole, $generator] = [$this->flag("Réserve d'eau / forage"), $this->flag('Groupe électrogène')];
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rule_flags' => [$pets], 'feature_flags' => [$borehole, $generator]]))->assertNoContent();
        $offer = Offer::query()->sole();
        // Les ids des cases cochées, sous le nom du champ.
        $this->assertSame([$pets], $offer->detail('rule_flags'));
        $this->assertSame([$borehole, $generator], $offer->detail('feature_flags'));
        $this->assertArrayNotHasKey('pets', $offer->details);

        // Modifier : les cases cochées d'après ce qui est enregistré ; décocher efface.
        $edit = collect($this->asUser($user)->getJson('/api/v1/forms/offer.offer?record='.$offer->getKey())->json('data.fields'))->keyBy('name');
        $this->assertSame([$pets], $edit['rule_flags']['default']);
        $this->assertSame([$borehole, $generator], $edit['feature_flags']['default']);
        // Une ancienne règle d'annulation gardée ne gêne pas l'enregistrement (contrat 2026-12-25-annulation-tardive).
        $offer->forceFill(['details' => [...$offer->details, 'cancellation' => 'strict']])->save();
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", $this->input($user, ['rule_flags' => [], 'feature_flags' => [$generator]]))->assertNoContent();
        $this->assertEmpty((array) $offer->fresh()->detail('rule_flags'));
        $this->assertSame([$generator], $offer->fresh()->detail('feature_flags'));

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rule_flags' => ['999999']]))->assertUnprocessable();
    }

    public function test_an_offer_has_its_own_contact_phone_and_no_email(): void
    {
        // Décision 2026-11-21-contact-offre : facultatif ; en E.164 ; vide, effacé. Plus d'e-mail de contact : envoyé, il
        // est ignoré (décision 2026-12-19-telephone-sans-email).
        $user = $this->member();
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['phone' => '0791234567', 'phone_country' => 'CH', 'email' => 'contact@example.test']))->assertNoContent();
        $offer = Offer::query()->sole();
        $this->assertSame(['+41791234567', null], [$offer->phone, $offer->email]);
        $fields = collect($this->asUser($user)->getJson('/api/v1/forms/offer.offer?record='.$offer->getKey())->json('data.fields'))->keyBy('name');
        $this->assertSame('CH', $fields['phone']['default']['country'] ?? null);

        $this->assertArrayNotHasKey('email', $fields->all());
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", $this->input($user, ['phone' => '', 'phone_country' => 'CH']))->assertNoContent();
        $this->assertNull($offer->fresh()->phone);
    }

    public function test_a_furnished_home_has_no_charges(): void
    {
        $user = $this->member();

        // Décision 2026-11-19-charges-meuble-surface-facultative.
        $fields = array_column($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.fields'), null, 'name');
        // Les charges : pour une location longue durée ou une colocation.
        $this->assertSame(['field' => 'rental_type', 'value' => 'long_term', 'values' => ['long_term', 'shared']], $fields['charges']['visible_when']);
        $this->assertFalse($fields['surface']['required']);
        $this->assertFalse($fields['rooms']['required']);

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rental_type' => 'furnished', 'charges' => '180']))->assertNoContent();
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rental_type' => 'long_term', 'charges' => '180', 'surface' => null, 'rooms' => null]))->assertNoContent();

        [$furnished, $unfurnished] = Offer::query()->orderBy('id')->get()->all();
        $this->assertNull($furnished->detail('charges'));
        $this->assertSame(180, $unfurnished->detail('charges'));
        $this->assertNull($unfurnished->detail('surface'));

        // Une colocation aussi : la condition admet toutes ses valeurs, pas la première seule.
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rental_type' => 'shared', 'charges' => '90']))->assertNoContent();
        $this->assertSame(90, Offer::query()->orderByDesc('id')->first()->detail('charges'));
    }

    public function test_an_unfurnished_home_has_a_deposit_and_rent_in_advance_in_months(): void
    {
        $user = $this->member();

        // Décision 2026-11-20-caution-avance-loyer.
        $fields = array_column($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.fields'), null, 'name');
        foreach (['deposit_months' => 'Caution', 'advance_months' => 'Avance de loyer'] as $name => $label) {
            $this->assertSame($label, $fields[$name]['label']);
            $this->assertSame('mois', $fields[$name]['suffix']);
            $this->assertFalse($fields[$name]['required']);
            $this->assertSame(['long_term', 'shared'], $fields[$name]['visible_when']['values']);
        }

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rental_type' => 'long_term', 'deposit_months' => '25']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('deposit_months');
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rental_type' => 'furnished', 'deposit_months' => '2', 'advance_months' => '3']))->assertNoContent();
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rental_type' => 'long_term', 'deposit_months' => '2', 'advance_months' => '3']))->assertNoContent();

        [$furnished, $unfurnished] = Offer::query()->orderBy('id')->get()->all();
        $this->assertNull($furnished->detail('deposit_months'));
        $this->assertSame(2, $unfurnished->detail('deposit_months'));
        $this->assertSame(3, $unfurnished->detail('advance_months'));
    }

    public function test_a_furnished_home_has_a_deposit_amount(): void
    {
        $user = $this->member();

        // Décision 2026-11-20-caution-meuble.
        $fields = array_column($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.fields'), null, 'name');
        $this->assertSame('Caution', $fields['deposit']['label']);
        // Un montant dans la devise du pays, sans unité de temps.
        $this->assertSame('CHF', $fields['deposit']['suffix']);
        $this->assertFalse($fields['deposit']['required']);
        $this->assertSame('furnished', $fields['deposit']['visible_when']['value']);

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rental_type' => 'furnished', 'deposit' => '150000']))->assertNoContent();
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rental_type' => 'long_term', 'deposit' => '150000']))->assertNoContent();

        [$furnished, $unfurnished] = Offer::query()->orderBy('id')->get()->all();
        $this->assertSame(150000, $furnished->detail('deposit'));
        $this->assertNull($unfurnished->detail('deposit'));
    }

    public function test_the_app_form_comes_in_the_5_steps_of_the_domain(): void
    {
        $user = $this->member();
        UserAddress::factory()->for($user)->create();

        // Décision 2026-11-19-contrat-formulaire-etapes-symbole-devise.
        $form = $this->asUser($user)->getJson('/api/v1/forms/offer.offer')->assertOk()->json('data');
        $steps = $form['steps'];
        // Titres centrés (décision 2026-11-19-alignement-titre-formulaire).
        $this->assertSame('center', $form['title_align']);
        // Décision 2026-11-19-etapes-formulaire-ordre-final.
        // L'étape 1 « Présentation » (décision 2026-11-19-etape-1-presentation), les photos en dernier
        // (décision 2026-11-19-contrat-champ-upload-photos).
        // « Règles » en 4e, puis « Informations » (décisions 2026-11-19-contrat-regles-informations et 2026-11-19-etape-informations).
        // Louer : « Prix et disponibilité » et « Règles » ; vendre : « Prix » (décision 2026-12-06-contrat-vente).
        $this->assertSame(['Présentation', 'Caractéristiques', 'Prix et disponibilité', 'Prix', 'Règles', 'Informations', 'Localisation', 'Photos'], array_column($steps, 'title'));
        $this->assertSame([
            // Sans catégorie créée, pas de champ « Catégorie ».
            ['property_type', 'rental_type', 'title', 'description'],
            ['surface', 'rooms', 'bedrooms', 'max_guests', 'bathrooms', 'kitchens', 'feature_flags', 'land_title'],
            ['price', 'charges', 'deposit_months', 'advance_months', 'deposit', 'weekly_discount', 'monthly_discount', 'min_days', 'cancel_days', 'available_from', 'show_taken_dates', 'status'],
            ['sale_price', 'negotiable', 'status'],
            ['check_in_from', 'check_out_until', 'rule_flags', 'documents'],
            ['informations'],
            ['street', 'zip', 'region', 'city', 'indication', 'arrival_instructions', 'address_visibility', 'phone'],
            ['photos'],
        ], array_column($steps, 'fields'));
        $this->assertSame([['field' => 'rental_type', 'value' => 'sale', 'values' => ['sale']]], $steps[3]['visible_when']);
        $this->assertSame(['long_term', 'furnished', 'shared'], $steps[4]['visible_when'][0]['values']);

        // « Suivant » : seule l'étape est vérifiée.
        $this->asUser($user)->postJson('/api/v1/forms/offer.offer/steps/1', ['property_type' => 'castle'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['property_type', 'title'])
            ->assertJsonMissingValidationErrors(['surface', 'rooms', 'price', 'street']);
        // Surface et pièces facultatives (décision 2026-11-19-charges-meuble-surface-facultative).
        $this->asUser($user)->postJson('/api/v1/forms/offer.offer/steps/1', ['property_type' => 'studio', 'rental_type' => 'long_term', 'title' => 'Studio'])->assertNoContent();
        // Le titre : 50 caractères au plus (décision 2026-11-25-titre-offre-50).
        $this->assertSame(50, collect($form['fields'])->firstWhere('name', 'title')['max_length']);
        $this->asUser($user)->postJson('/api/v1/forms/offer.offer/steps/1', ['property_type' => 'studio', 'rental_type' => 'long_term', 'title' => str_repeat('a', 51)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
        $this->asUser($user)->postJson('/api/v1/forms/offer.offer/steps/1', ['property_type' => 'studio', 'rental_type' => 'long_term', 'title' => str_repeat('a', 50)])->assertNoContent();
    }

    public function test_the_number_of_bedrooms_is_required(): void
    {
        // Décision 2026-11-20-chambres-obligatoires : 0 pour un studio.
        $user = $this->member();
        $fields = array_column($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.fields'), null, 'name');
        $this->assertTrue($fields['bedrooms']['required']);

        $input = $this->input($user);
        unset($input['bedrooms']);
        $this->asUser($user)->postJson('/api/v1/offers', $input)->assertUnprocessable()->assertJsonValidationErrors(['bedrooms']);
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['bedrooms' => '0']))->assertNoContent();
    }

    public function test_rules_and_information_are_optional_and_saved(): void
    {
        $user = $this->member();
        // Décision 2026-11-19-contrat-regles-informations.
        $fields = array_column($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.fields'), null, 'name');
        // Les heures d'arrivée et de départ, pour un meublé seulement (décision 2026-11-20-heures-arrivee-depart).
        foreach (['check_in_from', 'check_out_until'] as $name) {
            $this->assertSame(['furnished'], $fields[$name]['visible_when']['values']);
            $this->assertSame('06:00', $fields[$name]['options'][0]['value']);
        }

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, [
            'rental_type' => 'furnished', 'check_in_from' => '15:00', 'check_out_until' => '11:00', 'min_age' => '21', 'documents' => ['id_card', 'deposit'], 'rule_flags' => [$this->flag('Fumeurs acceptés')],
        ]))->assertNoContent();
        $offer = Offer::query()->sole();
        $this->assertSame(['15:00', '11:00'], [$offer->detail('check_in_from'), $offer->detail('check_out_until')]);
        // Plus d'âge minimum propre à l'offre (décision 2026-11-19-age-minimum-de-l-app).
        $this->assertNull($offer->detail('min_age'));
        $this->assertSame([$this->flag('Fumeurs acceptés')], $offer->detail('rule_flags'));

        // Valeurs inconnues ou hors limites refusées ; tout le reste est facultatif.
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['documents' => ['visa'], 'rule_flags' => ['maybe']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['documents.0', 'rule_flags.0']);
    }

    public function test_information_blocks_are_added_edited_and_removed_in_order(): void
    {
        $user = $this->member();
        // Décision 2026-11-19-contrat-offer-informations.
        $fields = array_column($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.fields'), null, 'name');
        $this->assertSame('repeater', $fields['informations']['type']);
        $this->assertSame(['id', 'title', 'description'], array_column($fields['informations']['repeater']['fields'], 'name'));
        $this->assertSame(10, $fields['informations']['repeater']['max_items']);

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['informations' => [
            ['title' => 'Arrivée', 'description' => "Clés chez le gardien.\nAppeler la veille."],
            ['title' => 'Parking', 'description' => 'Dans la cour.'],
        ]]))->assertNoContent();
        $offer = Offer::query()->sole();
        $this->assertSame(['Arrivée', 'Parking'], $offer->informations->map(fn ($information) => $information->getTranslation('title', 'fr'))->all());
        [$arrival, $parking] = $offer->informations->all();
        $arrival->setTranslation('title', 'en', 'Arrival')->save();

        // Le formulaire les reprend ; on modifie le premier, on retire le second, on en ajoute un.
        $defaults = array_column($this->asUser($user)->getJson("/api/v1/forms/offer.offer?record={$offer->getKey()}")->json('data.fields'), 'default', 'name');
        $this->assertSame([['id' => (string) $arrival->getKey(), 'title' => 'Arrivée', 'description' => "Clés chez le gardien.\nAppeler la veille."], ['id' => (string) $parking->getKey(), 'title' => 'Parking', 'description' => 'Dans la cour.']], $defaults['informations']);
        $photos = $offer->getMedia(Offer::PHOTOS)->pluck('uuid')->all();
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", $this->input($user, ['photos' => $photos, 'informations' => [
            ['title' => 'Animaux', 'description' => 'Non acceptés.'],
            ['id' => (string) $arrival->getKey(), 'title' => 'Arrivée tardive', 'description' => 'Après 22 h, prévenir.'],
        ]]))->assertNoContent();

        $informations = $offer->fresh()->informations;
        $this->assertSame(['Animaux', 'Arrivée tardive'], $informations->map(fn ($information) => $information->getTranslation('title', 'fr'))->all());
        // Le bloc modifié garde son anglais ; le retiré n'existe plus.
        $this->assertSame('Arrival', $informations[1]->getTranslation('title', 'en'));
        $this->assertNull($parking->fresh());

        // Titre et description obligatoires, 10 blocs au plus.
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['informations' => [['title' => '', 'description' => 'x']]]))
            ->assertUnprocessable()->assertJsonValidationErrors(['informations.0.title']);
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['informations' => array_fill(0, 11, ['title' => 'T', 'description' => 'D'])]))
            ->assertUnprocessable()->assertJsonValidationErrors(['informations']);
    }

    public function test_editing_asks_the_writing_language_prefills_and_saves_only_that_language(): void
    {
        // Décision 2026-11-19-contrat-langue-saisie-allemand.
        $user = $this->member();
        $form = $this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data');
        // À la création : pas d'étape « Langue ».
        $this->assertNotContains('content_locale', array_column($form['fields'], 'name'));

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['title' => 'Appartement lumineux', 'indication' => 'Portail bleu', 'informations' => [['title' => 'Arrivée', 'description' => 'Clés chez le gardien.']]]))->assertNoContent();
        $offer = Offer::query()->sole();
        $this->assertSame('fr', $offer->locale);
        $this->assertSame(['fr' => 'Appartement lumineux'], $offer->getTranslations('title'));

        // À l'édition : l'étape « Langue » en premier, l'état de chaque langue, un champ qui recharge.
        $form = $this->asUser($user)->getJson("/api/v1/forms/offer.offer?record={$offer->getKey()}")->json('data');
        $this->assertSame(['content_locale'], $form['steps'][0]['fields']);
        $this->assertSame('Langue', $form['steps'][0]['title']);
        $field = array_column($form['fields'], null, 'name')['content_locale'];
        $this->assertTrue($field['reloads']);
        $this->assertSame('fr', $field['default']);
        $this->assertSame(['Français — langue d\'origine', 'English — à traduire'], array_column($field['options'], 'label'));

        // « Suivant » sur l'étape « Langue » ne vérifie que la langue (étapes de l'offre modifiée).
        $this->asUser($user)->postJson("/api/v1/forms/offer.offer/steps/1?record={$offer->getKey()}", ['content_locale' => 'en'])->assertNoContent();
        $this->asUser($user)->postJson("/api/v1/forms/offer.offer/steps/1?record={$offer->getKey()}", ['content_locale' => 'xx'])
            ->assertUnprocessable()->assertJsonValidationErrors('content_locale');

        // L'anglais choisi : les textes sont pré-remplis avec l'original.
        $defaults = array_column($this->asUser($user)->getJson("/api/v1/forms/offer.offer?record={$offer->getKey()}&content_locale=en")->json('data.fields'), 'default', 'name');
        $this->assertSame('en', $defaults['content_locale']);
        $this->assertSame('Appartement lumineux', $defaults['title']);
        $this->assertSame('Arrivée', $defaults['informations'][0]['title']);
        $this->assertSame('Portail bleu', $defaults['indication']);

        // Enregistrer en anglais n'ajoute que l'anglais.
        $photos = $offer->getMedia(Offer::PHOTOS)->pluck('uuid')->all();
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", $this->input($user, [
            'content_locale' => 'en', 'photos' => $photos, 'title' => 'Bright flat', 'indication' => 'Blue gate', 'address_visibility' => 'always',
            'informations' => [['id' => $defaults['informations'][0]['id'], 'title' => 'Arrival', 'description' => 'Keys with the caretaker.']],
        ]))->assertNoContent();
        $offer->refresh();
        $this->assertSame(['fr' => 'Appartement lumineux', 'en' => 'Bright flat'], $offer->getTranslations('title'));
        $this->assertSame('fr', $offer->locale);
        $this->assertSame(['fr' => 'Arrivée', 'en' => 'Arrival'], $offer->informations->sole()->getTranslations('title'));
        // L'indication de l'adresse aussi, par langue (décision 2026-11-19-indication-traduisible).
        $this->assertSame(['fr' => 'Portail bleu', 'en' => 'Blue gate'], $offer->offerAddress->getTranslations('indication'));
        // Lue par un visiteur anglophone (la langue d'un compte connecté primerait).
        app('auth')->forgetGuards();
        $this->flushHeaders();
        $this->assertSame('Blue gate', $this->withHeader('Accept-Language', 'en')->getJson("/api/v1/offers/{$offer->getKey()}")->json('data.indication'));
        $this->assertSame('Portail bleu', $this->withHeader('Accept-Language', 'fr')->getJson("/api/v1/offers/{$offer->getKey()}")->json('data.indication'));
        $labels = array_column(array_column($this->asUser($user)->getJson("/api/v1/forms/offer.offer?record={$offer->getKey()}")->json('data.fields'), null, 'name')['content_locale']['options'], 'label');
        $this->assertSame('English — traduite', $labels[1]);

        // Une langue inconnue est refusée ; une app à une seule langue n'a pas d'étape.
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", $this->input($user, ['content_locale' => 'xx', 'photos' => $photos]))
            ->assertUnprocessable()->assertJsonValidationErrors('content_locale');
        config(['app.supported_locales' => ['fr']]);
        $this->assertNotContains('content_locale', array_column($this->asUser($user)->getJson("/api/v1/forms/offer.offer?record={$offer->getKey()}")->json('data.fields'), 'name'));
    }

    public function test_a_missing_text_shows_in_the_original_language_before_the_default_one(): void
    {
        // Décision 2026-11-19-contrat-langue-saisie-allemand : demandée, d'origine, par défaut, une autre.
        config(['app.supported_locales' => ['fr', 'en', 'de']]);
        $offer = Offer::factory()->create(['locale' => 'en', 'title' => ['fr' => 'Studio', 'en' => 'Studio flat'], 'details' => ['note' => ['fr' => 'Calme', 'en' => 'Quiet']]]);
        OfferInformation::factory()->for($offer)->create(['title' => ['fr' => 'Arrivée', 'en' => 'Arrival']]);

        $this->assertSame('Studio flat', $offer->getTranslation('title', 'de'));
        $this->assertSame('Studio', $offer->getTranslation('title', 'fr'));
        $this->assertSame('Quiet', $offer->detailIn('note', 'de'));
        $this->assertSame('Arrival', $offer->informations->sole()->getTranslation('title', 'de'));
        // Sans langue d'origine connue : la langue par défaut, comme avant.
        $offer->locale = null;
        $this->assertSame('Studio', $offer->getTranslation('title', 'de'));
    }

    public function test_the_region_is_required_comes_from_the_country_and_is_saved_on_the_address(): void
    {
        // Décision 2026-11-25-region-de-l-adresse.
        $user = $this->member();
        $swiss = (int) Country::query()->where('code', 'CH')->value('id');
        $vaud = Region::factory()->create(['country_id' => $swiss, 'name' => ['fr' => 'Vaud', 'en' => 'Vaud']]);
        Region::factory()->inactive()->create(['country_id' => $swiss]);
        // Une région d'un autre pays, inactif : l'espace des tests reste la Suisse seule.
        $elsewhere = Region::factory()->create(['country_id' => Country::factory()->create(['active' => false])->getKey()]);

        // Une liste cherchable, après la ville : les régions actives du pays.
        $fields = array_column($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.fields'), null, 'name');
        $this->assertTrue($fields['region']['searchable']);
        $this->assertTrue($fields['region']['required']);
        $this->assertSame('Vaud', collect($fields['region']['options'])->firstWhere('value', (string) $vaud->getKey())['label'] ?? null);
        // Sans nom de régions pour le pays : « Région » ; avec, le sien (décision 2026-11-25-region-label-partout).
        $this->assertSame('Région', $fields['region']['label']);
        Country::query()->whereKey($swiss)->firstOrFail()->setTranslations('region_label', ['fr' => 'Canton', 'en' => 'Canton', 'de' => 'Kanton'])->save();
        $this->assertSame('Canton', collect($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.fields'))->firstWhere('name', 'region')['label']);
        $this->assertSame('Canton', collect($this->asUser($user)->withHeader('X-Country', 'CH')->getJson('/api/v1/lists/offer.mine')->json('data.filters'))->firstWhere('name', 'region')['label']);
        $this->assertCount(1, $fields['region']['options']);

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['region' => null]))->assertJsonValidationErrors('region');
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['region' => (string) $elsewhere->getKey()]))->assertJsonValidationErrors('region');
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['region' => (string) $vaud->getKey()]))->assertNoContent();

        $this->assertSame($vaud->getKey(), Offer::query()->sole()->address->region_id);
    }

    public function test_a_member_puts_a_home_or_a_land_up_for_sale(): void
    {
        // Décisions 2026-12-06-contrat-vente et 2026-12-06-vente-type-offre : le type d'offre « Vente », un prix de vente
        // total, « Négociable » ; ni charges, ni disponibilité, ni règles.
        $user = $this->member();
        $sale = ['rental_type' => 'sale', 'price' => null, 'sale_price' => '45000000', 'negotiable' => true, 'charges' => null, 'available_from' => null];
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, $sale))->assertNoContent();
        $flat = Offer::query()->latest('id')->first();
        $this->assertSame(['45000000.00', 'sale', true, null], [$flat->price, $flat->detail('rental_type'), $flat->detail('negotiable'), $flat->detail('charges')]);
        $this->assertArrayNotHasKey('transaction', $flat->details);

        // Un terrain à vendre : sa surface et son titre foncier ; ni chambres, ni pièces.
        $land = ['property_type' => 'land', 'bedrooms' => null, 'rooms' => null, 'land_title' => 'yes', 'surface' => '500'];
        // La surface et le titre foncier d'un terrain sont obligatoires ; le type d'offre aussi (décisions
        // 2026-12-06-terrain-surface-titre-obligatoires et 2026-12-06-vente-type-offre).
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, [...$sale, ...$land, 'surface' => null, 'land_title' => null]))->assertJsonValidationErrors(['surface', 'land_title']);
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rental_type' => null]))->assertJsonValidationErrors('rental_type');
        // Un terrain : longue durée ou vente, ni meublée ni colocation.
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, [...$land, 'rental_type' => 'furnished']))->assertJsonValidationErrors('rental_type');
        $surface = collect($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.fields'))->firstWhere('name', 'surface');
        $this->assertSame([false, ['land']], [$surface['required'], $surface['required_when']['values']]);
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, [...$sale, ...$land]))->assertNoContent();
        $plot = Offer::query()->latest('id')->first();
        $this->assertSame(['land', 'yes', null, 500], [$plot->detail('property_type'), $plot->detail('land_title'), $plot->detail('bedrooms'), $plot->detail('surface')]);

        // La fiche : « Vente » dans le titre composé, « Prix de vente » et « Négociable », le titre foncier.
        $detail = $this->withHeader('Accept-Language', 'fr')->getJson("/api/v1/offers/{$plot->getKey()}")->assertOk()->json('data');
        $this->assertStringStartsWith('Vente · Terrain', (string) $detail['composed_title']);
        $this->assertSame('Prix de vente', $detail['price']['label']);
        $this->assertStringEndsWith(' · Négociable', $detail['price']['value']);
        $this->assertStringNotContainsString('/', $detail['price']['value']);
        $facts = collect($detail['facts'])->pluck('value', 'label');
        $this->assertSame('Oui', $facts['Titre foncier']);
        $this->assertArrayNotHasKey('Transaction', $facts->all());
        $this->assertFalse(collect($detail['sections'])->contains('key', 'rules'));
        // Même avec un âge minimum réglé : pas de « Règles » pour une vente (décision 2026-12-06-vente-sans-regles).
        Setting::current()->update(['minimum_age' => 18]);
        $again = $this->withHeader('Accept-Language', 'fr')->getJson("/api/v1/offers/{$plot->getKey()}")->assertOk()->json('data');
        $this->assertFalse(collect($again['sections'])->contains('key', 'rules'));
        $this->assertSame([], $again['rules']);
    }

    public function test_a_land_is_rented_long_term_only(): void
    {
        // Décision 2026-12-06-contrat-vente : un terrain loué, en longue durée seulement ; sa surface seule.
        $user = $this->member();
        $land = ['property_type' => 'land', 'bedrooms' => null, 'rooms' => null, 'charges' => null];
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, [...$land, 'rental_type' => 'furnished']))->assertJsonValidationErrors('rental_type');
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, [...$land, 'rental_type' => 'long_term']))->assertNoContent();
        $this->assertSame(['long_term', null], [Offer::query()->sole()->detail('rental_type'), Offer::query()->sole()->detail('bedrooms')]);

        $options = collect($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.fields'))->firstWhere('name', 'rental_type')['options'];
        $this->assertSame(['long_term' => true, 'furnished' => false, 'sale' => true, 'shared' => false], collect($options)->mapWithKeys(fn (array $option): array => [$option['value'] => in_array('land', $option['parents'], true)])->all());

        // Pas de « Règles » pour un terrain, même loué (décision 2026-12-06-terrain-sans-regles) : ni l'étape, ni ses liens
        // dans « Informations », ni la section de la fiche, même avec un âge minimum réglé.
        $rules = collect($this->asUser($user)->getJson('/api/v1/forms/offer.offer')->json('data.steps'))->firstWhere('title', 'Règles');
        $this->assertSame(['apartment', 'house', 'studio', 'room'], collect($rules['visible_when'])->firstWhere('field', 'property_type')['values']);
        $plot = Offer::query()->sole();
        $plot->update(['status' => 'published', 'published_at' => now()]);
        $steps = collect($this->asUser($user)->getJson("/api/v1/auth/me/menu/offer.{$plot->getKey()}.info")->json('data'))->pluck('label');
        $this->assertNotContains('Règles', $steps->all());
        $this->assertContains('Prix et disponibilité', $steps->all());
        Setting::current()->update(['minimum_age' => 18]);
        $this->assertFalse(collect($this->withHeader('Accept-Language', 'fr')->getJson("/api/v1/offers/{$plot->getKey()}")->json('data.sections'))->contains('key', 'rules'));
    }

    public function test_a_member_adds_a_home_with_its_attributes(): void
    {
        $user = $this->member();

        // Le type de location est obligatoire (décision 2026-11-20-contrat-type-de-location).
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rental_type' => null]))->assertJsonValidationErrors('rental_type');
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rental_type' => 'castle']))->assertJsonValidationErrors('rental_type');

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user))->assertNoContent();

        $offer = Offer::query()->sole();
        $this->assertTrue($offer->user->is($user));
        $this->assertSame(OfferStatusEnum::PUBLISHED, $offer->status);
        $this->assertNotNull($offer->published_at);
        $this->assertSame('1850.00', $offer->price);
        $this->assertSame('CHF', $offer->currency);
        $this->assertSame('apartment', $offer->detail('property_type'));
        $this->assertSame('furnished', $offer->detail('rental_type'));
        $this->assertSame(3.5, $offer->detail('rooms'));
        $this->assertSame(64, $offer->detail('surface'));
    }

    public function test_only_an_identified_member_adds_an_offer_and_only_their_offers_are_seen(): void
    {
        // Décision 2026-11-29-offres-des-membres-identifies.
        $user = $this->member();
        $user->forceFill(['identified_at' => null])->save();

        // Pas encore identifié : l'ajout est refusé, et l'entrée du menu ⋮ de « Mes offres » ouvre l'identification
        // (décision 2026-12-02-mes-offres-ajouter-en-menu).
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user))->assertForbidden();
        // Plus de « Tarifs » : il est dans « Espace annonceur » (décision 2026-12-14-tarifs-espace-annonceur).
        // Le « + » de la barre (décision 2026-12-19-mes-packs-icone-plus) : l'identification, dans sa modale.
        $this->assertSame(
            ['key' => 'add', 'label' => 'Identifiez-vous pour ajouter', 'icon' => ['ios' => 'plus', 'android' => 'add'], 'form' => ['form' => 'auth.identity', 'record' => ''], 'opens_in' => 'modal'],
            $this->asUser($user)->withHeader('X-Country', 'CH')->getJson('/api/v1/lists/offer.mine')->json('data.bar_action'),
        );

        // Identifié : il ajoute ; sans abonnement, pas de période, pas encore affichée, « Prolonger » s'offre (décision
        // 2026-12-05-sans-abonnement-gratuit).
        $user->forceFill(['identified_at' => now()])->save();
        $this->app['auth']->forgetGuards();
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user))->assertNoContent();
        $offer = Offer::query()->sole();
        $this->assertSame([null, null], [$offer->fresh()->starts_at, $offer->fresh()->expires_at]);
        $this->assertFalse($offer->fresh()->isVisibleToOthers());
        $this->assertTrue($offer->fresh()->canExtendDisplay());
        // Sans pack, pas de période : ni visible, ni dans les requêtes (décision 2026-12-17-periode-lue-sur-le-pack).
        $this->assertFalse(Offer::query()->visibleToOthers()->whereKey($offer->getKey())->exists());
        // Dans un pack en cours, elle en prend la période et elle est visible des autres.
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $offer->country_id, 'months' => 1, 'max_items' => 1]);
        $pack = SubscriptionPack::query()->create(['type' => 'offer', 'user_id' => $user->getKey(), 'country_id' => $offer->country_id, 'subscription_id' => $plan->getKey(), 'max_items' => 1, 'starts_at' => today(), 'expires_at' => today()->addMonth()]);
        $offer->fresh()->joinPack($pack);
        $this->assertTrue($offer->fresh()->isVisibleToOthers());
        $this->assertSame([today()->toDateString(), today()->addMonth()->toDateString()], [$offer->fresh()->starts_at->toDateString(), $offer->fresh()->expires_at->toDateString()]);

        // Identification retirée : l'offre reste visible des autres (décision 2026-12-19-annonce-auteur-non-identifie).
        $user->forceFill(['identified_at' => null])->save();
        $this->app['auth']->forgetGuards();
        $this->assertTrue($offer->fresh()->isVisibleToOthers());
        $this->assertTrue(Offer::query()->visibleToOthers()->whereKey($offer->getKey())->exists());
        $this->assertSame([(string) $offer->getKey()], collect($this->asUser($user)->withHeader('X-Country', 'CH')->getJson('/api/v1/lists/offer.mine')->json('data.items'))->pluck('id')->all());
    }

    public function test_attributes_are_validated_by_the_domain_schema(): void
    {
        $user = $this->member();

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['surface' => '-3', 'property_type' => 'castle', 'price' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['surface', 'property_type', 'price']);
    }

    public function test_contact_details_are_allowed_in_an_offer(): void
    {
        $user = $this->member();

        // Le propriétaire paiera pour publier : ses coordonnées sont permises (décision 2026-11-19-modele-proprietaire-payant).
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['title' => 'Studio, appelez le 699 12 34 56', 'description' => 'Plus de photos sur WhatsApp']))->assertNoContent();
        $this->assertSame('Studio, appelez le 699 12 34 56', Offer::query()->sole()->getTranslation('title', 'fr'));
    }

    public function test_an_existing_address_is_reused_otherwise_created_never_in_the_account(): void
    {
        $user = $this->member();
        $existing = Address::query()->create(['region_id' => $this->regionOf((int) Country::query()->where('code', 'CH')->value('id')), 'street' => 'Rue du Lac 4', 'zip' => '1200', 'city' => 'Genève']);

        // Décision 2026-11-19-contrat-adresse-offre-recherche : même empreinte (casse, espaces), même adresse.
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['street' => '  rue du lac 4 ', 'city' => 'GENÈVE']))->assertNoContent();
        $this->assertTrue(Offer::query()->latest('id')->first()->address->is($existing));

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['street' => 'Chemin Neuf 1', 'zip' => '', 'city' => 'Nyon']))->assertNoContent();
        $created = Offer::query()->latest('id')->first()->address;
        $this->assertSame(['Chemin Neuf 1', '', 'Nyon'], [$created->street, $created->zip, $created->city]);
        $this->assertSame(2, Address::query()->count());
        // Le carnet du compte n'est ni lu ni rempli.
        $this->assertSame(0, $user->addresses()->count());

        // Rue et ville obligatoires.
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['street' => '', 'city' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['street', 'city']);
    }

    public function test_each_offer_has_its_own_indication_on_a_shared_address(): void
    {
        $user = $this->member();

        // Décision 2026-11-19-contrat-adresse-offre-table : l'adresse est partagée, l'indication non.
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['indication' => ' Portail bleu, 2e étage ']))->assertNoContent();
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['indication' => '']))->assertNoContent();
        [$first, $second] = Offer::query()->with('offerAddress')->orderBy('id')->get()->all();

        $this->assertSame($first->offerAddress->address_id, $second->offerAddress->address_id);
        $this->assertSame(1, Address::query()->count());
        $this->assertSame('Portail bleu, 2e étage', $first->offerAddress->indication);
        $this->assertSame([], $second->offerAddress->getTranslations('indication'));
        $this->assertSame('Portail bleu, 2e étage', array_column($this->asUser($user)->getJson("/api/v1/forms/offer.offer?record={$first->getKey()}")->json('data.fields'), 'default', 'name')['indication']);
        $this->assertSame('Portail bleu, 2e étage', $this->getJson("/api/v1/offers/{$first->getKey()}")->json('data.indication'));
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['indication' => str_repeat('a', 501)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('indication');
        // La description : 1000 caractères au plus (décision 2026-12-18-description-offre-1000).
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['description' => str_repeat('a', 1001)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('description');
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['description' => str_repeat('a', 1000)]))->assertSuccessful();
    }

    public function test_editing_moves_the_offer_address_keeps_or_clears_the_indication(): void
    {
        $user = $this->member();
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['indication' => 'Portail bleu']))->assertNoContent();
        $offer = Offer::query()->sole();
        $shared = $offer->address;
        $input = $this->input($user);
        unset($input['indication']);

        // Sans le champ envoyé : l'indication reste ; une autre adresse : la ligne la suit, l'ancienne adresse est intacte.
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", [...$input, 'street' => 'Chemin Neuf 1', 'city' => 'Nyon'])->assertNoContent();
        $offer->refresh();
        $this->assertSame('Chemin Neuf 1', $offer->address->street);
        $this->assertSame('Portail bleu', $offer->offerAddress->indication);
        $this->assertSame(1, OfferAddress::query()->count());
        $this->assertNotNull($shared->fresh());

        // Un champ vide retire l'indication (les photos déjà enregistrées sont renvoyées).
        $photos = $offer->getMedia(Offer::PHOTOS)->pluck('uuid')->all();
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", [...$input, 'photos' => $photos, 'indication' => ''])->assertNoContent();
        $this->assertSame([], $offer->offerAddress()->sole()->getTranslations('indication'));

        // Supprimer l'adresse retire la ligne, pas l'offre.
        $offer->fresh()->address->delete();
        $this->assertSame(0, OfferAddress::query()->count());
        $this->assertNotNull($offer->fresh());
    }

    public function test_street_suggestions_serve_only_street_zip_city_and_region_of_the_country(): void
    {
        $user = $this->member();
        $switzerland = Country::query()->where('code', 'CH')->value('id');
        foreach (['Rue du Lac 4', 'Rue du Lac 10', 'Avenue de la Gare'] as $street) {
            Address::query()->create(['region_id' => $this->regionOf((int) $switzerland), 'street' => $street, 'zip' => '1200', 'city' => 'Genève']);
        }
        Address::query()->create(['region_id' => $this->regionOf((int) Country::factory()->create(['code' => 'FR'])->getKey()), 'street' => 'Rue du Lac 99', 'zip' => '75000', 'city' => 'Paris']);

        $this->getJson('/api/v1/addresses/suggestions?q=lac')->assertUnauthorized();
        $this->assertSame([], $this->asUser($user)->withHeader('X-Country', 'CH')->getJson('/api/v1/addresses/suggestions?q=la')->assertOk()->json('data'));

        $suggestions = $this->asUser($user)->withHeader('X-Country', 'CH')->getJson('/api/v1/addresses/suggestions?q=du lac')->assertOk()->json('data');
        $this->assertSame(['Rue du Lac 10', 'Rue du Lac 4'], array_column($suggestions, 'value'));
        $this->assertSame(['value' => 'Rue du Lac 4', 'label' => 'Rue du Lac 4 — 1200 Genève', 'fill' => ['zip' => '1200', 'city' => 'Genève', 'region' => (string) $this->regionOf((int) $switzerland)]], $suggestions[1]);

        // Au plus 10.
        foreach (range(1, 12) as $number) {
            Address::query()->create(['region_id' => $this->regionOf((int) $switzerland), 'street' => "Chemin des Pins {$number}", 'zip' => '1260', 'city' => 'Nyon']);
        }
        $this->assertCount(10, $this->asUser($user)->withHeader('X-Country', 'CH')->getJson('/api/v1/addresses/suggestions?q=pins')->json('data'));
    }

    public function test_an_account_without_the_member_role_cannot_add(): void
    {
        $user = User::factory()->create();

        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user))->assertForbidden();
        $this->asUser($user)->getJson('/api/v1/lists/offer.mine')->assertOk()->assertJsonPath('data.create', null);
    }

    public function test_the_list_shows_my_offers_only_with_status_and_price(): void
    {
        $user = $this->member();
        $mine = Offer::factory()->for($user)->create(['title' => 'Studio', 'status' => 'published', 'price' => '900']);
        Offer::factory()->create(['title' => 'Autre']);

        $data = $this->asUser($user)->getJson('/api/v1/lists/offer.mine')->assertOk()
            ->assertJsonPath('data.title', 'Mes annonces')
            // « Ajouter » dans le menu ⋮ de la barre du haut, plus de bouton en bas (décision
            // 2026-12-02-mes-offres-ajouter-en-menu) : la page du formulaire.
            ->assertJsonPath('data.create', null)
            ->assertJsonPath('data.footer', null)
            // Le « + » de la barre, l'annonce en page (décision 2026-12-19-mes-packs-icone-plus).
            ->assertJsonPath('data.bar_action.label', 'Ajouter une annonce')
            ->assertJsonPath('data.bar_action.form.form', 'offer.offer')
            ->assertJsonPath('data.bar_action.opens_in', 'page')
            ->assertJsonMissingPath('data.header_actions')
            // La barre du bas : « Mes offres » et les messages de ses offres (décisions 2026-12-02-barre-mes-offres et
            // 2026-12-09-sans-notifications-execution).
            ->assertJsonPath('data.section_tabs.0.list', 'offer.mine')
            // Puis le calendrier de toutes ses offres (décision 2026-12-02-calendrier-mes-offres).
            ->assertJsonPath('data.section_tabs.1', [
                'key' => 'calendar', 'label' => 'Calendrier', 'icon' => ['ios' => 'calendar', 'android' => 'event'],
                'screen' => 'calendar', 'endpoint' => '/v1/my-offers/calendar', 'filter' => [],
            ])
            ->assertJsonPath('data.section_tabs.2', [
                'key' => 'messages', 'label' => 'Messages', 'icon' => ['ios' => 'bubble.left.and.bubble.right', 'android' => 'forum'],
                'list' => 'offer.messages', 'filter' => [], 'dot' => false,
            ])
            // Plus de menu ⋮ : les actions sont sur la page de l'offre (décision 2026-12-12-mes-offres-non-lus-en-rond).
            ->assertJsonPath('data.menu', false)
            ->assertJsonPath('data.search', 'Rechercher…')
            ->json('data.items');

        $this->assertCount(1, $data);
        $this->assertSame((string) $mine->getKey(), $data[0]['id']);
        // Le nombre, sous les filtres (décision 2026-11-22-listes-nombre-en-tete).
        $this->assertSame(['title' => '1 annonce', 'subtitle' => null], $this->asUser($user)->getJson('/api/v1/lists/offer.mine')->json('data.heading'));
        // En titre, la ligne du type ; dessous, le titre saisi (décision 2026-11-21-cartes-titre-compose-en-tete).
        // Le titre saisi en tête, la ligne du type dessous (décision 2026-12-12-mes-offres-titre-saisi-en-tete).
        $this->assertSame(OfferCardTitle::of($mine->fresh(), 'fr'), [$data[0]['title'], $data[0]['subtitle']]);
        // Statut, détails et prix en gras ; le titre saisi en sous-titre s'il diffère.
        // Le statut en pastille verte ; plus dans la ligne en gras (décision 2026-11-19-statut-carte-logement).
        // Sur la photo, à la place du cœur (décision 2026-11-21-statut-a-la-place-du-coeur).
        // Deux pastilles (décision 2026-12-05-deux-pastilles) : son statut seul sur la photo ; publiée, son affichage à
        // côté, la période de la fabrique (comme après un abonnement validé), en vert.
        $this->assertSame(['label' => 'Publiée', 'tone' => 'success', 'on_image' => true, 'position' => 'left'], $data[0]['tag']);
        $this->assertSame(['label' => 'Expire le '.today()->addMonths(3)->locale('fr')->isoFormat('ll'), 'tone' => 'success'], $data[0]['second_tag']);
        $this->assertNull($data[0]['favorite']);
        $this->assertStringNotContainsString('Publiée', $data[0]['highlight']);
        $this->assertStringContainsString('900', $data[0]['highlight']);
        // La carte ouvre la page de l'offre, sans menu ni « Éditer » : tout est sur la page (décision 2026-12-05-page-offre).
        $this->assertSame("/pages/offer.{$mine->getKey()}", $data[0]['link']);
        $this->assertSame([], $data[0]['actions']);
        $this->assertNull($data[0]['delete']);
        $this->assertNull($data[0]['edit']);
        // « Supprimer » est un lien rouge en bas de la page, qui ouvre son formulaire (« lien supprimer en rouge en bas faire
        // la même chose pour supprimer une offre avec un formulaire »).
        $page = $this->asUser($user)->getJson("/api/v1/auth/me/menu/offer.{$mine->getKey()}")->assertOk()->json();
        $menu = collect($page['menu'])->keyBy('key');
        $this->assertSame(['Voir', "/offers/{$mine->getKey()}"], [$menu['public']['label'], $menu['public']['link']]);
        $this->assertSame(['Supprimer', 'offer.delete', true], [collect($page['data'])->last()['label'], collect($page['data'])->last()['form'], collect($page['data'])->last()['destructive']]);
    }

    public function test_a_published_offer_shows_until_when_in_its_status(): void
    {
        $user = $this->member();
        // Décision 2026-12-03-offre-publiee-jusqu-au : publiée, sa fin dans la pastille d'affichage (décision
        // 2026-12-05-deux-pastilles) ; autre statut, sans elle ; plus de date dans la ligne.
        Offer::factory()->for($user)->create(['title' => 'A', 'status' => 'published', 'expires_at' => '2027-06-30 12:00:00']);
        Offer::factory()->for($user)->create(['title' => 'B', 'status' => 'published', 'expires_at' => now()->subDay()->setDate(2026, 1, 2)]);
        Offer::factory()->for($user)->create(['title' => 'C', 'status' => 'draft', 'expires_at' => '2027-06-30 12:00:00']);
        // Les 7 derniers jours, un compte à rebours (décision 2026-12-03-statut-compte-a-rebours).
        Offer::factory()->for($user)->create(['title' => 'D', 'status' => 'published', 'expires_at' => today()->addDays(3)]);
        Offer::factory()->for($user)->create(['title' => 'E', 'status' => 'published', 'expires_at' => today()]);

        $items = collect($this->asUser($user)->getJson('/api/v1/lists/offer.mine')->assertOk()->json('data.items'))->keyBy('title');

        // Deux pastilles (décision 2026-12-05-deux-pastilles) : le statut seul ; publiée, son affichage à côté.
        $this->assertSame(['Publiée', 'Publiée', 'Brouillon', 'Publiée', 'Publiée'], array_map(fn (string $title): string => $items[$title]['tag']['label'], ['A', 'B', 'C', 'D', 'E']));
        $this->assertSame(['label' => 'Expire le 30 juin 2027', 'tone' => 'success'], $items['A']['second_tag']);
        // Échue : « Expirée le … », en gris (décision 2026-12-03-mes-offres-periode-affichage).
        $this->assertSame(['label' => 'Expirée le 2 janv. 2026', 'tone' => 'neutral'], $items['B']['second_tag']);
        // Un brouillon : pas de seconde pastille, même avec des dates.
        $this->assertNull($items['C']['second_tag']);
        $this->assertSame(['label' => 'Expire dans 3 jours', 'tone' => 'success'], $items['D']['second_tag']);
        $this->assertSame(['label' => "Expire aujourd'hui", 'tone' => 'success'], $items['E']['second_tag']);
        foreach (['A', 'B', 'C'] as $title) {
            $this->assertStringNotContainsString('Payé', (string) $items[$title]['highlight']);
            $this->assertStringNotContainsString('Paiement', (string) $items[$title]['highlight']);
        }
    }

    public function test_editing_prefills_and_updates_my_offer(): void
    {
        $user = $this->member();
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['feature_flags' => [$this->flag('Wifi'), $this->flag('Parking')]]))->assertNoContent();
        $offer = Offer::query()->sole();

        $fields = array_column($this->asUser($user)->getJson("/api/v1/forms/offer.offer?record={$offer->getKey()}")->assertOk()
            ->assertJsonPath('data.submit.method', 'PATCH')
            ->json('data.fields'), 'default', 'name');
        $this->assertSame('Appartement lumineux', $fields['title']);
        $this->assertSame('apartment', $fields['property_type']);
        // Les équipements choisis, tous cochés (une liste n'est pas une traduction).
        $this->assertSame([$this->flag('Wifi'), $this->flag('Parking')], $fields['feature_flags']);
        // L'adresse de l'offre, préremplie.
        $this->assertSame(['Rue du Lac 4', '1200', 'Genève'], [$fields['street'], $fields['zip'], $fields['city']]);

        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", $this->input($user, ['title' => 'Grand 3,5 pièces', 'surface' => '70']))->assertNoContent();

        $this->assertSame('Grand 3,5 pièces', $offer->fresh()->title);
        $this->assertSame(70, $offer->fresh()->detail('surface'));
    }

    public function test_another_account_offer_is_404_and_removing_is_soft(): void
    {
        $user = $this->member();
        $other = Offer::factory()->create();
        $mine = Offer::factory()->for($user)->create();

        $this->asUser($user)->getJson("/api/v1/forms/offer.offer?record={$other->getKey()}")->assertNotFound();
        $this->asUser($user)->patchJson("/api/v1/offers/{$other->getKey()}", $this->input($user))->assertNotFound();
        $this->asUser($user)->deleteJson("/api/v1/offers/{$other->getKey()}")->assertNotFound();

        $this->asUser($user)->deleteJson("/api/v1/offers/{$mine->getKey()}")->assertNoContent();
        $this->assertSoftDeleted($mine);
        $this->assertNotNull($other->fresh());
    }

    public function test_an_accepted_booking_locks_the_status_and_the_removal(): void
    {
        // Contrat 2026-12-23-supprimer-ou-archiver-une-annonce.
        $user = $this->member();
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user))->assertNoContent();
        $offer = Offer::query()->sole();
        $accepted = Booking::factory()->for($offer)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(5), 'check_out' => today()->addDays(7)]);

        // Brouillon ou archivé : refusé, sur le champ « Statut » ; retirer : refusé ; plus de « Retirer » sur la fiche.
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", $this->input($user, ['status' => 'draft']))
            ->assertUnprocessable()->assertJsonValidationErrors(['status' => 'Cette annonce a une réservation acceptée']);
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", $this->input($user, ['status' => 'archived']))->assertUnprocessable();
        $this->asUser($user)->deleteJson("/api/v1/offers/{$offer->getKey()}")->assertForbidden()
            ->assertJsonPath('message', 'Cette annonce a une réservation acceptée : elle ne peut être ni supprimée ni archivée avant la fin du séjour ou de la visite. Pas encore commencée, la réservation peut d\'abord être annulée depuis sa page.');
        $this->assertNull($this->asUser($user)->getJson("/api/v1/offers/{$offer->getKey()}")->json('data.delete'));
        // Le reste se modifie, statut inchangé.
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", $this->input($user, ['title' => 'Nouveau titre']))->assertNoContent();
        $this->assertSame(OfferStatusEnum::PUBLISHED, $offer->fresh()->status);

        // Un logement passé en brouillon avant la règle revient toujours à « Publiée ».
        $offer->update(['status' => OfferStatusEnum::DRAFT]);
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", $this->input($user, ['status' => 'published']))->assertNoContent();
        $this->assertSame(OfferStatusEnum::PUBLISHED, $offer->fresh()->status);

        // Terminée, refusée, annulée ou expirée : libre ; en attente aussi, elle est refusée.
        $accepted->update(['status' => BookingStatusEnum::COMPLETED]);
        $pending = Booking::factory()->for($offer)->create(['check_in' => today()->addDays(5), 'check_out' => today()->addDays(7)]);
        Booking::factory()->for($offer)->status(BookingStatusEnum::PENDING)->create(['check_in' => today()->subDays(3), 'check_out' => today()->subDay()]);
        $this->asUser($user)->patchJson("/api/v1/offers/{$offer->getKey()}", $this->input($user, ['status' => 'draft']))->assertNoContent();
        $this->assertSame(OfferStatusEnum::DRAFT, $offer->fresh()->status);
        $this->assertSame(BookingStatusEnum::REFUSED, $pending->fresh()->status);
        $this->asUser($user)->deleteJson("/api/v1/offers/{$offer->getKey()}")->assertNoContent();
    }

    public function test_the_menu_publishes_a_draft_and_unpublishes_a_home_without_accepted_booking(): void
    {
        // Décision 2026-11-23-publier-depublier-menu.
        $user = $this->member();
        $draft = Offer::factory()->for($user)->create(['status' => OfferStatusEnum::DRAFT]);
        $published = Offer::factory()->for($user)->create(['status' => OfferStatusEnum::PUBLISHED]);
        $locked = Offer::factory()->for($user)->create(['status' => OfferStatusEnum::PUBLISHED]);
        Booking::factory()->for($locked)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(5), 'check_out' => today()->addDays(7)]);
        $archived = Offer::factory()->for($user)->create(['status' => OfferStatusEnum::ARCHIVED]);

        // Le menu ⋮ de la page de l'offre (décision 2026-12-05-page-offre) : « Publier » sur le brouillon, « Dépublier » sur
        // le publié sans réservation acceptée, rien sinon.
        $menus = [];
        foreach ([$draft, $published, $locked, $archived] as $offer) {
            $menus[(string) $offer->getKey()] = $this->asUser($user)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->assertOk()->json('menu');
        }
        $labels = fn (Offer $offer): array => array_column($menus[(string) $offer->getKey()], 'label');
        $this->assertContains('Publier', $labels($draft));
        $this->assertNotContains('Dépublier', $labels($draft));
        $this->assertContains('Dépublier', $labels($published));
        $this->assertNotContains('Publier', $labels($published));
        foreach ([$locked, $archived] as $offer) {
            $this->assertEmpty(array_intersect(['Publier', 'Dépublier'], $labels($offer)));
        }
        $publish = collect($menus[(string) $draft->getKey()])->firstWhere('label', 'Publier');
        $this->assertSame(['POST', "/v1/offers/{$draft->getKey()}/publish", "Annonce publiée. Ne demandez aucun paiement avant l'arrivée."], [$publish['method'], $publish['endpoint'], $publish['success']['message']]);

        // Les envois.
        $this->asUser($user)->postJson("/api/v1/offers/{$draft->getKey()}/publish")->assertNoContent();
        $this->assertSame(OfferStatusEnum::PUBLISHED, $draft->fresh()->status);
        $this->assertNotNull($draft->fresh()->published_at);
        $this->asUser($user)->postJson("/api/v1/offers/{$published->getKey()}/unpublish")->assertNoContent();
        $this->assertSame(OfferStatusEnum::DRAFT, $published->fresh()->status);

        // Refusés : une réservation acceptée, une archivée, déjà au bon statut, l'offre d'un autre.
        $this->asUser($user)->postJson("/api/v1/offers/{$locked->getKey()}/unpublish")->assertForbidden()
            ->assertJsonPath('message', __('offer::offer.accepted_locked'));
        $this->asUser($user)->postJson("/api/v1/offers/{$archived->getKey()}/publish")->assertForbidden();
        $this->asUser($user)->postJson("/api/v1/offers/{$archived->getKey()}/unpublish")->assertForbidden();
        $this->asUser($user)->postJson("/api/v1/offers/{$draft->getKey()}/publish")->assertForbidden();
        // Un autre compte : le garde oublie le précédent, comme entre deux vraies requêtes.
        $this->app['auth']->forgetGuards();
        $this->asUser($this->member())->postJson("/api/v1/offers/{$draft->getKey()}/unpublish")->assertNotFound();
        $this->assertSame(OfferStatusEnum::PUBLISHED, $locked->fresh()->status);
    }

    public function test_searching_my_offers_by_title(): void
    {
        $user = $this->member();
        Offer::factory()->for($user)->create(['title' => 'Studio au centre']);
        $loft = Offer::factory()->for($user)->create(['title' => 'Loft 100% rénové']);

        $items = $this->asUser($user)->getJson('/api/v1/lists/offer.mine?search=100%25')->assertOk()->json('data.items');

        $this->assertSame([(string) $loft->getKey()], array_column($items, 'id'));
    }

    public function test_the_maximum_of_guests_is_kept_for_a_furnished_home_only(): void
    {
        // Contrat 2026-12-28-maximum-de-voyageurs : facultatif, et sans effet pour une autre location.
        $user = $this->member();
        foreach ([['furnished', '4', 4], ['furnished', null, null], ['long_term', '4', null]] as [$rental, $max, $kept]) {
            $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['rental_type' => $rental, 'max_guests' => $max]))->assertNoContent();
            $this->assertSame($kept, Offer::query()->latest('id')->firstOrFail()->detail('max_guests'), $rental.' '.$max);
        }
        $this->asUser($user)->postJson('/api/v1/offers', $this->input($user, ['max_guests' => '21']))->assertUnprocessable()->assertJsonValidationErrors(['max_guests']);
    }
}
