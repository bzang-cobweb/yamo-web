<?php

namespace Modules\Subscription\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Auth\Models\User;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;

/** Annuler une prolongation en attente (contrat 2026-12-23-annuler-une-prolongation-impayee) ; déjà traitée : 422, avec le mot. */
class SubscriptionCancelController
{
    public function store(Request $request, UserSubscription $userSubscription, SubscriptionService $service): Response
    {
        /** @var User $user */
        $user = $request->user();
        $service->cancelExtension($userSubscription, $user);

        return response()->noContent();
    }
}
