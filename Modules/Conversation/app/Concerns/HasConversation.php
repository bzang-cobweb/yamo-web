<?php

namespace Modules\Conversation\Concerns;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;

/**
 * Ce que partagent les sujets de conversation (`Conversable`) : la relation et la conversation d'une sorte. Les
 * participants et le droit d'écrire, propres à chaque sujet, restent dans son modèle.
 */
trait HasConversation
{
    /**
     * Une conversation se garde tant que son sujet existe (décision 2026-12-08-contrat-conversations, question 2) :
     * supprimé pour de bon, ses conversations partent ; mis à la corbeille (SoftDeletes), elles restent.
     */
    public static function bootHasConversation(): void
    {
        static::deleted(function (self $subject): void {
            if (method_exists($subject, 'isForceDeleting') && ! $subject->isForceDeleting()) {
                return;
            }
            $subject->conversations()->delete();
        });
    }

    /**
     * Ses conversations, son type court en `subject_type` (décision 2026-12-16-types-des-conversations) : écrit à la
     * création, filtré à la lecture.
     *
     * @return HasMany<Conversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'subject_id')->withAttributes(['subject_type' => Conversation::typeOf($this)]);
    }

    /** Le lien de sa conversation `$topic` pour `$user`, s'il y participe, ou si son sujet le compte (un membre venu depuis) ; sinon `null`. */
    public function conversationLinkFor(string $topic, User $user): ?string
    {
        $conversation = $this->conversation($topic);

        return $conversation !== null && Gate::forUser($user)->allows('view', $conversation) ? $conversation->appLink() : null;
    }

    /** Ses non lues dans sa conversation `$topic`, pour `$user`. */
    public function conversationUnreadFor(string $topic, User $user): int
    {
        $conversation = $this->conversation($topic);

        return $conversation === null ? 0 : (int) $conversation->participants()->newPivotQuery()->where('user_id', $user->getKey())->value('unread_count');
    }

    /** Le texte d'une ligne : son message (décision 2026-12-13-nouveau-membre-dans-le-fil). */
    public function conversationStepText(ConversationMessage $step, ?User $reader = null): ?string
    {
        return $step->body;
    }

    /** L'auteur d'une ligne mène à sa page de membre, comme ailleurs (décision 2026-12-14-fil-partenaire-panneau-membre). */
    public function conversationActorLink(string $topic, User $actor, User $reader): ?string
    {
        return null;
    }

    /** Sa conversation `$topic`, si elle existe déjà. */
    public function conversation(string $topic): ?Conversation
    {
        return $this->conversations()->where('topic', $topic)->first();
    }
}
