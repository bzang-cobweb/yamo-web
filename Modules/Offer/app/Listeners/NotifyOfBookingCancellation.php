<?php

namespace Modules\Offer\Listeners;

use Modules\Offer\Events\BookingCancelled;
use Modules\Offer\Services\BookingNotifierService;

/**
 * Une annulation : l'annonceur est prévenu quand le client annule (décision 2026-11-19-notifications-reservations), l'autre
 * membre quand c'est Stay (décision 2026-12-25-un-seul-evenement-d-annulation).
 */
final class NotifyOfBookingCancellation
{
    public function __construct(
        private readonly BookingNotifierService $bookingNotifierService,
    ) {}

    public function handle(BookingCancelled $event): void
    {
        if ($event->about === null) {
            $this->bookingNotifierService->memberCancellation($event->booking, $event->reason);

            return;
        }
        $this->bookingNotifierService->otherOfCancellation($event->booking, $event->about, $event->reason, $event->accepted);
    }
}
