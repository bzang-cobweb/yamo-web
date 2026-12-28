<?php

namespace Modules\Offer\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;

/**
 * La disponibilité d'une offre (décision 2026-11-19-contrat-calendrier-offre) : un
 * jour bloqué n'est ni demandable ni acceptable ; deux séjours acceptés ne se
 * chevauchent jamais. Un séjour occupe ses nuits, de l'arrivée à la veille du
 * départ : le jour du départ reste libre pour une arrivée. Les visites n'occupent
 * rien : seuls les jours bloqués les empêchent.
 */
class OfferAvailability
{
    /**
     * La demande `[$in, $out[` (séjour) ou le jour `$in` (visite) heurte un jour
     * bloqué ou un séjour accepté (autre que `$except`).
     */
    public function conflicts(Offer $offer, BookingTypeEnum $type, Carbon $in, ?Carbon $out, ?int $except = null): bool
    {
        $to = $type === BookingTypeEnum::STAY && $out !== null ? $out : $in->copy()->addDay();

        if ($this->blocking($offer->blockedDates(), $in, $to)->exists()) {
            return true;
        }

        // Une visite : sa seconde date proposée ne tombe pas non plus sur un jour bloqué.
        if ($type === BookingTypeEnum::VISIT && $out !== null && $offer->blockedDates()->whereDate('date', $out->toDateString())->exists()) {
            return true;
        }

        return $type === BookingTypeEnum::STAY && $this->occupying($offer->bookings(), $in, $to)
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except))
            ->exists();
    }

    /**
     * Restreint `$offers` à celles qu'un séjour `[$in, $out[` peut prendre, selon la même règle que `conflicts()` (contrat
     * 2026-12-28-recherche-par-dates) ; en une requête, sans lire chaque offre.
     *
     * @param  Builder<Offer>  $offers
     */
    public function whereFree(Builder $offers, Carbon $in, Carbon $out): void
    {
        $offers
            ->whereDoesntHave('blockedDates', fn (Builder $days) => $this->blocking($days, $in, $out))
            ->whereDoesntHave('bookings', fn (Builder $bookings) => $this->occupying($bookings, $in, $out));
    }

    /**
     * Les jours bloqués de `[$in, $to[`.
     *
     * @template TQuery of Builder|Relation
     *
     * @param  TQuery  $days
     * @return TQuery
     */
    private function blocking(Builder|Relation $days, Carbon $in, Carbon $to): Builder|Relation
    {
        return $days->whereDate('date', '>=', $in->toDateString())->whereDate('date', '<', $to->toDateString());
    }

    /**
     * Les séjours acceptés qui occupent une nuit de `[$in, $to[`.
     *
     * @template TQuery of Builder|Relation
     *
     * @param  TQuery  $bookings
     * @return TQuery
     */
    private function occupying(Builder|Relation $bookings, Carbon $in, Carbon $to): Builder|Relation
    {
        return $bookings->where('status', BookingStatusEnum::ACCEPTED)->overlapping($in, $to);
    }

    /**
     * Les autres visites en attente du même logement, le même jour qu'une visite (décision 2026-11-22-accepter-autres-visites) ; vide pour un séjour.
     *
     * @return Collection<int, Booking>
     */
    public function sameDayPendingVisits(Booking $booking): Collection
    {
        if ($booking->type !== BookingTypeEnum::VISIT) {
            return new Collection;
        }

        return Booking::query()
            ->where('offer_id', $booking->offer_id)
            ->where('type', BookingTypeEnum::VISIT)
            ->awaitingAnswer()
            ->whereKeyNot($booking->getKey())
            ->whereDate('check_in', $booking->check_in->toDateString())
            ->with('user')
            ->orderBy('id')
            ->get();
    }

    /**
     * Les séjours en attente qui chevauchent `$booking`, par date d'arrivée : ils
     * sont refusés quand `$booking` est acceptée.
     *
     * @return Collection<int, Booking>
     */
    public function overlappingPending(Booking $booking): Collection
    {
        if ($booking->type !== BookingTypeEnum::STAY || $booking->check_out === null) {
            return new Collection;
        }

        return Booking::query()
            ->where('offer_id', $booking->offer_id)
            ->awaitingAnswer()
            ->whereKeyNot($booking->getKey())
            ->overlapping($booking->check_in, $booking->check_out)
            ->with('user')
            ->orderBy('check_in')
            ->get();
    }

    /**
     * Les demandes qui attendent une réponse et occupent ce jour : un séjour une de ses nuits, une visite son jour
     * (décision 2026-12-02-indisponible-refuse-les-demandes).
     *
     * @return Collection<int, Booking>
     */
    public function pendingOn(Offer $offer, Carbon $day): Collection
    {
        return $offer->bookings()
            ->awaitingAnswer()
            ->with('user')
            ->orderBy('check_in')
            ->get()
            ->filter(fn (Booking $booking): bool => $booking->type === BookingTypeEnum::VISIT
                ? $booking->check_in->isSameDay($day)
                : $booking->check_out !== null && ! $booking->check_in->greaterThan($day) && $booking->check_out->greaterThan($day))
            ->values();
    }

    /**
     * Les jours de `[$from, $to[` qu'une demande de type `$type` ne peut pas
     * prendre : bloqués, et, pour un séjour, les nuits des séjours acceptés.
     *
     * @return list<string> dates `AAAA-MM-JJ`, triées
     */
    public function unavailableDays(Offer $offer, BookingTypeEnum $type, Carbon $from, Carbon $to): array
    {
        $days = $offer->blockedDates()
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<', $to->toDateString())
            ->pluck('date')
            ->map(fn (Carbon $date): string => $date->toDateString())
            ->all();

        if ($type === BookingTypeEnum::STAY) {
            foreach ($offer->bookings()->where('status', BookingStatusEnum::ACCEPTED)->overlapping($from, $to)->get() as $stay) {
                for ($day = $stay->check_in->copy()->max($from); $day->lessThan($stay->check_out) && $day->lessThan($to); $day->addDay()) {
                    $days[] = $day->toDateString();
                }
            }
        }

        $days = array_values(array_unique($days));
        sort($days);

        return $days;
    }
}
