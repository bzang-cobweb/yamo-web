<?php

namespace Modules\Offer\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;

/**
 * Les mesures d'un signalement sur les annonces et les réservations (contrat 2026-12-21-mesures-d-un-signalement) :
 * « Désactivée par l'équipe », un statut que seule l'équipe pose et lève ; la fermeture d'un compte,
 * qui désactive ses annonces et annule ses réservations à venir.
 */
final class OfferModerationService implements MemberModeration
{
    /** Les deux membres d'une réservation, l'annonce même retirée. */
    private const WITH_PARTIES = ['offer', 'offer.user', 'user'];

    public function __construct(private readonly BookingService $bookings) {}

    /** Désactivée par l'équipe : hors des listes ; elle garde ses packs, sans pouvoir entrer dans un autre ; son annonceur ne change plus son statut. */
    public function deactivate(Offer $offer, ?User $by, ?int $reportId = null): void
    {
        DB::transaction(function () use ($offer, $by, $reportId): void {
            $offer->forceFill([
                'status' => OfferStatusEnum::DEACTIVATED,
                'deactivated_at' => now(),
                'deactivated_by' => $by?->getKey(),
                'deactivated_report_id' => $reportId,
            ])->save();
        });
    }

    /** Réactivée par l'équipe : de nouveau publiée, dans les packs qu'elle a gardés. */
    public function reactivate(Offer $offer): void
    {
        $offer->forceFill(['status' => OfferStatusEnum::PUBLISHED, 'deactivated_at' => null, 'deactivated_by' => null, 'deactivated_report_id' => null])->save();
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
            ->orWhereIn('offer_id', Offer::query()->withoutGlobalScopes()->withTrashed()->select('id')->where('user_id', $member->getKey())));
    }

    /** En attente, ou acceptées et pas commencées ; celle qui commence aujourd'hui compte comme commencée. */
    private function notStarted(Builder $bookings): Builder
    {
        return $bookings->where(fn (Builder $either) => $either->where('status', BookingStatusEnum::PENDING)->orWhereDate('check_in', '>', today()));
    }

    /** Acceptées et commencées, pas terminées. */
    private function started(Builder $bookings): Builder
    {
        return $bookings->where('status', BookingStatusEnum::ACCEPTED)->whereDate('check_in', '<=', today());
    }

    public function deactivatedOffersCount(User $member): int
    {
        return Offer::query()->withoutGlobalScopes()->withTrashed()->where('user_id', $member->getKey())->where('status', OfferStatusEnum::DEACTIVATED->value)->count();
    }

    private function reportedOffer(MemberReport $report): ?Offer
    {
        return $report->offer_id === null ? null : Offer::query()->withoutGlobalScopes()->whereNull('deleted_at')->find($report->offer_id);
    }
}
