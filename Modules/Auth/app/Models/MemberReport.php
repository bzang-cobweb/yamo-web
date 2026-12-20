<?php

namespace Modules\Auth\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Auth\Enums\MemberReportActionEnum;
use Modules\Auth\Enums\MemberReportReasonEnum;

/**
 * Le signalement d'un membre par un autre (décision 2026-12-20-signaler-un-membre) : vu et traité par l'équipe dans le
 * back-office ; le membre signalé n'en sait rien.
 *
 * @property int $id
 * @property int $reporter_id
 * @property int $reported_id
 * @property MemberReportReasonEnum $reason
 * @property string|null $message
 * @property MemberReportActionEnum|null $action la mesure prise
 * @property string|null $note note interne de l'équipe
 * @property Carbon|null $handled_at
 * @property int|null $handled_by
 */
class MemberReport extends Model
{
    protected $fillable = ['reporter_id', 'reported_id', 'reason', 'message', 'action', 'note', 'handled_at', 'handled_by'];

    protected function casts(): array
    {
        return [
            'reason' => MemberReportReasonEnum::class,
            // La mesure prise, une fois traité (contrat 2026-12-20-suspension-et-suite-des-signalements).
            'action' => MemberReportActionEnum::class,
            'handled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> qui signale */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /** @return BelongsTo<User, $this> le membre signalé */
    public function reported(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_id');
    }

    /** @return BelongsTo<User, $this> qui l'a traité */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /** Les autres signalements du même membre. */
    public function othersAboutSameMember(): int
    {
        return self::query()->where('reported_id', $this->reported_id)->whereKeyNot($this->getKey())->count();
    }

    /**
     * Pas encore traités.
     *
     * @param  Builder<MemberReport>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('handled_at');
    }
}
