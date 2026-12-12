<?php

namespace Modules\Offer\Lists;

use App\Support\MediaUrl;
use Bza\Form\Support\Field;
use Illuminate\Database\Eloquent\Builder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;

/**
 * Le filtre de statut des listes de demandes (décision
 * 2026-11-19-contrat-reservations-logements-profil) : à venir, en attente,
 * passées ; « Tous » par défaut. Le même pour le voyageur et pour l'hôte.
 */
final class BookingFilters
{
    /**
     * Le champ du filtre ; `$name` et `$label` le distinguent d'un autre statut de la
     * même liste (« Mes logements » a déjà le statut de l'annonce).
     */
    public static function status(string $name = 'status', ?string $label = null): Field
    {
        return Field::segmented($name)
            ->label($label ?? __('offer::booking.profile.filter_status'))
            ->options([
                'any' => __('offer::booking.profile.filter_any'),
                ...collect(Booking::STATUS_GROUPS)->mapWithKeys(fn (string $group): array => [$group => __('offer::booking.profile.filter_'.$group)])->all(),
            ])
            ->default('any');
    }

    /**
     * Séjour ou visite, le type de la demande : Tous (par défaut), Séjour, Visite (décision
     * 2026-12-05-filtre-sejour-visite).
     */
    /**
     * « Offre » : les offres de la liste (celles qu'il a réservées, ou les siennes réservées), par leur titre de carte et
     * leur photo, avec une recherche, toujours visible (décision 2026-12-08-filtre-offre-reservations).
     *
     * @param  Builder<Offer>  $offers
     */
    public static function offer(Builder $offers, string $locale): Field
    {
        return Field::select('offer')
            ->label(__('offer::booking.profile.filter_offer'))
            ->options($offers->with(['address', 'media'])->orderBy('offers.id')->get()
                ->mapWithKeys(fn (Offer $offer): array => [(string) $offer->getKey() => [
                    'label' => OfferCardTitle::of($offer, $locale)[0],
                    'image' => MediaUrl::onRequestHost($offer->photoUrl('list')),
                ]])
                ->all())
            ->searchable()
            // Les offres du pays courant (décision 2026-11-25-region-en-tete-recherche).
            ->countryScoped();
    }

    public static function bookingType(string $name = 'booking_type'): Field
    {
        return Field::segmented($name)
            ->label(__('offer::booking.profile.filter_booking_type'))
            ->options(['any' => __('offer::booking.profile.filter_any'), ...BookingTypeEnum::options()])
            ->default('any');
    }

    /**
     * @param  Builder<Booking>  $query
     * @param  array<string, mixed>  $filters
     */
    public static function applyBookingType(Builder $query, array $filters, string $name = 'booking_type'): void
    {
        $type = is_string($filters[$name] ?? null) ? BookingTypeEnum::tryFrom($filters[$name]) : null;
        if ($type !== null) {
            $query->where('type', $type);
        }
    }

    /**
     * La période d'une demande, d'après ses dates seulement (décision 2026-11-21-reservations-periode-dates) : À venir (par
     * défaut ; du jour et en cours comprises) ou Passées, en boutons au-dessus de la recherche, comme la vue de « Avis »
     * (décision 2026-12-10-periode-en-haut).
     */
    public static function period(string $name = 'period', string $default = 'upcoming'): Field
    {
        return Field::segmented($name)
            ->label(__('offer::booking.profile.filter_period'))
            ->options(collect(Booking::PERIODS)->mapWithKeys(fn (string $period): array => [$period => __('offer::booking.profile.period_'.$period)])->all())
            ->default($default)
            ->required()
            ->onTop();
    }

    /**
     * La période des filtres reçus, sinon `$default` (décision 2026-12-11-titres-par-periode).
     *
     * @param  array<array-key, mixed>  $filters
     */
    public static function periodOf(array $filters, string $default, string $name = 'period'): string
    {
        $period = $filters[$name] ?? null;

        return is_string($period) && in_array($period, Booking::PERIODS, true) ? $period : $default;
    }

    /**
     * L'ordre d'une liste de réservations selon sa période, le même pour l'hôte et le voyageur (décision
     * 2026-12-12-tri-par-periode) : « Aujourd'hui » et « À venir », la plus proche en premier ; « Passées », la plus récente
     * en premier. Sur des colonnes, pour la pagination par curseur.
     *
     * @param  Builder<Booking>  $query
     * @param  array<array-key, mixed>  $filters
     */
    public static function orderByPeriod(Builder $query, array $filters, string $default, string $name = 'period'): void
    {
        $direction = self::periodOf($filters, $default, $name) === 'past' ? 'desc' : 'asc';
        $query->reorder()->orderBy('bookings.check_in', $direction)->orderBy('bookings.id', $direction);
    }

    /** « 3 réservations aujourd'hui », « 5 réservations à venir », « 2 réservations passées » (décision 2026-12-11-titres-par-periode). */
    public static function countTitle(string $period, int $count): string
    {
        return trans_choice('offer::booking.profile.period_count.'.$period, $count, ['count' => $count]);
    }

    /**
     * @param  Builder<Booking>  $query
     * @param  array<string, mixed>  $filters
     */
    public static function applyPeriod(Builder $query, array $filters, string $name = 'period'): void
    {
        // Une période (ou plusieurs, d'un ancien lien) : les demandes de l'une d'elles ; une valeur inconnue est ignorée.
        $periods = array_values(array_intersect(array_map('strval', (array) ($filters[$name] ?? [])), Booking::PERIODS));
        if ($periods !== []) {
            $query->where(function (Builder $any) use ($periods): void {
                foreach ($periods as $period) {
                    $any->orWhere(fn (Builder $one) => $one->inPeriod($period));
                }
            });
        }
    }

    /**
     * Le filtre du statut réel d'une liste de demandes, en puces (décision 2026-11-27-statuts-en-puces).
     */
    public static function statuses(string $name = 'status'): Field
    {
        return Field::chips($name)
            ->label(__('offer::booking.profile.filter_status'))
            ->options(BookingStatusEnum::options());
    }

    /**
     * Les demandes de l'un des statuts choisis (une valeur ou plusieurs), tel qu'affiché ; une valeur inconnue est
     * ignorée. « En attente » : sans les expirées (décision 2026-11-22-statuts-terminee-expiree).
     *
     * @param  Builder<Booking>  $query
     * @param  array<string, mixed>  $filters
     */
    public static function applyStatuses(Builder $query, array $filters, string $name = 'status'): void
    {
        $statuses = array_values(array_filter(array_map(fn (mixed $status): ?BookingStatusEnum => BookingStatusEnum::tryFrom((string) $status), (array) ($filters[$name] ?? []))));
        if ($statuses === []) {
            return;
        }

        // Le statut affiché, pas seulement celui enregistré (décision 2026-12-02-filtre-statut-reel) : une demande acceptée
        // et passée est « Terminée », une demande en attente et passée « Expirée », même avant que `booking:complete` ou
        // `booking:expire` ne les enregistre.
        $query->where(function (Builder $any) use ($statuses): void {
            foreach ($statuses as $status) {
                match ($status) {
                    BookingStatusEnum::PENDING => $any->orWhere(fn (Builder $one) => $one->awaitingAnswer()),
                    BookingStatusEnum::ACCEPTED => $any->orWhere(fn (Builder $one) => $one->where('status', BookingStatusEnum::ACCEPTED)->open()),
                    BookingStatusEnum::COMPLETED => $any->orWhere(fn (Builder $one) => $one->completed()),
                    BookingStatusEnum::EXPIRED => $any->orWhere(fn (Builder $one) => $one->expired()),
                    default => $any->orWhere('status', $status),
                };
            }
        });
    }

    /**
     * @param  Builder<Booking>  $query
     * @param  array<string, mixed>  $filters
     */
    public static function applyStatus(Builder $query, array $filters, string $name = 'status'): void
    {
        $group = self::group($filters, $name);
        if ($group !== null) {
            $query->inStatusGroup($group);
        }
    }

    /**
     * Le regroupement choisi (`upcoming`, `pending`, `past`), ou `null` pour « Tous ».
     *
     * @param  array<string, mixed>  $filters
     */
    public static function group(array $filters, string $name = 'status'): ?string
    {
        $group = $filters[$name] ?? 'any';

        return is_string($group) && in_array($group, Booking::STATUS_GROUPS, true) ? $group : null;
    }
}
