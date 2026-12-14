<?php

namespace Modules\Subscription\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Location\Models\Country;

/**
 * Les packs d'offres de départ du Cameroun (décisions 2026-12-14-packs-mensuels et 2026-12-14-pack-gratuit-en-mois) :
 * un pack gratuit de 10 offres pendant 6 mois, une seule fois par compte ; des packs payants d'un mois de 1, 5, 10 et
 * 20 offres, à 500, 1 500, 2 000 et 3 000 FCFA. Rejouable : un pack de même durée, de même taille et de même genre
 * (gratuit ou payant) est mis à ces valeurs ; les autres formules ne sont pas touchées. Sans le Cameroun, rien.
 */
class OfferPackSeeder extends Seeder
{
    /** @var list<array{months: int, max_items: int, price: int, once_per_target: bool}> */
    public const PACKS = [
        ['months' => 6, 'max_items' => 10, 'price' => 0, 'once_per_target' => true],
        ['months' => 1, 'max_items' => 1, 'price' => 500, 'once_per_target' => false],
        ['months' => 1, 'max_items' => 5, 'price' => 1500, 'once_per_target' => false],
        ['months' => 1, 'max_items' => 10, 'price' => 2000, 'once_per_target' => false],
        ['months' => 1, 'max_items' => 20, 'price' => 3000, 'once_per_target' => false],
    ];

    public function run(): void
    {
        $cameroon = Country::query()->where('code', 'CM')->first();
        if ($cameroon === null) {
            return;
        }

        foreach (self::PACKS as $pack) {
            PlanSeeding::put('offer', $cameroon, $pack['months'], $pack['max_items'], $pack['price'], $pack['once_per_target']);
        }
    }
}
