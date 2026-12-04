<?php

namespace Modules\Subscription\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\UserSubscription;

/**
 * Un abonnement en attente ; ce qui s'abonne se donne par `for($offre, 'subscribable')`.
 *
 * @extends Factory<UserSubscription>
 */
class UserSubscriptionFactory extends Factory
{
    protected $model = UserSubscription::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => UserSubscription::newReference(),
            'status' => SubscriptionStatusEnum::PENDING,
            'months' => 3,
            'amount' => 5000,
            'currency' => 'XAF',
        ];
    }
}
