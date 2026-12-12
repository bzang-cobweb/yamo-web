<?php

namespace Modules\Offer\Console;

use Illuminate\Console\Command;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Notifications\BookingExpired;

/**
 * Chaque heure, passe au statut « Expirée » les demandes restées en attente après leur date (l'arrivée d'un séjour, la
 * dernière date proposée d'une visite) ou leur échéance de réponse (décisions 2026-11-22-statut-expire-enregistre et
 * 2026-12-10-delai-de-reponse), et prévient le membre et l'hôte (décision 2026-12-12-avertir-expiration).
 */
class ExpireBookingsCommand extends Command
{
    protected $signature = 'booking:expire';

    protected $description = 'Passe au statut « Expirée » les réservations restées sans réponse, et prévient le client et l’hôte.';

    public function handle(): int
    {
        $count = 0;

        Booking::query()
            ->where('status', BookingStatusEnum::PENDING)
            ->expired()
            ->with(['offer.user', 'user'])
            ->orderBy('id')
            ->each(function (Booking $booking) use (&$count): void {
                $booking->forceFill(['status' => BookingStatusEnum::EXPIRED])->save();
                if ($booking->offer !== null && $booking->user !== null) {
                    $booking->user->notify(new BookingExpired($booking));
                    $booking->offer->user?->notify(new BookingExpired($booking, host: true));
                }
                $count++;
            });

        $this->info(__('offer::booking.expired_count', ['count' => $count]));

        return self::SUCCESS;
    }
}
