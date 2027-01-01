<?php

namespace Modules\Offer\Support;

use Illuminate\Support\Carbon;
use Modules\Auth\Models\User;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;

/**
 * Les absences d'un membre que les autres peuvent lire (contrat 2026-12-26-absences-visibles) : établies, de moins de 12 mois,
 * par personne et non par déclaration, à partir de deux personnes ; les séjours et les visites à part. Calculées, jamais
 * enregistrées : la seule règle, pour « Réserver », la réservation, la réponse, le profil et l'équipe.
 */
class MissedBookings
{
    /** En dessous, rien n'est montré : une fois peut être un accident, et une seule personne ne peut pas nuire à une autre. */
    public const FROM = 2;

    public const MONTHS = 12;

    /**
     * Combien de personnes différentes, comme annonceur (`$host`) ou comme client, par type de réservation, en une requête ; 0 sous
     * le seuil.
     *
     * @return array{stay: int, visit: int}
     */
    public static function counts(User $member, bool $host): array
    {
        $people = Booking::query()
            ->establishedNoStay(byHost: ! $host)
            ->where($host ? 'host_id' : 'user_id', $member->getKey())
            ->whereRaw('date(check_in) > '.Booking::localTodaySql(fn (Carbon $today): Carbon => $today->subMonthsNoOverflow(self::MONTHS)))
            ->toBase()
            ->selectRaw('type, count(distinct '.($host ? 'user_id' : 'host_id').') as people')
            ->groupBy('type')
            ->pluck('people', 'type');
        $shown = fn (BookingTypeEnum $type): int => (int) $people->get($type->value, 0) < self::FROM ? 0 : (int) $people->get($type->value);

        return [BookingTypeEnum::STAY->value => $shown(BookingTypeEnum::STAY), BookingTypeEnum::VISIT->value => $shown(BookingTypeEnum::VISIT)];
    }

    public static function shown(User $member, bool $host, BookingTypeEnum $type): int
    {
        return self::counts($member, $host)[$type->value];
    }

    /**
     * « Cet annonceur n'a pas honoré 2 séjours. », « Ce client a été absent à 2 visites. », par type ; `null` s'il n'y a rien à dire.
     *
     * @return array{stay: string|null, visit: string|null}
     */
    public static function sentences(User $member, bool $host): array
    {
        $sentences = [];
        foreach (self::counts($member, $host) as $type => $count) {
            $sentences[$type] = $count === 0 ? null : (string) __('offer::booking.missed.'.($host ? 'host' : 'guest').'.'.$type, ['count' => $count]);
        }

        return $sentences;
    }

    public static function sentence(?User $member, bool $host, BookingTypeEnum $type): ?string
    {
        return $member === null ? null : self::sentences($member, $host)[$type->value];
    }

    /**
     * Sa ligne sur le profil ouvert depuis `$booking`, dans son rôle et pour ce type de réservation.
     *
     * @return list<array{label: string, value: string}>
     */
    public static function facts(User $member, ?Booking $booking, string $locale): array
    {
        if ($booking === null) {
            return [];
        }
        $count = self::shown($member, (int) $booking->host_id === (int) $member->getKey(), $booking->type);

        return $count === 0 ? [] : [[
            'label' => (string) __('offer::booking.missed.profile.'.$booking->type->value, [], $locale),
            'value' => (string) $count,
        ]];
    }
}
