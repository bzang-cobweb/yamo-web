<?php

namespace Modules\Partner\Listeners;

use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Models\SubscriptionPack;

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
        // Son fil d'abonnement est celui de son pack (décision 2026-12-16-pack-partenaire).
        if ($partner instanceof SubscriptionPack) {
            $partner = $partner->owner();
        }
        if ($event->conversation->topic !== Conversation::TOPIC_SUBSCRIPTION || ! $partner instanceof Partner) {
            return;
        }
        $name = $partner instanceof Partner ? (string) $partner->getTranslation('name', app()->getLocale()) : '';
        if ($name === '') {
            return;
        }

        $event->data['heading'] = ['title' => $name, 'subtitle' => null, 'link' => '/partners/'.$partner->getKey()];
        // Dans le menu ⋮, en premier, « Voir le partenaire », comme « Voir le pack » dans celui d'un pack (décision
        // 2026-12-18-fil-voir-le-partenaire).
        $event->data['menu'] = [
            AddPartnerToConversation::viewEntry($partner, $event->reader),
            ...array_values(array_filter((array) ($event->data['menu'] ?? []), fn (array $entry): bool => ($entry['key'] ?? null) !== 'partner_page')),
        ];
    }
}
