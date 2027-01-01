<?php

namespace Modules\Offer\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\BookingService;

/**
 * Chaque jour, le lendemain de la fin d'un séjour (pas d'une visite), deux invitations (décision
 * 2026-12-07-invitations-avis-sejour) :
 * - au membre, donner son avis sur le logement (décision 2026-11-22-invitation-avis), sauf s'il l'a déjà donné ;
 * - au propriétaire, noter le membre (décision 2026-12-07-noter-le-membre), sauf s'il l'a déjà noté.
 * Chacune une seule fois par demande, seulement pour un séjour fini (ou rétabli par l'équipe) depuis une semaine au plus (pas de rattrapage).
 */
class InviteReviewsCommand extends Command
{
    protected $signature = 'booking:invite-reviews {--hour= : seulement les pays où il est cette heure}';

    protected $description = 'Invite à donner son avis et à noter le client après un séjour terminé.';

    /** Jusqu'à combien de jours après la fin une demande est encore invitée. */
    public const WINDOW_DAYS = 7;

    public function handle(): int
    {
        $reviews = 0;
        $ratings = 0;

        Booking::query()
            ->atLocalHour($this->option('hour') === null ? null : (int) $this->option('hour'))
            ->completed()
            ->where('type', BookingTypeEnum::STAY)
            ->reviewsFromSince(self::WINDOW_DAYS)
            ->where(fn (Builder $pending) => $pending->whereNull('review_invited_at')->orWhereNull('guest_review_invited_at'))
            ->with(['offer', 'host', 'user', 'givenOfferReview', 'givenGuestReview'])
            ->orderBy('id')
            ->each(function (Booking $booking) use (&$reviews, &$ratings): void {
                $bookingService = app(BookingService::class);
                if (! $bookingService->canAskForReviews($booking)) {
                    return;
                }
                if ($booking->review_invited_at === null && $booking->canInviteReview()) {
                    $bookingService->inviteReview($booking);
                    $reviews++;
                }
                if ($booking->guest_review_invited_at === null && $booking->givenGuestReview === null && $booking->canWriteReview(owner: true)) {
                    $bookingService->inviteGuestReview($booking);
                    $ratings++;
                }
                $booking->forceFill(['review_invited_at' => $booking->review_invited_at ?? now(), 'guest_review_invited_at' => $booking->guest_review_invited_at ?? now()])->save();
            });

        $this->info(__('offer::booking.notify.review.sent', ['count' => $reviews]));
        $this->info(__('offer::guest_review.invite.sent', ['count' => $ratings]));

        return self::SUCCESS;
    }
}
