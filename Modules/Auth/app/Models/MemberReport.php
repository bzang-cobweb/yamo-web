<?php

namespace Modules\Auth\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Auth\Enums\MemberReportActionEnum;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Conversation\Models\Conversation;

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

    /**
     * Les conversations où le membre signalé et l'auteur du signalement sont tous deux participants, de groupe comprises,
     * les plus récentes d'abord (contrat 2026-12-20-conversations-signalees).
     *
     * @return Collection<int, Conversation>
     */
    public function conversationsBetween(): Collection
    {
        return $this->conversations()->orderByDesc('last_message_at')->orderByDesc('conversations.id')->get();
    }

    /**
     * La même chose en relation, pour l'onglet du back-office : celles de l'auteur du signalement où le membre signalé
     * participe aussi.
     *
     * @return BelongsToMany<Conversation, $this>
     */
    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants', 'user_id', 'conversation_id', 'reporter_id')
            ->whereHas('participants', fn (Builder $users) => $users->whereKey($this->reported_id));
    }

    /** L'une d'elles, par son uuid, sinon `null` : aucune autre conversation ne se lit depuis ce signalement. */
    public function conversationBetween(string $uuid): ?Conversation
    {
        return $this->conversationsBetween()->firstWhere('uuid', $uuid);
    }

    /** @return HasMany<MemberReportConversationRead, $this> ses lectures au back-office, les plus récentes d'abord */
    public function conversationReads(): HasMany
    {
        return $this->hasMany(MemberReportConversationRead::class)->orderByDesc('read_at')->orderByDesc('id');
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
