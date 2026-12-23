<?php

namespace Modules\Offer\Lists;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\Location\Models\Address;
use Modules\Location\Models\Region;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferAddress;

/**
 * Les régions des offres (décision 2026-11-25-region-de-l-adresse) : le filtre « Région », placé avant la ville
 * partout où elle se filtre, et les carrousels de l'accueil. Une région n'est proposée que si une offre y est.
 */
class OfferRegions
{
    /**
     * Les régions des adresses des offres de `$offers`, dans l'ordre du back-office : id => nom.
     *
     * @param  Builder<Offer>  $offers
     * @return array<string, string>
     */
    public static function options(Builder $offers): array
    {
        return self::choices(self::of($offers));
    }

    /**
     * @param  Collection<int, Region>  $regions
     * @return array<string, string>
     */
    private static function choices(Collection $regions): array
    {
        return $regions->mapWithKeys(fn (Region $region): array => [(string) $region->getKey() => self::name($region)])->all();
    }

    /**
     * Les régions des adresses des offres de `$offers`, dans l'ordre du back-office.
     *
     * @param  Builder<Offer>  $offers
     * @return Collection<int, Region>
     */
    public static function of(Builder $offers): Collection
    {
        return self::ofAddresses(Address::query()->whereIn('id', OfferAddress::query()->select('address_id')->whereIn('offer_id', $offers->select('offers.id'))));
    }

    /**
     * Les régions de ces adresses, dans l'ordre du back-office.
     *
     * @param  Builder<Address>  $addresses
     * @return Collection<int, Region>
     */
    private static function ofAddresses(Builder $addresses): Collection
    {
        return Region::query()->whereIn('id', $addresses->select('region_id')->whereNotNull('region_id'))->orderBy('position')->orderBy('id')->get();
    }

    /**
     * Les régions de ces adresses en choix d'un filtre : celles que gardent des réservations.
     *
     * @param  Builder<Address>  $addresses
     * @return array<string, string>
     */
    public static function addressOptions(Builder $addresses): array
    {
        return self::choices(self::ofAddresses($addresses));
    }

    /**
     * Restreint `$offers` à celles dont l'adresse est dans la région `$region`.
     *
     * @param  Builder<Offer>  $offers
     */
    public static function apply(Builder $offers, mixed $region): void
    {
        // Une région (liste déroulante) ou plusieurs (puces, décision 2026-11-26-reservations-filtres-en-puces).
        $ids = array_map('intval', (array) $region);
        $offers->whereHas('address', fn (Builder $address) => $address->whereIn('region_id', $ids));
    }

    /**
     * Les villes de ces adresses, par ordre alphabétique, chacune avec sa région pour parent : le filtre « Ville » ne
     * propose que celles de la région choisie (décision 2026-11-25-ville-selon-region).
     *
     * @param  Builder<Address>  $addresses
     * @return array<string, array{label: string, parent: string}>
     */
    public static function cities(Builder $addresses): array
    {
        return $addresses->whereNotNull('city')->select(['city', 'region_id'])->distinct()->orderBy('city')->get()
            ->mapWithKeys(fn (Address $address): array => [(string) $address->city => ['label' => (string) $address->city, 'parent' => (string) $address->region_id]])
            ->all();
    }

    /** Son nom dans la langue de l'app, sans espaces en trop. */
    public static function name(Region $region): string
    {
        return trim((string) $region->getTranslation('name', app()->getLocale()));
    }
}
