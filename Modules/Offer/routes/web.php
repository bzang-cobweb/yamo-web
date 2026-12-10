<?php

use Illuminate\Support\Facades\Route;
use Modules\Offer\Http\Controllers\Web\BookingCalendarController;
use Modules\Offer\Http\Controllers\Web\BookingReceiptController;

// Routes web du module Offer : chaque route qui agit sur un modèle porte la garde
// `can:` de sa policy (bza-laravel:create-policy).

// Le calendrier et le reçu d'une réservation, ouverts dans le navigateur du téléphone, sans la session de l'app : la
// signature du lien, donné au client et au propriétaire seulement, tient lieu de garde (décision
// 2026-12-10-calendrier-et-recu).
Route::middleware('signed:relative')->group(function (): void {
    Route::get('/bookings/{booking}/calendar.ics', BookingCalendarController::class)->name('offer.bookings.calendar');
    Route::get('/bookings/{booking}/receipt', BookingReceiptController::class)->name('offer.bookings.receipt');
});
