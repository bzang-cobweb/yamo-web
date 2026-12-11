<?php

namespace Modules\Offer\Http\Controllers\Web;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Http\Resources\BookingResource;
use Modules\Offer\Models\Booking;
use Modules\Offer\Support\Ics;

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

        return Ics::response('Réservations', $locale, [[
            'UID:booking-'.$booking->getKey().'@'.$request->getHost(),
            Ics::stamp(),
            'DTSTART;VALUE=DATE:'.$booking->check_in->format('Ymd'),
            'DTEND;VALUE=DATE:'.$end->format('Ymd'),
            'SUMMARY:'.Ics::escape($booking->type->label().' — '.$title),
            is_string($address) && $address !== '' ? 'LOCATION:'.Ics::escape($address) : null,
            'DESCRIPTION:'.Ics::escape($booking->threadSubtitle($locale)),
        ]], 'reservation-'.$booking->getKey().'.ics');
    }

    public static function locale(Request $request): string
    {
        $lang = $request->query('lang');

        return is_string($lang) && in_array($lang, (array) config('app.supported_locales'), true) ? $lang : (string) config('app.locale');
    }
}
