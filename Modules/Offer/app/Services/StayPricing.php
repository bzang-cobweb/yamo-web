<?php

namespace Modules\Offer\Services;

use Illuminate\Support\Carbon;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferPrice;

/**
 * Le prix d'un séjour : chaque jour au prix de sa période s'il en a un, sinon au prix de l'offre (décision
 * 2026-12-11-prix-par-periode) ; puis la réduction à la semaine (7 jours et plus) ou au mois (28 jours et plus), en pour
 * cent (décision 2026-12-11-reductions-semaine-mois).
 */
final class StayPricing
{
    public const WEEK_DAYS = 7;

    public const MONTH_DAYS = 28;

    /**
     * @param  float|null  $base  le prix d'un jour hors période : celui de l'offre, ou celui figé à l'envoi d'une réservation
     * @return array{days: int, subtotal: float, percent: int, discount: float, total: float}
     */
    public function quote(Offer $offer, Carbon $checkIn, Carbon $checkOut, ?float $base = null): array
    {
        $in = $checkIn->copy()->startOfDay();
        $out = $checkOut->copy()->startOfDay();
        $base ??= (float) $offer->price;
        $periods = $offer->prices()
            ->whereDate('starts_on', '<', $out->toDateString())
            ->whereDate('ends_on', '>=', $in->toDateString())
            ->get();

        $days = 0;
        $subtotal = 0.0;
        for ($day = $in->copy(); $day->lessThan($out); $day->addDay()) {
            $days++;
            $period = $periods->first(fn (OfferPrice $price): bool => $price->covers($day));
            $subtotal += $period === null ? $base : (float) $period->price;
        }
        $percent = self::discountPercent($offer, $days);
        $discount = round($subtotal * $percent / 100, 2);

        return ['days' => $days, 'subtotal' => $subtotal, 'percent' => $percent, 'discount' => $discount, 'total' => $subtotal - $discount];
    }

    /** La réduction d'un séjour de `$days` jours, en pour cent : au mois dès 28 jours, sinon à la semaine dès 7, sinon 0. */
    public static function discountPercent(Offer $offer, int $days): int
    {
        $monthly = self::percent($offer->detail('monthly_discount'));
        $weekly = self::percent($offer->detail('weekly_discount'));
        if ($days >= self::MONTH_DAYS && $monthly > 0) {
            return $monthly;
        }

        return $days >= self::WEEK_DAYS ? $weekly : 0;
    }

    private static function percent(mixed $value): int
    {
        return is_numeric($value) ? max(0, min(90, (int) $value)) : 0;
    }
}
