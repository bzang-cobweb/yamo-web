<?php

namespace Modules\Offer\Listeners;

use Modules\Auth\Models\MemberMeasure;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\OfferSpaceMenu;

/**
 * Sur le fil d'une mesure sur une annonce (désactivée, ou un avertissement), dans le menu ⋮ : « Voir l'annonce », sa page de « Mes annonces », où
 * l'annonceur la corrige (décision 2026-12-22-fil-annonce-desactivee-voir-l-annonce). Pas de menu pour un autre lecteur,
 * ni pour une annonce supprimée. Sur le fil d'un avis retiré : « Voir la réservation », le séjour concerné (contrat
 * 2026-12-25-moderation-et-delai-des-avis). Passe après `AddMemberMeasureToConversation` (module Auth), qui vide le menu.
 */
final class AddOfferToMeasureConversation
{
    public function handle(ConversationSerializing $event): void
    {
        $measure = $event->conversation->subject;
        if ($event->conversation->topic !== MemberMeasure::TOPIC || ! $measure instanceof MemberMeasure) {
            return;
        }
        $booking = $measure->booking_id === null ? null : $measure->getRelationValue('booking');
        if ($booking instanceof Booking && (int) $measure->user_id === (int) $event->reader->getKey()) {
            $event->data['menu'] = [['key' => 'booking', 'label' => (string) __('offer::review.view_booking'), 'link' => BookingSpaceMenu::link($booking), 'record' => null, 'empty' => null]];

            return;
        }
        if (! $measure->isAboutOffer()) {
            return;
        }
        $offer = $measure->getRelationValue('offer');
        if (! $offer instanceof Offer || $offer->trashed() || (int) $offer->user_id !== (int) $event->reader->getKey()) {
            return;
        }
        $event->data['menu'] = [['key' => 'offer', 'label' => (string) __('offer::message.notify.view_offer'), 'link' => OfferSpaceMenu::link($offer), 'record' => null, 'empty' => null]];
    }
}
