<?php

namespace Modules\Offer\Lists;

use Modules\Conversation\Lists\ConversationListing;
use Modules\Offer\Support\OfferSpaceMenu;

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

    /** « Messages », le libellé de son lien ; dessous, le titre de l'offre, comme les autres pages ouvertes depuis la page d'une offre. */
    public function titleFor(array $filters): string
    {
        return (string) __('offer::offer.space.messages');
    }

    public function subtitleFor(array $filters): ?string
    {
        return OfferSpaceMenu::pageSubtitle($filters['offer'] ?? null);
    }
}
