<?php

namespace Modules\Offer\Lists;

use Modules\Offer\Support\OfferSpaceMenu;

/**
 * « Avis » de la page d'une offre : la liste « Avis clients », sous un nom à elle, pour que ses filtres et ceux de la
 * liste du profil ne passent pas de l'une à l'autre (décision 2026-12-12-listes-de-la-page-offre).
 */
final class OfferSpaceReviewListing extends MyReviewsListing
{
    public static function name(): string
    {
        return 'offer.space.reviews';
    }

    /** « Avis », le libellé de son lien ; dessous, le titre de l'offre, comme les autres pages ouvertes depuis la page d'une offre. */
    public function titleFor(array $filters): string
    {
        return (string) __('offer::offer.space.reviews_link');
    }

    public function subtitleFor(array $filters): ?string
    {
        return OfferSpaceMenu::pageSubtitle($filters[self::OFFER] ?? null);
    }
}
