<?php

namespace Modules\Offer\Lists;

use Modules\Offer\Models\Offer;

/**
 * « Avis » de la page d'une réservation (décision 2026-12-18-page-reservation-avis) : les avis de son offre, comme
 * « Voir tous les avis » de la fiche, avec la recherche et sans filtres ; sous un nom à elle, le titre de l'offre sous le
 * titre de la page.
 */
final class BookingOfferReviewListing extends OfferReviewListing
{
    public static function name(): string
    {
        return 'offer.booking.reviews';
    }

    public function subtitleFor(array $filters): ?string
    {
        $key = $filters[self::OFFER] ?? null;
        $offer = is_scalar($key) ? Offer::query()->find((string) $key) : null;
        $title = $offer === null ? '' : trim(OfferCardTitle::of($offer, $this->locale())[0]);

        return $title === '' ? null : $title;
    }
}
