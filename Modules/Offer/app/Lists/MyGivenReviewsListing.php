<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Lists\Concerns\TabsMyReviews;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Support\BookingSpaceMenu;

/**
 * « Mes avis » › « Donnés » (contrat 2026-12-10-mes-avis) : ses avis sur les logements, le plus récent en tête ; le
 * logement, le séjour, la note et le texte ; ouvert sur la page de la réservation, où il se modifie tant que c'est permis.
 */
class MyGivenReviewsListing extends Listing
{
    use TabsMyReviews;

    public static function name(): string
    {
        return 'offer.reviews.given';
    }

    public function query(): Builder
    {
        return OfferReview::query()
            ->with('booking.offer')
            ->where('user_id', $this->user?->getAuthIdentifier())
            ->whereHas('booking.offer', fn (Builder $offer) => $offer->withTrashed()->where('country_id', CurrentCountry::require()->getKey()))
            ->orderByDesc('updated_at')
            ->orderByDesc('id');
    }

    protected function search(Builder $query, string $term): void
    {
        $this->orWhereContains($query, ['comment'], $term);
    }

    public function emptyText(): string
    {
        return __('offer::review.mine.given_empty');
    }

    public function item(Model $record): ListItem
    {
        /** @var OfferReview $record */
        $booking = $record->booking;

        return ListItem::make($record->getKey(), (string) $booking?->offer?->getTranslation('title', $this->locale()), $record->comment)
            ->detail($booking?->period($this->locale()))
            ->rating($record->rating, 1)
            ->reviewLayout()
            ->link($booking === null ? null : BookingSpaceMenu::link($booking));
    }
}
