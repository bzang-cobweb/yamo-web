<?php

namespace Modules\Subscription\Services;

use Modules\Auth\Contracts\EmptiesAccount;
use Modules\Auth\Models\User;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;

/**
 * Les packs et les achats d'un compte qu'on vide restent. Ses demandes en attente sont refusées, pour ne plus attendre
 * l'équipe ; celles d'un partenaire sont au partenaire.
 */
final class SubscriptionAccountEmptier implements EmptiesAccount
{
    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function emptyAccount(User $user): void
    {
        UserSubscription::query()->where('status', SubscriptionStatusEnum::PENDING)
            ->whereIn('subscription_pack_id', SubscriptionPack::query()->select('id')->where('user_id', $user->getKey()))
            ->with('pack')->get()
            ->reject(fn (UserSubscription $subscription): bool => (bool) $subscription->pack?->isOwned())
            ->each(fn (UserSubscription $subscription) => $this->subscriptions->refuse($subscription, null, (string) __('subscription::subscription.account_deleted')));
    }

    public function deleteFiles(User $user): void
    {
        // Aucun fichier.
    }
}
