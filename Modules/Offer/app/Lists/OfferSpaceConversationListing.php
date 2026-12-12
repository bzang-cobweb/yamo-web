<?php

namespace Modules\Offer\Lists;

use Modules\Conversation\Lists\ConversationListing;

/**
 * « Messages » de la page d'une offre : la liste « Messages », sous un nom à elle, pour que ses filtres et ceux de
 * « Messages » du profil ne passent pas de l'une à l'autre (l'app les garde par nom de liste, décision
 * 2026-12-12-listes-de-la-page-offre).
 */
final class OfferSpaceConversationListing extends ConversationListing
{
    public static function name(): string
    {
        return 'offer.space.messages';
    }
}
