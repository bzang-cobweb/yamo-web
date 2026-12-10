<?php

namespace Modules\Offer\Http\Controllers\Web;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Http\Resources\BookingResource;
use Modules\Offer\Models\Booking;

/**
 * « Ajouter au calendrier » : le fichier `.ics` d'une réservation acceptée, sur un lien signé (décision
 * 2026-12-10-calendrier-et-recu). Un événement sur la journée : de l'arrivée au départ pour un séjour, le jour de la
 * visite pour une visite ; l'adresse si elle est montrée.
 */
final class BookingCalendarController
{
    public function __invoke(Request $request, Booking $booking): Response
    {
        abort_unless($booking->isAccepted(), 404);
        $locale = self::locale($request);
        app()->setLocale($locale);

        $offer = $booking->offer;
        $end = $booking->type === BookingTypeEnum::STAY && $booking->check_out !== null ? $booking->check_out->copy() : $booking->check_in->copy()->addDay();
        $address = $booking->show_address ? collect((new BookingResource($booking))->resolve($request)['lines'] ?? [])->firstWhere('key', 'address')['value'] ?? null : null;
        $title = (string) $offer?->getTranslation('title', $locale);

        $lines = array_filter([
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.self::escape((string) config('app.name')).'//Réservations//'.strtoupper($locale),
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:booking-'.$booking->getKey().'@'.$request->getHost(),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART;VALUE=DATE:'.$booking->check_in->format('Ymd'),
            'DTEND;VALUE=DATE:'.$end->format('Ymd'),
            'SUMMARY:'.self::escape($booking->type->label().' — '.$title),
            is_string($address) && $address !== '' ? 'LOCATION:'.self::escape($address) : null,
            'DESCRIPTION:'.self::escape($booking->threadSubtitle($locale)),
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        return response(implode("\r\n", array_map(self::fold(...), $lines))."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="reservation-'.$booking->getKey().'.ics"',
        ]);
    }

    /** Une ligne pliée à 75 octets, sans couper un caractère (RFC 5545, 3.1). */
    private static function fold(string $line): string
    {
        $parts = [];
        while (strlen($line) > 75) {
            $cut = mb_strcut($line, 0, count($parts) === 0 ? 75 : 74, 'UTF-8');
            $parts[] = $cut;
            $line = substr($line, strlen($cut));
        }
        $parts[] = $line;

        return implode("\r\n ", $parts);
    }

    /** Les caractères réservés d'une valeur iCalendar (RFC 5545, 3.3.11). */
    private static function escape(string $value): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $value);
    }

    public static function locale(Request $request): string
    {
        $lang = $request->query('lang');

        return is_string($lang) && in_array($lang, (array) config('app.supported_locales'), true) ? $lang : (string) config('app.locale');
    }
}
