<?php

namespace Modules\Conversation\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Modules\Conversation\Models\Conversation;

/**
 * Ce que partagent les sujets de conversation (`Conversable`) : la relation et la conversation d'une sorte. Les
 * participants et le droit d'écrire, propres à chaque sujet, restent dans son modèle.
 */
trait HasConversation
{
    /** @return MorphMany<Conversation, $this> */
    public function conversations(): MorphMany
    {
        return $this->morphMany(Conversation::class, 'subject');
    }

    /** Sa conversation `$topic`, si elle existe déjà. */
    public function conversation(string $topic): ?Conversation
    {
        return $this->conversations()->where('topic', $topic)->first();
    }
}
