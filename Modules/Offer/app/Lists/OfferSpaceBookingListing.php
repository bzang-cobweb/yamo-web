<?php

namespace Modules\Offer\Lists;

use Modules\Offer\Support\OfferSpaceMenu;

/**
 * « Réservations » de la page d'une offre : la liste « Réservations reçues », sous un nom à elle, pour que ses filtres
 * et ceux de la liste du profil ne passent pas de l'une à l'autre (décision 2026-12-12-listes-de-la-page-offre).
 */
final class OfferSpaceBookingListing extends ReceivedBookingListing
{
    public static function name(): string
    {
        return 'offer.space.bookings';
    }

    /** Le nom du lien de la page de l'offre qui l'ouvre, « Réservations » (décision 2026-12-12-titre-reservations-recues). */
    public function title(): string
    {
        return __('offer::offer.space.bookings');
    }

    /** Sous « Réservations », le titre de l'offre, comme les autres pages ouvertes depuis la page d'une offre. */
    public function subtitleFor(array $filters): ?string
    {
        return OfferSpaceMenu::pageSubtitle($filters['offer'] ?? null);
    }
}
