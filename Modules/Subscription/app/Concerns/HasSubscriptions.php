<?php

namespace Modules\Subscription\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionMessageReceived;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\SubscriptionService;

/**
 * Ses abonnements (décision 2026-12-03-abonnements), pour une offre ou un partenaire qui implémente `Subscribable`.
 * Une liste charge `pendingSubscriptions` pour ne pas lire chaque carte.
 */
trait HasSubscriptions
{
    /**
     * Le fil d'abonnement d'aujourd'hui (`subscription:offer:12`), son dernier abonnement et « Écrire » à son sujet.
     *
     * @return array{thread: string, type: string, data: array<string, mixed>}
     */
    public function subscriptionThread(): array
    {
        $latest = $this->subscriptions()->latest('id')->first();
        $thread = $latest === null ? 'subscription:'.$this->getKey() : (string) SubscriptionNotification::threadOf($latest);

        return ['thread' => $thread, 'type' => SubscriptionMessageReceived::class, 'data' => [
            'title' => SubscriptionNotification::cardTitle($thread),
            'subscription_id' => $latest?->getKey(),
            'link' => $latest === null ? null : SubscriptionMessageReceived::writeLink($latest),
            'link_label' => (string) __('subscription::subscription.message.write'),
        ]];
    }

    /**
     * Une ligne de sa conversation d'abonnement : « Message », ou l'étape (« Demande d'abonnement · 6 mois »).
     */
    public function subscriptionStepLabel(ConversationMessage $step): string
    {
        if (! $step->isEvent()) {
            return (string) __('subscription::subscription.message.title');
        }
        $title = (string) __('subscription::subscription.notify.'.$step->event.'.title');
        $months = (int) ($step->data['months'] ?? 0);

        return $months === 0 ? $title : $title.' · '.trans_choice('subscription::subscription.months', $months, ['count' => $months]);
    }

    /**
     * Les participants de sa conversation d'abonnement (chantier 2026-12-08-conversations) : ceux qui gèrent ses
     * abonnements (`owner`) et le compte de l'équipe (`team`).
     *
     * @return array<int, string>
     */
    public function subscriptionParticipants(): array
    {
        $participants = [];
        foreach ($this->subscriptionOwners() as $owner) {
            $participants[(int) $owner->getKey()] = 'owner';
        }
        $team = SubscriptionService::team();
        if ($team !== null && ! isset($participants[(int) $team->getKey()])) {
            $participants[(int) $team->getKey()] = 'team';
        }

        return $participants;
    }

    /** @return MorphMany<UserSubscription, $this> */
    public function subscriptions(): MorphMany
    {
        return $this->morphMany(UserSubscription::class, 'subscribable');
    }

    /** @return MorphMany<UserSubscription, $this> */
    public function pendingSubscriptions(): MorphMany
    {
        return $this->subscriptions()->where('status', SubscriptionStatusEnum::PENDING)->latest('id');
    }

    /** Son abonnement en attente de paiement, s'il en a un (le plus récent). */
    public function pendingSubscription(): ?UserSubscription
    {
        if ($this->relationLoaded('pendingSubscriptions')) {
            return $this->getRelation('pendingSubscriptions')->first();
        }

        return $this->pendingSubscriptions()->first();
    }
}
