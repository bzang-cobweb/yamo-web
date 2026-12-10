<?php

namespace Modules\Offer\Support;

use Illuminate\Support\Facades\URL;
use Modules\Offer\Models\Booking;

/**
 * Les liens signés d'une réservation, ouverts hors de l'app (dans le navigateur du téléphone) : son fichier de calendrier
 * et son reçu (décision 2026-12-10-calendrier-et-recu). La signature tient lieu de garde : le lien n'est donné qu'au
 * client et au propriétaire, sur la page de la réservation, et expire après 30 jours.
 */
final class BookingLinks
{
    public const DAYS = 30;

    public static function calendar(Booking $booking, string $locale): string
    {
        return self::signed('offer.bookings.calendar', $booking, $locale);
    }

    public static function receipt(Booking $booking, string $locale): string
    {
        return self::signed('offer.bookings.receipt', $booking, $locale);
    }

    private static function signed(string $route, Booking $booking, string $locale): string
    {
        $path = URL::temporarySignedRoute($route, now()->addDays(self::DAYS), ['booking' => $booking->getKey(), 'lang' => $locale], absolute: false);

        return request()->getSchemeAndHttpHost().$path;
    }
}
