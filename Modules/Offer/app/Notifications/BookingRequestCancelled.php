<?php

namespace Modules\Offer\Notifications;

use Modules\Offer\Enums\BookingStepEnum;

/**
 * Une demande annulée par le client, à l'annonceur, ou par l'annonceur, au client (contrat 2026-12-25-annulation-tardive ;
 * décision 2026-11-22-notification-par-action).
 */
final class BookingRequestCancelled extends BookingNotification
{
    public static function step(): BookingStepEnum
    {
        return BookingStepEnum::CANCELLED;
    }
}
