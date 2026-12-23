<?php

namespace Modules\Offer\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Modules\Auth\Models\MemberBlock;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\BookingService;

/**
 * Chaque jour, le lendemain de la fin d'un séjour (pas d'une visite), deux invitations (décision
 * 2026-12-07-invitations-avis-sejour) :
 * - au membre, donner son avis sur le logement (décision 2026-11-22-invitation-avis), sauf s'il l'a déjà donné ;
 * - au propriétaire, noter le membre (décision 2026-12-07-noter-le-membre), sauf s'il l'a déjà noté.
 * Chacune une seule fois par demande, seulement pour un séjour fini depuis une semaine au plus (pas de rattrapage).
 */
class InviteReviewsCommand extends Command
{
    protected $signature = 'booking:invite-reviews';

    protected $description = 'Invite à donner son avis et à noter le client après un séjour terminé.';

    /** Jusqu'à combien de jours après la fin une demande est encore invitée. */
    public const WINDOW_DAYS = 7;

    public function handle(): int
    {
        $last = 'date(case when check_out is not null and check_out > check_in then check_out else check_in end)';
        $reviews = 0;
        $ratings = 0;

        Booking::query()
            ->completed()
            ->where('type', BookingTypeEnum::STAY)
            ->whereRaw("{$last} >= ?", [today()->subDays(self::WINDOW_DAYS)->toDateString()])
            ->where(fn (Builder $pending) => $pending->whereNull('review_invited_at')->orWhereNull('guest_review_invited_at'))
            ->with(['offer', 'host', 'user', 'guestReview', 'offerReview'])
            ->orderBy('id')
            ->each(function (Booking $booking) use (&$reviews, &$ratings): void {
                // L'un des deux comptes supprimé : plus personne à inviter, ni à noter.
                if ($booking->user === null || $booking->user->trashed()) {
                    return;
                }

                $bookingService = app(BookingService::class);
                // Quel que soit l'état de l'annonce, même supprimée ou effacée ; pas quand l'avis serait refusé : annonceur
                // suspendu, ou en blocage avec le client (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
                if ($booking->host === null || ! $booking->host->hasPage() || MemberBlock::between((int) $booking->user_id, (int) $booking->host_id)) {
                    return;
                }
                if ($booking->review_invited_at === null && $booking->offerReview === null) {
                    $bookingService->inviteReview($booking);
                    $reviews++;
                }
                if ($booking->guest_review_invited_at === null && $booking->guestReview === null) {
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
