<?php

namespace Modules\Offer\Listeners;

use Modules\Auth\Models\User;
use Modules\Notification\Events\NotificationThreadSerializing;
use Modules\Offer\Notifications\BookingReviewInvitation;
use Modules\Offer\Notifications\GuestReviewInvitation;
use Modules\Offer\Services\BookingThreadDetailsService;

/**
 * Sur la page d'une invitation d'avis (décision 2026-12-07-avis-info-reservation) : dans « Info », les lignes de sa
 * réservation, celles de la page de la demande pour le lecteur. La réservation est lue dans `review_booking_id`, pas
 * `booking_id` : la carte de la demande s'ouvrirait sinon sur l'invitation.
 */
final class AddBookingToReviewNotification
{
    public function __construct(
        private readonly BookingThreadDetailsService $bookingThreadDetailsService,
    ) {}

    public function handle(NotificationThreadSerializing $event): void
    {
        if (! in_array($event->notification->getAttribute('type'), [BookingReviewInvitation::class, GuestReviewInvitation::class], true)) {
            return;
        }

        $id = ((array) $event->notification->data)['review_booking_id'] ?? null;
        if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
            return;
        }

        $reader = request()->user();
        $details = $this->bookingThreadDetailsService->forThread((int) $id, [], $reader instanceof User ? $reader : null);
        $lines = $details['booking']['lines'] ?? [];
        $event->data['info_lines'] = is_array($lines) && $lines !== [] ? $lines : null;
    }
}
