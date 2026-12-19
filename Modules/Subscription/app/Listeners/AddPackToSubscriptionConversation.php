<?php

namespace Modules\Subscription\Listeners;

use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * Sur la conversation d'abonnement d'un pack (contrat 2026-12-14-acheter-un-pack), son en-tête, comme celui d'une offre
 * ou d'un partenaire : « Pack 5 offres », dessous ses places, vers « Mes packs » ; dans le menu ⋮, « Voir le pack ».
 */
final class AddPackToSubscriptionConversation
{
    public function handle(ConversationSerializing $event): void
    {
        $pack = $event->conversation->subject;
        // Le pack d'un partenaire : l'en-tête du partenaire (décision 2026-12-16-pack-partenaire).
        if ($event->conversation->topic !== Conversation::TOPIC_SUBSCRIPTION || ! $pack instanceof SubscriptionPack || $pack->owner() !== null) {
            return;
        }
        $locale = app()->getLocale();
        // Ses places seulement : ni statut ni date, déjà dans la pastille (« enlever texte paiement en attente déjà dans
        // pastille », « info paiement pack enlever date dans le texte »).
        // Le titre de l'annonce en titre, sa sorte dessous (« fil messages pour booted et featured mettre le titre de
        // l'annonce comme titre de la page », décision 2026-12-18-mise-en-avant-fil-titre).
        $promoted = $pack->promotedTarget();
        [$title, $subtitle] = $promoted instanceof Subscribable
            ? [$promoted->subscriptionTitle($locale), $pack->kindLabel($locale)]
            : [$pack->displayLabel($locale), $pack->occupiedLabel($locale)];
        $event->data['heading'] = ['title' => $title, 'subtitle' => $subtitle, 'link' => $pack->subscriptionLink(),
            // Son nom en grand, comme le titre d'une page (« appliquer le style titre sur le titre du contenu dans info paiement »).
            'title_style' => 'title'];
        // Dans le menu ⋮, en premier, la page du pack (« fil message pour pack mettre un lien vers le pack dans le menu »),
        // comme « Ma réservation » dans le fil d'une réservation.
        $event->data['menu'] = [
            ['key' => 'pack', 'label' => (string) __($promoted === null ? 'subscription::subscription.pack.view' : 'subscription::subscription.promotion.view', [], $locale), 'link' => $pack->pageLink(), 'record' => null, 'empty' => null],
            ...array_values(array_filter((array) ($event->data['menu'] ?? []), fn (array $entry): bool => ($entry['key'] ?? null) !== 'pack')),
        ];
    }
}
