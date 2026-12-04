<?php

namespace Modules\Subscription\Services;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\User;
use Modules\Notification\Support\NotificationThreads;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionMessageReceived;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Les abonnements (décisions 2026-12-03-abonnements et 2026-12-04-formules-abonnement) : « Prolonger » ouvre la liste
 * des formules ; en choisir une prend un abonnement ; gratuite, il est validé tout de suite ; payante, il attend le
 * paiement, fait hors de l'app avec sa référence, et l'équipe le valide ou le refuse au back-office. Valider prolonge la
 * période d'affichage de la durée de la formule ; un abonnement traité ne se traite plus.
 */
class SubscriptionService
{
    public function __construct(private readonly SubscribableTypes $types) {}

    /**
     * Les formules proposées pour `$target` : celles de son type et de son pays, actives, la plus courte d'abord.
     *
     * @return Collection<int, Subscription>
     */
    public function plansFor(Subscribable&Model $target): Collection
    {
        $type = $this->types->typeOf($target);
        $countryId = (int) $target->getAttribute('country_id');
        if ($type === null || $countryId === 0) {
            return new Collection;
        }

        return Subscription::query()->offeredFor($type, $countryId)->with('country')->get();
    }

    /** La formule `$planId` si elle est proposée pour `$target` ; sinon une erreur sur le champ `subscription`. */
    public function planFor(Subscribable&Model $target, mixed $planId): Subscription
    {
        $plan = is_numeric($planId) ? $this->plansFor($target)->firstWhere('id', (int) $planId) : null;
        if (! $plan instanceof Subscription) {
            throw ValidationException::withMessages(['subscription' => __('subscription::subscription.choose')]);
        }

        return $plan;
    }

    /**
     * Prend la formule `$plan` pour `$target`, par `$user`. Un abonnement déjà en attente est rendu tel quel. Gratuite :
     * validé aussitôt, sans notification (le message de l'app suffit) ; payante : ses propriétaires reçoivent le
     * montant, la référence et les instructions de paiement.
     */
    public function request(Subscribable&Model $target, Subscription $plan, ?User $user): UserSubscription
    {
        return DB::transaction(function () use ($target, $plan, $user): UserSubscription {
            // Un seul en attente à la fois : la ligne verrouillée, deux demandes rapprochées n'en créent qu'une.
            $target->newQuery()->whereKey($target->getKey())->lockForUpdate()->first();
            $pending = $target->pendingSubscription();
            if ($pending !== null) {
                return $pending;
            }

            $plan->loadMissing('country');
            /** @var UserSubscription $subscription */
            $subscription = $target->subscriptions()->create([
                'user_id' => $user?->getKey(),
                'subscription_id' => $plan->getKey(),
                'reference' => UserSubscription::newReference(),
                'status' => SubscriptionStatusEnum::PENDING,
                'months' => $plan->months,
                'amount' => $plan->price,
                'currency' => $plan->price === 0 ? null : $plan->country?->currency,
            ]);

            if ($plan->price === 0) {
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
    public function validate(UserSubscription $subscription, ?User $by, ?PaymentMethodEnum $method = null, ?string $paymentReference = null, bool $notify = true): UserSubscription
    {
        return DB::transaction(function () use ($subscription, $by, $method, $paymentReference, $notify): UserSubscription {
            // Relu verrouillé : deux validations au même instant ne prolongent qu'une fois.
            $subscription->setRawAttributes(UserSubscription::query()->lockForUpdate()->findOrFail($subscription->getKey())->getAttributes(), true);

            return $this->validateLocked($subscription, $by, $method, $paymentReference, $notify);
        });
    }

    private function validateLocked(UserSubscription $subscription, ?User $by, ?PaymentMethodEnum $method, ?string $paymentReference, bool $notify): UserSubscription
    {
        $target = $subscription->target();
        if (! $subscription->isPending() || ! $target instanceof Model) {
            return $subscription;
        }

        $target->extendDisplay($subscription->months);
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
    public function refuse(UserSubscription $subscription, ?User $by, string $reason): UserSubscription
    {
        return DB::transaction(function () use ($subscription, $by, $reason): UserSubscription {
            // Relu verrouillé, comme une validation.
            $subscription->setRawAttributes(UserSubscription::query()->lockForUpdate()->findOrFail($subscription->getKey())->getAttributes(), true);

            return $this->refuseLocked($subscription, $by, $reason);
        });
    }

    private function refuseLocked(UserSubscription $subscription, ?User $by, string $reason): UserSubscription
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
     * Un message au sujet d'un abonnement (décision 2026-12-04-messages-abonnement) : une seule notification, envoyée à
     * l'autre partie. Du propriétaire : au compte du back-office des abonnements (page Application, décision
     * 2026-12-04-compte-des-abonnements), à défaut au premier super administrateur. De l'équipe : à celui qui a pris l'abonnement s'il le gère encore, sinon au premier
     * qui le gère ; le fil de groupe d'un partenaire le montre à tous ses comptes. Sans destinataire, rien n'est envoyé.
     */
    public function message(UserSubscription $subscription, User $sender, string $text, bool $fromTeam): void
    {
        $recipient = $fromTeam ? $this->ownerRecipient($subscription) : $this->teamRecipient();
        if ($recipient !== null) {
            $recipient->notify(new SubscriptionMessageReceived($subscription, $sender, trim($text), $fromTeam));
        }
    }

    /** Le compte du back-office qui reçoit les messages des propriétaires. */
    private function teamRecipient(): ?User
    {
        // Le compte réglé pour les abonnements (décision 2026-12-04-compte-des-abonnements), à défaut le premier super
        // administrateur.
        return Setting::subscriptionNotifyUser() ?? User::role(RoleEnum::SUPER_ADMIN->value)->oldest('id')->first();
    }

    /** Le propriétaire qui reçoit les réponses de l'équipe. */
    private function ownerRecipient(UserSubscription $subscription): ?User
    {
        $owners = $subscription->target()?->subscriptionOwners() ?? collect();

        return $owners->first(fn (User $owner): bool => (int) $owner->getKey() === (int) $subscription->user_id) ?? $owners->first();
    }

    /**
     * La page de la notification « Demande d'abonnement » de `$subscription` que `$user` voit (reçue, ou dans le fil de
     * ce qu'il gère : décision 2026-12-04-fil-abonnement-partenaire-a-part), ou `null`.
     */
    public function requestNotificationLink(UserSubscription $subscription, User $user): ?string
    {
        $id = app(NotificationThreads::class)->visibleTo($user)
            ->where('type', SubscriptionNotification::class)
            ->where('data->subscription_id', $subscription->getKey())
            ->latest()
            ->value('id');

        return $id === null ? null : '/notifications/'.$id;
    }

    /**
     * Une seule notification par étape (décision 2026-12-04-fil-abonnement-partenaire-a-part) : à celui qui a pris
     * l'abonnement s'il le gère encore, sinon au premier qui le gère ; son fil est un fil de groupe, que lisent tous
     * ceux qui le gèrent.
     */
    private function notify(UserSubscription $subscription, Subscribable $target, string $event): void
    {
        $this->ownerRecipient($subscription)?->notify(new SubscriptionNotification($subscription, $event));
    }
}
