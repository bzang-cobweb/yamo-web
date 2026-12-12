<?php

namespace Modules\Offer\Lists;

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
}
