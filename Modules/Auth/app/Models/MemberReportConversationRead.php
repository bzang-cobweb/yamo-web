<?php

namespace Modules\Auth\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Conversation\Models\Conversation;

/**
 * Une lecture au back-office d'une conversation entre un membre signalé et l'auteur du signalement : qui, quand,
 * laquelle (contrat 2026-12-20-conversations-signalees).
 *
 * @property int $id
 * @property int $member_report_id
 * @property int $conversation_id
 * @property int|null $reader_id
 * @property Carbon $read_at
 */
class MemberReportConversationRead extends Model
{
    public $timestamps = false;

    protected $fillable = ['member_report_id', 'conversation_id', 'reader_id', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reader_id');
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
