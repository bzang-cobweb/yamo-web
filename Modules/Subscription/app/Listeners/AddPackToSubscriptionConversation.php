<?php

namespace Modules\Subscription\Listeners;

use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * Sur la conversation d'abonnement d'un pack (contrat 2026-12-14-acheter-un-pack), son en-tête, comme celui d'une offre
 * ou d'un partenaire : « Pack 5 offres », dessous ses places et sa période (ou « Paiement en attente »), vers « Mes packs ».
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
        $period = $pack->periodLabel($locale) ?? $pack->statusTag($locale)['label'];

        $event->data['heading'] = ['title' => $pack->displayLabel($locale), 'subtitle' => $pack->occupiedLabel($locale).' · '.$period, 'link' => $pack->subscriptionLink()];
    }
}
