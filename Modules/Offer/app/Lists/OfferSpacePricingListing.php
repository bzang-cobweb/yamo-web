<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\Field;
use Modules\Offer\Support\OfferSpaceMenu;
use Modules\Subscription\Lists\OfferPricingListing;

/**
 * « Tarifs » ouvert par le lien « Pack » de la page d'une offre, quand aucun pack du compte n'a de place : la liste
 * « Tarifs », sous un nom à elle (décision 2026-12-12-listes-de-la-page-offre), l'offre fixée par un filtre caché pour
 * mettre son titre sous « Tarifs », dans la barre, comme les autres pages ouvertes depuis la page d'une offre (« faire la
 * même chose pour pack quand c'est tarifs », décision 2026-12-15-page-offre-titres-des-pages).
 */
final class OfferSpacePricingListing extends OfferPricingListing
{
    public static function name(): string
    {
        return 'offer.space.pricing';
    }

    /** L'offre de la page qui l'ouvre, cachée : elle ne sert qu'au titre sous « Tarifs ». */
    public function filters(): array
    {
        return [Field::hidden('offer')];
    }

    public function subtitleFor(array $filters): ?string
    {
        return OfferSpaceMenu::pageSubtitle($filters['offer'] ?? null);
    }
}
