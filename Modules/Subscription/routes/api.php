<?php

use Illuminate\Support\Facades\Route;
use Modules\Subscription\Http\Controllers\Api\SubscriptionMessageController;

// Routes API du module Subscription. « Prolonger » est une route de l'offre et du partenaire, qui demande un abonnement
// par `SubscriptionService` (décision 2026-12-03-abonnements). Écrire à l'équipe au sujet d'un abonnement (décision
// 2026-12-04-messages-abonnement).
Route::middleware(['auth:sanctum', 'throttle:20,1'])
    ->post('v1/subscriptions/{userSubscription}/messages', [SubscriptionMessageController::class, 'store'])
    ->whereNumber('userSubscription')
    ->name('v1.subscriptions.messages.store');
