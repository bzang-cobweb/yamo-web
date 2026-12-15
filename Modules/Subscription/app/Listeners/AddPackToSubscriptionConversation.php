<?php

namespace Modules\Subscription\Listeners;

use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * Sur la conversation d'abonnement d'un pack (contrat 2026-12-14-acheter-un-pack), son en-tête, comme celui d'une offre
 * ou d'un partenaire : « Pack 5 offres », dessous ses places, vers « Mes packs ».
 */
final class AddPackToSubscriptionConversation
{
    public function handle(ConversationSerializing $event): void
    {
        $pack = $event->conversation->subject;
        if ($event->conversation->topic !== Conversation::TOPIC_SUBSCRIPTION || ! $pack instanceof SubscriptionPack) {
            return;
        }
        $locale = app()->getLocale();
        // Ses places seulement : ni statut ni date, déjà dans la pastille (« enlever texte paiement en attente déjà dans
        // pastille », « info paiement pack enlever date dans le texte »).
        $event->data['heading'] = ['title' => $pack->displayLabel($locale), 'subtitle' => $pack->occupiedLabel($locale), 'link' => $pack->subscriptionLink(),
            // Son nom en grand, comme le titre d'une page (« appliquer le style titre sur le titre du contenu dans info paiement »).
            'title_style' => 'title'];
    }
}
