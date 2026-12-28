<?php

namespace Modules\Offer\Lists;

use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\ShortCount;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Forms\WishlistDeleteForm;
use Modules\Offer\Forms\WishlistForm;
use Modules\Offer\Models\Wishlist;
use Modules\Offer\Models\WishlistItem;

/**
 * Une liste de favoris ouverte (décision 2026-11-27-listes-de-favoris ; avant, « Mes favoris », décision
 * 2026-11-19-contrat-vedette-favoris) : ses offres, la liste en filtre caché (`wishlist`), ouverte depuis « Mes favoris »
 * ou le bloc « Récemment consultés » de l'accueil. Seules les offres publiées du pays courant s'affichent (une offre
 * archivée reste rangée, invisible). Toucher une offre ouvre sa fiche.
 * - Une liste nommée : son nom en titre, les offres les plus récemment rangées d'abord, leur cœur plein (le toucher
 *   retire l'offre de toutes ses listes), et le menu ⋮ de la barre du haut : « Renommer », « Supprimer ».
 * - « Récemment consultés » : la dernière ouverte d'abord, deux cartes par ligne, une croix sur chaque carte pour la
 *   retirer ; ni cœur ni menu.
 * Ni recherche ni filtres (décision 2026-12-01-favoris-sans-recherche-ni-filtres).
 */
class WishlistOffersListing extends Listing
{
    /** Le champ caché de la liste. */
    public const WISHLIST = 'wishlist';

    /** La liste choisie, une fois cherchée (par valeur du filtre). */
    private ?Wishlist $chosen = null;

    private ?string $chosenFor = null;

    public static function name(): string
    {
        return 'offer.wishlist';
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
        return __('offer::offer.favorites.title');
    }

    /** Le nom de la liste ouverte. */
    public function titleFor(array $filters): string
    {
        return $this->chosenList($filters)?->displayName() ?? $this->title();
    }

    /** « Mes favoris » sous son nom, dans la barre (décision 2026-12-18-liste-favoris-sous-titre). */
    public function subtitleFor(array $filters): ?string
    {
        return $this->chosenList($filters) === null ? null : $this->title();
    }

    /**
     * Sous les filtres, le nombre d'offres de la liste, recherche et filtres compris (décision
     * 2026-11-22-listes-nombre-en-tete).
     *
     * @return array{title: string|null, subtitle: string|null}
     */
    public function headingFor(array $filters, ?string $search = null): array
    {
        $count = $this->countFor($search, $filters);

        return ['title' => trans_choice('offer::offer.wishlists.count', $count, ['count' => ShortCount::format($count)]), 'subtitle' => null];
    }

    public function emptyText(): string
    {
        return __('offer::offer.wishlists.empty');
    }

    /**
     * Sans recherche ni filtres : une liste tient en quelques offres, vues d'un coup d'œil (décision
     * 2026-12-01-favoris-sans-recherche-ni-filtres) ; seule la liste, en champ caché.
     *
     * @return list<Field>
     */
    public function filters(): array
    {
        return [Field::hidden(self::WISHLIST)];
    }

    /** Toujours : les offres de la liste choisie, la sienne ; sans liste à lui, aucune. */
    protected function constrain(Builder $query, array $filters): void
    {
        $list = $this->chosenList($filters);
        if ($list === null) {
            $query->whereRaw('1 = 0');

            return;
        }
        $query->where('wishlist_id', $list->getKey());
        // « Récemment consultés » : la dernière ouverte d'abord.
        if ($list->isRecent()) {
            $query->reorder()->orderByDesc('updated_at')->orderByDesc('id');
        }
    }

    /** « Récemment consultés » : deux cartes par ligne. */
    public function columnsFor(array $filters): int
    {
        return $this->chosenList($filters)?->isRecent() ? 2 : 1;
    }

    /** Le menu ⋮ d'une liste nommée : « Renommer » et « Supprimer », chacun son formulaire en panneau. */
    public function headerActionsFor(array $filters): array
    {
        $list = $this->chosenList($filters);
        if ($list === null || $list->isRecent()) {
            return [];
        }

        return [
            $this->headerAction(__('offer::offer.wishlists.rename'), form: WishlistForm::name(), record: $list->getKey()),
            // Son formulaire dans un panneau, plus une confirmation (décision 2026-12-18-favoris-supprimer-en-panneau).
            $this->headerAction(__('offer::offer.wishlists.delete'), 'destructive', form: WishlistDeleteForm::name(), record: $list->getKey()),
        ];
    }

    /**
     * Les offres rangées (paginées par rangement), visibles.
     *
     * @return Builder<WishlistItem>
     */
    public function query(): Builder
    {
        return WishlistItem::query()
            // Celles que les autres peuvent ouvrir, même hors de leur période d'affichage (décisions
            // 2026-11-19-contrat-paiement-visibilite-avis et 2026-12-03-offre-hors-periode-fiche).
            ->whereHas('offer', fn (Builder $offer) => $offer->viewableByOthers())
            // Et s'il est en favori, pour le cœur de « Récemment consultés » (décision 2026-12-18-recents-croix-et-coeur).
            ->with(['offer' => fn ($offer) => $offer->with(['address', 'media', 'country', 'user'])->withReviewSummary()->withFavoriteOf($this->user?->getAuthIdentifier())])
            ->orderByDesc('id');
    }

    public function item(Model $record): ListItem
    {
        /** @var WishlistItem $record */
        $offer = $record->offer;
        $domain = app(DomainRegistry::class)->require();
        // Comme la vitrine (titre saisi, ligne du type dessous, décision 2026-11-21-favoris-titre-saisi-ligne-type).
        [$title, $line] = OfferCardTitle::composedFirst($offer, app()->getLocale());

        $item = ListItem::make($offer->getKey(), $title, $line)
            ->image(MediaUrl::onRequestHost($offer->photoUrl('list')))
            ->rating($offer->reviews_avg_rating, (int) $offer->reviews_count)
            ->highlight(implode(' · ', array_filter([...$domain->itemDetails($offer), $domain->formattedPrice($offer, app()->getLocale())])) ?: null)
            ->link('/offers/'.$offer->getKey())
            // Les étoiles ouvrent ses avis dans un panneau ; pas d'œil, la carte ouvre déjà la fiche (décision
            // 2026-11-27-favoris-etoiles-avis).
            ->ratingPanel((string) __('offer::offer.reviews'), 'offer.reviews', $offer->getKey());
        // Hors de sa période d'affichage, ou son auteur suspendu : « Plus disponible », en gris (décision
        // 2026-12-03-offre-hors-periode-fiche, contrat 2026-12-20-suspension-et-suite-des-signalements). Sur la photo en
        // haut à gauche (« mettre la pastille dans l'image en haut à gauche »), sauf dans « Récemment consultés », où la
        // croix occupe ce coin : sous la photo.
        if (! $offer->isVisibleToOthers()) {
            $item->tag((string) __('offer::offer.unavailable.tag'), 'neutral', onImage: $this->chosen?->isRecent() !== true);
        }

        $list = $this->chosen;
        if ($list !== null && $list->isRecent()) {
            // Une croix sur la photo, qui la retire aussitôt de « Récemment consultés » ; le cœur des favoris aussi, la croix
            // passant en haut à gauche (décision 2026-12-18-recents-croix-et-coeur).
            $item->favorite((bool) $offer->is_favorite, $offer->favoriteRemoval(), ...$offer->favoritePicker());

            return $item->delete(
                __('offer::offer.wishlists.remove'),
                __('offer::offer.wishlists.remove_confirm'),
                Submission::toRoute('api.v1.wishlists.offers.destroy', SuccessAction::BACK, __('offer::offer.wishlists.removed'), true, ['wishlist' => $list->getKey(), 'offer' => $offer->getKey()]),
                onImage: true,
            );
        }

        return $item->favorite(true, $offer->favoriteRemoval(), ...$offer->favoritePicker());
    }

    /**
     * La liste des filtres, si elle est au compte.
     *
     * @param  array<string, mixed>  $filters
     */
    private function chosenList(array $filters): ?Wishlist
    {
        $value = $filters[self::WISHLIST] ?? null;
        if (! is_scalar($value) || ! ctype_digit((string) $value)) {
            return null;
        }
        if ($this->chosenFor !== (string) $value) {
            $this->chosenFor = (string) $value;
            $this->chosen = Wishlist::query()->ownedBy($this->user?->getAuthIdentifier())->whereKey((string) $value)->first();
        }

        return $this->chosen;
    }
}
