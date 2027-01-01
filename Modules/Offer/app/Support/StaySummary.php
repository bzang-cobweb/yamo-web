<?php

namespace Modules\Offer\Support;

use Bza\Form\Support\StepSummary;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\StayPricing;

/**
 * « Récapitulatif », la seconde étape de « Réserver » et de « Modifier » : les voyageurs, l'arrivée et le départ, le prix des jours, la
 * réduction et la caution s'il y en a, puis le total que montrera la page de la réservation (contrat
 * 2026-12-28-total-avant-envoi) ; avant tout, si le client ne pourra plus annuler une fois accepté (décision
 * 2027-01-01-ne-plus-pouvoir-annuler-dit-avant).
 */
final class StaySummary
{
    public function __construct(private readonly StayPricing $pricing) {}

    /**
     * @param  Offer  $offer  l'annonce, pour sa réduction
     * @param  Offer  $priced  celle qui porte le prix et la caution : l'annonce, ou la copie gardée par la réservation modifiée
     */
    public function make(Offer $offer, Offer $priced, Carbon $checkIn, Carbon $checkOut, int $guests, string $locale): StepSummary
    {
        $quote = $this->pricing->quote($offer, $checkIn, $checkOut, (float) $priced->price);
        $deposit = StayPricing::deposit($priced);
        $money = fn (float $amount): string => Number::currency($amount, (string) $priced->currency, $locale);
        // L'arrivée et le départ, avec leurs heures, écrits comme sur la page de la réservation (« ajouter date checkin et
        // checkout dans la page de calcul », chat du 2026-12-28).
        $booking = (new Booking)->forceFill(['type' => BookingTypeEnum::STAY, 'country_id' => $priced->country_id, 'check_in' => $checkIn, 'check_out' => $checkOut, 'details' => $priced->details ?? []]);

        $summary = StepSummary::make($this->cancelWarning($booking, $locale))->line((string) __('offer::booking.form.guests', [], $locale), (string) $guests);
        foreach ($booking->dateLines($locale) as $date) {
            $summary->line((string) $date['label'], $date['value']);
        }
        $summary->line(
            trans_choice('offer::booking.notify.days', $quote['days'], ['count' => $quote['days']], $locale).' × '.$money((float) $priced->price),
            $money($quote['subtotal']),
        );
        if ($quote['discount'] > 0) {
            $summary->line((string) __('offer::booking.form.discount_line', ['percent' => $quote['percent']], $locale), '−'.$money($quote['discount']));
        }
        if ($deposit > 0) {
            $summary->line((string) __('offer::booking.lines.deposit', [], $locale), $money($deposit));
        }

        return $summary->line((string) __('offer::booking.lines.total', [], $locale), $money($quote['total'] + $deposit), strong: true);
    }

    /** Le délai d'annulation de l'annonce est déjà passé pour ces dates ; sinon `null`, la règle se lit au-dessus. */
    private function cancelWarning(Booking $booking, string $locale): ?string
    {
        if ($booking->isWithinCancelPeriod()) {
            return null;
        }
        $days = $booking->cancelDays();

        return trans_choice('offer::booking.form.cancel_too_late', $days, ['count' => $days], $locale);
    }
}
