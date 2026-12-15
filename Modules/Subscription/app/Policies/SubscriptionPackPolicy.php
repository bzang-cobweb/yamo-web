<?php

namespace Modules\Subscription\Policies;

use Illuminate\Auth\Access\Response;
use Modules\Auth\Models\User;
use Modules\Subscription\Models\SubscriptionPack;

/** Un pack se gère et se prolonge par son détenteur seul (décision 2026-12-14-mes-packs) ; un autre compte : introuvable. */
class SubscriptionPackPolicy
{
    public function manage(User $user, SubscriptionPack $pack): Response
    {
        return (int) $pack->user_id === (int) $user->getKey() ? Response::allow() : Response::denyAsNotFound();
    }

    /** Le supprimer (décision 2026-12-14-supprimer-un-pack) : son détenteur, quand il n'est pas en cours. */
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
