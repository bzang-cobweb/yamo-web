<?php

namespace Modules\Conversation\Events;

use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;

/**
 * La page d'une conversation est en train d'être servie (chantier 2026-12-08-conversations) : le module de son sujet
 * complète `$data` (titre, en-tête, lignes, encadrés, bouton « Écrire »), comme pour la page d'une notification d'un fil.
 */
class ConversationSerializing
{
    /**
     * @param  array<string, mixed>  $data  la page, modifiable par les écouteurs
     * @param  array<string, mixed>  $context  ce que son sujet en dit (`Conversable::conversationPage`) : ses identifiants
     */
    public function __construct(
        public readonly Conversation $conversation,
        public readonly User $reader,
        public array $data,
        public readonly array $context = [],
    ) {}

    /**
     * Le bouton du bas n'est pas « Écrire » (« Laisser un avis », décision 2026-12-09-fil-avis-laisser-un-avis) : il reste
     * dans une conversation close.
     */
    public bool $keepsLink = false;
}
