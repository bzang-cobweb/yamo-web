<?php

namespace Modules\Subscription\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\UserSubscription;

/**
 * Un abonnement en attente ; son pack se donne par `for($pack, 'pack')` (décision 2026-12-16-achat-rattache-au-pack).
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
