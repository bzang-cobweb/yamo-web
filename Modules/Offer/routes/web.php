<?php

use Illuminate\Support\Facades\Route;
use Modules\Offer\Http\Controllers\Web\BookingCalendarController;
use Modules\Offer\Http\Controllers\Web\BookingReceiptController;
use Modules\Offer\Http\Controllers\Web\OfferCalendarController;

// Routes web du module Offer : chaque route qui agit sur un modèle porte la garde
// `can:` de sa policy (bza-laravel:create-policy).

// Le calendrier et le reçu d'une réservation, ouverts dans le navigateur du téléphone, sans la session de l'app : la
// signature du lien, donné au client et au propriétaire seulement, tient lieu de garde (décision
// 2026-12-10-calendrier-et-recu).
Route::middleware('signed:relative')->group(function (): void {
    Route::get('/bookings/{booking}/calendar.ics', BookingCalendarController::class)->name('offer.bookings.calendar');
    Route::get('/bookings/{booking}/receipt', BookingReceiptController::class)->name('offer.bookings.receipt');
});

// Le calendrier d'une offre, à suivre dans un agenda ou sur une autre plateforme : un lien signé sans échéance, donné au
// propriétaire seul sur la page de l'offre (décision 2026-12-11-exporter-le-calendrier).
Route::get('/offers/{offer}/calendar.ics', OfferCalendarController::class)->middleware('signed:relative')->name('offer.offers.calendar');
