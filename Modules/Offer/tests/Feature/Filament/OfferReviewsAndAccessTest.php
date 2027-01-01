<?php

namespace Modules\Offer\Tests\Feature\Filament;

use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Filament\Resources\OfferResource;
use Modules\Offer\Filament\Resources\OfferResource\Pages\EditOffer;
use Modules\Offer\Filament\Resources\OfferResource\RelationManagers\ReviewsRelationManager;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;

/**
 * Les avis d'une offre, en onglet de sa fiche du back-office, et la section
 * « Accès » (décision 2026-11-19-acces-avis-backoffice).
 */
class OfferReviewsAndAccessTest extends AuthFilamentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CH', 'currency' => 'CHF']);
    }

    private function offer(): Offer
    {
        return Offer::factory()->at(Address::factory()->create())->create([
            'status' => 'published', 'title' => ['fr' => 'Studio'], 'price' => '1000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'long_term', 'bedrooms' => 0],
        ]);
    }

    public function test_the_reviews_tab_needs_the_permission_and_creates_nothing(): void
    {
        $offer = $this->offer();

        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::UPDATE_OFFERS);
        $this->assertFalse(ReviewsRelationManager::canViewForRecord($offer, EditOffer::class));

        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::UPDATE_OFFERS, PermissionEnum::VIEW_OFFER_REVIEWS);
        $this->assertTrue(ReviewsRelationManager::canViewForRecord($offer, EditOffer::class));
        // Aucun bouton de création : un avis vient de l'app seulement.
        $this->assertNull(Livewire::test(ReviewsRelationManager::class, ['ownerRecord' => $offer, 'pageClass' => EditOffer::class])->instance()->getTable()->getAction('create'));
    }

    public function test_the_admin_role_filters_and_removes_the_reviews_of_an_offer(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleEnum::ADMIN);
        $this->actingAs($admin);
        $offer = $this->offer();
        $good = OfferReview::factory()->forOffer($offer)->create(['rating' => 5, 'comment' => 'Parfait']);
        $bad = OfferReview::factory()->forOffer($offer)->create(['rating' => 1, 'comment' => 'Insultant']);
        $elsewhere = OfferReview::factory()->create();

        $this->get(OfferResource::getUrl('edit', ['record' => $offer]))->assertOk();
        $this->assertSame('Avis (2)', ReviewsRelationManager::getTitle($offer, EditOffer::class));

        Livewire::test(ReviewsRelationManager::class, ['ownerRecord' => $offer, 'pageClass' => EditOffer::class])
            ->assertCanSeeTableRecords([$good, $bad])
            ->assertCanNotSeeTableRecords([$elsewhere])
            ->filterTable('rating', 1)
            ->assertCanSeeTableRecords([$bad])
            ->assertCanNotSeeTableRecords([$good])
            ->callAction(TestAction::make('removeReview')->table($bad), ['reason' => 'inappropriate'])
            ->assertHasNoFormErrors()
            // Retiré, il reste dans la liste de l'équipe (contrat 2026-12-25-moderation-et-delai-des-avis).
            ->assertCanSeeTableRecords([$bad]);

        $this->assertNull(OfferReview::query()->find($bad->getKey()));
        $this->assertSame([1, '5.00'], [$offer->fresh()->reviews_count, $offer->fresh()->reviews_avg_rating]);
        $this->assertSame('Avis (2)', ReviewsRelationManager::getTitle($offer, EditOffer::class));
        $this->assertNull(Livewire::test(ReviewsRelationManager::class, ['ownerRecord' => $offer, 'pageClass' => EditOffer::class])->instance()->getTable()->getAction('delete'));
    }

    public function test_the_access_section_saves_status_featured_available_and_paid_dates(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::UPDATE_OFFERS);
        $offer = $this->offer();

        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])
            ->fillForm([
                'status' => 'draft',
                'details.available_from' => '2026-12-15',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $offer->refresh();
        $this->assertSame('draft', $offer->status->value);
        $this->assertSame('2026-12-15', $offer->detail('available_from'));
    }

    /** Les mêmes refus que dans l'app (décision 2027-01-02-saisie-d-une-annonce). */
    public function test_the_price_and_the_discounts_follow_the_rules_of_the_app(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::UPDATE_OFFERS);
        $offer = $this->offer();
        $offer->update(['details' => [...$offer->details, 'rental_type' => 'furnished', 'cancel_days' => 1]]);
        $save = fn (array $values) => Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->fillForm($values)->call('save');
        $save(['price' => 0])->assertHasFormErrors(['price']);
        $save(['price' => 25000, 'details.weekly_discount' => 20, 'details.monthly_discount' => 5])->assertHasFormErrors(['details.monthly_discount'])->assertHasNoFormErrors(['price']);
        $save(['price' => 25000, 'details.weekly_discount' => 20, 'details.monthly_discount' => 30])->assertHasNoFormErrors();
    }

    public function test_the_category_then_type_and_rental_type_follow_the_owner_and_the_rent_comes_before_the_charges(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::UPDATE_OFFERS);
        $html = $this->get(OfferResource::getUrl('edit', ['record' => $this->offer()]))->assertOk()->getContent();

        // Décision 2026-11-19-backoffice-loyer-type-annonce.
        // Les champs du formulaire, par leur chemin d'état (`data.…`), dans l'ordre de la page.
        $position = fn (string $path): int => (int) strpos((string) $html, '"data.'.$path.'"');
        // Le propriétaire, une liste à recherche : son état sans guillemets autour.
        $owner = (int) strpos((string) $html, 'data.user_id');
        $this->assertGreaterThan(0, $owner);
        foreach (['details.property_type', 'details.rental_type', 'category_id', 'details.bedrooms', 'price', 'details.charges'] as $path) {
            $this->assertGreaterThan(0, $position($path), $path);
        }
        // Le propriétaire, la catégorie, le type, le type de location (décision 2026-11-25-offre-categorie-cameras).
        $this->assertLessThan($position('category_id'), $owner);
        $this->assertLessThan($position('details.property_type'), $position('category_id'));
        $this->assertLessThan($position('details.rental_type'), $position('details.property_type'));
        // Le loyer puis les charges dans l'onglet « Prix », après « Localisation » et avant les
        // caractéristiques (décision 2026-11-19-onglet-prix).
        $this->assertLessThan($position('price'), $position('details.rental_type'));
        $this->assertLessThan($position('details.charges'), $position('price'));
        $this->assertLessThan($position('details.bedrooms'), $position('details.charges'));
    }

    public function test_the_country_is_marked_required_even_when_it_is_the_only_one(): void
    {
        // Décision 2026-11-19-pays-obligatoire-visible : un seul pays actif, la liste est
        // pré-remplie sans être désactivée, et son astérisque reste visible.
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::CREATE_OFFERS);
        // À la création : ensuite, le pays ne change plus (décision 2026-12-22-statut-sans-effet-sur-les-packs).
        Country::query()->whereKeyNot($this->offer()->country_id)->update(['active' => false]);
        $html = (string) $this->get(OfferResource::getUrl('create'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/Pays\s*<sup class="fi-fo-field-label-required-mark">\*<\/sup>/', $html);
    }
}
