<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Lists\Concerns\TabsMyReviews;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Support\BookingSpaceMenu;

/**
 * « Mes avis » › « Reçus » (contrat 2026-12-10-mes-avis) : les notes que les propriétaires lui ont données comme
 * voyageur, à l'aveugle comme sur la page de la réservation (`BookingSpaceMenu::readsOtherReview`) : une note encore
 * cachée dit seulement qu'elle est donnée.
 */
class MyReceivedRatingsListing extends Listing
{
    use TabsMyReviews;

    public static function name(): string
    {
        return 'offer.reviews.received';
    }

    public function query(): Builder
    {
        return GuestReview::query()
            ->with(['booking.offer.user', 'booking.offerReview', 'booking.guestReview', 'booking.user'])
            ->whereHas('booking', fn (Builder $booking) => $booking->where('user_id', $this->user?->getAuthIdentifier())
                ->whereHas('offer', fn (Builder $offer) => $offer->withTrashed()->where('country_id', CurrentCountry::require()->getKey())))
            ->orderByDesc('updated_at')
            ->orderByDesc('id');
    }

    public function emptyText(): string
    {
        return __('offer::review.mine.received_empty');
    }

    public function item(Model $record): ListItem
    {
        /** @var GuestReview $record */
        $booking = $record->booking;
        $title = (string) $booking?->offer?->getTranslation('title', $this->locale());
        $readable = $booking !== null && $this->user instanceof User && app(BookingSpaceMenu::class)->readsOtherReview($booking, $this->user);
        $item = ListItem::make($record->getKey(), $title, $readable ? $record->comment : (string) __('offer::review.mine.received_hidden'))
            ->detail(implode(' · ', array_filter([(string) $booking?->offer?->user?->display_name, $booking?->period($this->locale())])))
            ->link($booking === null ? null : BookingSpaceMenu::link($booking));

        return ($readable ? $item->rating($record->rating, 1) : $item)->reviewLayout();
    }
}
