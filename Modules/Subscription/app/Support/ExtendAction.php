<?php

namespace Modules\Subscription\Support;

use Bza\Form\Support\ListItem;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Forms\SubscriptionExtendForm;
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
        $type = app(SubscribableTypes::class)->typeOf($target);
        if ($allowed && $type !== null && $service->plansFor($target)->isNotEmpty()) {
            $item->action(__('subscription::subscription.extend'), form: SubscriptionExtendForm::name(), record: $type.'.'.$target->getKey());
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
}
