<?php

namespace Modules\Offer\Lists;

use App\Support\MediaUrl;
use Bza\Form\Support\DisplayTime;
use Bza\Form\Support\Field;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Locales;
use Bza\Form\Support\ShortCount;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Location\Support\CurrentCountry;
use Modules\Notification\Support\ActorData;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Forms\ReviewShowForm;
use Modules\Offer\Models\Booking;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\ReviewPanel;
use Modules\Offer\Support\ReviewsToGive;

/**
 * « Avis » (Client) et « Avis clients » (Annonceur) : une seule liste de séjours (décision 2026-12-10-avis-filtre-en-haut),
 * filtrée par le rôle (caché, `client` par défaut) et par la vue, servie en boutons au-dessus de la recherche :
 * - « Avis en attente » : ses séjours où son avis est dû (`ReviewsToGive`), en cartes de réservation ;
 * - « Vos avis » : ses avis sur les logements, ou ses notes des membres ;
 * - « Avis annonceurs » : les notes des propriétaires sur ses séjours, ou les avis des membres sur ses offres, celles
 *   qu'il lit déjà : un avis encore caché (à l'aveugle) n'y est pas, son séjour reste dans « Avis à donner » (décision
 *   2026-12-10-avis-caches-a-donner).
 * Chaque carte ouvre la page de la réservation.
 */
class MyReviewsListing extends BookingListing
{
    public const ROLE = 'role';

    public const CLIENT = 'client';

    public const ADVERTISER = 'advertiser';

    public const VIEW = 'view';

    public const PENDING = 'pending';

    public const GIVEN = 'given';

    public const RECEIVED = 'received';

    /** Caché : une offre seule, « Avis » de sa page (décision 2026-12-11-avis-d-une-offre-comme-la-liste). */
    public const OFFER = 'offer';

    /** La vue des filtres de la requête en cours : les cartes en dépendent. */
    private string $view = self::PENDING;

    public static function name(): string
    {
        return 'offer.my_reviews';
    }

    public function title(): string
    {
        return __('offer::review.mine.title');
    }

    public function titleFor(array $filters): string
    {
        return self::advertiser($filters) ? (string) __('offer::review.mine.advertiser_title') : $this->title();
    }

    /** Le rôle, caché ; la vue, en boutons au-dessus de la recherche. */
    public function filters(): array
    {
        return $this->viewFilters(advertiser: false);
    }

    /**
     * Les avis reçus : « Avis clients » pour l'annonceur, « Avis annonceurs » pour le client (décisions 2026-12-10-avis-clients et
     * 2027-01-01-avis-annonceurs).
     *
     * @return list<Field>
     */
    private function viewFilters(bool $advertiser): array
    {
        return [
            Field::hidden(self::ROLE),
            Field::hidden(self::OFFER),
            Field::segmented(self::VIEW)
                ->label(__('offer::review.mine.view'))
                ->options([
                    self::PENDING => __('offer::review.mine.to_give'),
                    self::GIVEN => __('offer::review.mine.given'),
                    self::RECEIVED => __($advertiser ? 'offer::review.mine.received_offers' : 'offer::review.mine.received'),
                ])
                ->default(self::PENDING)
                ->required()
                ->onTop(),
        ];
    }

    public function filtersFor(array $filters): array
    {
        return $this->viewFilters(self::advertiser($filters));
    }

    /** Le rôle et la vue sont appliqués par `constrain`, toujours. */
    protected function applyFilters(Builder $query, array $filters): void {}

    /** Ses séjours, comme membre et comme propriétaire, dans le pays courant ; `constrain` choisit. */
    public function query(): Builder
    {
        return Booking::query()
            ->with([
                'offer' => fn ($offer) => $offer->with(['media', 'address', 'country', 'user'])->withReviewSummary()->withFavoriteOf($this->user?->getAuthIdentifier()),
                'user',
                'host',
                'country',
                'address',
                'offerReview',
                'guestReview',
                'givenOfferReview',
                'givenGuestReview',
            ])
            ->addSelect(['bookings.*'])
            ->tap(fn (Builder $query) => Booking::withConversationOf($query, $this->user?->getAuthIdentifier()))
            ->where('type', BookingTypeEnum::STAY)
            ->where('country_id', CurrentCountry::require()->getKey())
            ->orderByDesc('check_out')
            ->orderByDesc('id');
    }

    protected function constrain(Builder $query, array $filters): void
    {
        $this->view = self::view($filters);
        $advertiser = self::advertiser($filters);
        $user = $this->user?->getAuthIdentifier();
        $owned = fn (Builder $bookings) => $bookings->where('host_id', $user);

        // « Avis » de la page d'une offre : ses séjours seulement, la même liste (décision 2026-12-11-avis-d-une-offre-comme-la-liste).
        $offer = $filters[self::OFFER] ?? null;
        if (is_scalar($offer) && (string) $offer !== '') {
            $query->where('offer_id', (string) $offer);
        }

        match ($this->view) {
            self::PENDING => $query->whereKey($this->pending($advertiser)),
            // Ses avis : membre, sur le logement ; propriétaire, sa note du membre.
            self::GIVEN => $advertiser ? $owned($query)->whereHas('guestReview') : $query->where('user_id', $user)->whereHas('offerReview'),
            // Sur lui : membre, la note du propriétaire ; propriétaire, l'avis du membre ; sans ceux encore cachés, ses avis
            // à donner (décision 2026-12-10-avis-caches-a-donner).
            default => ($advertiser ? $owned($query) : $query->where('user_id', $user))
                ->whereHas($advertiser ? 'offerReview' : 'guestReview', fn (Builder $review) => $review->revealed()),
        };
    }

    protected function search(Builder $query, string $term): void
    {
        $this->orWhereContains($query, array_map(fn (string $locale): string => "offer_title->{$locale}", Locales::values()), $term);
    }

    /** « 2 avis à donner » à donner ; « 3 avis » pour les siens ; « 1 avis annonceur » sur lui. */
    public function headingFor(array $filters, ?string $search = null): array
    {
        $count = $this->countFor($search, $filters);
        // « 2 avis à donner », « 3 avis », « 1 avis annonceur » (demande du 2026-12-10).
        $key = match (self::view($filters)) {
            self::PENDING => 'offer::guest_review.to_review',
            self::RECEIVED => self::advertiser($filters) ? 'offer::review.mine.received_offers_count' : 'offer::review.mine.received_count',
            default => 'offer::review.mine.count',
        };

        return ['title' => $count === 0 && self::view($filters) === self::PENDING ? null : trans_choice($key, $count, ['count' => ShortCount::format($count)]), 'subtitle' => null];
    }

    public function emptyText(): string
    {
        return __('offer::review.mine.empty');
    }

    /** Pas d'onglets : la vue est un filtre. */
    public function sectionTabsFor(array $filters): array
    {
        return [];
    }

    public function item(Model $record): ListItem
    {
        /** @var Booking $record */
        if ($this->view === self::PENDING) {
            // La carte d'une réservation, sans son statut (tous terminés) : à sa place, le cœur des favoris, comme sur les
            // cartes d'offres, les siennes comprises (décisions 2026-12-10-avis-a-donner-coeur et 2026-12-19-favoris-ses-propres-annonces).
            $locale = $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
            $owner = (int) $record->host_id === (int) $this->user?->getAuthIdentifier();
            // L'hôte note le voyageur : en tête, le voyageur, comme « Avis annonceurs » ; dessous, le logement et le séjour
            // (décision 2026-12-10-avis-hote-voyageur).
            $item = $owner ? $this->guestCard($record, $locale) : BookingItem::make($record, $locale, mine: true, withStatus: false, offerTitleFirst: true);
            // Touchée, le formulaire de l'avis en panneau, sans quitter la liste (décision 2026-12-10-avis-panneau).
            $button = $this->user instanceof User ? app(BookingSpaceMenu::class)->reviewButton($record, $this->user) : null;
            $button === null
                ? $item->link(BookingSpaceMenu::link($record))
                // Le panneau titré de l'action, comme sur la page (décision 2026-12-10-avis-photo-et-regle).
                // Le titre de l'offre sous le titre du panneau, pour les deux (décision
                // 2027-01-01-avis-hote-sous-titre-depuis-la-liste).
                : $item->tap(ReviewPanel::panelTitle($record, $this->user), panel: 'form', record: $button['link'], subtitle: ReviewPanel::navigationSubtitle($record));
            $offer = $record->offer;
            if ($offer !== null && ! $offer->trashed() && $this->user !== null) {
                $item->favorite((bool) $offer->is_favorite, $offer->favoriteRemoval(), ...$offer->favoritePicker());
            }

            return $item;
        }
        $owner = (int) $record->host_id === (int) $this->user?->getAuthIdentifier();
        $locale = $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
        // Le titre de l'offre, sans le titre composé (décision 2026-12-10-avis-cartes-sans-titre-compose).
        $title = OfferCardTitle::of($record->listing(), $locale)[0];

        if ($this->view === self::GIVEN) {
            $review = $owner ? $record->guestReview : $record->offerReview;
            // L'offre ; dessous, « Séjour du … au … » (et le membre noté, côté annonceur) ; puis la note et la date de
            // l'avis ; enfin le texte, en italique (décision 2026-12-10-vos-avis-carte).
            $stay = $record->type->label().' '.$record->period($locale);
            $edit = $this->user instanceof User ? app(BookingSpaceMenu::class)->reviewFormLink($record, $this->user) : null;

            // L'hôte : lui, qui donne l'avis, en tête, la date de sa note sous son nom ; dessous, en gras, le voyageur noté ;
            // puis l'offre et le séjour (décision 2026-12-18-vos-avis-hote-auteur-puis-voyageur).
            $item = $owner
                ? $this->ownerGivenCard($record, $title, $stay)
                    ->date(($review?->updated_at ?? $review?->created_at)?->toIso8601String())
                : $this->stayCard($record, $title, $stay, $review?->updated_at ?? $review?->created_at, $locale);

            return $item
                ->rating($review?->rating, 1)
                ->quote($review?->comment, 1000)
                // En panneau à la hauteur de son contenu, comme Booking.com : son formulaire tant qu'il se modifie, sinon l'avis
                // en entier, en lecture (décision 2026-12-10-avis-panneau), titré de l'action (décision 2026-12-10-avis-photo-et-regle).
                ->tap(ReviewPanel::panelTitle($record, $this->user, readOnly: $edit === null), panel: $edit === null ? ReviewShowForm::PANEL : 'form', record: $edit ?? ReviewShowForm::link($record, ReviewShowForm::GIVEN), subtitle: ReviewPanel::navigationSubtitle($record));
        }

        // Sur lui : ceux qu'il lit déjà (`constrain`).
        $review = $owner ? $record->offerReview : $record->guestReview;
        $stay = $record->type->label().' '.$record->period($locale);
        // Le client : le logement, comme sur « Vos avis » (décision 2027-01-01-cartes-avis-annonceurs-photo). L'annonceur : le client.
        $item = $owner ? $this->guestReceivedCard($record, $title, $stay, $review?->created_at) : $this->stayCard($record, $title, $stay, $review?->created_at, $locale);

        // L'avis en entier, en panneau (décision 2026-12-10-avis-panneau).
        // Le titre de l'offre sous le titre du panneau, chez l'un comme chez l'autre (décision
        // 2026-12-18-avis-cartes-sous-titre-du-panneau).
        return $item
            // Le texte en citation, en italique comme un message (décision 2026-12-10-avis-italique).
            ->quote($review?->comment, 1000)
            ->rating($review?->rating, 1)
            ->tap(ReviewShowForm::label($record, $this->user, mine: false), panel: ReviewShowForm::PANEL, record: ReviewShowForm::link($record, ReviewShowForm::RECEIVED), subtitle: ReviewPanel::navigationSubtitle($record));
    }

    /**
     * L'avis du client sur le logement, ou de l'annonceur sur lui : la photo de l'offre et le cœur des favoris, comme les cartes de
     * ses réservations, ses propres offres comprises (décisions 2026-12-12-vos-avis-photo et 2026-12-19-favoris-ses-propres-annonces) ;
     * le titre, le séjour, puis la date près de la note.
     */
    private function stayCard(Booking $record, string $title, string $stay, ?CarbonInterface $date, string $locale): ListItem
    {
        $item = ListItem::make($record->getKey(), $title)
            ->image(MediaUrl::onRequestHost($record->photoUrl()))
            ->highlight($stay)
            ->detail(DisplayTime::relative($date, $locale))
            ->reviewLayout(framed: true);
        $offer = $record->offer;
        if ($offer !== null && ! $offer->trashed()) {
            $item->favorite((bool) $offer->is_favorite, $offer->favoriteRemoval(), ...$offer->favoritePicker());
        }

        return $item;
    }

    /** L'avis d'un client, pour l'annonceur : lui en tête, l'offre et le séjour dessous. */
    private function guestReceivedCard(Booking $record, string $title, string $stay, ?CarbonInterface $date): ListItem
    {
        $from = $record->user;
        // L'auteur comme sur « Messages » : sa photo (selon sa confidentialité), sinon l'icône d'utilisateur, son nom, la
        // date de l'avis dessous ; l'offre sur sa ligne ; puis les étoiles (décision 2026-12-10-avis-auteur-comme-messages).
        $actor = $from instanceof User ? ActorData::forNotification($from, $this->user instanceof User ? $this->user : null, initials: false) : null;

        return ListItem::make($record->getKey(), (string) ($actor['name'] ?? ''))
            ->avatar($actor['photo'] ?? null, '', inline: true)
            ->date($date?->toIso8601String())
            // L'offre sur sa ligne, sous l'auteur ; puis les étoiles (demande du 2026-12-10).
            ->highlight($title)
            // Le séjour sous l'offre, comme sur « Vos avis » (décision 2026-12-10-avis-recus-sejour).
            ->line($stay)
            ->reviewLayout(framed: true);
    }

    /**
     * Une note donnée par l'hôte, comme un avis reçu : l'auteur (lui) en tête, avec sa photo ; en gras, le voyageur noté ;
     * en gris, l'offre et le séjour (décision 2026-12-18-vos-avis-hote-auteur-puis-voyageur).
     */
    private function ownerGivenCard(Booking $record, string $title, string $stay): ListItem
    {
        $me = $this->user instanceof User ? ActorData::forNotification($this->user, $this->user, initials: false) : null;
        $guest = $record->user instanceof User ? ActorData::forNotification($record->user, $this->user instanceof User ? $this->user : null, initials: false) : null;

        return ListItem::make($record->getKey(), (string) ($me['name'] ?? ''))
            ->avatar($me['photo'] ?? null, '', inline: true)
            ->highlight((string) ($guest['name'] ?? ''))
            ->line(implode("\n", array_filter([$title, $stay])))
            ->reviewLayout(framed: true);
    }

    /** Une carte « Avis à donner » de l'hôte : le voyageur en tête, le titre de l'offre, le titre composé, le séjour. */
    private function guestCard(Booking $record, string $locale): ListItem
    {
        $guest = $record->user;
        $actor = $guest instanceof User ? ActorData::forNotification($guest, $this->user instanceof User ? $this->user : null, initials: false) : null;
        // Le titre composé dessous, sur les cartes à donner seulement (décision 2026-12-10-avis-cartes-sans-titre-compose).
        [$title, $composed] = OfferCardTitle::of($record->listing(), $locale);

        $name = (string) ($actor['name'] ?? '');

        return ListItem::make($record->getKey(), $name)
            ->avatar($actor['photo'] ?? null, '', inline: true)
            ->highlight($title)
            ->line($composed)
            ->detail($record->type->label().' '.$record->period($locale))
            ->reviewLayout(framed: true);
    }

    /**
     * Ses avis à donner dans ce rôle.
     *
     * @return list<int>
     */
    private function pending(bool $advertiser): array
    {
        if (! $this->user instanceof User) {
            return [];
        }
        $reviews = app(ReviewsToGive::class);

        return $advertiser ? $reviews->asOwner($this->user) : $reviews->asMember($this->user);
    }

    /** @param  array<array-key, mixed>  $filters */
    private static function advertiser(array $filters): bool
    {
        return ($filters[self::ROLE] ?? null) === self::ADVERTISER;
    }

    /** @param  array<array-key, mixed>  $filters */
    private static function view(array $filters): string
    {
        $view = $filters[self::VIEW] ?? null;

        return in_array($view, [self::PENDING, self::GIVEN, self::RECEIVED], true) ? $view : self::PENDING;
    }
}
