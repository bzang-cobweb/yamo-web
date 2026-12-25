<?php

namespace Modules\Offer\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Auth\Models\User;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Models\Booking;

/**
 * Une réservation est annulée, par le client, par l'annonceur ou par Stay : toujours le même évènement (décision
 * 2026-12-25-un-seul-evenement-d-annulation).
 */
class BookingCancelled
{
    use Dispatchable, SerializesModels;

    /**
     * @param  User|null  $about  le membre à cause de qui Stay annule ; l'autre est prévenu. `null` quand un des deux annule
     * @param  bool  $accepted  elle était acceptée, et non en attente
     */
    public function __construct(
        public readonly Booking $booking,
        public readonly BookingCancellationEnum $reason = BookingCancellationEnum::GUEST,
        public readonly ?User $about = null,
        public readonly bool $accepted = false,
    ) {}
}
