<?php

namespace Modules\Subscription\Concerns;

use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Support\Collection;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Forms\SubscriptionMessageForm;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\PackDaysAdded;
use Modules\Subscription\Notifications\PackReminder;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\PackDaysText;
use Modules\Subscription\Support\PackReminderText;

/**
 * Ses abonnements (décision 2026-12-03-abonnements), pour une offre ou un partenaire qui implémente `Subscribable`.
 * Une liste charge `pendingSubscriptions` pour ne pas lire chaque carte.
 */
trait HasSubscriptions
{
    /**
     * Publiée (une offre) ou acceptée (un partenaire), quel que soit le chemin (l'app, le back-office) : l'abonnement
     * gratuit d'office, s'il y en a un et qu'elle n'en a encore aucun (décision 2026-12-13-abonnement-gratuit-d-office).
     */
    public static function bootHasSubscriptions(): void
    {
        static::saved(function (self $target): void {
            if (! $target->wasRecentlyCreated && ! $target->wasChanged('status')) {
                return;
            }
            app(SubscriptionService::class)->grantFreePlan($target);
        });
        // Supprimée, d'où que ce soit : ses paiements en attente sont refusés (décision
        // 2026-12-23-suppression-refuse-le-paiement). Avant, tant que ses packs et leurs lecteurs se retrouvent.
        static::deleting(function (self $target): void {
            // Un pack supprimé l'est avec ses demandes ; effacée pour de bon, elle est déjà passée par la corbeille.
            if ($target instanceof SubscriptionPack || (method_exists($target, 'isForceDeleting') && $target->isForceDeleting())) {
                return;
            }
            app(SubscriptionService::class)->refuseForDeleted($target);
        });
    }

    /**
     * Le début de la page de sa conversation d'abonnement : son titre, son dernier abonnement et « Écrire » à son sujet.
     *
     * @return array<string, mixed>
     */
    public function subscriptionPage(): array
    {
        $latest = $this->latestSubscription();
        $thread = $latest === null ? 'subscription:'.$this->getKey() : (string) SubscriptionNotification::threadOf($latest);

        return [
            'title' => SubscriptionNotification::cardTitle($thread),
            'subscription_id' => $latest?->getKey(),
            'link' => $latest === null ? null : SubscriptionMessageForm::link($latest),
            'link_label' => (string) __('subscription::subscription.message.write'),
        ];
    }

    /**
     * Son dernier abonnement, celui dont parlent son fil et sa carte : une demande annulée par le membre n'en est plus un
     * (contrat 2026-12-23-annuler-une-prolongation-impayee).
     */
    public function latestSubscription(): ?UserSubscription
    {
        return $this->subscriptions()->where('status', '!=', SubscriptionStatusEnum::CANCELLED)->latest('id')->first();
    }

    /**
     * La ligne de sa carte dans « Messages », comme pour une demande (décision 2026-12-10-carte-abonnement-comme-fil) : le
     * sous-titre de son fil (« Abonnement · 3 mois », `subscriptionKindLine`), puis le statut de son dernier abonnement en texte (« · Validé »,
     * « · Refusé », « · Paiement en attente »).
     */
    public function subscriptionCardLine(): string
    {
        $latest = $this->latestSubscription();
        if ($latest === null) {
            return (string) __('subscription::subscription.label');
        }
        $line = $this->subscriptionKindLine($latest);

        return $line.' · '.($latest->status === SubscriptionStatusEnum::PENDING ? (string) __('subscription::subscription.card_pending') : $latest->status->label());
    }

    /**
     * Le type de `$subscription` dans « Messages » et sous le titre de son fil : « Abonnement · 3 mois ». Un pack le
     * remplace par « Pack 5 offres · 1 mois » (« messages et fils pack: pack x offres . x mois »).
     */
    public function subscriptionKindLine(UserSubscription $subscription, ?string $locale = null): string
    {
        return __('subscription::subscription.label', [], $locale).' · '.trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale);
    }

    /**
     * Une ligne de sa conversation d'abonnement : « Message », ou l'étape (« Demande d'abonnement · 6 mois »).
     */
    public function subscriptionStepLabel(ConversationMessage $step): string
    {
        if (! $step->isEvent()) {
            return (string) __('subscription::subscription.message.title');
        }
        // Un rappel du pack : « Bientôt terminé » (contrat 2026-12-22-rappels-de-fin-de-pack).
        if (in_array($step->event, PackReminder::EVENTS, true)) {
            return PackReminderText::title((string) $step->event);
        }
        if ($step->event === PackDaysAdded::EVENT) {
            return PackDaysText::title();
        }
        $title = (string) __('subscription::subscription.notify.'.$step->event.'.title');
        $months = (int) ($step->data['months'] ?? 0);

        return $months === 0 ? $title : $title.' · '.trans_choice('subscription::subscription.months', $months, ['count' => $months]);
    }

    /** Par défaut, ceux qui les gèrent. */
    public function subscriptionReaders(): Collection
    {
        return $this->subscriptionOwners();
    }

    public function subscriptionRoleLabel(User $user): ?string
    {
        return null;
    }

    /**
     * Les participants de sa conversation d'abonnement (chantier 2026-12-08-conversations) : ceux qui gèrent ses
     * abonnements (`owner`), ceux qui les lisent seulement (`member`) et le compte de l'équipe (`team`).
     *
     * @return array<int, string>
     */
    public function subscriptionParticipants(): array
    {
        $participants = [];
        foreach ($this->subscriptionOwners() as $owner) {
            $participants[(int) $owner->getKey()] = 'owner';
        }
        // L'équipe avant les simples membres : son compte, membre d'un partenaire, reste celui de l'équipe.
        $team = SubscriptionService::team((int) $this->getAttribute('country_id'));
        if ($team !== null) {
            $participants[(int) $team->getKey()] ??= 'team';
        }
        foreach ($this->subscriptionReaders() as $reader) {
            $participants[(int) $reader->getKey()] ??= 'member';
        }

        return $participants;
    }

    /**
     * Ceux de son pack (décision 2026-12-16-achat-rattache-au-pack) : une offre ou un partenaire, par son
     * `subscription_pack_id` ; sans pack, aucun. Un pack, les siens (`SubscriptionPack::subscriptions`).
     *
     * @return HasOneOrMany<UserSubscription, $this, mixed>
     */
    public function subscriptions(): HasOneOrMany
    {
        return $this->hasMany(UserSubscription::class, 'subscription_pack_id', 'subscription_pack_id');
    }

    /** @return HasOneOrMany<UserSubscription, $this, mixed> */
    public function pendingSubscriptions(): HasOneOrMany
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
