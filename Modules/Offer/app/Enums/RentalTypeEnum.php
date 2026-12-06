<?php

namespace Modules\Offer\Enums;

use Modules\Offer\Models\Offer;

/**
 * Le type d'offre (décision 2026-11-20-contrat-type-de-location, d'abord « type de location ») : il remplace le champ
 * « Meublé » et décide ce qu'on demande (un séjour ou une visite pour une location meublée, une visite sinon), l'unité
 * du prix et les charges. « Vente » en est une valeur (décision 2026-12-06-vente-type-offre) : un prix total, sans
 * charges ni règles.
 */
enum RentalTypeEnum: string
{
    case LONG_TERM = 'long_term';
    case FURNISHED = 'furnished';
    // « Vente » avant « Colocation » (décision 2026-12-06-transaction-ordre) : l'ordre des choix.
    case SALE = 'sale';
    case SHARED = 'shared';

    public function label(): string
    {
        return __('offer::rental.rental_types.'.$this->value);
    }

    /** Une location meublée : un séjour, au jour, charges comprises. */
    public function isFurnished(): bool
    {
        return $this === self::FURNISHED;
    }

    /** Une vente : un prix total, des visites, pas d'avis. */
    public function isSale(): bool
    {
        return $this === self::SALE;
    }

    /**
     * Les valeurs d'une location (tout sauf la vente).
     *
     * @return list<string>
     */
    public static function rentValues(): array
    {
        return [self::LONG_TERM->value, self::FURNISHED->value, self::SHARED->value];
    }

    /** Le type d'offre d'une offre (`details.rental_type`), ou `null`. */
    public static function of(Offer $offer): ?self
    {
        $value = $offer->detail('rental_type');

        return is_string($value) ? self::tryFrom($value) : null;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])->all();
    }

    /**
     * Les valeurs qui ne sont pas meublées (une visite, au mois, avec charges).
     *
     * @return list<string>
     */
    public static function unfurnishedValues(): array
    {
        return [self::LONG_TERM->value, self::SHARED->value];
    }
}
