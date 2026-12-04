<?php

namespace Modules\Subscription\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Location\Models\Country;
use Modules\Subscription\Models\Subscription;

/**
 * Une formule d'offre, de 3 mois, gratuite et active.
 *
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'offer',
            'country_id' => Country::factory(),
            'months' => 3,
            'price' => 0,
            'active' => true,
        ];
    }
}
