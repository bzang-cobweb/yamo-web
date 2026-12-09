<?php

namespace Modules\Conversation\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Modules\Auth\Models\User;
use Modules\Conversation\Database\Factories\ConversationFactory;

/**
 * Une conversation (chantier 2026-12-08-conversations) : son sujet et sa sorte, ses participants avec leur lecture, ses
 * messages et ses étapes. Ouverte dans l'app par `/conversations/{uuid}`.
 *
 * @property int $id
 * @property string $uuid
 * @property string $topic
 * @property string $subject_type
 * @property int $subject_id
 * @property bool $is_group
 * @property Carbon|null $last_message_at
 */
#[Fillable(['topic', 'subject_type', 'subject_id', 'is_group', 'last_message_at'])]
#[UseFactory(ConversationFactory::class)]
class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

    use HasUuids;

    public const TOPIC_BOOKING = 'booking';

    public const TOPIC_OFFER_MESSAGE = 'offer_message';

    public const TOPIC_SUBSCRIPTION = 'subscription';

    public const TOPIC_VALIDATION = 'validation';

    /** Les avis d'une demande : les invitations, puis chaque avis donné ou modifié (décision 2026-12-09-conversation-avis). */
    public const TOPIC_REVIEW = 'review';

    /** L'uuid seul est généré ; l'id reste un entier. @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime', 'is_group' => 'boolean'];
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsToMany<User, $this> */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_participants')
            ->withPivot(['role', 'last_read_at', 'unread_count'])
            ->withTimestamps();
    }

    /** Ses messages et ses étapes, du plus ancien au plus récent. @return HasMany<ConversationMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class)->orderBy('created_at')->orderBy('id');
    }

    /** Le chemin de l'app qui l'ouvre. */
    public function appLink(): string
    {
        return '/conversations/'.$this->uuid;
    }
}
