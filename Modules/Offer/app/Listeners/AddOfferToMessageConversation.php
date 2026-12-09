<?php

namespace Modules\Offer\Listeners;

use Illuminate\Support\Carbon;
use Modules\Auth\Models\User;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferMessage;
use Modules\Offer\Support\OfferHeading;
use Modules\Offer\Support\OfferInfoLine;

/**
 * Sur la page d'une notification d'une discussion avec l'éditeur (`offer_message:12:37`, décision
 * 2026-11-26-messages-editeur), l'en-tête de l'offre, comme pour une demande (décision 2026-11-26-booking-summary) :
 * son titre vers sa fiche et son titre composé ; dans « Info », son prix, son adresse et sa disponibilité (décision
 * 2026-12-04-info-lignes-message), en tête une ligne vers sa fiche (décision 2026-12-06-info-message-lien-offre). Une offre supprimée garde son en-tête ; une offre introuvable, aucun.
 */
final class AddOfferToMessageConversation
{
    public function handle(ConversationSerializing $event): void
    {
        $exchange = $event->conversation->subject;
        if ($event->conversation->topic !== Conversation::TOPIC_OFFER_MESSAGE || ! $exchange instanceof OfferMessage) {
            return;
        }
        $offer = Offer::query()->withTrashed()->find((int) $exchange->offer_id);

        $heading = OfferHeading::of($offer, app()->getLocale());
        if ($heading !== null) {
            $event->data['heading'] = $heading;
        }
        // Sous le titre de la page, son titre composé (« Location · Appartement · Douala »), comme le sous-titre de « Prolonger »
        // (décision 2026-12-09-message-offre-sous-titre).
        if ($offer !== null) {
            $event->data['type_label'] = $offer->subscriptionSubtitle(app()->getLocale());
        }
        // Dans « Info », sous l'en-tête, l'offre : son prix, son adresse, sa disponibilité (décision 2026-12-04-info-lignes-message).
        if ($offer !== null) {
            // En tête, la ligne « Offre » vers sa fiche (décision 2026-12-06-info-lien-offre-partout).
            $lines = OfferInfoLine::prepend(self::offerLines($offer, $event->reader), $offer, $event->reader);
            $event->data['info_lines'] = $lines === [] ? null : $lines;
        }

        // Le libellé du bouton, lu à l'affichage dans la langue du lecteur : « Écrire », messages déjà reçus compris
        // (décision 2026-11-27-bouton-ecrire).
        if (($event->data['link'] ?? null) !== null) {
            $event->data['link_label'] = (string) __('offer::message.notify.reply');
        }
    }

    /**
     * Le prix comme sur la fiche (« Loyer » ou « Prix », « 60 000 FCFA / jour »), l'adresse comme sur la fiche (complète
     * pour son propriétaire ou quand elle est montrée ; masquée, aucune), la date de disponibilité si elle est renseignée.
     *
     * @return list<array{key: string, label: string, value: string}>
     */
    public static function offerLines(Offer $offer, mixed $reader): array
    {
        $locale = app()->getLocale();
        $domain = app(DomainRegistry::class)->require();
        $owner = $reader instanceof User && (int) $reader->getKey() === (int) $offer->user_id;
        $lines = [];
        $price = $domain->formattedPrice($offer, $locale);
        if ($price !== null) {
            $lines[] = ['key' => 'price', 'label' => $domain->priceLabelFor($offer), 'value' => $price];
        }
        $address = $owner || $offer->showsAddressPublicly() ? $offer->fullAddress() : null;
        if ($address !== null) {
            $lines[] = ['key' => 'address', 'label' => (string) __('offer::booking.lines.address'), 'value' => $address];
        }
        $available = $offer->detail('available_from');
        if (is_string($available) && $available !== '') {
            $lines[] = ['key' => 'available_from', 'label' => (string) __('offer::rental.available_from'), 'value' => Carbon::parse($available)->locale($locale)->isoFormat('ll')];
        }

        return $lines;
    }
}
