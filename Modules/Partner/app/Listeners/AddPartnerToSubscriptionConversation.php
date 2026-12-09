<?php

namespace Modules\Partner\Listeners;

use Illuminate\Support\Str;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Partner\Models\Partner;

/**
 * Sur la page d'une notification d'abonnement d'un partenaire (`subscription:partner:5`, décision
 * 2026-12-04-entete-abonnement-partenaire), l'en-tête du partenaire, comme dans son fil : son nom (le titre de la page)
 * vers sa page ; un partenaire introuvable ou sans nom, aucun.
 */
final class AddPartnerToSubscriptionConversation
{
    /** Le préfixe du fil d'abonnement d'un partenaire (décision 2026-12-04-fil-abonnement-partenaire-a-part). */
    public const PREFIX = 'subscription:partner:';

    public function handle(ConversationSerializing $event): void
    {
        $partner = $event->conversation->subject;
        if ($event->conversation->topic !== Conversation::TOPIC_SUBSCRIPTION || ! $partner instanceof Partner) {
            return;
        }
        $name = $partner instanceof Partner ? (string) $partner->getTranslation('name', app()->getLocale()) : '';
        if ($name === '') {
            return;
        }

        $event->data['heading'] = ['title' => $name, 'subtitle' => null, 'link' => '/partners/'.$partner->getKey()];
    }
}
