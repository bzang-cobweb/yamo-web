<?php

namespace Modules\Subscription\Support;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Submission;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Services\SubscriptionService;

/**
 * « Prolonger » sur la carte d'une offre ou d'un partenaire (décisions 2026-12-03-prolonger-offre et
 * 2026-12-03-abonnements), le même pour « Mes offres » et « Mes partenaires » : l'entrée du menu ⋮ quand elle est
 * permise, et, un abonnement en attente de paiement, un compteur en bas de la carte qui ouvre la notification avec le
 * montant, la référence et les instructions.
 */
final class ExtendAction
{
    /**
     * @param  array<string, mixed>  $parameters  les paramètres de la route `$route` (`api.v1.offers.extend`)
     */
    public static function apply(ListItem $item, Subscribable&Model $target, ?User $user, bool $allowed, string $route, array $parameters): ListItem
    {
        $locale = app()->getLocale();
        if ($allowed) {
            $price = $target::subscriptionPrice();
            // Gratuit : prolongé tout de suite, la nouvelle fin dans le message ; payant : la demande part, à payer.
            $message = $price === 0
                ? __('subscription::subscription.extended', ['date' => $target->extendedDisplayEnd()->locale($locale)->isoFormat('LL')])
                : __('subscription::subscription.requested', ['amount' => Subscription::formatAmount($price, $target->subscriptionCurrency(), $locale)]);
            $item->action(__('subscription::subscription.extend'), submission: Submission::toRoute($route, SuccessAction::BACK, $message, parameters: $parameters));
        }

        $pending = $target->pendingSubscription();
        if ($pending !== null && $user !== null) {
            $item->counter(
                __('subscription::subscription.pending_detail', ['reference' => $pending->reference]),
                'notifications',
                link: app(SubscriptionService::class)->requestNotificationLink($pending, $user) ?? '/notifications',
                tone: 'warning',
                atBottom: true,
            );
        }

        return $item;
    }
}
