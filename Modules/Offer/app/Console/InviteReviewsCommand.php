<?php

namespace Modules\Offer\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Notifications\BookingReviewInvitation;
use Modules\Offer\Notifications\MemberRatingInvitation;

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

    protected $description = 'Invite à donner son avis et à noter le membre après un séjour terminé.';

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
            ->where(fn (Builder $pending) => $pending->whereNull('review_invited_at')->orWhereNull('rating_invited_at'))
            ->whereHas('offer', fn (Builder $offer) => $offer->where('status', 'published'))
            ->with(['offer.user', 'user', 'memberRating'])
            ->orderBy('id')
            ->each(function (Booking $booking) use (&$reviews, &$ratings): void {
                if ($booking->user === null) {
                    return;
                }

                if ($booking->review_invited_at === null && ! $booking->offer->reviews()->where('user_id', $booking->user_id)->exists()) {
                    $booking->user->notify(new BookingReviewInvitation($booking));
                    $reviews++;
                }
                if ($booking->rating_invited_at === null && $booking->memberRating === null && $booking->offer->user !== null) {
                    $booking->offer->user->notify(new MemberRatingInvitation($booking));
                    $ratings++;
                }
                $booking->forceFill(['review_invited_at' => $booking->review_invited_at ?? now(), 'rating_invited_at' => $booking->rating_invited_at ?? now()])->save();
            });

        $this->info(__('offer::booking.notify.review.sent', ['count' => $reviews]));
        $this->info(__('offer::member_rating.invite.sent', ['count' => $ratings]));

        return self::SUCCESS;
    }
}
