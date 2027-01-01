<?php

namespace Modules\Offer\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\User;

/**
 * Un texte public que l'équipe peut retirer, puis remettre : un avis (contrat 2026-12-25-moderation-et-delai-des-avis) ou la
 * réponse à un avis (contrat 2026-12-29-repondre-publiquement-a-un-avis). Retiré, il reste enregistré mais toute lecture
 * l'ignore, sauf `withRemoved()`.
 *
 * @property Carbon|null $removed_at
 * @property int|null $removed_by
 * @property MemberReportReasonEnum|null $removal_reason
 * @property string|null $removal_note
 * @property-read User|null $remover
 */
trait HasTeamRemoval
{
    private const KEPT = 'kept';

    protected static function bootHasTeamRemoval(): void
    {
        static::addGlobalScope(self::KEPT, fn (Builder $query) => $query->whereNull($query->qualifyColumn('removed_at')));
    }

    protected function initializeHasTeamRemoval(): void
    {
        $this->mergeCasts(['removed_at' => 'datetime', 'removal_reason' => MemberReportReasonEnum::class]);
    }

    /** Retirés compris : pour l'équipe, et pour savoir qu'un texte a été donné. */
    public function scopeWithRemoved(Builder $query): void
    {
        $query->withoutGlobalScope(self::KEPT);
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
