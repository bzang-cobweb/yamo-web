<?php

namespace Modules\Conversation\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Modules\Auth\Models\User;
use Modules\Conversation\Database\Factories\ConversationFactory;
use Modules\Conversation\Relations\ConversationSubject;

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

    public const TOPIC_QUESTION = 'question';

    public const TOPIC_SUBSCRIPTION = 'subscription';

    public const TOPIC_VALIDATION = 'validation';

    /**
     * Le type court de chaque sujet (`booking`, `partner`, `pack`…) gardé dans `subject_type` à la place du nom de sa
     * classe, déclaré par son module (décision 2026-12-16-types-des-conversations). Propre aux conversations : une morph
     * map Laravel aurait changé le type du modèle partout (médias, abonnements).
     *
     * @var array<string, class-string<Model>>
     */
    private static array $subjectTypes = [];

    /** Déclare `$type` comme type court du sujet `$class`. @param class-string<Model> $class */
    public static function subjectType(string $type, string $class): void
    {
        self::$subjectTypes[$type] = $class;
    }

    /** Le type gardé dans `subject_type` pour `$subject` (un modèle ou sa classe) : son type court, sinon sa classe. */
    public static function typeOf(Model|string $subject): string
    {
        $class = $subject instanceof Model ? $subject::class : $subject;
        $type = array_search($class, self::$subjectTypes, true);

        return $type === false ? (new $class)->getMorphClass() : (string) $type;
    }

    /** Un type court de sujet : sa classe ; sinon comme Laravel. */
    public static function getActualClassNameForMorph($class)
    {
        return self::$subjectTypes[$class] ?? parent::getActualClassNameForMorph($class);
    }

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

    /**
     * Son sujet, son type court résolu par `getActualClassNameForMorph`, au chargement groupé aussi (`ConversationSubject`).
     *
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** Le sujet : `ConversationSubject`, qui résout le type court au chargement groupé. */
    protected function newMorphTo(Builder $query, Model $parent, $foreignKey, $ownerKey, $type, $relation)
    {
        return new ConversationSubject($query, $parent, $foreignKey, $ownerKey, $type, $relation);
    }

    /** @return BelongsToMany<User, $this> */
    public function participants(): BelongsToMany
    {
        // Un compte supprimé reste participant : son nom en tête du fil ; il ne reçoit plus rien (`User::notificationChannels`).
        return $this->belongsToMany(User::class, 'conversation_participants')->withTrashed()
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
