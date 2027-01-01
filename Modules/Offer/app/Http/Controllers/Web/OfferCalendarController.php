<?php

namespace Modules\Offer\Http\Controllers\Web;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferBlockedDate;
use Modules\Offer\Support\Ics;

/**
 * « Exporter le calendrier » : le fichier `.ics` d'une offre, sur un lien signé sans échéance, à importer ou à suivre
 * dans un agenda ou sur une autre plateforme (décision 2026-12-11-exporter-le-calendrier). Ses réservations acceptées
 * (« Séjour réservé », « Visite ») et ses jours bloqués (« Indisponible »), depuis 30 jours ; sans nom ni donnée du client.
 */
final class OfferCalendarController
{
    public const PAST_DAYS = 30;

    public function __invoke(Request $request, Offer $offer): Response
    {
        $locale = BookingCalendarController::locale($request);
        app()->setLocale($locale);
        $from = $offer->localToday()->subDays(self::PAST_DAYS);
        $host = $request->getHost();

        $bookings = $offer->bookings()
            ->whereIn('status', [BookingStatusEnum::ACCEPTED, BookingStatusEnum::COMPLETED])
            ->where(fn ($query) => $query->whereDate('check_in', '>=', $from->toDateString())->orWhereDate('check_out', '>=', $from->toDateString()))
            ->orderBy('check_in')
            ->get()
            ->map(function (Booking $booking) use ($host): array {
                $stay = $booking->type === BookingTypeEnum::STAY && $booking->check_out !== null;

                return [
                    'UID:booking-'.$booking->getKey().'@'.$host,
                    Ics::stamp(),
                    'DTSTART;VALUE=DATE:'.$booking->check_in->format('Ymd'),
                    'DTEND;VALUE=DATE:'.($stay ? $booking->check_out : $booking->check_in->copy()->addDay())->format('Ymd'),
                    'SUMMARY:'.Ics::escape(__($stay ? 'offer::offer.calendar_export.stay' : 'offer::offer.calendar_export.visit')),
                ];
            });

        $blocked = $offer->blockedDates()
            ->whereDate('date', '>=', $from->toDateString())
            ->orderBy('date')
            ->get()
            ->map(fn (OfferBlockedDate $day): array => [
                'UID:blocked-'.$offer->getKey().'-'.$day->date->format('Ymd').'@'.$host,
                Ics::stamp(),
                'DTSTART;VALUE=DATE:'.$day->date->format('Ymd'),
                'DTEND;VALUE=DATE:'.$day->date->copy()->addDay()->format('Ymd'),
                'SUMMARY:'.Ics::escape(__('offer::offer.calendar_export.blocked')),
            ]);

        return Ics::response('Annonces', $locale, [...$bookings->all(), ...$blocked->all()], 'annonce-'.$offer->getKey().'.ics');
    }
}
