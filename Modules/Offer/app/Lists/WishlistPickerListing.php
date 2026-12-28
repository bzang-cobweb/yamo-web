<?php

namespace Modules\Offer\Lists;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\ShortCount;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Forms\WishlistCreateForm;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\Wishlist;
use Modules\Offer\Services\WishlistService;

/**
 * « Enregistrer dans une liste », le panneau du cœur vide (décision 2026-12-01-panneau-favoris-servi) : ses listes
 * nommées (sans « Récemment consultés »), les plus récentes d'abord, chacune avec son nombre d'offres et la photo de la
 * dernière rangée. L'offre est un filtre caché (`?filter[offer]=12`). Toucher une liste y range l'offre, puis le panneau
 * se ferme ; le pied de page « Créer une liste » ouvre `WishlistCreateForm` pour cette offre. Une offre qu'il ne peut pas
 * mettre en favori (la sienne, ou invisible) : ni liste ni bouton.
 */
class WishlistPickerListing extends Listing
{
    /** Le champ caché de l'offre. */
    public const OFFER = 'offer';

    /** L'offre des filtres, retenue par `chosenOffer()` pour les cartes de la page (leur envoi). */
    private ?Offer $offer = null;

    public static function name(): string
    {
        return 'offer.wishlist-picker';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function title(): string
    {
        return __('offer::offer.wishlists.choose');
    }

    /** Sous « Enregistrer dans une liste », le titre de l'annonce (décision 2026-12-18-enregistrer-liste-sous-titre). */
    public function subtitleFor(array $filters): ?string
    {
        $offer = $this->chosenOffer($filters);
        $title = $offer === null ? '' : trim(OfferCardTitle::of($offer, app()->getLocale())[0]);

        return $title === '' ? null : $title;
    }

    public function emptyText(): string
    {
        return __('offer::offer.wishlists.none');
    }

    /** Deux cartes par ligne, comme « Mes favoris » (décision 2026-12-01-panneau-favoris-cartes-accueil). */
    public function columnsFor(array $filters): int
    {
        return 2;
    }

    /** @return list<Field> */
    public function filters(): array
    {
        return [Field::hidden(self::OFFER)];
    }

    /** Ses listes, seulement pour une offre qu'il peut mettre en favori. */
    protected function constrain(Builder $query, array $filters): void
    {
        if ($this->chosenOffer($filters) === null) {
            $query->whereRaw('1 = 0');
        }
    }

    /**
     * « Créer une liste », lié à l'offre : le formulaire crée la liste et l'y range ; aucun au maximum (`Setting::maxWishlists()`).
     *
     * @return array{label: string, form: string|null, link: string|null, record?: string}|null
     */
    public function footerFor(array $filters): ?array
    {
        $offer = $this->chosenOffer($filters);
        // Au maximum : plus de bouton pour en créer une de plus (décisions 2026-12-01-cinq-listes-au-plus et 2026-12-01-dix-listes-au-plus).
        if ($offer === null || $this->user === null || ! app(WishlistService::class)->canCreateList($this->user)) {
            return null;
        }

        return [
            'label' => __('offer::offer.wishlists.create'),
            'form' => WishlistCreateForm::name(),
            'link' => null,
            'record' => (string) $offer->getKey(),
            // Dans le panneau du cœur : en panneau, comme avant (décision 2026-12-19-sans-indication-une-page).
            'opens_in' => AppScreen::SHEET,
        ];
    }

    /**
     * @return Builder<Wishlist>
     */
    public function query(): Builder
    {
        return Wishlist::query()
            ->ownedBy($this->user?->getAuthIdentifier())
            ->custom()
            ->withCount(['items' => fn ($items) => $items->whereHas('offer', fn ($offer) => $offer->viewableByOthers())])
            ->orderByDesc('id');
    }

    public function item(Model $record): ListItem
    {
        /** @var Wishlist $record */
        $count = (int) $record->items_count;
        $item = ListItem::make($record->getKey(), $record->displayName(), trans_choice('offer::offer.wishlists.count', $count, ['count' => ShortCount::format($count)]))
            // La photo en haut, comme « Mes favoris » et l'accueil (décision 2026-12-01-panneau-favoris-cartes-accueil).
            ->image(app(WishlistService::class)->cover($record));
        $offer = $this->offer;

        return $offer === null ? $item : $item->tap(
            $record->displayName(),
            submission: Submission::toRoute(
                'api.v1.offers.wishlists.save',
                SuccessAction::CLOSE,
                __('offer::offer.wishlists.saved', ['name' => $record->displayName()]),
                parameters: ['offer' => $offer->getKey(), 'wishlist' => $record->getKey()],
            ),
        );
    }

    /**
     * L'offre des filtres, s'il peut la mettre en favori.
     *
     * @param  array<string, mixed>  $filters
     */
    private function chosenOffer(array $filters): ?Offer
    {
        if (! isset($filters[self::OFFER]) || ! is_scalar($filters[self::OFFER]) || $this->user === null) {
            return null;
        }
        $offer = Offer::query()->find((string) $filters[self::OFFER]);

        return $this->offer = $offer !== null && Gate::forUser($this->user)->allows('favorite', $offer) ? $offer : null;
    }
}
