<?php

namespace Modules\Subscription\Support;

use Bza\Form\Support\ListItem;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Lists\SubscriptionHistoryListing;
use Modules\Subscription\Services\SubscriptionService;

/**
 * « Prolonger » sur la carte d'une offre ou d'un partenaire (décisions 2026-12-03-abonnements et
 * 2026-12-04-formules-abonnement), le même pour « Mes offres » et « Mes partenaires » : l'entrée du menu ⋮, quand elle
 * est permise et qu'une formule est proposée, ouvre l'écran des formules ; un abonnement en attente de paiement, un
 * compteur en bas de la carte ouvre la notification avec le montant, la référence et les instructions.
 */
final class ExtendAction
{
    public static function apply(ListItem $item, Subscribable&Model $target, ?User $user, bool $allowed): ListItem
    {
        $service = app(SubscriptionService::class);
        $record = self::record($target, $allowed);
        if ($record !== null) {
            $item->action(__('subscription::subscription.extend'), form: SubscriptionExtendForm::name(), record: $record);
        }

        // « Abonnement » : sa page, à tout moment, pour qui le gère (décision 2026-12-04-page-abonnement).
        $filter = SubscriptionHistoryListing::filterFor($target);
        if ($filter !== null && $user !== null && $target->subscriptionOwners()->contains(fn (User $owner): bool => (int) $owner->getKey() === (int) $user->getKey())) {
            $item->action(__('subscription::subscription.history.menu'), list: SubscriptionHistoryListing::name(), filter: $filter);
        }

        $pending = $target->pendingSubscription();
        if ($pending !== null && $user !== null) {
            $item->counter(
                // « Paiement en attente » : la référence est dans la notification qu'il ouvre (tenait sur deux lignes).
                __('subscription::subscription.pending_detail'),
                'notifications',
                link: $service->requestNotificationLink($pending, $user) ?? '/notifications',
                tone: 'warning',
                atBottom: true,
            );
        }

        return $item;
    }

    /**
     * L'enregistrement du formulaire « Prolonger » (« offer.3 ») quand il est proposé : permis (`$allowed`, la règle
     * `extend` : publié, dans ses derniers jours, fini ou sans dates, sans abonnement en attente), d'un type déclaré, et
     * avec une formule proposée ; sinon `null`. La carte et la page « Abonnement » (décision
     * 2026-12-04-page-abonnement-prolonger) suivent cette règle.
     */
    public static function record(Subscribable&Model $target, bool $allowed): ?string
    {
        if (! $allowed) {
            return null;
        }
        $type = app(SubscribableTypes::class)->typeOf($target);
        if ($type === null || app(SubscriptionService::class)->plansFor($target)->isEmpty()) {
            return null;
        }

        return $type.'.'.$target->getKey();
    }
}
