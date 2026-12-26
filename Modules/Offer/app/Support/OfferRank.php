<?php

namespace Modules\Offer\Support;

use Illuminate\Support\Carbon;

/**
 * Le score d'une annonce dans l'ordre des locations meublées (contrat 2026-12-26-ordre-des-annonces-par-note) : sa note, d'autant plus proche
 * de `NEUTRAL` qu'elle a peu d'avis, et un petit avantage tant qu'elle est nouvelle. La seule source de ces nombres ; enregistré sur
 * l'annonce (`offers.rank_score`), en millièmes, pour trier et faire défiler sans rien calculer.
 */
final class OfferRank
{
    /** La note de départ, celle d'une annonce sans assez d'avis. */
    public const NEUTRAL = 4.0;

    /** Combien d'avis à `NEUTRAL` s'ajoutent aux siens. */
    public const WEIGHT = 5;

    /** En dessous, sa note ne compte pas. */
    public const FROM_REVIEWS = 3;

    /** Nouvelle pendant ce nombre de jours après sa première publication, et ce que ça lui ajoute. */
    public const NEW_DAYS = 30;

    public const NEW_BONUS = 0.3;

    public static function score(float|string|null $average, int $count, ?Carbon $publishedAt): int
    {
        $score = $average === null || $count < self::FROM_REVIEWS
            ? self::NEUTRAL
            : (self::WEIGHT * self::NEUTRAL + $count * (float) $average) / (self::WEIGHT + $count);
        if ($publishedAt?->isAfter(self::newSince()) === true) {
            $score += self::NEW_BONUS;
        }

        return (int) round($score * 1000);
    }

    /** Publiée après ce moment, une annonce est nouvelle. */
    public static function newSince(): Carbon
    {
        return now()->subDays(self::NEW_DAYS);
    }
}
