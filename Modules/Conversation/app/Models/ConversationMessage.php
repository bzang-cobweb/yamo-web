<?php

namespace Modules\Conversation\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Auth\Models\User;
use Modules\Conversation\Database\Factories\ConversationMessageFactory;

/**
 * Un message ou une étape d'une conversation, une seule fois pour tous ses participants (chantier
 * 2026-12-08-conversations, amendement A) : une étape (`type` = event) a sa clé (`event`), son mot éventuel (`body`) et
 * ses détails à son moment (`data`).
 *
 * @property int $id
 * @property int $conversation_id
 * @property int|null $user_id l'auteur ; vide : système ou compte supprimé
 * @property string $type
 * @property string|null $event
 * @property string|null $body
 * @property array<string, mixed>|null $data
 * @property list<int>|null $recipients ceux qui ont eu une non lue ; vide : tous les autres participants
 */
#[Fillable(['user_id', 'type', 'event', 'body', 'data', 'recipients'])]
#[UseFactory(ConversationMessageFactory::class)]
class ConversationMessage extends Model
{
    /** @use HasFactory<ConversationMessageFactory> */
    use HasFactory;

    public const TYPE_MESSAGE = 'message';

    public const TYPE_EVENT = 'event';

    protected function casts(): array
    {
        return ['data' => 'array', 'recipients' => 'array'];
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        // Supprimé compris : son nom d'utilisateur reste (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function isEvent(): bool
    {
        return $this->type === self::TYPE_EVENT;
    }
}
