<?php

namespace Modules\Offer\Console;

use App\Models\Setting;
use Illuminate\Console\Command;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\BookingService;

/**
 * Chaque heure, rappelle à l'annonceur les réservations restées sans réponse depuis 72 heures (réglable dans « Application »), sauf si leur
 * date est passée (décision 2026-12-23-rappel-sans-reponse-72-heures) : une seule fois par réservation.
 */
class RemindAnswersCommand extends Command
{
    protected $signature = 'booking:remind-answer';

    protected $description = 'Rappelle à l’annonceur une réservation restée sans réponse.';

    public function handle(): int
    {
        $count = 0;

        Booking::query()
            ->awaitingAnswer()
            ->where('created_at', '<=', now()->subHours(Setting::answerReminderHours()))
            ->whereNull('answer_reminded_at')
            ->with(['offer.user', 'user'])
            ->orderBy('id')
            ->eachById(function (Booking $booking) use (&$count): void {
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
