<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\Field;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\ReviewsToGive;

/**
 * « Avis » (Client) et « Avis clients » (Annonceur) : une seule liste de séjours (décision 2026-12-10-avis-filtre-en-haut),
 * filtrée par le rôle (caché, `client` par défaut) et par la vue, servie en boutons au-dessus de la recherche :
 * - « Avis en attente » : ses séjours où son avis est dû (`ReviewsToGive`), en cartes de réservation ;
 * - « Vos avis » : ses avis sur les logements, ou ses notes des membres ;
 * - « Avis sur vous » : les notes des propriétaires sur ses séjours, ou les avis des membres sur ses offres, à
 *   l'aveugle comme sur la page de la réservation (`BookingSpaceMenu::readsOtherReview`).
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
        return [
            Field::hidden(self::ROLE),
            Field::segmented(self::VIEW)
                ->label(__('offer::review.mine.view'))
                ->options([
                    self::PENDING => __('offer::review.mine.to_give'),
                    self::GIVEN => __('offer::review.mine.given'),
                    self::RECEIVED => __('offer::review.mine.received'),
                ])
                ->default(self::PENDING)
                ->required()
                ->onTop(),
        ];
    }

    public function filtersFor(array $filters): array
    {
        return $this->filters();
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
                'offerReview',
                'guestReview',
            ])
            ->addSelect(['bookings.*'])
            ->tap(fn (Builder $query) => Booking::withConversationOf($query, $this->user?->getAuthIdentifier()))
            ->where('type', BookingTypeEnum::STAY)
            ->whereHas('offer', fn (Builder $offer) => $offer->withTrashed()->where('country_id', CurrentCountry::require()->getKey()))
            ->orderByDesc('check_out')
            ->orderByDesc('id');
    }

    protected function constrain(Builder $query, array $filters): void
    {
        $this->view = self::view($filters);
        $advertiser = self::advertiser($filters);
        $user = $this->user?->getAuthIdentifier();
        $owned = fn (Builder $bookings) => $bookings->whereHas('offer', fn (Builder $offer) => $offer->withTrashed()->where('user_id', $user));

        match ($this->view) {
            self::PENDING => $query->whereKey($this->pending($advertiser)),
            // Ses avis : membre, sur le logement ; propriétaire, sa note du membre.
            self::GIVEN => $advertiser ? $owned($query)->whereHas('guestReview') : $query->where('user_id', $user)->whereHas('offerReview'),
            // Sur lui : membre, la note du propriétaire ; propriétaire, l'avis du membre.
            default => $advertiser ? $owned($query)->whereHas('offerReview') : $query->where('user_id', $user)->whereHas('guestReview'),
        };
    }

    protected function search(Builder $query, string $term): void
    {
        $query->orWhereHas('offer', fn (Builder $offer) => $offer->withTrashed()->where(
            fn (Builder $columns) => $this->orWhereContains($columns, array_map(fn (string $locale): string => "title->{$locale}", Locales::values()), $term),
        ));
    }

    /** « 2 avis à donner » en attente ; sinon « 3 avis ». */
    public function headingFor(array $filters, ?string $search = null): array
    {
        $count = $this->countFor($search, $filters);
        $key = self::view($filters) === self::PENDING ? 'offer::guest_review.to_review' : 'offer::review.mine.count';

        return ['title' => $count === 0 && self::view($filters) === self::PENDING ? null : trans_choice($key, $count, ['count' => $count]), 'subtitle' => null];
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
            return parent::item($record);
        }
        $owner = (int) $record->offer?->user_id === (int) $this->user?->getAuthIdentifier();
        $locale = $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
        $title = (string) $record->offer?->getTranslation('title', $locale);

        if ($this->view === self::GIVEN) {
            $review = $owner ? $record->guestReview : $record->offerReview;

            return ListItem::make($record->getKey(), $title, $review?->comment)
                ->detail(implode(' · ', array_filter([$owner ? (string) $record->user?->display_name : null, $record->period($locale)])))
                ->rating($review?->rating, 1)
                ->reviewLayout()
                ->link(BookingSpaceMenu::link($record));
        }

        // Sur lui, à l'aveugle : un avis encore caché dit seulement qu'il est donné.
        $review = $owner ? $record->offerReview : $record->guestReview;
        $from = $owner ? $record->user : $record->offer?->user;
        $readable = $this->user instanceof User && app(BookingSpaceMenu::class)->readsOtherReview($record, $this->user);
        $item = ListItem::make($record->getKey(), $title, $readable ? $review?->comment : (string) __($owner ? 'offer::booking.space.review_hidden' : 'offer::review.mine.received_hidden'))
            ->detail(implode(' · ', array_filter([(string) $from?->display_name, $record->period($locale)])))
            ->link(BookingSpaceMenu::link($record));

        return ($readable ? $item->rating($review?->rating, 1) : $item)->reviewLayout();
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
