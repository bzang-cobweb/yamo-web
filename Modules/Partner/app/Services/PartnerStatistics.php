<?php

namespace Modules\Partner\Services;

use Illuminate\Support\Facades\DB;
use Modules\Partner\Models\Partner;

/**
 * Les apparitions d'un partenaire dans le carrousel de l'accueil et ses ouvertures depuis là, jour par jour (décision
 * 2026-12-20-statistiques-carrousel-partenaires), comme celles des zones de mise en avant d'une annonce.
 */
final class PartnerStatistics
{
    public const TABLE = 'partner_daily_stats';

    /**
     * Les colonnes comptées jour par jour : toutes ses vues et tous ses clics (comme une annonce, décision
     * 2026-12-20-statistiques-partenaires-par-jour), ceux du carrousel de l'accueil, et ses apparitions là, tiré parmi
     * ses logos, vu ou non (décision 2026-12-20-apparitions-et-vues).
     */
    public const COLUMNS = ['views', 'clicks', 'home_views', 'home_clicks', 'home_appearances'];

    /**
     * Un de plus aujourd'hui pour chaque partenaire, dans la colonne `$column` (une de `COLUMNS`).
     *
     * @param  list<int>  $partnerIds
     */
    public static function record(array $partnerIds, string $column): void
    {
        if ($partnerIds === [] || ! in_array($column, self::COLUMNS, true)) {
            return;
        }
        // Le jour du pays de chacun ; le même partout, une simple date (contrat 2027-01-01-le-jour-du-pays).
        $today = Partner::localTodaySql();
        $date = fn (int $id) => DB::raw(str_starts_with($today, "'") ? $today : "(select {$today} from partners where partners.id = {$id})");
        DB::table(self::TABLE)->upsert(
            array_map(fn (int $id): array => ['partner_id' => $id, 'date' => $date($id), ...array_fill_keys(self::COLUMNS, 0), $column => 1], $partnerIds),
            ['partner_id', 'date'],
            [$column => DB::raw(self::TABLE.'.'.$column.' + 1')],
        );
    }

    /** Les `$column` des `$days` derniers jours, aujourd'hui compris. */
    public function last(Partner $partner, string $column, int $days): int
    {
        return (int) DB::table(self::TABLE)
            ->where('partner_id', $partner->getKey())
            ->whereDate('date', '>', $partner->localToday()->subDays($days)->toDateString())
            ->sum($column);
    }
}
