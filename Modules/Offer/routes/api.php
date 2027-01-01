<?php

// Routes d'API du module Offer (préfixe `api`, noms `api.`) : chaque route qui agit
// sur un modèle porte la garde `can:` de sa policy (bza-laravel:create-policy).
// Sans domaine choisi, elles répondent 404 (décision 2026-11-18-offres-et-domaines).

use Illuminate\Support\Facades\Route;
use Modules\Offer\Http\Controllers\Api\BookingController;
use Modules\Offer\Http\Controllers\Api\HomeController;
use Modules\Offer\Http\Controllers\Api\MemberController;
use Modules\Offer\Http\Controllers\Api\OfferCalendarController;
use Modules\Offer\Http\Controllers\Api\OfferController;
use Modules\Offer\Http\Controllers\Api\OfferFavoriteController;
use Modules\Offer\Http\Controllers\Api\OfferMessageController;
use Modules\Offer\Http\Controllers\Api\OfferReportController;
use Modules\Offer\Http\Controllers\Api\OfferReviewController;
use Modules\Offer\Http\Controllers\Api\ReviewReplyController;
use Modules\Offer\Http\Controllers\Api\ReviewReportController;
use Modules\Offer\Http\Controllers\Api\WishlistController;
use Modules\Offer\Http\Middleware\RequireOfferDomain;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\Wishlist;
use Modules\Offer\Support\ReviewReport;

// Fiche d'une offre, ouverte sans connexion (décision 2026-11-18-fiche-offre) :
// l'autorisation (policy `show`, compte facultatif) est faite dans le contrôleur.
// L'accueil de l'app : un carrousel par ville (décision 2026-11-23-accueil-carrousels-par-ville).
Route::middleware([RequireOfferDomain::class, 'throttle:60,1'])->get('v1/home', [HomeController::class, 'index'])->name('v1.home');
Route::middleware(RequireOfferDomain::class)->get('v1/offers/{offer}', [OfferController::class, 'show'])->name('v1.offers.show');
// La fiche ouverte, par n'importe quel lien : un clic de plus (décision 2026-11-25-clic-a-l-ouverture).
// Les cartes apparues à l'écran, signalées par lots (décision 2026-12-20-vues-reelles).
Route::middleware([RequireOfferDomain::class, 'throttle:120,1'])->post('v1/offers/views', [OfferController::class, 'views'])->name('v1.offers.views');
Route::middleware([RequireOfferDomain::class, 'throttle:30,1'])->post('v1/offers/{offer}/click', [OfferController::class, 'click'])->whereNumber('offer')->name('v1.offers.click');
// « Signaler l'annonce », depuis le bas de sa fiche (contrat 2026-12-21-signaler-une-annonce).
Route::middleware([RequireOfferDomain::class, 'auth:sanctum', 'throttle:10,1'])->post('v1/offers/{offer}/report', [OfferReportController::class, 'store'])->whereNumber('offer')->can('report', 'offer')->name('v1.offers.report');
// Signaler un avis ou une réponse (contrat 2027-01-01-signaler-un-avis) ; le droit est dans le contrôleur, selon la sorte.
Route::middleware([RequireOfferDomain::class, 'auth:sanctum', 'throttle:10,1'])->post('v1/reviews/{type}/{review}/report', [ReviewReportController::class, 'store'])->whereIn('type', array_keys(ReviewReport::MODELS))->whereNumber('review')->name('v1.reviews.report');
// Tous ses avis, par pages, ouverts sans connexion comme la fiche (décision 2026-11-19-nuit-tous-les-avis).
Route::middleware([RequireOfferDomain::class, 'throttle:60,1'])->get('v1/offers/{offer}/reviews', [OfferReviewController::class, 'index'])->name('v1.offers.reviews.index');

// Le calendrier de toutes ses offres, l'onglet « Calendrier » de « Mes offres » (décision 2026-12-02-calendrier-mes-offres).
Route::middleware(['auth:sanctum', RequireOfferDomain::class])->prefix('v1/my-offers/calendar')->name('v1.my-offers.calendar.')->group(function () {
    Route::get('/', [OfferCalendarController::class, 'overview'])->name('month');
    Route::get('{date}', [OfferCalendarController::class, 'overviewDay'])->where('date', '\d{4}-\d{2}-\d{2}')->name('day');
});

Route::middleware(['auth:sanctum', RequireOfferDomain::class])->prefix('v1/offers')->name('v1.offers.')->group(function () {
    Route::post('/', [OfferController::class, 'store'])->can('create', Offer::class)->name('store');
    // `{section}` : une seule étape, depuis « Informations » de la page de l'offre (décision 2026-12-05-page-offre-etapes).
    Route::patch('{offer}/{section?}', [OfferController::class, 'update'])->whereNumber('section')->can('update', 'offer')->name('update');
    Route::delete('{offer}', [OfferController::class, 'destroy'])->can('delete', 'offer')->name('destroy');
    // Publier ou repasser en brouillon, depuis le menu de « Mes logements » (décision 2026-11-23-publier-depublier-menu).
    Route::post('{offer}/publish', [OfferController::class, 'publish'])->can('publish', 'offer')->name('publish');
    // Dupliquer son offre, en brouillon (décision 2026-12-11-dupliquer-une-offre).
    Route::post('{offer}/duplicate', [OfferController::class, 'duplicate'])->can('duplicate', 'offer')->name('duplicate');
    Route::post('{offer}/unpublish', [OfferController::class, 'unpublish'])->can('unpublish', 'offer')->name('unpublish');
    // Prolonger sa période d'affichage, depuis le menu de « Mes offres » (décision 2026-12-03-prolonger-offre).
    Route::post('{offer}/extend', [OfferController::class, 'extend'])->can('extend', 'offer')->name('extend');
    // Choisir un pack de mise en avant (contrat 2026-12-18-mise-en-avant-par-packs).
    Route::post('{offer}/promote/{type}', [OfferController::class, 'promote'])->whereIn('type', Offer::PROMOTION_TYPES)->can('extend', 'offer')->name('promote');

    // Demander une réservation ou une visite (décision 2026-11-19-contrat-reservations).
    Route::post('{offer}/bookings', [BookingController::class, 'store'])->can('book', 'offer')->middleware('throttle:20,1')->name('bookings.store');

    // Écrire à l'éditeur, ou lui répondre (décision 2026-11-26-messages-editeur) : les droits dépendent du membre à qui
    // l'on répond, envoyé dans la requête ; `OfferMessageRequest` les vérifie par la policy (`message`).
    Route::post('{offer}/messages', [OfferMessageController::class, 'store'])->middleware('throttle:20,1')->name('messages.store');

    // Le calendrier de son offre : un mois, un jour, bloquer et débloquer (décision 2026-11-19-contrat-calendrier-offre).
    Route::get('{offer}/calendar', [OfferCalendarController::class, 'month'])->can('update', 'offer')->name('calendar.month');
    Route::get('{offer}/calendar/{date}', [OfferCalendarController::class, 'day'])->can('update', 'offer')->where('date', '\d{4}-\d{2}-\d{2}')->name('calendar.day');
    Route::put('{offer}/blocked-dates/{date}', [OfferCalendarController::class, 'block'])->can('update', 'offer')->where('date', '\d{4}-\d{2}-\d{2}')->name('blocked-dates.save');
    Route::delete('{offer}/blocked-dates/{date}', [OfferCalendarController::class, 'unblock'])->can('update', 'offer')->where('date', '\d{4}-\d{2}-\d{2}')->name('blocked-dates.destroy');

    // Ses favoris (décision 2026-11-19-contrat-vedette-favoris), rangés dans ses listes (décision
    // 2026-11-27-listes-de-favoris) : une nouvelle liste nommée, ou l'une des siennes (le panneau du cœur, liste
    // `offer.wishlist-picker`, décision 2026-12-01-panneau-favoris-servi).
    Route::put('{offer}/favorite', [OfferFavoriteController::class, 'save'])->can('favorite', 'offer')->name('favorite.save');
    Route::put('{offer}/wishlists/{wishlist}', [OfferFavoriteController::class, 'saveTo'])->can('favorite', 'offer')->whereNumber('wishlist')->name('wishlists.save');
    Route::delete('{offer}/favorite', [OfferFavoriteController::class, 'destroy'])->can('unfavorite', 'offer')->name('favorite.destroy');
});

// Ses listes de favoris (décision 2026-11-27-listes-de-favoris) : le bloc « Récemment consultés » de l'accueil, renommer
// et supprimer une liste, en retirer une offre. Une liste d'un autre répond 404 (`WishlistPolicy`).
Route::middleware(['auth:sanctum', RequireOfferDomain::class])->prefix('v1/wishlists')->name('v1.wishlists.')->group(function () {
    Route::get('recent', [WishlistController::class, 'recent'])->can('viewAny', Wishlist::class)->middleware('throttle:60,1')->name('recent');
    Route::patch('{wishlist}', [WishlistController::class, 'update'])->can('update', 'wishlist')->whereNumber('wishlist')->name('update');
    Route::delete('{wishlist}', [WishlistController::class, 'destroy'])->can('delete', 'wishlist')->whereNumber('wishlist')->name('destroy');
    Route::delete('{wishlist}/offers/{offer}', [WishlistController::class, 'removeOffer'])->can('removeOffer', 'wishlist')->whereNumber(['wishlist', 'offer'])->name('offers.destroy');
});

// La page publique d'un membre, pour un compte connecté (décision 2026-11-19-page-membre) ; cachée à ce compte, le
// minimum (décision 2026-12-19-profil-minimal).
Route::middleware(['auth:sanctum', RequireOfferDomain::class, 'throttle:60,1'])
    ->get('v1/members/{member}', [MemberController::class, 'show'])
    ->whereNumber('member')
    // Supprimé, son panneau s'ouvre encore depuis un séjour en cours, pour son téléphone ; sinon 404 (`MemberController`).
    ->withTrashed()
    ->name('v1.members.show');

// Répondre à une demande (le propriétaire), l'annuler (le membre) : décision 2026-11-19-contrat-reservations.
Route::middleware(['auth:sanctum', RequireOfferDomain::class])->prefix('v1/bookings')->name('v1.bookings.')->group(function () {
    Route::post('{booking}/answer', [BookingController::class, 'answer'])->can('answer', 'booking')->name('answer');
    // Accepter d'un geste, depuis la carte de la demande (décision 2026-11-19-contrat-reservations-logements-profil).
    Route::post('{booking}/accept', [BookingController::class, 'accept'])->can('answer', 'booking')->name('accept');
    Route::post('{booking}/cancel', [BookingController::class, 'cancel'])->can('cancel', 'booking')->name('cancel');
    // Le séjour n'a pas eu lieu : le dire, le contester (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
    Route::post('{booking}/no-stay', [BookingController::class, 'noStay'])->can('declareNoStay', 'booking')->middleware('throttle:20,1')->name('no-stay');
    Route::post('{booking}/contest', [BookingController::class, 'contest'])->can('contestNoStay', 'booking')->middleware('throttle:20,1')->name('contest');
    // Écrire dans le fil d'une demande, à l'autre partie (décision 2026-12-04-messages-demande).
    Route::post('{booking}/messages', [BookingController::class, 'message'])->can('message', 'booking')->middleware('throttle:20,1')->name('messages.store');
    // Inviter le membre à donner son avis, une fois la demande terminée (décision 2026-11-22-inviter-avis-depuis-la-demande).
    Route::post('{booking}/invite-review', [BookingController::class, 'inviteReview'])->can('inviteReview', 'booking')->middleware('throttle:10,1')->name('invite-review');
    // Noter le membre, une fois la demande terminée (décision 2026-12-07-noter-le-membre).
    // Son avis sur le logement pour ce séjour (décision 2026-12-07-avis-par-sejour).
    Route::put('{booking}/review', [OfferReviewController::class, 'save'])->can('review', 'booking')->middleware('throttle:20,1')->name('review.save');
    // Le retirer (décision 2027-01-01-avis-depuis-la-reservation).
    Route::delete('{booking}/review', [OfferReviewController::class, 'destroy'])->can('deleteReview', 'booking')->middleware('throttle:20,1')->name('review.destroy');
    Route::put('{booking}/guest-review', [BookingController::class, 'reviewGuest'])->can('reviewGuest', 'booking')->middleware('throttle:20,1')->name('guest-review.save');
    Route::delete('{booking}/guest-review', [BookingController::class, 'destroyGuestReview'])->can('deleteGuestReview', 'booking')->middleware('throttle:20,1')->name('guest-review.destroy');
    // Répondre publiquement à l'avis du client (contrat 2026-12-29-repondre-publiquement-a-un-avis).
    Route::put('{booking}/review-reply', [ReviewReplyController::class, 'save'])->can('replyToReview', 'booking')->middleware('throttle:20,1')->name('review-reply.save');
    Route::delete('{booking}/review-reply', [ReviewReplyController::class, 'destroy'])->can('replyToReview', 'booking')->middleware('throttle:20,1')->name('review-reply.destroy');
    // Afficher ou masquer l'adresse du logement au demandeur (décision 2026-11-21-afficher-adresse).
    Route::post('{booking}/address/show', [BookingController::class, 'showAddress'])->can('manageAddress', 'booking')->name('address.show');
    Route::post('{booking}/address/hide', [BookingController::class, 'hideAddress'])->can('manageAddress', 'booking')->name('address.hide');
    // Modifier sa demande, tant qu'elle est en attente (décision 2026-11-21-modifier-reservation).
    Route::put('{booking}', [BookingController::class, 'update'])->can('edit', 'booking')->middleware('throttle:20,1')->name('update');
});
