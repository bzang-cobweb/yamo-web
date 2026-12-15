<?php

namespace Modules\Offer\Lists;

use Illuminate\Database\Eloquent\Builder;
use Modules\Conversation\Lists\ConversationListing;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Models\Offer;

/**
 * « Messages » de la barre de « Mes offres » (décision 2026-12-09-contrat-sans-notifications ; remplace l'onglet cloche
 * des notifications de ses offres) : les conversations de toutes ses offres, leurs demandes et leurs messages sur
 * l'offre, comme l'onglet « Messages ». Une liste à elle, pour que l'app n'ait rien à filtrer.
 */
final class MyOfferConversationListing extends ConversationListing
{
    public static function name(): string
    {
        return 'offer.messages';
    }

    /**
     * « Concerne » fixé à « Offres » et caché : on est déjà dans ses offres ; leurs sujets restent proposés (« dans mes
     * offres -> messages on affiche le filtre concerne pourtant on est dans les offres »).
     */
    protected function ownAbout(): ?string
    {
        return 'offers';
    }

    /** @return Builder<Conversation> */
    public function query(): Builder
    {
        $query = parent::query();
        Offer::aboutOffersOf($query, (int) $this->user?->getAuthIdentifier());

        return $query;
    }
}
