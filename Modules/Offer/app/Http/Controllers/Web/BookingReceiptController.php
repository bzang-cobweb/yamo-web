<?php

namespace Modules\Offer\Http\Controllers\Web;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Offer\Http\Resources\BookingResource;
use Modules\Offer\Models\Booking;

/**
 * Le reçu d'une réservation acceptée ou terminée, une page imprimable sur un lien signé (décision
 * 2026-12-10-calendrier-et-recu) : la référence, l'offre, les dates, le client et l'hôte, les voyageurs, le prix comme
 * sur la page de la réservation, la date d'émission.
 */
final class BookingReceiptController
{
    /** Les lignes du prix, comme le bloc « Prix » de la page de la réservation. */
    private const PRICE = ['price', 'rent', 'charges', 'discount', 'deposit', 'advance', 'total'];

    public function __invoke(Request $request, Booking $booking): View
    {
        abort_unless($booking->isAccepted(), 404);
        $locale = BookingCalendarController::locale($request);
        app()->setLocale($locale);

        $lines = collect((new BookingResource($booking))->resolve($request)['lines'] ?? [])
            ->filter(fn (mixed $line): bool => is_array($line) && in_array($line['key'] ?? null, self::PRICE, true))
            ->map(fn (array $line): array => ['label' => (string) $line['label'], 'value' => (string) $line['value']])
            ->values()
            ->all();

        return view('booking-receipt', [
            'locale' => $locale,
            'reference' => (string) ($booking->reference ?? $booking->getKey()),
            'offer' => (string) $booking->offer?->getTranslation('title', $locale),
            'when' => $booking->threadSubtitle($locale),
            'status' => $booking->statusTag()['label'],
            'guest' => (string) $booking->user?->display_name,
            'host' => (string) $booking->offer?->user?->display_name,
            'guests' => $booking->guests,
            'lines' => $lines,
            'issued' => now()->locale($locale)->isoFormat('LL'),
        ]);
    }
}
