<?php

namespace Modules\Subscription\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Subscription\Forms\SubscriptionMessageForm;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;

/**
 * Écrire à l'équipe au sujet d'un abonnement (décision 2026-12-04-messages-abonnement). Pour qui le gère ; sinon 403. La
 * réponse est vide : l'app revient à la page.
 */
class SubscriptionMessageController
{
    public function store(Request $request, UserSubscription $userSubscription): Response
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('message', $userSubscription);
        /** @var array{message: string} $data */
        $data = $request->validate(['message' => ['required', 'string', 'max:'.SubscriptionMessageForm::MAX_LENGTH]]);
        app(SubscriptionService::class)->message($userSubscription, $user, $data['message'], fromTeam: false);

        return response()->noContent();
    }
}
