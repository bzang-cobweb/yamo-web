<?php

namespace Modules\Conversation\Contracts;

use Illuminate\Database\Eloquent\Relations\HasMany;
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
     * @return HasMany<Conversation, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function conversations(): HasMany;

    /**
     * Ses participants dans la conversation `$topic` : id du compte => rôle (`member`, `owner`, `admin`…). Seuls ceux
     * qui étaient prévenus avant les conversations (décision 2026-12-08-amendements-conversations, D).
     *
     * @return array<int, string>
     */
    public function conversationParticipants(string $topic): array;

    /**
     * Sa conversation `$topic` est-elle un groupe, quel que soit son nombre de participants ? Sa carte dans « Messages »
     * porte alors le sujet (photo, nom), pas l'auteur du dernier message (décision 2026-12-09-conversation-groupe).
     */
    public function conversationIsGroup(string $topic): bool;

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
     * La ligne grise de sa carte dans « Messages », pour `$reader` : ce dont parle la conversation (« Demande de séjour ·
     * le logement », « Validation · le partenaire »). En tête de la carte, la liste met l'auteur du dernier message, le
     * lecteur compris (décision 2026-12-09-cartes-messages-expediteur). Pour une conversation de groupe, la carte porte à
     * la place sa photo et son nom (`photo`, `name`), et `kind` en gris (décision 2026-12-09-conversation-groupe).
     *
     * @return array{context: string|null, name: string, photo: string|null, kind: string, line?: string}
     */
    public function conversationCard(string $topic, User $reader): array;

    /** Le lien de sa conversation `$topic` pour `$user`, s'il y participe (`HasConversation`). */
    public function conversationLinkFor(string $topic, User $user): ?string;

    /** Le libellé d'une ligne de sa conversation, dans la langue courante : « Message », « Demande de séjour acceptée »… */
    public function conversationStepLabel(ConversationMessage $step): string;

    /**
     * Le texte d'une ligne de sa conversation, dans la langue courante : son message, ou, pour une étape qui n'en a pas,
     * une phrase composée à la lecture (« Awa Ngono a rejoint « Yamo » sur invitation de Paul Etoa. », décision
     * 2026-12-13-nouveau-membre-dans-le-fil) ; `null` : aucun. `$reader` : qui le lit, quand le texte dépend de lui ; `null`, l'équipe.
     */
    public function conversationStepText(ConversationMessage $step, ?User $reader = null): ?string;

    /**
     * Où mène l'auteur `$actor` d'une ligne de sa conversation `$topic`, touché par `$reader` ; `null` : sa page de membre,
     * comme ailleurs (un membre d'un partenaire : son panneau de membre, décision 2026-12-14-fil-partenaire-panneau-membre).
     */
    public function conversationActorLink(string $topic, User $actor, User $reader): ?string;
}
