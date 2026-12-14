<?php

namespace Modules\Subscription\Policies;

use Illuminate\Auth\Access\Response;
use Modules\Auth\Models\User;
use Modules\Subscription\Models\SubscriptionPack;

/** Un pack se gère par son détenteur seul (décision 2026-12-14-mes-packs) ; un autre compte : introuvable. */
class SubscriptionPackPolicy
{
    public function manage(User $user, SubscriptionPack $pack): Response
    {
        return (int) $pack->user_id === (int) $user->getKey() ? Response::allow() : Response::denyAsNotFound();
    }
}
