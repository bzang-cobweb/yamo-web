<?php

namespace Modules\Offer\Listeners;

use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;
use Modules\Offer\Support\OfferHeading;
use Modules\Offer\Support\OfferInfoLine;

/**
 * Sur la page d'une discussion avec l'éditeur (décision 2026-11-26-messages-editeur), l'en-tête de l'offre, comme pour une
 * demande (décision 2026-11-26-booking-summary) : son titre et son titre composé ; dans le menu ⋮, « Voir l'offre », sa
 * fiche (décision 2026-12-09-message-lien-offre). Une offre supprimée garde son en-tête ; une offre introuvable, aucun.
 */
final class AddOfferToMessageConversation
{
    public function handle(ConversationSerializing $event): void
    {
        $exchange = $event->conversation->subject;
        if ($event->conversation->topic !== Conversation::TOPIC_QUESTION || ! $exchange instanceof OfferQuestion) {
            return;
        }
        $offer = Offer::query()->withTrashed()->find((int) $exchange->offer_id);

        $heading = OfferHeading::of($offer, app()->getLocale(), '/offers/'.$offer?->getKey());
        if ($heading !== null) {
            $event->data['heading'] = $heading;
        }
        // Sous le titre de la page, son titre composé (« Location · Appartement · Douala »), comme le sous-titre de « Prolonger »
        // (décision 2026-12-09-message-offre-sous-titre).
        if ($offer !== null) {
            $event->data['type_label'] = $offer->subscriptionSubtitle(app()->getLocale());
        }
        // Dans le menu ⋮, plus « Info » : un lien vers la fiche de l'offre, « Voir l'offre », quand le lecteur peut l'ouvrir ;
        // sinon, pas de menu (décision 2026-12-09-message-lien-offre).
        $line = OfferInfoLine::of($offer, $event->reader);
        $event->data['menu'] = $line === null ? [] : [['key' => 'offer', 'label' => (string) __('offer::message.notify.view_offer'), 'link' => $line['link'], 'record' => null, 'empty' => null]];
        unset($event->data['info_lines']);

        // Le libellé du bouton, lu à l'affichage dans la langue du lecteur : « Écrire », messages déjà reçus compris
        // (décision 2026-11-27-bouton-ecrire).
        if (($event->data['link'] ?? null) !== null) {
            $event->data['link_label'] = (string) __('offer::message.notify.reply');
        }
    }
}
