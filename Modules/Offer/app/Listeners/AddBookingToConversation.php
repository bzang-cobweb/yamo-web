<?php

namespace Modules\Offer\Listeners;

use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\BookingThreadDetailsService;
use Modules\Offer\Support\BookingCache;
use Modules\Offer\Support\BookingSpaceMenu;

/**
 * Sur la page d'une notification du fil d'une demande (`booking:12`), la demande et ce qu'en voit
 * le lecteur (décision 2026-11-20-notification-generique) : le travail est fait par `BookingThreadDetailsService`.
 */
final class AddBookingToConversation
{
    public function __construct(
        private readonly BookingThreadDetailsService $bookingThreadDetailsService,
        private readonly BookingCache $bookingCache,
    ) {}

    public function handle(ConversationSerializing $event): void
    {
        // La conversation d'une demande : sa demande, son lecteur (décision 2026-12-09-contrat-sans-notifications).
        $booking = $event->conversation->subject;
        if ($event->conversation->topic !== Conversation::TOPIC_BOOKING || ! $booking instanceof Booking) {
            return;
        }

        // Le sujet, déjà lu par la page : la demande n'est pas relue (décision 2026-11-20-cache-fil).
        $this->bookingCache->remember($booking);
        $event->data = $this->bookingThreadDetailsService->forThread((int) $booking->getKey(), $event->data, $event->reader);
        // Son menu ⋮ : la page de la réservation, « Ma réservation » pour le membre, « Réservation » pour le propriétaire
        // (décisions 2026-12-09-avis-lien-reservation et 2026-12-12-menu-fil-reservation).
        $owner = $event->reader !== null && (int) $booking->offer?->user_id === (int) $event->reader->getKey();
        $label = $owner ? __('offer::booking.detail.menu_owner') : __('offer::booking.detail.mine');
        $event->data['menu'] = [['key' => 'booking', 'label' => (string) $label, 'link' => BookingSpaceMenu::link($booking), 'record' => null, 'empty' => null]];
    }
}
