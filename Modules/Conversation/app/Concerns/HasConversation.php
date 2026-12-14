<?php

namespace Modules\Conversation\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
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

    /** @return MorphMany<Conversation, $this> */
    public function conversations(): MorphMany
    {
        return $this->morphMany(Conversation::class, 'subject');
    }

    /** Le lien de sa conversation `$topic` pour `$user`, s'il y participe ; sinon `null`. */
    public function conversationLinkFor(string $topic, User $user): ?string
    {
        $conversation = $this->conversation($topic);

        return $conversation !== null && $conversation->participants()->whereKey($user->getKey())->exists() ? $conversation->appLink() : null;
    }

    /** Ses non lues dans sa conversation `$topic`, pour `$user`. */
    public function conversationUnreadFor(string $topic, User $user): int
    {
        $conversation = $this->conversation($topic);

        return $conversation === null ? 0 : (int) $conversation->participants()->newPivotQuery()->where('user_id', $user->getKey())->value('unread_count');
    }

    /** Le texte d'une ligne : son message (décision 2026-12-13-nouveau-membre-dans-le-fil). */
    public function conversationStepText(ConversationMessage $step): ?string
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
