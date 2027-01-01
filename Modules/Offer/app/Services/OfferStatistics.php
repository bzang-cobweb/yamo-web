<?php

namespace Modules\Offer\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;

/**
 * Les statistiques d'une offre pour son propriétaire (décision 2026-12-11-statistiques-offre) : ses vues et les
 * ouvertures de sa fiche sur 7 et 30 jours (comptées jour par jour à partir du 2026-12-11), ce qu'elles donnent en
 * réservations, l'occupation et les revenus du mois de ses séjours acceptés.
 */
final class OfferStatistics
{
    public const TABLE = 'offer_daily_stats';

    /**
     * Les colonnes comptées jour par jour : les vues et ouvertures de la fiche, et celles des deux zones de mise en avant
     * de l'accueil (décision 2026-12-20-statistiques-zones-mises-en-avant), et ses vues dans le carrousel de sa région
     * (décision 2026-12-20-vues-carrousel-region) et ses apparitions là, tirée parmi ses cartes, vue ou non (décision
     * 2026-12-20-apparitions-et-vues).
     */
    public const COLUMNS = ['views', 'clicks', 'featured_views', 'featured_clicks', 'boosted_views', 'boosted_clicks', 'region_views', 'region_appearances', 'region_clicks'];

    /**
     * Un de plus aujourd'hui pour chaque offre, dans la colonne `$column` (une de `COLUMNS`).
     *
     * @param  list<int>  $offerIds
     */
    public static function record(array $offerIds, string $column): void
    {
        if ($offerIds === [] || ! in_array($column, self::COLUMNS, true)) {
            return;
        }
        // Le jour du pays de chacun ; le même partout, une simple date (contrat 2027-01-01-le-jour-du-pays).
        $today = Offer::localTodaySql();
        $date = fn (int $id) => DB::raw(str_starts_with($today, "'") ? $today : "(select {$today} from offers where offers.id = {$id})");
        DB::table(self::TABLE)->upsert(
            array_map(fn (int $id): array => ['offer_id' => $id, 'date' => $date($id), ...array_fill_keys(self::COLUMNS, 0), $column => 1], $offerIds),
            ['offer_id', 'date'],
            [$column => DB::raw(self::TABLE.'.'.$column.' + 1')],
        );
    }

    /** Ses vues ou ouvertures de fiche des `$days` derniers jours, aujourd'hui compris. */
    public function last(Offer $offer, string $column, int $days): int
    {
        return (int) DB::table(self::TABLE)
            ->where('offer_id', $offer->getKey())
            ->whereDate('date', '>', $offer->localToday()->subDays($days)->toDateString())
            ->sum($column);
    }

    /** Les réservations reçues ces `$days` derniers jours, toutes. */
    public function bookingsSince(Offer $offer, int $days): int
    {
        return $offer->bookings()->where('created_at', '>', now()->subDays($days))->count();
    }

    /**
     * Les jours du mois `$month` couverts par ses séjours acceptés ou terminés, et le nombre de jours du mois.
     *
     * @return array{0: int, 1: int}
     */
    public function occupancy(Offer $offer, Carbon $month): array
    {
        $from = $month->copy()->startOfMonth()->startOfDay();
        $to = $from->copy()->addMonth();
        $days = [];
        $offer->bookings()
            ->where('type', BookingTypeEnum::STAY)
            ->whereIn('status', BookingStatusEnum::held())
            ->whereDate('check_in', '<', $to->toDateString())
            ->whereDate('check_out', '>', $from->toDateString())
            ->get(['check_in', 'check_out'])
            ->each(function (Booking $booking) use ($from, $to, &$days): void {
                for ($day = $booking->check_in->copy()->max($from); $day->lessThan($booking->check_out) && $day->lessThan($to); $day->addDay()) {
                    $days[$day->toDateString()] = true;
                }
            });

        return [count($days), (int) $from->daysInMonth];
    }

    /** Les revenus du mois `$month` : le total des séjours acceptés ou terminés qui y commencent, `null` sans séjour. */
    public function revenue(Offer $offer, Carbon $month, string $locale): ?string
    {
        $from = $month->copy()->startOfMonth();
        $bookings = $offer->bookings()
            ->where('type', BookingTypeEnum::STAY)
            ->whereIn('status', BookingStatusEnum::held())
            ->whereNotNull('total')
            ->whereDate('check_in', '>=', $from->toDateString())
            ->whereDate('check_in', '<', $from->copy()->addMonth()->toDateString())
            ->get(['total', 'currency']);
        if ($bookings->isEmpty()) {
            return null;
        }

        return Number::currency((float) $bookings->sum(fn (Booking $booking): float => (float) $booking->total), (string) ($bookings->first()->currency ?? $offer->currency), $locale);
    }
}
