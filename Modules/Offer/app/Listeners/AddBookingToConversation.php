<?php

namespace Modules\Offer\Listeners;

use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\BookingThreadDetailsService;
use Modules\Offer\Support\BookingCache;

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
        if (! in_array($event->conversation->topic, [Conversation::TOPIC_BOOKING, Conversation::TOPIC_REVIEW], true) || ! $booking instanceof Booking) {
            return;
        }

        // Le sujet, déjà lu par la page : la demande n'est pas relue (décision 2026-11-20-cache-fil).
        $this->bookingCache->remember($booking);
        $event->data = $this->bookingThreadDetailsService->forThread((int) $booking->getKey(), $event->data, $event->reader);
        // La conversation de ses avis : la même demande en tête, sous le titre « Avis » (décision 2026-12-09-conversation-avis).
        if ($event->conversation->topic === Conversation::TOPIC_REVIEW) {
            $event->data['title'] = (string) __('conversation::list.topics.review');
            $event->data['type_label'] = (string) __('conversation::list.topics.review').' · '.$booking->type->label();
        }
    }
}
