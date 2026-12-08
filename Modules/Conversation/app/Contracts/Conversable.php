<?php

namespace Modules\Conversation\Contracts;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Modules\Conversation\Models\Conversation;

/**
 * Un sujet de conversation : une demande, l'échange d'un visiteur sur une offre, une offre ou un partenaire et ses
 * abonnements, un partenaire et sa validation (chantier 2026-12-08-conversations). Un même sujet peut avoir une
 * conversation par sorte (`topic`) : un partenaire, `validation` et `subscription`.
 */
interface Conversable
{
    /**
     * Ses conversations, une par sorte.
     *
     * @return MorphMany<Conversation, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function conversations(): MorphMany;

    /**
     * Ses participants dans la conversation `$topic` : id du compte => rôle (`member`, `owner`, `admin`…). Seuls ceux
     * qui étaient prévenus avant les conversations (décision 2026-12-08-amendements-conversations, D).
     *
     * @return array<int, string>
     */
    public function conversationParticipants(string $topic): array;

    /** Peut-on encore écrire dans sa conversation `$topic` ? (une demande close : non). */
    public function acceptsMessages(string $topic): bool;
}
