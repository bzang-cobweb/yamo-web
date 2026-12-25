<?php

namespace Modules\Offer\Tests\Feature\Filament;

use Bza\Form\Filament\FieldComponent;
use Filament\Forms\Components\CheckboxList;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Factories\OfferFactory;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Filament\Resources\OfferCategoryResource;
use Modules\Offer\Filament\Resources\OfferCategoryResource\Pages\CreateOfferCategory;
use Modules\Offer\Filament\Resources\OfferResource;
use Modules\Offer\Filament\Resources\OfferResource\Pages\CreateOffer;
use Modules\Offer\Filament\Resources\OfferResource\Pages\EditOffer;
use Modules\Offer\Filament\Resources\OfferResource\Pages\ListOffers;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferCategory;

/**
 * Offres et catégories dans le back-office, domaine « location » (décision
 * 2026-11-18-offres-et-domaines).
 */
class OfferResourceTest extends AuthFilamentTestCase
{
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
    }

    public function test_without_offers_permission_or_without_domain_there_is_no_access(): void
    {
        $this->actingAsUserWith();
        $this->get(OfferResource::getUrl('index'))->assertForbidden();

        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS);
        config(['offer.domain' => null]);
        $this->assertFalse(OfferResource::canAccess());
        $this->assertFalse(OfferCategoryResource::canAccess());
    }

    public function test_the_admin_role_lists_and_filters_all_offers_including_removed_ones(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleEnum::ADMIN);
        $this->actingAs($admin);
        $published = Offer::factory()->create(['status' => 'published']);
        $draft = Offer::factory()->create(['status' => 'draft']);
        $removed = Offer::factory()->create();
        $removed->delete();

        $this->get(OfferResource::getUrl('index'))->assertOk()->assertSee('Annonces');

        Livewire::test(ListOffers::class)
            ->assertCanSeeTableRecords([$published, $draft])
            ->filterTable('status', 'published')
            ->assertCanSeeTableRecords([$published])
            ->assertCanNotSeeTableRecords([$draft])
            ->resetTableFilters()
            ->filterTable('trashed', true)
            ->assertCanSeeTableRecords([$removed]);
    }

    public function test_creating_an_offer_with_its_domain_attributes(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::CREATE_OFFERS);
        $owner = User::factory()->create();
        $address = Address::factory()->create();

        Livewire::test(CreateOffer::class)
            ->fillForm([
                'user_id' => $owner->getKey(),
                'status' => 'published',
                'title.fr' => 'Maison avec jardin',
                'title.en' => 'House with a garden',
                'price' => '2400',
                'offerAddress.address_id' => $address->getKey(),
                'offerAddress.indication.fr' => 'Portail vert',
                'category_id' => (string) OfferCategory::query()->withSlug('long-term')->value('id'),
                'details.property_type' => 'house',
                'details.rental_type' => 'long_term',
                'details.surface' => '120',
                'details.rooms' => '5.5',
                'details.bedrooms' => '3',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $offer = Offer::query()->sole();
        $this->assertTrue($offer->user->is($owner));
        $this->assertSame('house', $offer->detail('property_type'));
        $this->assertSame(['fr' => 'Maison avec jardin', 'en' => 'House with a garden'], $offer->getTranslations('title'));
        $this->assertSame(5.5, $offer->detail('rooms'));
        $this->assertSame('CHF', $offer->currency);
        $this->assertNotNull($offer->published_at);
        $this->assertTrue($offer->address->is($address));
        $this->assertSame(['fr' => 'Portail vert'], $offer->offerAddress->getTranslations('indication'));
    }

    public function test_the_cancel_rule_is_one_day_by_default_for_a_furnished_home_only(): void
    {
        // Décision 2026-12-25-regle-d-annulation-en-jours : une annonce d'avant le champ s'ouvre à 1 ; vidé, il est refusé.
        $admin = User::factory()->create();
        $admin->assignRole(RoleEnum::SUPER_ADMIN);
        $this->actingAs($admin);
        $furnished = Offer::factory()->create(['details' => ['property_type' => 'studio', 'rental_type' => 'furnished', 'bedrooms' => 0]]);
        Livewire::test(EditOffer::class, ['record' => $furnished->getKey()])
            ->assertSet('data.details.cancel_days', 1)
            ->fillForm(['details.cancel_days' => null])
            ->call('save')
            ->assertHasFormErrors(['details.cancel_days' => 'required']);
        $rent = Offer::factory()->create(['details' => ['property_type' => 'studio', 'rental_type' => 'long_term', 'bedrooms' => 0]]);
        Livewire::test(EditOffer::class, ['record' => $rent->getKey()])->assertFormFieldIsHidden('details.cancel_days');
    }

    public function test_an_admin_features_an_offer_until_a_date_and_filters_featured_ones(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleEnum::ADMIN);
        $this->actingAs($admin);
        $offer = Offer::factory()->at(Address::factory()->create())->create([
            'status' => 'published', 'title' => ['fr' => 'Studio'], 'price' => '1000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'long_term', 'bedrooms' => 0],
        ]);
        $other = Offer::factory()->create(['status' => 'published']);

        // Sa mise en avant, en lecture : son pack « À la une » et sa fin (contrat 2026-12-18-mise-en-avant-par-packs).
        $pack = OfferFactory::promote($offer, Offer::FEATURED, now()->addDays(10));
        $pack->update(['name' => 'Vitrine de Noël']);
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->assertSee('Vitrine de Noël')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($offer->fresh()->isFeatured());

        // La période payée, son début et sa fin (décision 2026-11-23-offre-paye-a-partir-du) : celles de son pack, en lecture
        // seule ; les changer changerait celles de toutes ses offres (décision 2026-12-17-periode-lue-sur-le-pack).
        $before = [$offer->fresh()->starts_at->format('Y-m-d'), $offer->fresh()->expires_at->format('Y-m-d')];
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->assertSee('Payé à partir du')
            ->assertFormSet(['starts_at' => $before[0], 'expires_at' => $before[1]])
            ->assertFormFieldIsDisabled('starts_at')
            ->assertFormFieldIsDisabled('expires_at')
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame($before, [$offer->fresh()->starts_at->format('Y-m-d'), $offer->fresh()->expires_at->format('Y-m-d')]);
        Livewire::test(ListOffers::class)
            ->filterTable('featured', true)
            ->assertCanSeeTableRecords([$offer])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_an_admin_chooses_to_show_the_address_or_not(): void
    {
        // Décision 2026-11-21-afficher-adresse : le même interrupteur que dans l'app.
        $admin = User::factory()->create();
        $admin->assignRole(RoleEnum::ADMIN);
        $this->actingAs($admin);
        $offer = Offer::factory()->at(Address::factory()->create())->create([
            'status' => 'published', 'title' => ['fr' => 'Studio'], 'price' => '1000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'long_term', 'bedrooms' => 0],
        ]);

        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->assertFormSet(['address_visibility' => 'accepted'])
            ->fillForm(['address_visibility' => 'never'])
            ->call('save')
            ->assertHasNoFormErrors();

        // Décision 2026-11-29-consentements.
        $this->assertSame('never', $offer->fresh()->address_visibility);
        $this->assertFalse($offer->fresh()->show_address);

        // Le contact de l'offre (décision 2026-11-21-contact-offre) : saisi en international, gardé en E.164.
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->fillForm(['phone' => '+41 79 123 45 67'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('+41791234567', $offer->fresh()->phone);
    }

    public function test_the_domain_schema_validates_in_the_back_office_too(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::CREATE_OFFERS);

        Livewire::test(CreateOffer::class)
            ->fillForm([
                'user_id' => User::factory()->create()->getKey(),
                'status' => 'draft',
                'title.fr' => 'X',
                'price' => '1000',
                'offerAddress.address_id' => Address::factory()->create()->getKey(),
                'details.property_type' => 'castle',
                'details.rental_type' => 'long_term',
                'details.surface' => '-5',
                'details.rooms' => '2',
            ])
            ->call('create')
            ->assertHasFormErrors(['details.property_type', 'details.surface']);
    }

    public function test_a_title_in_at_least_one_language_is_required(): void
    {
        // Décision 2026-11-19-contrat-langue-saisie-allemand.
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::CREATE_OFFERS);
        $form = fn (array $title): array => [
            'user_id' => User::factory()->create()->getKey(),
            'status' => 'draft',
            ...$title,
            'price' => '1000',
            'offerAddress.address_id' => Address::factory()->create()->getKey(),
            'details.property_type' => 'studio',
            'details.rental_type' => 'long_term',
            'details.surface' => '20',
            'details.rooms' => '1',
            'details.bedrooms' => '0',
        ];

        Livewire::test(CreateOffer::class)->fillForm($form([]))->call('create')->assertHasFormErrors(['title.fr']);

        Livewire::test(CreateOffer::class)->fillForm($form(['title.en' => 'Only English']))->call('create')->assertHasNoFormErrors();
        $offer = Offer::query()->sole();
        $this->assertSame(['en' => 'Only English'], $offer->getTranslations('title'));
        // Sa langue d'origine : l'anglais.
        $this->assertSame('en', $offer->locale);
    }

    public function test_the_owner_and_the_country_never_change_once_the_offer_exists(): void
    {
        // Décision 2026-12-22-statut-sans-effet-sur-les-packs : pas même un super administrateur.
        $offer = Offer::factory()->at(Address::factory()->create())->create([
            'status' => 'published', 'title' => ['fr' => 'Studio'], 'price' => '1000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'long_term', 'bedrooms' => 0],
        ]);
        [$owner, $country] = [$offer->user_id, $offer->country_id];
        $this->actingAsSuperAdmin();

        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->assertFormFieldIsDisabled('user_id')
            ->assertFormFieldIsDisabled('country_id')
            // Contourné : la valeur envoyée n'est pas enregistrée, le reste l'est.
            ->set('data.user_id', User::factory()->create()->getKey())
            ->set('data.title.fr', 'Studio refait')
            ->call('save')
            ->assertHasNoFormErrors();
        $offer->refresh();
        $this->assertSame([$owner, $country, 'Studio refait'], [$offer->user_id, $offer->country_id, $offer->getTranslation('title', 'fr')]);

        // Le pays de même (l'adresse n'y est pas : tout est refusé).
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->set('data.country_id', Country::factory()->create(['code' => 'SN'])->getKey())
            ->call('save');
        $this->assertSame($country, $offer->fresh()->country_id);
        // À la création, l'équipe les choisit.
        Livewire::test(CreateOffer::class)->assertFormFieldIsEnabled('user_id')->assertFormFieldIsEnabled('country_id');
    }

    public function test_offers_are_filtered_by_country(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS);
        $switzerland = Offer::factory()->create();
        $senegal = Offer::factory()->create(['country_id' => Country::factory()->create(['code' => 'SN'])->getKey()]);

        Livewire::test(ListOffers::class)
            ->assertCanSeeTableRecords([$switzerland, $senegal])
            ->filterTable('country_id', $senegal->country_id)
            ->assertCanSeeTableRecords([$senegal])
            ->assertCanNotSeeTableRecords([$switzerland]);
    }

    public function test_the_address_must_be_in_the_offer_country(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::CREATE_OFFERS);
        $elsewhere = Address::factory()->for(Country::factory()->create(['code' => 'SN']))->create();

        Livewire::test(CreateOffer::class)
            ->fillForm([
                'user_id' => User::factory()->create()->getKey(),
                'country_id' => Country::query()->where('code', 'CH')->value('id'),
                'status' => 'draft',
                'title.fr' => 'Studio',
                'price' => '1000',
                'offerAddress.address_id' => $elsewhere->getKey(),
                'details.property_type' => 'studio',
                'details.rental_type' => 'long_term',
                'details.surface' => '20',
                'details.rooms' => '1',
            ])
            ->call('create')
            ->assertHasFormErrors(['offerAddress.address_id']);
    }

    public function test_editing_keeps_the_attributes(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::UPDATE_OFFERS);
        $offer = Offer::factory()->at(Address::factory()->create(), 'Portail bleu')->create(['price' => '1000', 'details' => ['property_type' => 'studio', 'rental_type' => 'long_term', 'surface' => 30, 'rooms' => 1, 'bedrooms' => 0]]);

        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->assertSchemaStateSet(['details.property_type' => 'studio', 'title.fr' => $offer->getTranslation('title', 'fr'), 'offerAddress.indication.fr' => 'Portail bleu'])
            ->fillForm(['details.surface' => '32'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(32, $offer->fresh()->detail('surface'));

        // Les onglets, dans leur ordre (décision 2026-11-19-onglet-prix).
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->assertSeeInOrder(['Général', 'Localisation', 'Prix', 'Accès', 'Caractéristiques', 'Règles', 'Informations', 'Photos']);

        // L'onglet « Règles » (décision 2026-11-19-contrat-regles-informations).
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->assertSee('Règles')
            // Les cases de « Règles », enregistrées par id de catégorie (décision 2026-11-25-categories-slug-traduit).
            ->assertFormFieldExists('details.rule_flags', fn ($field): bool => $field instanceof CheckboxList)
            // À hauteur fixe, comme dans l'app (décision 2026-11-25-cases-hauteur-fixe).
            ->assertSeeHtml('max-height: '.FieldComponent::CHECKBOX_LIST_MAX_HEIGHT.'; overflow-y: auto;')
            ->fillForm(['details.rule_flags' => [$pets = $this->flag('Animaux acceptés'), $parties = $this->flag('Fêtes et événements autorisés')]])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertEqualsCanonicalizing([$pets, $parties], $offer->fresh()->detail('rule_flags'));
        // Rouverte : les cases cochées d'après l'offre.
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->assertSchemaStateSet(['details.rule_flags' => [$pets, $parties]]);

        // Les blocs d'informations, par langue (décision 2026-11-19-contrat-offer-informations).
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->fillForm(['informations' => [
                ['title' => ['fr' => 'Arrivée', 'en' => 'Arrival'], 'description' => ['fr' => 'Clés chez le gardien.', 'en' => 'Keys with the caretaker.']],
                ['title' => ['fr' => 'Parking'], 'description' => ['fr' => 'Dans la cour.']],
            ]])
            ->call('save')
            ->assertHasNoFormErrors();
        $informations = $offer->fresh()->informations;
        $this->assertSame(['Arrivée', 'Parking'], $informations->map(fn ($information) => $information->getTranslation('title', 'fr'))->all());
        $this->assertSame('Arrival', $informations[0]->getTranslation('title', 'en'));
        // Le back-office numérote à partir de 1 ; seul l'ordre compte.
        $this->assertSame([1, 2], $informations->pluck('position')->all());
        $this->assertEqualsCanonicalizing([$pets, $parties], $offer->fresh()->detail('rule_flags'));
        $this->assertSame('studio', $offer->fresh()->detail('property_type'));
    }

    public function test_categories_are_managed_with_the_offers_update_permission(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS);
        $this->get(OfferCategoryResource::getUrl('create'))->assertForbidden();

        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::UPDATE_OFFERS);
        Livewire::test(CreateOfferCategory::class)
            ->fillForm(['name.fr' => 'Saisonnier', 'name.en' => 'Seasonal', 'position' => 4])
            ->call('create')
            ->assertHasNoFormErrors();

        // Le slug de chaque langue, tiré du nom (décision 2026-11-25-categories-slug-traduit).
        $seasonal = OfferCategory::query()->withSlug('seasonal', 'en')->sole();
        $this->assertSame('Saisonnier', $seasonal->getTranslation('name', 'fr'));
        $this->assertSame('saisonnier', $seasonal->getTranslation('slug', 'fr'));
    }
}
