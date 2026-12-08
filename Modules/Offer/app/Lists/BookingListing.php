<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;
use Modules\Auth\Models\User;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Lists\Concerns\FiltersBookings;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Support\BookingSpaceMenu;

/**
 * « Mes réservations » (décision 2026-11-19-contrat-reservations) : les demandes du
 * membre dans le pays courant, la plus récente en tête ; l'offre, les dates, le
 * statut et le total ; « Voir » ouvre la fiche, « Annuler la demande » tant
 * qu'elle peut l'être.
 */
class BookingListing extends Listing
{
    use FiltersBookings;

    public static function name(): string
    {
        return 'offer.bookings';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function title(): string
    {
        return __('offer::booking.list.mine');
    }

    /**
     * Sous les filtres, en titre, le nombre de la liste, recherche et filtres compris, comme dans « Demandes
     * reçues » (décision 2026-11-22-listes-nombre-en-tete).
     *
     * @return array{title: string|null, subtitle: string|null}
     */
    public function headingFor(array $filters, ?string $search = null): array
    {
        $count = $this->countFor($search, $filters);

        return ['title' => trans_choice('offer::booking.list.count', $count, ['count' => $count]), 'subtitle' => null];
    }

    public function emptyText(): string
    {
        return __('offer::booking.list.mine_empty');
    }

    public function searchPlaceholder(): string
    {
        // « Rechercher… », le même partout (décision 2026-11-22-recherche-placeholder-unique).
        return __('form::mobile.form.search');
    }

    /**
     * Les logements qu'il a demandés dans le pays courant, supprimés compris.
     *
     * @return Builder<Offer>
     */
    protected function bookedOffers(): Builder
    {
        return Offer::query()->withTrashed()
            ->whereIn('id', Booking::query()->select('offer_id')->where('user_id', $this->user?->getAuthIdentifier()))
            ->where('country_id', CurrentCountry::require()->getKey());
    }

    /**
     * @return Builder<Booking>
     */
    public function query(): Builder
    {
        return Booking::query()
            // La note et le nombre d'avis du logement, comme à l'accueil (décision 2026-11-21-reservations-note).
            // Et s'il est en favori, pour le cœur de la carte (décision 2026-11-22-reservations-coeur).
            ->with(['offer' => fn ($offer) => $offer->with(['media', 'address', 'country'])->withReviewSummary()->withFavoriteOf($this->user?->getAuthIdentifier())])
            // Sa dernière notification du fil de la demande, reçue ou de lui : la carte ouvre sa page, même tant que le
            // propriétaire n'a pas répondu (décisions 2026-11-21-reservation-comme-notification et
            // 2026-11-24-reservations-lien-demande-envoyee).
            ->addSelect(['bookings.*', 'thread_notification_id' => Booking::latestVisibleNotification($this->user?->getAuthIdentifier())])
            // Ses notifications non lues, pour le compteur de la carte (décision 2026-11-22-reservations-non-lues).
            ->addSelect(['unread_notifications_count' => DatabaseNotification::query()
                ->selectRaw('count(*)')
                ->where('notifiable_type', (new User)->getMorphClass())
                ->where('notifiable_id', $this->user?->getAuthIdentifier())
                ->whereNull('read_at')
                ->whereColumn('data->booking_id', 'bookings.id')])
            ->where('user_id', $this->user?->getAuthIdentifier())
            ->whereHas('offer', fn (Builder $offer) => $offer->withTrashed()->where('country_id', CurrentCountry::require()->getKey()))
            // D'abord celles encore en cours (en attente ou acceptées, pas passées), la plus proche arrivée en premier ;
            // puis les autres, la plus récente arrivée en premier (décision 2026-12-02-reservations-tri-arrivee).
            ->orderByRaw(
                'case when status in (?, ?) and date(case when check_out is not null and check_out > check_in then check_out else check_in end) >= ? then 0 else 1 end',
                [BookingStatusEnum::PENDING->value, BookingStatusEnum::ACCEPTED->value, today()->toDateString()],
            )
            ->orderByRaw(
                'case when status in (?, ?) and date(case when check_out is not null and check_out > check_in then check_out else check_in end) >= ? then check_in end asc',
                [BookingStatusEnum::PENDING->value, BookingStatusEnum::ACCEPTED->value, today()->toDateString()],
            )
            ->orderByDesc('check_in')
            ->orderByDesc('id');
    }

    protected function search(Builder $query, string $term): void
    {
        $query->orWhereHas('offer', fn (Builder $offer) => $offer->withTrashed()->where(
            fn (Builder $columns) => $this->orWhereContains($columns, array_map(fn (string $locale): string => "title->{$locale}", Locales::values()), $term),
        ));
    }

    public function item(Model $record): ListItem
    {
        /** @var Booking $record */
        $locale = $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();

        // La page de sa demande, comme celle d'une notification : suivi, lignes, conversation ; sans
        // notification dans son fil (une demande d'avant), la fiche du logement
        // (décision 2026-11-21-reservation-comme-notification).
        $notification = $record->getAttribute('thread_notification_id');
        $item = BookingItem::make($record, $locale, mine: true)
            // La page de la demande, avec sa discussion (décision 2026-12-07-page-demande).
            ->link(BookingSpaceMenu::link($record));
        // Ni note des avis ni œil vers la fiche : la carte suit une réservation, elle ne sert pas à choisir une offre
        // (décision 2026-12-02-reservations-carte-recentree).
        // « Demande de séjour / de visite », en texte, puis le statut, sur une ligne au-dessus du titre ; plus sur la photo
        // (décision 2026-12-08-cartes-type-avant-statut).
        $item->tag(...$record->statusTag())->tagText((string) __('offer::booking.notify.card_title.'.$record->type->value, [], $locale));
        // Le titre de l'offre n'est pas un lien : la carte ouvre la page de la demande. Ni menu ni cœur : « Modifier » et
        // « Annuler » sont sur la page de la demande, l'offre est déjà réservée (décisions 2026-11-22-reservations-coeur
        // et 2026-12-02-reservations-carte-recentree).

        // Ses notifications non lues : un compteur en bas de la carte, qui ouvre la page de la demande, comme dans
        // « Mes logements » (décision 2026-11-22-reservations-non-lues).
        $unread = (int) ($record->getAttribute('unread_notifications_count') ?? 0);
        if ($unread > 0 && is_string($notification) && $notification !== '') {
            $item->counter(trans_choice('offer::booking.profile.unread_count', $unread, ['count' => $unread], $locale), 'notifications', link: '/notifications/'.$notification);
        }

        return $item;
    }
}
