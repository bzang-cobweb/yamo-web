<?php

namespace Modules\Subscription\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionMessageReceived;

/**
 * Les messages des abonnements, lus dans leurs notifications (décision 2026-12-04-messages-abonnement : une notification
 * par message, pas de table). Un abonnement attend une réponse de l'équipe quand son dernier message vient de son
 * propriétaire (décision 2026-12-04-messages-sans-reponse).
 */
final class SubscriptionMessages
{
    /**
     * Les messages d'un abonnement, du plus ancien au plus récent.
     *
     * @return Builder<DatabaseNotification>
     */
    public static function of(UserSubscription $subscription): Builder
    {
        return DatabaseNotification::query()
            ->where('type', SubscriptionMessageReceived::class)
            ->where('data->subscription_id', $subscription->getKey())
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * Les abonnements dont le dernier message vient du propriétaire : à répondre.
     *
     * @return list<int>
     */
    public static function awaitingReplyIds(): array
    {
        $latest = [];
        $messages = DatabaseNotification::query()
            ->where('type', SubscriptionMessageReceived::class)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'data', 'created_at']);
        foreach ($messages as $message) {
            $data = (array) $message->data;
            $latest[(int) ($data['subscription_id'] ?? 0)] = ($data['from_team'] ?? false) === true;
        }

        return array_values(array_keys(array_filter($latest, fn (bool $fromTeam, int $id): bool => $id > 0 && ! $fromTeam, ARRAY_FILTER_USE_BOTH)));
    }

    /** Son dernier message vient-il de son propriétaire ? */
    public static function isAwaitingReply(UserSubscription $subscription): bool
    {
        $last = self::of($subscription)->reorder()->latest('created_at')->latest('id')->first();

        return $last !== null && (((array) $last->data)['from_team'] ?? false) !== true;
    }
}
