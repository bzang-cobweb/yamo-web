<?php

use Illuminate\Support\Facades\Route;
use Modules\Subscription\Http\Controllers\Api\SubscriptionCancelController;
use Modules\Subscription\Http\Controllers\Api\SubscriptionMessageController;
use Modules\Subscription\Http\Controllers\Api\SubscriptionPackController;

// Routes API du module Subscription. « Prolonger » est une route de l'offre et du partenaire, qui demande un abonnement
// par `SubscriptionService` (décision 2026-12-03-abonnements). Écrire à l'équipe au sujet d'un abonnement (décision
// 2026-12-04-messages-abonnement).
Route::middleware(['auth:sanctum', 'throttle:20,1'])
    ->post('v1/subscriptions/{userSubscription}/messages', [SubscriptionMessageController::class, 'store'])
    ->whereNumber('userSubscription')
    ->name('v1.subscriptions.messages.store');

// Annuler sa prolongation en attente (contrat 2026-12-23-annuler-une-prolongation-impayee) ; qui gère le pack, vérifié sous verrou
// par `SubscriptionService::cancelExtension`.
Route::middleware(['auth:sanctum', 'throttle:20,1'])
    ->post('v1/subscriptions/{userSubscription}/cancel', [SubscriptionCancelController::class, 'store'])
    ->whereNumber('userSubscription')
    ->name('v1.subscriptions.cancel');

// Ajouter des offres à un pack, ou en retirer une, depuis ses offres (décision 2026-12-14-mes-packs) ; son détenteur seul.
Route::middleware(['auth:sanctum', 'throttle:30,1', 'can:manage,pack'])->group(function (): void {
    Route::post('v1/subscription-packs/{pack}/offers', [SubscriptionPackController::class, 'store'])->whereNumber('pack')->name('v1.subscription-packs.offers.store');
    Route::delete('v1/subscription-packs/{pack}/offers/{offer}', [SubscriptionPackController::class, 'destroy'])->whereNumber(['pack', 'offer'])->name('v1.subscription-packs.offers.destroy');
});

// Acheter un pack depuis « Tarifs » ; le prolonger depuis sa page (contrat 2026-12-14-acheter-un-pack).
Route::middleware(['auth:sanctum', 'throttle:20,1', 'can:buy,plan'])
    ->post('v1/subscription-plans/{plan}/packs', [SubscriptionPackController::class, 'buy'])
    ->whereNumber('plan')
    ->name('v1.subscription-plans.packs.store');
// Prendre un pack depuis « Les packs » de « Mes packs », sa formule choisie (décision 2026-12-16-les-packs-en-panneau).
Route::middleware(['auth:sanctum', 'throttle:20,1'])
    ->post('v1/subscription-packs', [SubscriptionPackController::class, 'choose'])
    ->name('v1.subscription-packs.store');
// Prendre un pack depuis la page d'une offre et l'y mettre (décision 2026-12-16-prendre-un-pack-depuis-une-offre) ; les
// droits de la cible (`extend`) dans le contrôleur.
Route::middleware(['auth:sanctum', 'throttle:20,1'])
    ->post('v1/subscription-packs/take/{type}/{id}', [SubscriptionPackController::class, 'take'])
    ->where('type', '[a-z_]+')
    ->whereNumber('id')
    ->name('v1.subscription-packs.take');
Route::middleware(['auth:sanctum', 'throttle:20,1', 'can:extend,pack'])
    ->post('v1/subscription-packs/{pack}/extend', [SubscriptionPackController::class, 'extend'])
    ->whereNumber('pack')
    ->name('v1.subscription-packs.extend');
// Supprimer un pack qui n'est pas en cours (décision 2026-12-14-supprimer-un-pack).
Route::middleware(['auth:sanctum', 'throttle:20,1', 'can:delete,pack'])
    ->delete('v1/subscription-packs/{pack}', [SubscriptionPackController::class, 'delete'])
    ->whereNumber('pack')
    ->name('v1.subscription-packs.destroy');
// Renommer un pack (décision 2026-12-15-nom-du-pack) ; son détenteur seul.
Route::middleware(['auth:sanctum', 'throttle:30,1', 'can:manage,pack'])
    ->put('v1/subscription-packs/{pack}', [SubscriptionPackController::class, 'update'])
    ->whereNumber('pack')
    ->name('v1.subscription-packs.update');
