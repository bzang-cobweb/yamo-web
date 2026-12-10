<?php

namespace Modules\Offer\Lists\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;

/**
 * « Donnés » et « Reçus » de « Mes avis » (contrat 2026-12-10-mes-avis, décision 2026-12-10-mes-avis-proprietaire) : les
 * séjours du compte, comme membre et comme propriétaire de l'offre, dans le pays courant ; chacun montre l'avis qui
 * correspond à son rôle.
 */
trait ListsMyReviewBookings
{
    /** @return Builder<Booking> */
    protected function stays(): Builder
    {
        return Booking::query()
            ->with(['offer.user', 'user', 'offerReview', 'guestReview'])
            ->where('type', BookingTypeEnum::STAY)
            ->whereHas('offer', fn (Builder $offer) => $offer->withTrashed()->where('country_id', CurrentCountry::require()->getKey()));
    }

    /** Le compte est-il le propriétaire de l'offre de ce séjour ? */
    protected function owns(Booking $booking): bool
    {
        return (int) $booking->offer?->user_id === (int) $this->user?->getAuthIdentifier();
    }

    /** @return Builder<Booking> */
    protected function asOwner(Builder $query): Builder
    {
        return $query->whereHas('offer', fn (Builder $offer) => $offer->withTrashed()->where('user_id', $this->user?->getAuthIdentifier()));
    }
}
