<?php

namespace Modules\Subscription\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Location\Models\Country;

/**
 * Les abonnements de partenaires de départ du Cameroun (décision 2026-12-14-seeder-partenaires) : un essai gratuit de
 * 6 mois, une seule fois ; 1, 3, 6 et 12 mois à 2 000, 5 000, 7 500 et 10 000 FCFA (2 000, 1 667, 1 250 et 833 FCFA
 * par mois). Rejouable : une formule de même durée et de même genre (gratuite ou payante) est mise à ces valeurs ; les
 * autres ne sont pas touchées. Sans le Cameroun, rien.
 */
class PartnerPlanSeeder extends Seeder
{
    /** @var list<array{months: int, price: int, once_per_target: bool}> */
    public const PLANS = [
        ['months' => 6, 'price' => 0, 'once_per_target' => true],
        ['months' => 1, 'price' => 2000, 'once_per_target' => false],
        ['months' => 3, 'price' => 5000, 'once_per_target' => false],
        ['months' => 6, 'price' => 7500, 'once_per_target' => false],
        ['months' => 12, 'price' => 10000, 'once_per_target' => false],
    ];

    public function run(): void
    {
        $cameroon = Country::query()->where('code', 'CM')->first();
        if ($cameroon === null) {
            return;
        }

        foreach (self::PLANS as $values) {
            PlanSeeding::put('partner', $cameroon, $values['months'], 1, $values['price'], $values['once_per_target']);
        }
    }
}
