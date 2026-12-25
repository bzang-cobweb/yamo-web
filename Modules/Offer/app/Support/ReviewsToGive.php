<?php

namespace Modules\Offer\Support;

use Illuminate\Database\Eloquent\Builder;
use Modules\Auth\Models\User;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;

/**
 * Les avis à donner, calculés, jamais enregistrés (contrat 2026-12-09-avis-sans-conversation) : les séjours terminés où
 * « Laisser un avis » apparaît sur la page de la réservation, selon la même règle (`BookingSpaceMenu::reviewButton`).
 * Une requête ramène les candidats, la règle tranche : un avis donné les fait sortir, sans autre écriture.
 */
final class ReviewsToGive
{
    public function __construct(private readonly BookingSpaceMenu $bookingSpaceMenu) {}

    /**
     * Le membre : ses séjours terminés sans son avis, dans le pays courant s'il y en a un.
     *
     * @return list<int>
     */
    public function asMember(User $user): array
    {
        $candidates = $this->stays()
            ->where('user_id', $user->getKey())
            ->whereDoesntHave('givenOfferReview');

        return $this->keep($candidates, $user);
    }

    /**
     * Le propriétaire : les séjours terminés sur ses offres (ou sur `$offer`), sans sa note, l'avis du membre donné ou non
     * (décision 2026-12-12-noter-le-client-en-premier).
     *
     * @return list<int>
     */
    public function asOwner(User $user, ?Offer $offer = null): array
    {
        $candidates = $this->stays()
            ->where('host_id', $user->getKey())
            ->when($offer !== null, fn (Builder $query) => $query->where('offer_id', $offer->getKey()))
            ->whereDoesntHave('givenGuestReview');

        return $this->keep($candidates, $user);
    }

    /** @return Builder<Booking> */
    private function stays(): Builder
    {
        $country = CurrentCountry::get();

        return Booking::query()
            ->with(['host', 'country', 'address', 'offerReview', 'guestReview', 'givenOfferReview', 'givenGuestReview', 'user'])
            ->where('type', BookingTypeEnum::STAY)
            ->completed()
            ->whereNot(fn (Builder $over) => $over->reviewsOver())
            ->when($country !== null, fn (Builder $query) => $query->where('country_id', $country->getKey()));
    }

    /**
     * @param  Builder<Booking>  $candidates
     * @return list<int>
     */
    private function keep(Builder $candidates, User $user): array
    {
        return $candidates->get()
            ->filter(fn (Booking $booking): bool => $this->bookingSpaceMenu->reviewButton($booking, $user) !== null)
            ->map(fn (Booking $booking): int => (int) $booking->getKey())
            ->values()
            ->all();
    }
}
