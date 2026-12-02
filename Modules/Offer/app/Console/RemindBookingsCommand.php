<?php

namespace Modules\Offer\Console;

use Illuminate\Console\Command;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Notifications\BookingReminder;

/**
 * Chaque jour, la veille d'un séjour ou d'une visite accepté, le rappel au membre et à l'hôte (décision
 * 2026-12-02-rappel-la-veille) : une seule fois par demande.
 */
class RemindBookingsCommand extends Command
{
    protected $signature = 'booking:remind';

    protected $description = 'Rappelle la veille un séjour ou une visite accepté, au membre et à l’hôte.';

    public function handle(): int
    {
        $count = 0;

        Booking::query()
            ->where('status', BookingStatusEnum::ACCEPTED)
            ->whereDate('check_in', today()->addDay()->toDateString())
            ->whereNull('reminded_at')
            ->with(['offer.user', 'user'])
            ->orderBy('id')
            ->each(function (Booking $booking) use (&$count): void {
                if ($booking->user === null || $booking->offer === null) {
                    return;
                }

                $booking->user->notify(new BookingReminder($booking));
                $booking->offer->user?->notify(new BookingReminder($booking, host: true));
                $booking->forceFill(['reminded_at' => now()])->save();
                $count++;
            });

        $this->info(__('offer::booking.notify.reminder.sent', ['count' => $count]));

        return self::SUCCESS;
    }
}
