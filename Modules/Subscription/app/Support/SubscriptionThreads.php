<?php

namespace Modules\Subscription\Support;

use Modules\Auth\Models\User;
use Modules\Notification\Contracts\NotifiableGroup;

/**
 * Les fils d'abonnement (`subscription:offer:3`, `subscription:partner:5`) sont des fils de groupe (décision
 * 2026-12-04-fil-abonnement-partenaire-a-part) : chacun lit le fil de ce qu'il gère (son offre, les partenaires qu'il
 * administre ; pas un simple membre), quel que soit le destinataire de chaque notification. Une seule notification par
 * étape et par message suffit donc, comme dans le fil d'un partenaire.
 */
final class SubscriptionThreads implements NotifiableGroup
{
    public const PREFIX = 'subscription:';

    public static function groupThreadPrefix(): string
    {
        return self::PREFIX;
    }

    /** Sans objet : le fil est celui de chaque abonnement (`SubscriptionNotification::threadOf()`). */
    public function groupThread(): string
    {
        return self::PREFIX;
    }

    /**
     * @return list<string>
     */
    public static function groupThreadsOf(User $user): array
    {
        $threads = [];
        foreach (app(SubscribableTypes::class)->models() as $type => $model) {
            foreach ($model::subscriptionKeysOf($user) as $key) {
                $threads[] = self::PREFIX.$type.':'.$key;
            }
        }

        return $threads;
    }
}
