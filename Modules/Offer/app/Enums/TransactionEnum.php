<?php

namespace Modules\Offer\Enums;

use Modules\Offer\Models\Offer;

/**
 * Louer ou vendre (décision 2026-12-06-contrat-vente) : une offre à vendre a un prix total, sans type de location, et ne
 * reçoit que des demandes de visite. Une offre sans valeur (créée avant la vente) est à louer.
 */
enum TransactionEnum: string
{
    case RENT = 'rent';
    case SALE = 'sale';

    /** « Louer », « Vendre » : le choix de l'annonceur. */
    public function label(): string
    {
        return __('offer::rental.transactions.'.$this->value);
    }

    /** La transaction d'une offre (`details.transaction`) ; absente : à louer. */
    public static function of(Offer $offer): self
    {
        $value = $offer->detail('transaction');

        return is_string($value) ? (self::tryFrom($value) ?? self::RENT) : self::RENT;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])->all();
    }
}
