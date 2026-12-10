<?php

namespace Modules\Offer\Console;

use Illuminate\Console\Command;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\BookingService;

/**
 * Chaque heure, rappelle à l'hôte les réservations sans réponse dont l'échéance tombe dans les 12 heures (décision
 * 2026-12-10-delai-de-reponse) : une seule fois par réservation.
 */
class RemindAnswersCommand extends Command
{
    /** Le rappel part quand il reste au plus ce nombre d'heures. */
    public const HOURS_BEFORE = 12;

    protected $signature = 'booking:remind-answer';

    protected $description = 'Rappelle à l’hôte une réservation sans réponse dont l’échéance approche.';

    public function handle(): int
    {
        $count = 0;

        Booking::query()
            ->awaitingAnswer()
            ->whereNotNull('answer_due_at')
            ->where('answer_due_at', '<=', now()->addHours(self::HOURS_BEFORE))
            ->whereNull('answer_reminded_at')
            ->with(['offer.user', 'user'])
            ->orderBy('id')
            ->each(function (Booking $booking) use (&$count): void {
                if ($booking->offer?->user === null) {
                    return;
                }

                app(BookingService::class)->remindAnswer($booking);
                $count++;
            });

        $this->info(__('offer::booking.notify.answer_reminder.sent', ['count' => $count]));

        return self::SUCCESS;
    }
}
