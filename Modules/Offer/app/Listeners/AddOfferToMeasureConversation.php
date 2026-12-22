<?php

namespace Modules\Offer\Listeners;

use Modules\Auth\Models\MemberMeasure;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Offer\Models\Offer;
use Modules\Offer\Support\OfferSpaceMenu;

/**
 * Sur le fil d'une mesure sur une annonce (désactivée, ou un avertissement), dans le menu ⋮ : « Voir l'annonce », sa page de « Mes annonces », où
 * l'annonceur la corrige (décision 2026-12-22-fil-annonce-desactivee-voir-l-annonce). Pas de menu pour un autre lecteur,
 * ni pour une annonce supprimée. Passe après `AddMemberMeasureToConversation` (module Auth), qui vide le menu.
 */
final class AddOfferToMeasureConversation
{
    public function handle(ConversationSerializing $event): void
    {
        $measure = $event->conversation->subject;
        if ($event->conversation->topic !== MemberMeasure::TOPIC || ! $measure instanceof MemberMeasure || ! $measure->isAboutOffer()) {
            return;
        }
        $offer = $measure->getRelationValue('offer');
        if (! $offer instanceof Offer || $offer->trashed() || (int) $offer->user_id !== (int) $event->reader->getKey()) {
            return;
        }
        $event->data['menu'] = [['key' => 'offer', 'label' => (string) __('offer::message.notify.view_offer'), 'link' => OfferSpaceMenu::link($offer), 'record' => null, 'empty' => null]];
    }
}
