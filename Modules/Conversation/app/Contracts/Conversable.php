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
     * Le début de sa page pour `$reader` : son titre, le bouton « Écrire » (`link`, `link_label`) et les identifiants que
     * lisent les écouteurs de `ConversationSerializing` (décision 2026-12-09-contrat-sans-notifications).
     *
     * @return array<string, mixed>
     */
    public function conversationPage(string $topic, User $reader): array;

    /**
     * Sa carte dans « Messages », pour `$reader` : un titre (l'autre partie, ou le sujet) et une ligne grise, sans image
     * (décision 2026-12-09-cartes-messages-sans-image) ; l'autre partie (`person`) quand le titre est une personne : sa
     * photo, ou ses initiales, devant son nom (décision 2026-12-09-cartes-messages-avatar) ; ou `actor` (`ActorData`), quand
     * la personne n'est pas un compte (« Administrateur »).
     *
     * @return array{title: string, subtitle: string|null, person?: User|null, actor?: array<string, mixed>|null}
     */
    public function conversationCard(string $topic, User $reader): array;

    /** Le lien de sa conversation `$topic` pour `$user`, s'il y participe (`HasConversation`). */
    public function conversationLinkFor(string $topic, User $user): ?string;

    /** Le libellé d'une ligne de sa conversation, dans la langue courante : « Message », « Demande de séjour acceptée »… */
    public function conversationStepLabel(ConversationMessage $step): string;
}
