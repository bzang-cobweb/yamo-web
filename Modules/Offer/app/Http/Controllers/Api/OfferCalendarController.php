<?php

namespace Modules\Offer\Http\Controllers\Api;

use Bza\Form\Support\AppScreen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\User;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\BookingService;
use Modules\Offer\Services\OfferCalendar;

/**
 * Le calendrier d'une offre, pour son propriétaire (décision
 * 2026-11-19-contrat-calendrier-offre) : un mois, le panneau d'un jour, bloquer et
 * débloquer un jour. Un autre compte reçoit 404 (policy `update`).
 */
class OfferCalendarController
{
    public function __construct(private readonly OfferCalendar $calendar, private readonly BookingService $bookingService) {}

    /**
     * Un mois (`month=AAAA-MM`, le mois courant par défaut) : l'état de chaque jour.
     */
    public function month(Request $request, Offer $offer): JsonResponse
    {
        /** @var array{month?: string|null} $data */
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = isset($data['month']) ? Carbon::createFromFormat('!Y-m', $data['month']) : null;

        return response()->json(['data' => AppScreen::withFormOpenings($this->calendar->month($offer, $month, $this->locale($request)))]);
    }

    /**
     * Le panneau d'un jour : ses demandes et l'action « Bloquer » ou « Débloquer ».
     */
    public function day(Request $request, Offer $offer, string $date): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['data' => AppScreen::withFormOpenings($this->calendar->day($offer, $this->date($date), $user, $this->locale($request)))]);
    }

    /**
     * Un mois de toutes ses offres, l'onglet « Calendrier » de « Mes offres » (décision 2026-12-02-calendrier-mes-offres).
     */
    public function overview(Request $request): JsonResponse
    {
        /** @var array{month?: string|null} $data */
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = isset($data['month']) ? Carbon::createFromFormat('!Y-m', $data['month']) : null;
        /** @var User $user */
        $user = $request->user();

        return response()->json(['data' => AppScreen::withFormOpenings($this->calendar->overview($user, $month, $this->locale($request)))]);
    }

    /**
     * Le panneau d'un jour de toutes ses offres.
     */
    public function overviewDay(Request $request, string $date): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['data' => $this->calendar->overviewDay($user, $this->date($date), $this->locale($request))]);
    }

    /**
     * Bloquer un jour à venir que n'occupe aucun séjour accepté.
     */
    public function block(Offer $offer, string $date): Response
    {
        $day = $this->date($date);
        if ($day->lessThan($offer->localToday())) {
            throw ValidationException::withMessages(['date' => __('offer::booking.calendar.block_past')]);
        }
        $this->bookingService->block($offer, $day);

        return response()->noContent();
    }

    /**
     * Débloquer un jour.
     */
    public function unblock(Offer $offer, string $date): Response
    {
        $offer->blockedDates()->whereDate('date', $this->date($date)->toDateString())->delete();

        return response()->noContent();
    }

    private function date(string $date): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d', $date) ?: abort(404);
    }

    private function locale(Request $request): string
    {
        $user = $request->user();

        return $user instanceof User ? $user->preferredLocale() : app()->getLocale();
    }
}
