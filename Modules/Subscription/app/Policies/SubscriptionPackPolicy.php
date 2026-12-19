<?php

namespace Modules\Subscription\Policies;

use Illuminate\Auth\Access\Response;
use Modules\Auth\Models\User;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * Un pack se gère et se prolonge par son détenteur seul (décision 2026-12-14-mes-packs) ; un autre compte : introuvable.
 * Le pack d'un partenaire, par ses administrateurs, et il ne se supprime pas (décision 2026-12-16-pack-partenaire).
 */
class SubscriptionPackPolicy
{
    public function manage(User $user, SubscriptionPack $pack): Response
    {
        if ((int) $pack->user_id === (int) $user->getKey()) {
            return Response::allow();
        }
        $owner = $pack->owner();
        if ($owner !== null && $owner->subscriptionOwners()->contains(fn (User $admin): bool => (int) $admin->getKey() === (int) $user->getKey())) {
            return Response::allow();
        }
        // Une mise en avant d'un partenaire : ses administrateurs, pas seulement celui qui l'a prise (contrat
        // 2026-12-20-partenaire-en-vedette).
        $target = $pack->promotedTarget();
        if ($target instanceof Subscribable && $target->subscriptionOwners()->contains(fn (User $admin): bool => (int) $admin->getKey() === (int) $user->getKey())) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    /**
     * Le supprimer (décision 2026-12-14-supprimer-un-pack) : qui le gère, quand il n'est pas en cours ; celui d'un
     * partenaire aussi (décision 2026-12-18-supprimer-abonnement-partout).
     */
    public function delete(User $user, SubscriptionPack $pack): Response
    {
        $manage = $this->manage($user, $pack);

        return $manage->denied() || ! $pack->isRunning() ? $manage : Response::deny();
    }

    /** « Prolonger ce pack » (contrat 2026-12-14-acheter-un-pack) : son détenteur, quand il est prolongeable. */
    public function extend(User $user, SubscriptionPack $pack): Response
    {
        $manage = $this->manage($user, $pack);

        return $manage->denied() || $pack->canExtendDisplay() ? $manage : Response::deny();
    }
}
