<?php

namespace Modules\Subscription\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Models\User;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Notifications\SubscriptionNotification;

/**
 * Les abonnements (décision 2026-12-03-abonnements) : « Prolonger » en demande un ; gratuit, il est validé tout de
 * suite ; payant, il attend le paiement, fait hors de l'app avec sa référence, et l'équipe le valide ou le refuse au
 * back-office. Valider prolonge la période d'affichage ; un abonnement traité ne se traite plus.
 */
class SubscriptionService
{
    /**
     * Demande un abonnement pour `$target`, par `$user`. Un abonnement déjà en attente est rendu tel quel. Gratuit :
     * validé aussitôt, sans notification (le message de l'app suffit) ; payant : ses propriétaires reçoivent le
     * montant, la référence et les instructions de paiement.
     */
    public function request(Subscribable&Model $target, ?User $user): Subscription
    {
        return DB::transaction(function () use ($target, $user): Subscription {
            // Un seul en attente à la fois : la ligne verrouillée, deux « Prolonger » rapprochés n'en créent qu'un.
            $target->newQuery()->whereKey($target->getKey())->lockForUpdate()->first();
            $pending = $target->pendingSubscription();
            if ($pending !== null) {
                return $pending;
            }

            $amount = max(0, $target::subscriptionPrice());
            /** @var Subscription $subscription */
            $subscription = $target->subscriptions()->create([
                'user_id' => $user?->getKey(),
                'reference' => Subscription::newReference(),
                'status' => SubscriptionStatusEnum::PENDING,
                'days' => max(1, $target::displayDays()),
                'amount' => $amount,
                'currency' => $amount === 0 ? null : $target->subscriptionCurrency(),
            ]);

            if ($amount === 0) {
                return $this->validate($subscription, null, notify: false);
            }
            $this->notify($subscription, $target, SubscriptionNotification::REQUESTED);

            return $subscription;
        });
    }

    /**
     * Valide `$subscription` : sa cible est prolongée, la période obtenue gardée ; ses propriétaires prévenus. Déjà
     * traité, ou sa cible disparue : rien.
     */
    public function validate(Subscription $subscription, ?User $by, ?PaymentMethodEnum $method = null, ?string $paymentReference = null, bool $notify = true): Subscription
    {
        return DB::transaction(function () use ($subscription, $by, $method, $paymentReference, $notify): Subscription {
            // Relu verrouillé : deux validations au même instant ne prolongent qu'une fois.
            $subscription->setRawAttributes(Subscription::query()->lockForUpdate()->findOrFail($subscription->getKey())->getAttributes(), true);

            return $this->validateLocked($subscription, $by, $method, $paymentReference, $notify);
        });
    }

    private function validateLocked(Subscription $subscription, ?User $by, ?PaymentMethodEnum $method, ?string $paymentReference, bool $notify): Subscription
    {
        $target = $subscription->target();
        if (! $subscription->isPending() || ! $target instanceof Model) {
            return $subscription;
        }

        $target->extendDisplay();
        $target->refresh();
        $subscription->update([
            'status' => SubscriptionStatusEnum::VALIDATED,
            'payment_method' => $method,
            'payment_reference' => $paymentReference,
            'starts_at' => $target->getAttribute('starts_at'),
            'expires_at' => $target->getAttribute('expires_at'),
            'processed_by' => $by?->getKey(),
            'processed_at' => now(),
        ]);
        if ($notify) {
            $this->notify($subscription, $target, SubscriptionNotification::VALIDATED);
        }

        return $subscription;
    }

    /** Refuse `$subscription` avec le motif `$reason` : ses propriétaires prévenus. Déjà traité : rien. */
    public function refuse(Subscription $subscription, ?User $by, string $reason): Subscription
    {
        return DB::transaction(function () use ($subscription, $by, $reason): Subscription {
            // Relu verrouillé, comme une validation.
            $subscription->setRawAttributes(Subscription::query()->lockForUpdate()->findOrFail($subscription->getKey())->getAttributes(), true);

            return $this->refuseLocked($subscription, $by, $reason);
        });
    }

    private function refuseLocked(Subscription $subscription, ?User $by, string $reason): Subscription
    {
        if (! $subscription->isPending()) {
            return $subscription;
        }

        $subscription->update([
            'status' => SubscriptionStatusEnum::REFUSED,
            'refusal_reason' => $reason,
            'processed_by' => $by?->getKey(),
            'processed_at' => now(),
        ]);
        $target = $subscription->target();
        if ($target !== null) {
            $this->notify($subscription, $target, SubscriptionNotification::REFUSED);
        }

        return $subscription;
    }

    /**
     * La page de la notification « Prolongation à payer » que `$user` a reçue pour `$subscription` (le montant, la
     * référence, les instructions), ou `null` s'il n'en a pas reçu.
     */
    public function requestNotificationLink(Subscription $subscription, User $user): ?string
    {
        $id = $user->notifications()
            ->where('type', SubscriptionNotification::class)
            ->where('data->subscription_id', $subscription->getKey())
            ->latest()
            ->value('id');

        return $id === null ? null : '/notifications/'.$id;
    }

    private function notify(Subscription $subscription, Subscribable $target, string $event): void
    {
        $owners = $target->subscriptionOwners();
        if ($owners->isNotEmpty()) {
            Notification::send($owners, new SubscriptionNotification($subscription, $event));
        }
    }
}
