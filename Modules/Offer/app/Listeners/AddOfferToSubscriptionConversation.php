<?php

namespace Modules\Offer\Listeners;

use Modules\Auth\Models\User;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Models\Offer;
use Modules\Offer\Support\OfferHeading;
use Modules\Offer\Support\OfferInfoLine;

/**
 * Sur la page d'une notification d'abonnement d'une offre (`subscription:offer:12`, décision
 * 2026-12-04-fil-abonnement-etapes), l'en-tête de l'offre, comme pour une demande ou un message : son titre (celui de la
 * page) vers sa fiche, et son titre composé. Une offre supprimée garde son en-tête ; introuvable, aucun.
 */
final class AddOfferToSubscriptionConversation
{
    /** Le préfixe du fil des abonnements d'une offre (décision 2026-12-04-fil-des-abonnements). */
    public const PREFIX = 'subscription:offer:';

    public function handle(ConversationSerializing $event): void
    {
        $subject = $event->conversation->subject;
        if ($event->conversation->topic !== Conversation::TOPIC_SUBSCRIPTION || ! $subject instanceof Offer) {
            return;
        }
        $offer = $subject;

        $heading = OfferHeading::of($offer, app()->getLocale(), '/offers/'.$offer?->getKey());
        if ($heading !== null) {
            $event->data['heading'] = $heading;
        }
        // En tête de « Info », la ligne « Offre » vers sa fiche (décision 2026-12-06-info-lien-offre-partout) ; les lignes de
        // l'abonnement s'ajoutent après, quel que soit l'ordre des écouteurs.
        $lines = OfferInfoLine::prepend((array) ($event->data['info_lines'] ?? []), $offer, $event->reader);
        // Juste après, son adresse et ses indications, selon les règles de la fiche : toujours pour son propriétaire, pour
        // les autres seulement si elle est montrée à tous (décision 2026-12-09-info-paiement-adresse).
        $owner = $event->reader instanceof User && (int) $event->reader->getKey() === (int) $offer->user_id;
        if ($owner || $offer->showsAddressPublicly()) {
            $locale = app()->getLocale();
            $address = array_values(array_filter([
                ($value = $offer->fullAddress()) === null ? null : ['key' => 'address', 'label' => (string) __('offer::booking.lines.address'), 'value' => $value],
                ($note = trim((string) $offer->indication($locale))) === '' ? null : ['key' => 'indication', 'label' => (string) __('offer::offer.indication'), 'value' => $note],
            ]));
            $kept = array_values(array_filter($lines, fn (array $line): bool => ! in_array($line['key'] ?? null, ['address', 'indication'], true)));
            $at = ($kept[0]['key'] ?? null) === OfferInfoLine::KEY ? 1 : 0;
            $lines = [...array_slice($kept, 0, $at), ...$address, ...array_slice($kept, $at)];
        }
        $event->data['info_lines'] = $lines === [] ? null : $lines;
    }
}
