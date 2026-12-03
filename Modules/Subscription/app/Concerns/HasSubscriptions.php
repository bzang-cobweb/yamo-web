<?php

namespace Modules\Subscription\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;

/**
 * Ses abonnements (décision 2026-12-03-abonnements), pour une offre ou un partenaire qui implémente `Subscribable`.
 * Une liste charge `pendingSubscriptions` pour ne pas lire chaque carte.
 */
trait HasSubscriptions
{
    /** @return MorphMany<Subscription, $this> */
    public function subscriptions(): MorphMany
    {
        return $this->morphMany(Subscription::class, 'subscribable');
    }

    /** @return MorphMany<Subscription, $this> */
    public function pendingSubscriptions(): MorphMany
    {
        return $this->subscriptions()->where('status', SubscriptionStatusEnum::PENDING)->latest('id');
    }

    /** Son abonnement en attente de paiement, s'il en a un (le plus récent). */
    public function pendingSubscription(): ?Subscription
    {
        if ($this->relationLoaded('pendingSubscriptions')) {
            return $this->getRelation('pendingSubscriptions')->first();
        }

        return $this->pendingSubscriptions()->first();
    }
}
