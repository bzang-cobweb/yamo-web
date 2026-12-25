<?php

namespace Modules\Offer\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\User;

/**
 * Ce que l'avis d'un client sur un logement et celui d'un annonceur sur un client ont en commun (contrat
 * 2026-12-25-moderation-et-delai-des-avis) : quand il devient public, et son retrait par l'équipe. Retiré, il reste
 * enregistré mais toute lecture l'ignore, sauf `withRemoved()`.
 *
 * @property Carbon|null $removed_at
 * @property int|null $removed_by
 * @property MemberReportReasonEnum|null $removal_reason
 * @property string|null $removal_note
 * @property-read User|null $remover
 */
trait IsModeratedReview
{
    private const KEPT = 'kept';

    protected static function bootIsModeratedReview(): void
    {
        static::addGlobalScope(self::KEPT, fn (Builder $query) => $query->whereNull($query->qualifyColumn('removed_at')));
    }

    protected function initializeIsModeratedReview(): void
    {
        $this->mergeCasts(['removed_at' => 'datetime', 'removal_reason' => MemberReportReasonEnum::class]);
    }

    /** La relation de `Booking` vers l'avis de l'autre partie, retiré ou non. */
    abstract protected static function otherGivenRelation(): string;

    /** Retirés compris : pour l'équipe, et pour savoir qu'un avis a été donné. */
    public function scopeWithRemoved(Builder $query): void
    {
        $query->withoutGlobalScope(self::KEPT);
    }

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

    /** Le même, pour un avis déjà chargé. */
    public function isRevealed(): bool
    {
        $booking = $this->booking;

        return $booking !== null && ($booking->getRelationValue(static::otherGivenRelation()) !== null || ! $booking->reviewsOpen());
    }

    public function isRemoved(): bool
    {
        return $this->removed_at !== null;
    }

    /** @return BelongsTo<User, $this> */
    public function remover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'removed_by')->withTrashed();
    }
}
