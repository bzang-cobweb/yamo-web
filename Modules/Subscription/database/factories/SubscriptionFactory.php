<?php

namespace Modules\Subscription\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;

/**
 * Un abonnement en attente ; ce qui s'abonne se donne par `for($offre, 'subscribable')`.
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
            'reference' => Subscription::newReference(),
            'status' => SubscriptionStatusEnum::PENDING,
            'days' => 90,
            'amount' => 5000,
            'currency' => 'XAF',
        ];
    }
}
