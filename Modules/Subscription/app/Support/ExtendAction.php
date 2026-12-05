<?php

namespace Modules\Subscription\Support;

use Bza\Form\Support\ListItem;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Notification\Support\NotificationThreads;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Lists\SubscriptionHistoryListing;
use Modules\Subscription\Services\SubscriptionService;

/**
 * « Prolonger » sur la carte d'une offre ou d'un partenaire (décisions 2026-12-03-abonnements et
 * 2026-12-04-formules-abonnement), le même pour « Mes offres » et « Mes partenaires » : l'entrée du menu ⋮, quand elle
 * est permise et qu'une formule est proposée, ouvre l'écran des formules ; « Abonnement » ouvre sa page. Plus de
 * compteur « Paiement en attente » (décision 2026-12-04-carte-sans-paiement-en-attente).
 */
final class ExtendAction
{
    /**
     * `$withSubscription` faux : pas d'« Abonnement », quand l'écran le montre ailleurs (la page d'un partenaire, décision
     * 2026-12-05-carte-partenaire-sans-modifier-abonnement).
     */
    public static function apply(ListItem $item, Subscribable&Model $target, ?User $user, bool $allowed, bool $withSubscription = true): ListItem
    {
        $record = self::record($target, $allowed);
        if ($record !== null) {
            $item->action(__('subscription::subscription.extend'), form: SubscriptionExtendForm::name(), record: $record);
        }

        // « Abonnement » : sa page, à tout moment, pour qui le gère (décision 2026-12-04-page-abonnement), une fois publié :
        // pas pour un brouillon, une offre archivée, un partenaire en validation ou refusé (décision
        // 2026-12-04-abonnement-si-publie).
        $filter = SubscriptionHistoryListing::filterFor($target);
        if ($withSubscription && $filter !== null && $target->isPublishedForDisplay() && $user !== null && $target->subscriptionOwners()->contains(fn (User $owner): bool => (int) $owner->getKey() === (int) $user->getKey())) {
            // Il ouvre le fil d'abonnement, à sa dernière notification (décision 2026-12-04-abonnement-ouvre-le-fil) ; sans
            // notification encore, la page « Abonnement ».
            $page = self::threadPage($target, $user);
            $page !== null
                ? $item->action(__('subscription::subscription.history.menu'), link: $page)
                : $item->action(__('subscription::subscription.history.menu'), list: SubscriptionHistoryListing::name(), filter: $filter);
        }

        // Plus de compteur « Paiement en attente » sur la carte (décision 2026-12-04-carte-sans-paiement-en-attente) :
        // l'abonnement en attente se suit dans sa page « Abonnement » et dans son fil.

        return $item;
    }

    /** La page de la dernière notification du fil d'abonnement de `$target` que `$user` voit, ou `null`. */
    public static function threadPage(Subscribable&Model $target, User $user): ?string
    {
        $type = app(SubscribableTypes::class)->typeOf($target);
        $id = $type === null ? null : app(NotificationThreads::class)->visibleTo($user)
            ->where('thread', SubscriptionThreads::PREFIX.$type.':'.$target->getKey())
            ->latest('created_at')
            ->latest('id')
            ->value('id');

        return $id === null ? null : '/notifications/'.$id;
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
