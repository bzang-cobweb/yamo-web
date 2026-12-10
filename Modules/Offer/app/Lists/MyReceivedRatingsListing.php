<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Offer\Lists\Concerns\ListsMyReviewBookings;
use Modules\Offer\Lists\Concerns\TabsMyReviews;
use Modules\Offer\Models\Booking;
use Modules\Offer\Support\BookingSpaceMenu;

/**
 * « Mes avis » › « Reçus » (contrat 2026-12-10-mes-avis) : les notes des propriétaires sur ses séjours, et les avis des
 * membres sur ses offres (décision 2026-12-10-mes-avis-proprietaire), à l'aveugle comme sur la page de la réservation
 * (`BookingSpaceMenu::readsOtherReview`) : un avis encore caché dit seulement qu'il est donné.
 */
class MyReceivedRatingsListing extends Listing
{
    use ListsMyReviewBookings;
    use TabsMyReviews;

    public static function name(): string
    {
        return 'offer.reviews.received';
    }

    public function query(): Builder
    {
        return $this->stays()
            ->orderByDesc('check_out')
            ->orderByDesc('id');
    }

    /** Selon le rôle (décision 2026-12-10-avis-par-role) : ses séjours comme membre, ou ceux de ses offres. */
    protected function constrain(Builder $query, array $filters): void
    {
        if (self::advertiser($filters)) {
            $this->asOwner($query)->whereHas('offerReview');

            return;
        }
        $query->where('user_id', $this->user?->getAuthIdentifier())->whereHas('guestReview');
    }

    /** Le rôle est lu par `constrain`, qui s'applique même sans filtre (client par défaut). */
    protected function applyFilters(Builder $query, array $filters): void {}

    public function emptyText(): string
    {
        return __('offer::review.mine.received_empty');
    }

    public function item(Model $record): ListItem
    {
        /** @var Booking $record */
        $owner = $this->owns($record);
        // Propriétaire : l'avis du membre ; membre : la note du propriétaire.
        $review = $owner ? $record->offerReview : $record->guestReview;
        $from = $owner ? $record->user : $record->offer?->user;
        $readable = $this->user instanceof User && app(BookingSpaceMenu::class)->readsOtherReview($record, $this->user);
        $item = ListItem::make($record->getKey(), (string) $record->offer?->getTranslation('title', $this->locale()), $readable ? $review?->comment : (string) __($owner ? 'offer::booking.space.review_hidden' : 'offer::review.mine.received_hidden'))
            ->detail(implode(' · ', array_filter([(string) $from?->display_name, $record->period($this->locale())])))
            ->link(BookingSpaceMenu::link($record));

        return ($readable ? $item->rating($review?->rating, 1) : $item)->reviewLayout();
    }
}
