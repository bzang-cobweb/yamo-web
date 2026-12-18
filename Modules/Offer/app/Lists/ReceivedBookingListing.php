<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Support\BookingSpaceMenu;

/**
 * « Demandes » d'une offre (décision 2026-11-21-demandes-d-une-offre) : les demandes reçues sur un logement
 * du compte, ouvertes par « Demandes » de sa carte dans « Mes logements », la plus récente en tête. Une liste
 * à elle, qui ne reprend plus « Mes réservations » : sous les filtres, le titre du logement et sa ligne du
 * type ; des cartes sans le logement ni photo (type de demande et dates, statut) ; filtres : statut et
 * période, le logement en champ caché. « Répondre » tant qu'elle attend.
 */
class ReceivedBookingListing extends Listing
{
    public static function name(): string
    {
        return 'offer.bookings.received';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    /** Le nom du lien qui l'ouvre, « Réservations reçues » (décision 2026-12-12-titre-reservations-recues). */
    public function title(): string
    {
        return __('offer::booking.profile.received_link');
    }

    /** Sous « Filtres », la liste et sa période : « Réservations reçues à venir » (décision 2026-12-18-filtres-sous-titre-periode). */
    public function filtersSubtitleFor(array $filters): ?string
    {
        return (string) __('offer::booking.list.filters_period.received.'.BookingFilters::periodOf($filters, $this->defaultPeriod($this->chosenOffer($filters))));
    }

    /**
     * « Réservations » de la page d'une offre : l'offre cachée, ni visible ni effaçable ; le reste comme « Réservations
     * reçues » (décision 2026-12-12-reservations-d-une-offre-liste-recues).
     */
    public function filtersFor(array $filters): array
    {
        $fields = $this->filters();
        if ($this->chosenOffer($filters) === null) {
            return $fields;
        }

        return array_map(fn (Field $field): Field => $field->name === 'offer' ? Field::hidden('offer') : $field, $fields);
    }

    /**
     * Sous les filtres, le nombre de demandes de la liste, recherche et filtres compris : « 3 demandes »,
     * « Aucune demande » (décision 2026-11-21-demandes-nombre).
     *
     * @return array{title: string|null, subtitle: string|null}
     */
    public function headingFor(array $filters, ?string $search = null): array
    {
        $count = $this->countFor($search, $filters);

        // En titre, en gras (décision 2026-11-21-demandes-nombre-en-titre).
        $offer = $this->chosenOffer($filters);
        $period = BookingFilters::periodOf($filters, $this->defaultPeriod($offer));

        return [
            // « 3 réservations aujourd'hui », « 5 réservations à venir » (décision 2026-12-11-titres-par-periode), depuis la page
            // d'une offre comme ailleurs (décision 2026-12-11-reservations-d-une-offre-comme-la-liste).
            'title' => BookingFilters::countTitle($period, $count),
            // Sous « Aujourd'hui » seulement, le résumé du jour : « 1 arrivée · 1 départ · 2 en cours » (décisions
            // 2026-12-10-vue-aujourd-hui-hote et 2026-12-11-titres-par-periode).
            'subtitle' => $period === 'today' ? $this->today($offer) : null,
        ];
    }

    /**
     * « Aujourd'hui » s'il s'y passe quelque chose sur ses offres, ou sur `$offer` seule, sinon « À venir » (décision
     * 2026-12-10-periode-aujourd-hui).
     */
    private function defaultPeriod(?Offer $offer = null): string
    {
        return $this->user !== null && $this->owned($offer)->inPeriod('today')->exists() ? 'today' : 'upcoming';
    }

    /**
     * Le résumé du jour de l'hôte, sur ses réservations acceptées, ou celles de `$offer` seule : arrivées et départs du
     * jour, séjours en cours ; `null` s'il n'y a rien.
     */
    private function today(?Offer $offer = null): ?string
    {
        if ($this->user === null) {
            return null;
        }
        $accepted = fn () => $this->owned($offer)->where('status', BookingStatusEnum::ACCEPTED);
        $today = today()->toDateString();
        // Arrivées, départs et séjours en cours : des séjours ; les visites du jour à part (décision
        // 2026-12-11-resume-avec-visites).
        $counts = [
            'arrivals' => $accepted()->where('type', BookingTypeEnum::STAY)->whereDate('check_in', $today)->count(),
            'departures' => $accepted()->where('type', BookingTypeEnum::STAY)->whereDate('check_out', $today)->count(),
            'ongoing' => $accepted()->where('type', BookingTypeEnum::STAY)->whereDate('check_in', '<', $today)->whereDate('check_out', '>', $today)->count(),
            'visits' => $accepted()->where('type', BookingTypeEnum::VISIT)->whereDate('check_in', $today)->count(),
        ];
        $parts = array_filter(array_map(
            fn (string $key, int $count): ?string => $count === 0 ? null : trans_choice('offer::booking.profile.today.'.$key, $count, ['count' => $count], $this->locale()),
            array_keys($counts),
            $counts,
        ));

        return $parts === [] ? null : (string) __('offer::booking.profile.today.summary', ['parts' => implode(' · ', $parts)], $this->locale());
    }

    /**
     * Ses réservations, toutes offres, ou celles de `$offer`.
     *
     * @return Builder<Booking>
     */
    private function owned(?Offer $offer = null): Builder
    {
        return Booking::query()
            ->when($offer !== null, fn (Builder $query) => $query->where('offer_id', $offer?->getKey()))
            ->whereHas('offer', fn (Builder $query) => $query->withTrashed()
                ->where('user_id', $this->user?->getAuthIdentifier())
                ->where('country_id', CurrentCountry::require()->getKey()));
    }

    /**
     * Le statut réel, la période d'après les dates ; le logement en champ caché, choisi par « Demandes » de
     * sa carte (décision 2026-11-21-demandes-filtre-logement-cache).
     *
     * @return list<Field>
     */
    public function filters(): array
    {
        // « Réservations » de la page d'une offre : cette liste, l'offre fixée par un filtre caché (décision
        // 2026-12-12-reservations-d-une-offre-liste-recues), connu ici seulement par la requête.
        $chosen = $this->chosenOffer((array) request()->query('filter', []));

        return [
            // La période d'abord, en boutons au-dessus de la recherche, comme dans « Mes réservations » (décision
            // 2026-12-10-periode-en-haut) ; le statut en puces (décision 2026-11-27-statuts-en-puces).
            // Ouverte sur « Aujourd'hui » s'il s'y passe quelque chose, sinon sur « À venir » (décision
            // 2026-12-10-periode-aujourd-hui).
            // Une offre choisie : d'après cette offre seule (décision 2026-12-11-reservations-d-une-offre-comme-la-liste).
            BookingFilters::period(default: $this->defaultPeriod($chosen)),
            BookingFilters::statuses(),
            // Séjour ou visite, toujours : une meublée reçoit les deux (décisions 2026-12-05-filtre-sejour-visite et
            // 2026-12-06-contrat-vente).
            BookingFilters::bookingType(),
            // Ses offres réservées, toujours visible (décision 2026-12-08-filtre-offre-reservations) ; l'offre de la page aussi,
            // même sans réservation, pour que sa valeur soit acceptée.
            BookingFilters::offer(Offer::query()->withTrashed()
                ->where('user_id', $this->user?->getAuthIdentifier())
                ->where(fn (Builder $query) => $query->whereIn('id', Booking::query()->select('offer_id'))
                    ->when($chosen !== null, fn (Builder $or) => $or->orWhereKey($chosen?->getKey())))
                ->where('country_id', CurrentCountry::require()->getKey()), $this->locale()),
        ];
    }

    /**
     * Dans l'ordre de la période, comme « Mes réservations » (décision 2026-12-12-tri-par-periode) : sur la requête
     * elle-même, les filtres étant appliqués dans un groupe.
     */
    protected function constrain(Builder $query, array $filters): void
    {
        BookingFilters::orderByPeriod($query, $filters, $this->defaultPeriod($this->chosenOffer($filters)));
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        BookingFilters::applyStatuses($query, $filters);
        BookingFilters::applyPeriod($query, $filters);
        BookingFilters::applyBookingType($query, $filters);
        if (isset($filters['offer']) && is_scalar($filters['offer'])) {
            $query->where('offer_id', (string) $filters['offer']);
        }
    }

    /**
     * Pas de menu trois points : Accepter, Refuser, Masquer l'adresse en boutons sur la carte (décision
     * 2026-11-22-demandes-sans-menu).
     */
    public function actionsMenu(): bool
    {
        return false;
    }

    /**
     * Le logement des filtres, s'il est au compte et dans le pays courant (supprimé compris).
     *
     * @param  array<string, mixed>  $filters
     */
    private function chosenOffer(array $filters): ?Offer
    {
        if (! isset($filters['offer']) || ! is_scalar($filters['offer'])) {
            return null;
        }

        return Offer::query()->withTrashed()
            ->with('address')
            ->whereKey((string) $filters['offer'])
            ->where('user_id', $this->user?->getAuthIdentifier())
            ->where('country_id', CurrentCountry::require()->getKey())
            ->first();
    }

    private function locale(): string
    {
        return $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
    }

    public function searchPlaceholder(): string
    {
        // « Rechercher… », le même partout (décision 2026-11-22-recherche-placeholder-unique).
        return __('form::mobile.form.search');
    }

    /**
     * Le nom du membre seul (prénom, nom, pseudonyme) : il n'y a qu'un logement (décisions
     * 2026-11-21-demandes-nombre et 2026-11-21-demandes-recherche-nom).
     */
    protected function search(Builder $query, string $term): void
    {
        $query->orWhereHas('user', fn (Builder $user) => $user->where(fn (Builder $columns) => $this->orWhereContains($columns, ['first_name', 'last_name', 'name'], $term)));
    }

    public function emptyText(): string
    {
        return __('offer::booking.list.received_empty');
    }

    /**
     * @return Builder<Booking>
     */
    public function query(): Builder
    {
        return Booking::query()
            ->with(['offer.country', 'user', 'offerReview', 'guestReview'])
            ->addSelect(['bookings.*'])
            // Sa conversation : sa dernière activité, son dernier message, ses non lues, pour la carte (décisions
            // 2026-11-22-demandes-date-derniere-notification, 2026-11-22-demandes-dernier-message,
            // 2026-11-21-demandes-non-lues ; chantier 2026-12-08-conversations).
            ->tap(fn (Builder $query) => Booking::withConversationOf($query, $this->user?->getAuthIdentifier()))
            ->whereHas('offer', fn (Builder $offer) => $offer->withTrashed()
                ->where('user_id', $this->user?->getAuthIdentifier())
                ->where('country_id', CurrentCountry::require()->getKey()))
            ->orderByDesc('id');
    }

    /** Le titre de l'offre sur ses cartes ; sans, dans le calendrier d'une offre, qui la nomme déjà. */
    private bool $withOfferTitle = true;

    /** Ses cartes sans le titre de l'offre (le calendrier d'une offre). */
    public function withoutOfferTitle(): static
    {
        $this->withOfferTitle = false;

        return $this;
    }

    public function item(Model $record): ListItem
    {
        /** @var Booking $record */
        $locale = $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
        // Sa carte à elle, sans le logement, déjà nommé sous les filtres ; elle ouvre la page de la demande, où se
        // lit son message ; sans notification dans son fil, la fiche du logement (décision 2026-11-21-demandes-d-une-offre).
        // Le dernier message du fil, sa première ligne, cité sur la carte (décision 2026-11-22-demandes-dernier-message) ;
        // à défaut, celui de la demande.
        $message = $record->getAttribute('conversation_text');
        $message = is_string($message) && trim($message) !== '' ? $message : $record->message;
        $reader = $this->user instanceof User ? $this->user : null;
        // « Laisser votre avis » sur la carte : sans la pastille « Terminée », qui le dit déjà (décision
        // 2026-12-12-avis-sans-pastille-terminee).
        $reviewable = $reader !== null && app(BookingSpaceMenu::class)->reviewButton($record, $reader) !== null;
        $item = OfferRequestItem::make($record, $locale, $reader, withStatus: ! $reviewable, withOfferTitle: $this->withOfferTitle)
            // La page de la demande, avec sa discussion (décision 2026-12-07-page-demande).
            ->link(BookingSpaceMenu::link($record))
            ->quote(is_string($message) && trim($message) !== '' ? Str::of($message)->trim()->before("\n")->squish()->value() : null);
        // La date de sa dernière notification, à droite du nom (décisions 2026-11-22-demandes-date-derniere-notification et 2026-11-22-demandes-date-chiffres).
        // Sans fil encore, la date de la réservation : une date sous le nom sur toutes les cartes (décision
        // 2026-12-12-date-sous-le-nom-toujours).
        $last = $record->getAttribute('conversation_at');
        $item->date($last === null ? $record->created_at?->toIso8601String() : Carbon::parse((string) $last)->toIso8601String());

        // Ses notifications non lues : le nombre, en pastille à droite du message (décision
        // 2026-11-22-demandes-pastille-nombre-message).
        $item->unreadCount((int) ($record->getAttribute('conversation_unread') ?? 0));

        // Pas de bouton pour répondre : la toucher ouvre le détail de la demande, où l'on répond (décision
        // 2026-11-22-demandes-carte-seule). Un séjour passé : « Laisser un avis » quand il est dû (décision
        // 2026-12-12-laisser-un-avis-sur-les-cartes).
        return app(BookingSpaceMenu::class)->addReviewAction($item, $record, $this->user instanceof User ? $this->user : null);
    }
}
