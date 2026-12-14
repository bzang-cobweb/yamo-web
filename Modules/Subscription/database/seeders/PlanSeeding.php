<?php

namespace Modules\Subscription\Database\Seeders;

use Modules\Location\Models\Country;
use Modules\Subscription\Models\Subscription;

/**
 * Pose une formule de départ : celle de même type, pays, durée, nombre de cibles et genre (gratuite ou payante) est mise
 * à ces valeurs, sinon créée ; proposée, avec un début (décision 2026-12-14-formule-periode).
 */
final class PlanSeeding
{
    public static function put(string $type, Country $country, int $months, int $items, int $price, bool $once): Subscription
    {
        $plan = Subscription::query()
            ->where('type', $type)->where('country_id', $country->getKey())->where('months', $months)->where('max_items', $items)
            ->where('price', $price === 0 ? '=' : '>', 0)
            ->first() ?? new Subscription(['type' => $type, 'country_id' => $country->getKey(), 'months' => $months, 'max_items' => $items]);
        $plan->fill(['price' => $price, 'once_per_target' => $once, 'active' => true]);
        $plan->starts_at ??= today();
        $plan->save();

        return $plan;
    }
}
