<?php

namespace Modules\Offer\Tests\Feature\Filament;

use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Location\Models\Country;
use Modules\Offer\Filament\Resources\BookingResource\Pages\ViewBooking;
use Modules\Offer\Filament\Resources\GuestReviewResource;
use Modules\Offer\Filament\Resources\OfferResource\Pages\EditOffer;
use Modules\Offer\Filament\Resources\OfferResource\RelationManagers\ReviewsRelationManager;
use Modules\Offer\Filament\Resources\OfferReviewResource;
use Modules\Offer\Filament\Resources\ReviewResource\Pages\ListGuestReviews;
use Modules\Offer\Filament\Resources\ReviewResource\Pages\ListOfferReviews;
use Modules\Offer\Filament\Resources\ReviewResource\Pages\ViewGuestReview;
use Modules\Offer\Filament\Resources\ReviewResource\Pages\ViewOfferReview;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;

/** La page « Avis » du back-office (contrat 2026-12-25-moderation-et-delai-des-avis). */
class ReviewResourceTest extends AuthFilamentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CH', 'currency' => 'CHF']);
        app()->setLocale('fr');
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleEnum::ADMIN);
        $this->actingAs($admin);

        return $admin;
    }

    private function guestReview(OfferReview $of, string $comment): GuestReview
    {
        return GuestReview::query()->create(['booking_id' => $of->booking_id, 'user_id' => $of->booking->host_id, 'rating' => 2, 'comment' => $comment]);
    }

    public function test_the_page_needs_the_permission_to_see_reviews(): void
    {
        $review = OfferReview::factory()->create();
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS);
        foreach ([OfferReviewResource::class, GuestReviewResource::class] as $resource) {
            $this->get($resource::getUrl())->assertForbidden();
        }

        $this->actingAsUserWith(PermissionEnum::VIEW_OFFER_REVIEWS);
        $this->get(OfferReviewResource::getUrl())->assertOk()->assertSeeInOrder(['Des clients', 'Des annonceurs']);
        $this->get(GuestReviewResource::getUrl())->assertOk();
        // Voir ne permet pas de retirer ; ni création, ni modification, ni effacement.
        Livewire::test(ListOfferReviews::class)->assertActionHidden(TestAction::make('removeReview')->table($review));
        $this->assertFalse(OfferReviewResource::canCreate());
        $this->assertFalse(OfferReviewResource::canEdit($review));
    }

    public function test_both_tabs_list_every_review_with_its_state_search_and_filters(): void
    {
        $this->admin();
        $public = OfferReview::factory()->create(['rating' => 5, 'comment' => 'Parfait']);
        $pending = OfferReview::factory()->fresh()->create(['rating' => 1, 'comment' => 'Appelez le 699000000']);
        $removed = OfferReview::factory()->create(['comment' => 'Insulte']);
        $removed->forceFill(['removed_at' => now(), 'removal_reason' => 'behavior'])->save();
        $owner = $this->guestReview($public, 'Client bruyant');

        $page = Livewire::test(ListOfferReviews::class)->assertCanSeeTableRecords([$public, $pending, $removed]);
        foreach (['public' => $public, 'pending' => $pending, 'removed' => $removed] as $state => $review) {
            $page->assertTableColumnStateSet('state', $state, $review)
                ->filterTable('state', $state)->assertCanSeeTableRecords([$review])->assertCountTableRecords(1)->removeTableFilters();
        }
        $page->searchTable('699000000')->assertCanSeeTableRecords([$pending])->assertCountTableRecords(1)
            ->searchTable((string) $public->user->name)->assertCanSeeTableRecords([$public])->assertCountTableRecords(1)
            ->searchTable('')->filterTable('rating', 1)->assertCanSeeTableRecords([$pending])->removeTableFilters()
            ->filterTable('country', $public->booking->country_id)->assertCanSeeTableRecords([$public])->removeTableFilters()
            ->filterTable('period', ['from' => today()->toDateString(), 'until' => null])->assertCanSeeTableRecords([$pending])->assertCanNotSeeTableRecords([$public]);

        Livewire::test(ListGuestReviews::class)->assertCanSeeTableRecords([$owner])->assertCountTableRecords(1)
            ->searchTable((string) $public->booking->user->name)->assertCanSeeTableRecords([$owner])
            ->searchTable('personne-de-ce-nom')->assertCountTableRecords(0);
    }

    public function test_a_review_opens_with_the_other_one_and_is_removed_then_put_back(): void
    {
        $admin = $this->admin();
        $review = OfferReview::factory()->create(['comment' => 'Avis du client']);
        $owner = $this->guestReview($review, 'Avis de l\'hote');

        $this->get(OfferReviewResource::getUrl('view', ['record' => $review]))->assertOk()->assertSee('Avis du client')->assertSee('Avis de l\'hote');
        Livewire::test(ViewGuestReview::class, ['record' => $owner->getKey()])
            ->callAction('removeReview', ['reason' => null])->assertHasFormErrors(['reason' => 'required']);
        Livewire::test(ViewGuestReview::class, ['record' => $owner->getKey()])
            ->callAction('removeReview', ['reason' => 'false_info', 'note' => 'Faits inventés.'])
            ->assertHasNoFormErrors()
            ->assertActionHidden('removeReview')->assertActionVisible('restoreReview')->assertActionVisible('measureMessages');

        $owner = GuestReview::query()->withRemoved()->sole();
        $this->assertSame([$admin->getKey(), 'false_info', 'Faits inventés.'], [$owner->removed_by, $owner->removal_reason->value, $owner->removal_note]);
        $this->assertSame(MemberMeasure::REVIEW_REMOVED, MemberMeasure::query()->sole()->kind);
        $this->get(GuestReviewResource::getUrl('view', ['record' => $owner]))->assertOk()->assertSee('Faits inventés.')->assertSee('Informations fausses');

        // Sur la fiche de son auteur, onglet « Mesures ».
        $this->get(UserResource::getUrl('edit', ['record' => $owner->user_id]))->assertOk()->assertSee("Avis retirés par l'équipe");

        Livewire::test(ViewGuestReview::class, ['record' => $owner->getKey()])->callAction('restoreReview');
        $this->assertSame(1, GuestReview::query()->count());
        $this->assertNotNull(MemberMeasure::query()->sole()->ended_at);
        Livewire::test(ViewOfferReview::class, ['record' => $review->getKey()])->assertActionHidden('measureMessages');
    }

    public function test_a_booking_shows_its_two_reviews_and_removes_each(): void
    {
        $this->admin();
        $review = OfferReview::factory()->create(['comment' => 'Avis du client']);
        $owner = $this->guestReview($review, 'Avis de l\'hote');

        $page = Livewire::test(ViewBooking::class, ['record' => $review->booking_id])->assertSee('Avis du client')->assertSee('Avis de l\'hote');
        $page->callAction(TestAction::make('ownerRemoveReview')->schemaComponent('ownerReview', 'infolist'), ['reason' => 'inappropriate'])->assertHasNoFormErrors();
        $this->assertSame([1, 0], [OfferReview::query()->count(), GuestReview::query()->count()]);
        $this->assertTrue(GuestReview::query()->withRemoved()->find($owner->getKey())->isRemoved());

        // Sans le droit de voir les avis : pas de blocs.
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS);
        Livewire::test(ViewBooking::class, ['record' => $review->booking_id])->assertDontSee('Avis du client');
    }

    public function test_the_reply_is_removed_then_put_back_from_the_three_places(): void
    {
        $this->admin();
        $review = OfferReview::factory()->create(['comment' => 'Avis du client']);
        $reply = OfferReviewReply::query()->create(['offer_review_id' => $review->getKey(), 'user_id' => $review->booking->host_id, 'comment' => 'Merci de votre visite']);
        $removed = fn (): bool => OfferReviewReply::query()->withRemoved()->find($reply->getKey())->isRemoved();

        // La page « Avis ».
        $page = fn () => Livewire::test(ViewOfferReview::class, ['record' => $review->getKey()]);
        $page()->assertSee('Merci de votre visite')->callAction('removeReply', ['reason' => null])->assertHasFormErrors(['reason' => 'required']);
        // Un motif qui vise une personne, pas un texte (décision 2027-01-01-motifs-d-un-avis).
        $page()->callAction('removeReply', ['reason' => 'behavior'])->assertHasFormErrors(['reason']);
        $page()->assertActionHidden('replyMessages')->callAction('removeReply', ['reason' => 'inappropriate', 'note' => 'Propos blessants.'])->assertHasNoFormErrors()
            ->assertActionHidden('removeReply')->assertActionVisible('restoreReply')->assertActionVisible('replyMessages')->assertActionVisible('removeReview');
        $this->assertTrue($removed());
        $page()->assertSee('Propos blessants.')->callAction('restoreReply');
        $this->assertFalse($removed());

        // L'onglet « Avis » de l'annonce, puis la liste.
        Livewire::test(ReviewsRelationManager::class, ['ownerRecord' => $review->booking->offer, 'pageClass' => EditOffer::class])->assertSee('Merci de votre visite')
            ->callAction(TestAction::make('removeReply')->table($review), ['reason' => 'inappropriate'])->assertHasNoFormErrors();
        $this->assertTrue($removed());
        Livewire::test(ListOfferReviews::class)->assertSee('Réponse retirée')->callAction(TestAction::make('restoreReply')->table($review));
        $this->assertFalse($removed());

        // La fiche de la réservation.
        Livewire::test(ViewBooking::class, ['record' => $review->booking_id])->assertSee('Merci de votre visite')
            ->callAction(TestAction::make('removeReply')->schemaComponent('guestReview', 'infolist'), ['reason' => 'inappropriate'])->assertHasNoFormErrors();
        $this->assertTrue($removed());
        $this->assertSame(1, OfferReview::query()->count());
        $this->get(UserResource::getUrl('edit', ['record' => $reply->user_id]))->assertOk()->assertSee("Réponses à un avis retirées par l'équipe");
    }
}
