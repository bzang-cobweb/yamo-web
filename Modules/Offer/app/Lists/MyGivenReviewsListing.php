<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Offer\Lists\Concerns\ListsMyReviewBookings;
use Modules\Offer\Lists\Concerns\TabsMyReviews;
use Modules\Offer\Models\Booking;
use Modules\Offer\Support\BookingSpaceMenu;

/**
 * « Mes avis » › « Donnés » (contrat 2026-12-10-mes-avis) : ses avis sur les logements où il a séjourné, et ses notes
 * des membres venus dans ses offres (décision 2026-12-10-mes-avis-proprietaire), le plus récent en tête ; le logement, le
 * membre noté s'il est propriétaire, le séjour, la note et le texte ; ouvert sur la page de la réservation.
 */
class MyGivenReviewsListing extends Listing
{
    use ListsMyReviewBookings;
    use TabsMyReviews;

    public static function name(): string
    {
        return 'offer.reviews.given';
    }

    public function query(): Builder
    {
        return $this->stays()
            ->orderByDesc('check_out')
            ->orderByDesc('id');
    }

    protected function search(Builder $query, string $term): void
    {
        $query->orWhereHas('offerReview', fn (Builder $review) => $this->orWhereContains($review, ['comment'], $term))
            ->orWhereHas('guestReview', fn (Builder $review) => $this->orWhereContains($review, ['comment'], $term));
    }

    /** Selon le rôle (décision 2026-12-10-avis-par-role) : ses séjours comme membre, ou ceux de ses offres. */
    protected function constrain(Builder $query, array $filters): void
    {
        if (self::advertiser($filters)) {
            $this->asOwner($query)->whereHas('guestReview');

            return;
        }
        $query->where('user_id', $this->user?->getAuthIdentifier())->whereHas('offerReview');
    }

    /** Le rôle est lu par `constrain`, qui s'applique même sans filtre (client par défaut). */
    protected function applyFilters(Builder $query, array $filters): void {}

    public function emptyText(): string
    {
        return __('offer::review.mine.given_empty');
    }

    public function item(Model $record): ListItem
    {
        /** @var Booking $record */
        $owner = $this->owns($record);
        $review = $owner ? $record->guestReview : $record->offerReview;

        return ListItem::make($record->getKey(), (string) $record->offer?->getTranslation('title', $this->locale()), $review?->comment)
            ->detail(implode(' · ', array_filter([$owner ? (string) $record->user?->display_name : null, $record->period($this->locale())])))
            ->rating($review?->rating, 1)
            ->reviewLayout()
            ->link(BookingSpaceMenu::link($record));
    }
}
