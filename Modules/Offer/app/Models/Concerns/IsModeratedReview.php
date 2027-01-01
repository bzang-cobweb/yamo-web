<?php

namespace Modules\Offer\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Ce que l'avis d'un client sur un logement et celui d'un annonceur sur un client ont en commun (contrat
 * 2026-12-25-moderation-et-delai-des-avis) : quand il devient public, et son retrait par l'équipe (`HasTeamRemoval`).
 */
trait IsModeratedReview
{
    use HasTeamRemoval;

    /** La relation de `Booking` vers l'avis de l'autre partie, retiré ou non. */
    abstract protected static function otherGivenRelation(): string;

    /**
     * Les avis publiés, lus par les autres : les deux ont été donnés sur ce séjour, ou sa date limite est passée ; personne ne
     * lit donc un avis en pouvant encore donner le sien. Un avis retiré compte comme donné : il ne recache pas l'autre.
     */
    public function scopeRevealed(Builder $query): void
    {
        $query->whereHas('booking', fn (Builder $stay) => $stay->where(fn (Builder $revealed) => $revealed
            ->whereHas(static::otherGivenRelation())
            ->orWhere(fn (Builder $over) => $over->reviewsOver())));
    }

    /** Du plus récent au plus ancien, par la date qu'un avis affiche : celle où il a été donné (décision 2027-01-01-avis-tries-par-leur-date). */
    public function scopeNewestFirst(Builder $query): void
    {
        $query->orderByDesc($query->qualifyColumn('created_at'))->orderByDesc($query->qualifyColumn('id'));
    }

    /** Comme `revealed()`, pour un avis déjà chargé. */
    public function isRevealed(): bool
    {
        $booking = $this->booking;

        return $booking !== null && ($booking->getRelationValue(static::otherGivenRelation()) !== null || ! $booking->reviewsOpen());
    }
}
