<?php

namespace Modules\Offer\Console;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\BookingService;

/**
 * Le rappel avant la date limite des avis (contrat 2026-12-25-moderation-et-delai-des-avis) : trois jours avant, une fois, à celui
 * qui n'a pas encore donné le sien, client ou annonceur. Une matinée manquée se rattrape tant que la date n'est pas passée.
 */
class RemindReviewsCommand extends Command
{
    protected $signature = 'booking:remind-reviews {--hour= : seulement les pays où il est cette heure}';

    protected $description = 'Rappelle la date limite pour donner son avis après un séjour.';

    /** Combien de jours avant la date limite. */
    public const DAYS_BEFORE = 3;

    public function handle(BookingService $bookings): int
    {
        $days = Setting::reviewDays();
        // Un délai très court : le rappel suivrait l'invitation du lendemain.
        if ($days <= self::DAYS_BEFORE + 1) {
            return self::SUCCESS;
        }
        $sent = 0;
        Booking::query()
            ->atLocalHour($this->option('hour') === null ? null : (int) $this->option('hour'))
            ->completed()
            ->where('type', BookingTypeEnum::STAY)
            ->whereNot(fn (Builder $over) => $over->reviewsOver())
            ->whereNot(fn (Builder $later) => $later->reviewsFromSince($days - self::DAYS_BEFORE - 1))
            ->where(fn (Builder $pending) => $pending->whereNull('review_reminded_at')->orWhereNull('guest_review_reminded_at'))
            ->with(['offer', 'host', 'user', 'givenOfferReview', 'givenGuestReview'])
            ->eachById(function (Booking $booking) use ($bookings, &$sent): void {
                if (! $bookings->canAskForReviews($booking)) {
                    return;
                }
                if ($booking->review_reminded_at === null && $booking->canInviteReview()) {
                    $bookings->remindReview($booking);
                    $sent++;
                }
                if ($booking->guest_review_reminded_at === null && $booking->givenGuestReview === null && $booking->canWriteReview(owner: true)) {
                    $bookings->remindGuestReview($booking);
                    $sent++;
                }
            });
        $this->info(__('offer::review.reminder.sent', ['count' => $sent]));

        return self::SUCCESS;
    }
}
