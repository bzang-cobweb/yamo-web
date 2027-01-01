<?php

namespace Modules\Offer\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberMeasureService;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;
use Modules\Offer\Support\MissedBookings;

/**
 * Les mesures d'un signalement sur les annonces et les réservations (contrat 2026-12-21-mesures-d-un-signalement) :
 * « Désactivée par l'équipe », un statut que seule l'équipe pose et lève ; la fermeture d'un compte,
 * qui désactive ses annonces et annule ses réservations à venir.
 */
final class OfferModerationService implements MemberModeration
{
    /** Les deux membres d'une réservation, l'annonce même retirée. */
    private const WITH_PARTIES = ['offer', 'host', 'user'];

    public function __construct(private readonly BookingService $bookings) {}

    /** Désactivée par l'équipe : hors des listes ; elle garde ses packs, sans pouvoir entrer dans un autre ; son annonceur ne change plus son statut. */
    public function deactivate(Offer $offer, ?User $by, ?int $reportId = null): void
    {
        DB::transaction(function () use ($offer, $by, $reportId): void {
            $offer->forceFill([
                // Déjà désactivée : son statut d'avant ne se perd pas.
                'status_before_deactivation' => $offer->isDeactivated() ? $offer->status_before_deactivation : $offer->status,
                'status' => OfferStatusEnum::DEACTIVATED,
                'deactivated_at' => now(),
                'deactivated_by' => $by?->getKey(),
                'deactivated_report_id' => $reportId,
            ])->save();
        });
    }

    /** Réactivée par l'équipe : son statut d'avant, dans les packs qu'elle a gardés (décision 2026-12-25-reactivee-son-statut-d-avant). */
    public function reactivate(Offer $offer): void
    {
        $offer->forceFill(['status' => $offer->statusOnceReactivated(), 'status_before_deactivation' => null, 'deactivated_at' => null, 'deactivated_by' => null, 'deactivated_report_id' => null])->save();
    }

    /**
     * Supprimée par l'équipe : son annonceur prévenu dans un fil, avec la suppression ou pas du tout (contrat
     * 2026-12-24-annonce-supprimee-ou-restauree-par-l-equipe). Déjà supprimée : rien de plus.
     */
    public function remove(Offer $offer, ?User $by): bool
    {
        return DB::transaction(function () use ($offer, $by): bool {
            if ($this->reread($offer)->trashed()) {
                return true;
            }
            // Avant : la suppression la retire de ses mises en avant.
            $locale = $offer->user?->preferredLocale();
            $lost = self::promotionLost($offer, $locale);
            if ($offer->delete() !== true) {
                return false;
            }
            if (self::tellsOwner($offer, $by)) {
                app(MemberMeasureService::class)->offerDeleted($offer->user, (int) $offer->getKey(), $by, $lost);
            }

            return true;
        });
    }

    /**
     * Restaurée par l'équipe : publiée, elle revient en brouillon, à son annonceur de la vérifier et de la republier ; sinon
     * son statut ne change pas. Il est prévenu. Pas supprimée : rien, une annonce en ligne le reste.
     */
    public function restore(Offer $offer, ?User $by): bool
    {
        return DB::transaction(function () use ($offer, $by): bool {
            if (! $this->reread($offer)->trashed()) {
                return true;
            }
            if ($offer->status === OfferStatusEnum::PUBLISHED) {
                $offer->status = OfferStatusEnum::DRAFT;
            }
            if ($offer->restore() !== true) {
                return false;
            }
            if (self::tellsOwner($offer, $by)) {
                app(MemberMeasureService::class)->offerRestored($offer->user, (int) $offer->getKey(), $offer->status->value, $by);
            } else {
                app(MemberMeasureService::class)->endOfferDeleted((int) $offer->getKey());
            }

            return true;
        });
    }

    /** L'annonceur apprend ce que l'équipe fait de son annonce : sauf si c'est la sienne, ou si son compte est supprimé. */
    public static function tellsOwner(Offer $offer, ?User $by): bool
    {
        return $offer->user !== null && ! $offer->user->trashed() && $by?->is($offer->user) !== true;
    }

    /** « Sa mise en avant, payée jusqu'au 17 janv. 2027, est perdue. », ou en pause ; vide sans aucune. */
    private static function promotionLost(Offer $offer, ?string $locale): string
    {
        $pack = $offer->heldPromotion();

        return match (true) {
            $pack === null => '',
            $pack->isPaused() => (string) __('auth::measure.promotion_lost_paused', [], $locale),
            default => (string) __('auth::measure.promotion_lost', ['date' => $pack->expires_at->copy()->locale($locale ?? app()->getLocale())->isoFormat('ll')], $locale),
        };
    }

    /** Relue sous verrou : deux personnes de l'équipe qui agissent ensemble ne préviennent pas deux fois. */
    private function reread(Offer $offer): Offer
    {
        Offer::query()->withoutGlobalScopes()->whereKey($offer->getKey())->lockForUpdate()->first();

        return $offer->refresh();
    }

    public function canDeactivateReportedOffer(MemberReport $report): bool
    {
        $offer = $this->reportedOffer($report);

        return $offer !== null && ! $offer->isDeactivated();
    }

    public function deactivateReportedOffer(MemberReport $report, ?User $by): void
    {
        $offer = $this->reportedOffer($report);
        if ($offer !== null && ! $offer->isDeactivated()) {
            $this->deactivate($offer, $by, (int) $report->getKey());
        }
    }

    public function canRemoveReportedReview(MemberReport $report, ?User $by): bool
    {
        $review = $this->reportedReview($report);

        return $review !== null && ! $review->isRemoved() && $by !== null && $by->can('delete', $review);
    }

    public function removeReportedReview(MemberReport $report, MemberReportReasonEnum $reason, ?string $note, ?User $by): void
    {
        $review = $this->reportedReview($report);
        if ($review !== null) {
            app(ReviewModerationService::class)->remove($review, $reason, $note, $by, (int) $report->getKey());
        }
    }

    public function offerBookings(int $offerId): array
    {
        $open = fn (): Builder => Booking::query()->open()->where('offer_id', $offerId);

        return [
            'accepted' => $this->notStarted($open())->where('status', BookingStatusEnum::ACCEPTED)->count(),
            'pending' => $open()->where('status', BookingStatusEnum::PENDING)->count(),
            'started' => $this->started($open())->count(),
        ];
    }

    public function cancelOfferBookings(int $offerId): int
    {
        return DB::transaction(function () use ($offerId): int {
            // Une demande ou une réponse au même instant passe avant ou après, jamais pendant.
            Offer::query()->withoutGlobalScopes()->whereKey($offerId)->lockForUpdate()->first();
            $bookings = $this->notStarted(Booking::query()->open()->where('offer_id', $offerId))->lockForUpdate()->get()->load(self::WITH_PARTIES);
            $bookings->each(fn (Booking $booking) => $this->bookings->cancelForOffer($booking));

            return $bookings->count();
        });
    }

    public function keepsPackPlace(int $offerId): bool
    {
        $pack = Offer::query()->withoutGlobalScopes()->find($offerId)?->subscriptionPack;

        return $pack !== null && ($pack->isRunning() || $pack->awaitsPayment());
    }

    public function closeAccount(User $member, ?User $by): void
    {
        DB::transaction(function () use ($member, $by): void {
            Offer::query()->withoutGlobalScopes()->whereNull('deleted_at')->where('user_id', $member->getKey())
                ->where('status', '!=', OfferStatusEnum::DEACTIVATED->value)
                ->each(fn (Offer $offer) => $this->deactivate($offer, $by));
        });
    }

    public function cancelForDeletion(User $member): void
    {
        DB::transaction(function () use ($member): void {
            $this->notStarted($this->openBookings($member))->with(self::WITH_PARTIES)->get()
                ->each(fn (Booking $booking) => $this->bookings->cancelForDeletion($booking, $member));
            $this->started($this->openBookings($member))->with(self::WITH_PARTIES)->get()
                ->each(fn (Booking $booking) => $this->bookings->tellUnreachable($booking, $member));
        });
    }

    public function lastStayDay(User $member): ?CarbonInterface
    {
        return $this->openBookings($member)->where('status', BookingStatusEnum::ACCEPTED)->get()
            ->map(fn (Booking $booking): CarbonInterface => $booking->lastDay())
            ->sortBy(fn (CarbonInterface $day): int => $day->getTimestamp())
            ->last();
    }

    public function suspendAccount(User $member): void
    {
        DB::transaction(function () use ($member): void {
            $this->notStarted($this->openBookings($member))->with(self::WITH_PARTIES)->get()
                ->each(fn (Booking $booking) => $this->bookings->cancelForSuspension($booking, $member));
            $this->started($this->openBookings($member))->with(self::WITH_PARTIES)->get()
                ->each(fn (Booking $booking) => $this->bookings->tellUnreachable($booking, $member));
        });
    }

    public function reactivateAccount(User $member): void
    {
        DB::transaction(fn () => $this->started($this->openBookings($member))->with(self::WITH_PARTIES)->get()
            ->each(fn (Booking $booking) => $this->bookings->tellReachable($booking, $member)));
    }

    public function suspensionEffects(User $member): array
    {
        return [
            'cancelled' => $this->notStarted($this->openBookings($member))->count(),
            'kept' => $this->started($this->openBookings($member))->count(),
            'visits' => $this->started($this->openBookings($member))->where('type', BookingTypeEnum::VISIT)->count(),
        ];
    }

    /** Ses réservations encore en cours, client ou annonceur. */
    private function openBookings(User $member): Builder
    {
        return Booking::query()->open()->where(fn (Builder $mine) => $mine->where('user_id', $member->getKey())
            ->orWhere('host_id', $member->getKey()));
    }

    /** En attente, ou acceptées et pas commencées ; celle qui commence aujourd'hui compte comme commencée. */
    private function notStarted(Builder $bookings): Builder
    {
        return $bookings->where(fn (Builder $either) => $either->where('status', BookingStatusEnum::PENDING)->orWhereRaw('date(check_in) > '.Booking::localTodaySql()));
    }

    /** Acceptées et commencées, pas terminées. */
    private function started(Builder $bookings): Builder
    {
        return $bookings->where('status', BookingStatusEnum::ACCEPTED)->whereRaw('date(check_in) <= '.Booking::localTodaySql());
    }

    public function deactivatedOffersCount(User $member): int
    {
        return Offer::query()->withoutGlobalScopes()->withTrashed()->where('user_id', $member->getKey())->where('status', OfferStatusEnum::DEACTIVATED->value)->count();
    }

    public function noStayCounts(User $member): array
    {
        $shown = [false => MissedBookings::counts($member, host: false), true => MissedBookings::counts($member, host: true)];
        $count = fn (bool $host, BookingTypeEnum $type): array => [
            'total' => Booking::query()->where($host ? 'host_id' : 'user_id', $member->getKey())->where('type', $type)->where('status', BookingStatusEnum::CANCELLED)
                ->where('cancellation_reason', $host ? BookingCancellationEnum::NO_ACCESS : BookingCancellationEnum::GUEST_ABSENT)->count(),
            'shown' => $shown[$host][$type->value],
        ];

        return [
            'absent' => ['stays' => $count(false, BookingTypeEnum::STAY), 'visits' => $count(false, BookingTypeEnum::VISIT)],
            'no_access' => ['stays' => $count(true, BookingTypeEnum::STAY), 'visits' => $count(true, BookingTypeEnum::VISIT)],
        ];
    }

    /** Pas un avis effacé, ni une réponse supprimée par son auteur : il n'y a plus rien à retirer. */
    private function reportedReview(MemberReport $report): OfferReview|GuestReview|OfferReviewReply|null
    {
        $review = $report->isAboutReview() ? $report->getRelationValue('review') : null;

        return $review instanceof OfferReviewReply && $review->trashed() ? null : $review;
    }

    private function reportedOffer(MemberReport $report): ?Offer
    {
        return $report->offer_id === null ? null : Offer::query()->withoutGlobalScopes()->whereNull('deleted_at')->find($report->offer_id);
    }
}
