<?php

namespace Modules\Conversation\Contracts;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;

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

    /**
     * Ce qu'il faut pour remplir sa page avec les écouteurs des fils d'aujourd'hui (transition, chantier
     * 2026-12-08-conversations) : l'ancienne clé du fil (`booking:12`), le type et les données d'une notification de ce
     * fil (titre, bouton « Écrire » pour `$reader`, identifiants lus par les écouteurs).
     *
     * @return array{thread: string, type: string, data: array<string, mixed>}
     */
    public function conversationThread(string $topic, User $reader): array;

    /**
     * Sa carte dans « Messages », pour `$reader` : un titre (l'autre partie, ou le sujet), une ligne grise, une image.
     *
     * @return array{title: string, subtitle: string|null, image: string|null}
     */
    public function conversationCard(string $topic, User $reader): array;

    /** Le lien de sa conversation `$topic` pour `$user`, s'il y participe (`HasConversation`). */
    public function conversationLinkFor(string $topic, User $user): ?string;

    /** Le libellé d'une ligne de sa conversation, dans la langue courante : « Message », « Demande de séjour acceptée »… */
    public function conversationStepLabel(ConversationMessage $step): string;
}
