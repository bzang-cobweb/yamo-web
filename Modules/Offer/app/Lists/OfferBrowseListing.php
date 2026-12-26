<?php

namespace Modules\Offer\Lists;

use App\Models\Setting;
use App\Support\MediaUrl;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Locales;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Lists\Concerns\FiltersOffers;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\Wishlist;
use Modules\Offer\Models\WishlistItem;
use Modules\Offer\Services\OfferCounterService;

/**
 * Les offres publiées du pays courant, la vitrine de l'accueil (décision
 * 2026-11-18-accueil-offres-du-pays) : ouverte sans connexion, les plus récentes
 * d'abord ; titre construit par le domaine (« Studio · meublé · Douala »), titre
 * saisi en sous-titre, note, puis détails et prix en gras ;
 * recherche dans le titre saisi et la ville. Ni édition ni retrait.
 * Sans domaine choisi, elle n'existe pas.
 */
class OfferBrowseListing extends Listing
{
    use FiltersOffers;

    public static function name(): string
    {
        return 'offer.browse';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    /**
     * Ouverte à tous, visiteurs compris.
     */
    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return true;
    }

    public function title(): string
    {
        return app(DomainRegistry::class)->require()->pluralLabel();
    }

    public function emptyText(): string
    {
        return __('offer::offer.browse.empty');
    }

    public function searchPlaceholder(): ?string
    {
        // « Rechercher… », le même partout (décision 2026-11-22-recherche-placeholder-unique).
        return __('form::mobile.form.search');
    }

    /**
     * Publiées, dans le pays courant, les plus récentes d'abord ; les locations meublées, par score (`constrain()`).
     *
     * @return Builder<Offer>
     */
    public function query(): Builder
    {
        // Les vedettes, toutes épinglées en tête (`pinned()`), sont exclues ici (décision 2026-11-25-vedettes-d-abord).
        return $this->base()->whereNotIn('id', $this->pinnedIds())->orderByDesc('id');
    }

    /**
     * Toutes les vedettes en tête, sans limite : elles sont le premier critère d'ordre de la recherche (décision
     * 2026-11-25-vedettes-d-abord).
     */
    public function pinnedLimit(): int
    {
        return PHP_INT_MAX;
    }

    /** @var list<int>|null */
    private ?array $pinnedIds = null;

    /**
     * Les épinglées, dans l'ordre : d'abord celles « À la une », la fin la plus lointaine d'abord ; puis celles « En
     * vedette dans la région », de même (« faut-il aussi que les mises en vedette passent en tête de la recherche ? » →
     * « oui », décision 2026-12-19-vedette-en-tete-de-la-recherche) — la recherche se fait dans une seule région, que ses
     * filtres appliquent aussi aux épinglées. Au plus `pinnedLimit()`, les mêmes pour toutes les pages.
     *
     * @return list<int>
     */
    private function pinnedIds(): array
    {
        if ($this->pinnedIds !== null) {
            return $this->pinnedIds;
        }
        $ids = fn (Builder $query): array => $query->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        // La fin de son pack « À la une » la plus lointaine d'abord (contrat 2026-12-18-mise-en-avant-par-packs).
        $featured = $ids(Offer::query()->visibleToOthers()->featured()->orderByPromotionEnd('featured_pack_id')->orderByDesc('id')->limit($this->pinnedLimit()));
        $boosted = $ids(Offer::query()->visibleToOthers()->boosted()->whereNotIn('id', $featured)->orderByPromotionEnd('boosted_pack_id')->orderByDesc('id')->limit($this->pinnedLimit()));

        return $this->pinnedIds = array_slice([...$featured, ...$boosted], 0, $this->pinnedLimit());
    }

    /**
     * Les offres mises en avant, en tête de la première page, dans l'ordre de `pinnedIds()` (décisions
     * 2026-11-19-contrat-vedette-favoris et 2026-12-19-vedette-en-tete-de-la-recherche). Aucun badge.
     *
     * @return Builder<Offer>
     */
    protected function pinned(): ?Builder
    {
        $ids = $this->pinnedIds();
        $query = $this->base()->whereIn('id', $ids);
        if ($ids === []) {
            return $query;
        }
        // Leur rang, des entiers seulement.
        $rank = 'case '.$query->qualifyColumn('id').implode('', array_map(fn (int $id, int $at): string => ' when '.$id.' then '.$at, $ids, array_keys($ids))).' end';

        return $query->orderByRaw($rank);
    }

    /**
     * Publiées, du pays courant, avec ce qu'affiche un item.
     *
     * @return Builder<Offer>
     */
    protected function base(): Builder
    {
        return Offer::query()
            // Le pays : la devise du prix (décision 2026-11-25-devise-du-pays).
            ->with(['address', 'media', 'country'])
            // Moyenne, nombre et dernier avis (décision 2026-11-19-contrat-avis-offres).
            ->withReviewSummary()
            // Le cœur d'un membre connecté (décision 2026-11-19-contrat-vedette-favoris).
            ->when($this->user !== null, fn (Builder $query) => $query->withFavoriteOf($this->user?->getAuthIdentifier()))
            // Visibles des autres (décision 2026-11-19-contrat-paiement-visibilite-avis).
            ->visibleToOthers();
    }

    /**
     * Ville, loyer (intervalle), puis les filtres du domaine (décision
     * 2026-11-19-contrat-filtres-vitrine), parmi les offres que les visiteurs voient.
     */
    public function filters(): array
    {
        // La région obligatoire (décision 2026-11-25-region-obligatoire-recherche) ; sans « Ville » (décision
        // 2026-12-05-recherche-sans-ville).
        return $this->offerFilters(Offer::query()->visibleToOthers(), regionRequired: true, withCity: false);
    }

    /** Servis avec la liste : le maximum du prix suit la région et le type de location choisis (décision 2026-12-06-prix-max-selon-filtres). */
    public function filtersFor(array $filters): array
    {
        return $this->offerFilters(Offer::query()->visibleToOthers(), regionRequired: true, withCity: false, chosen: $filters);
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        $this->applyOfferFilters($query, $filters);
    }

    /**
     * Une recherche de locations meublées seules : par score, puis les plus récentes (contrat 2026-12-26-ordre-des-annonces-par-note). Ici, où
     * la requête et les filtres sont connus ensemble ; les épinglées n'y passent pas et gardent leur ordre.
     */
    protected function constrain(Builder $query, array $filters): void
    {
        if (app(DomainRegistry::class)->require()->ranksByReviews($filters)) {
            $query->reorder()->orderByDesc('rank_score')->orderByDesc('id');
        }
    }

    protected function search(Builder $query, string $term): void
    {
        $this->orWhereContains($query, array_map(fn (string $locale): string => "title->{$locale}", Locales::values()), $term);
        // La ville, affichée dans le titre de la liste.
        $query->orWhereHas('address', fn (Builder $address) => $address->where(fn (Builder $columns) => $this->orWhereContains($columns, ['city'], $term)));
    }

    /** La conversion des photos : celle des listes, celle de l'accueil pour ses carrousels. */
    protected string $photoConversion = 'list';

    /**
     * L'accueil de l'app : par région (décision 2026-11-25-region-de-l-adresse, à la place des villes de la décision
     * 2026-11-23-accueil-carrousels-par-ville), `$perCity` offres visibles tirées au hasard, en cartes comme la liste.
     * Les régions dans l'ordre du back-office ; chacune avec le filtre de la recherche qu'ouvre « Voir tout ».
     *
     * @return list<array{title: string, filter: array{region: string}, items: list<array<string, mixed>>, seen: array{endpoint: string, zone: string}}>
     */
    public function regionCarousels(?int $perCity = null): array
    {
        // Les cartes de l'accueil, deux par ligne : leurs photos à cette taille (décision
        // 2026-11-24-avatar-photos-offre-conversions).
        $this->photoConversion = 'home';
        // Le nombre réglé dans « Application » (décision 2026-11-23-accueil-nombres-reglables).
        $perCity ??= Setting::homeOffersPerCity();
        $carousels = [];
        foreach (OfferRegions::of(Offer::query()->visibleToOthers()) as $region) {
            $items = $this->regionDraw((int) $region->getKey(), $perCity);
            // Tirées : une apparition chacune (décision 2026-12-20-apparitions-et-vues) ; leurs vues se comptent quand
            // l'app les voit, à l'adresse servie avec le carrousel (décision 2026-12-20-vues-reelles).
            app(OfferCounterService::class)->drawn($items, $this->user);
            $boosted = $items->filter(fn (Offer $offer): bool => $offer->isBoosted())->modelKeys();
            $items = $items
                // Son lien dit d'où elle est ouverte : en vedette là, ou simplement le carrousel de sa région (décision
                // 2026-12-20-clics-carrousel-region).
                ->map(fn (Offer $offer): array => $this->zoneItem($offer, in_array($offer->getKey(), $boosted, true) ? Offer::BOOSTED_ZONE : Offer::REGION_ZONE))
                ->values()
                ->all();
            if ($items !== []) {
                $carousels[] = ['title' => OfferRegions::name($region), 'filter' => ['region' => (string) $region->getKey()], 'items' => $items, 'seen' => OfferCounterService::seenTarget('region')];
            }
        }

        return $carousels;
    }

    /** Le tirage d'un carrousel se fait parmi ses offres les plus récentes, au plus ce nombre (décision 2026-11-25-accueil-a-grande-echelle). */
    public const CAROUSEL_WINDOW = 200;

    /**
     * Les offres du carrousel d'une région (décisions 2026-11-25-accueil-a-grande-echelle et 2026-11-25-remontee-carrousel) :
     * d'abord les offres remontées, tirées au hasard entre elles ; puis les places restantes tirées au hasard parmi les
     * `CAROUSEL_WINDOW` offres les plus récentes de la région. Le hasard se fait sur ces identifiants, pas dans la base :
     * pas de tri de toutes les offres de la région à chaque affichage.
     *
     * @return EloquentCollection<int, Offer>
     */
    private function regionDraw(int $region, int $count): EloquentCollection
    {
        $inRegion = fn (Builder $query) => $query->whereHas('address', fn (Builder $address) => $address->where('region_id', $region));

        $boosted = $inRegion(Offer::query()->visibleToOthers())
            ->boosted()
            ->orderByPromotionEnd('boosted_pack_id')->orderByDesc('id')
            ->limit(static::CAROUSEL_WINDOW)
            ->pluck('id')->shuffle()->take($count);

        $others = $boosted->count() >= $count ? collect() : $inRegion(Offer::query()->visibleToOthers())
            ->whereKeyNot($boosted->all())
            ->orderByDesc('published_at')->orderByDesc('id')
            ->limit(static::CAROUSEL_WINDOW)
            ->pluck('id')->shuffle()->take($count - $boosted->count());

        $ids = $boosted->concat($others)->values();
        if ($ids->isEmpty()) {
            return new EloquentCollection;
        }

        // Dans l'ordre du tirage : les remontées d'abord.
        $offers = $this->base()->whereKey($ids->all())->get()->keyBy('id');

        return new EloquentCollection($ids->map(fn (int|string $id): ?Offer => $offers->get($id))->filter()->values()->all());
    }

    /**
     * Le bloc « À la une » de l'accueil (décision 2026-11-25-bloc-a-la-une), `Setting::homeFeatured()` offres en
     * cartes comme celles des villes. Les offres en vedette d'abord, tirées au hasard ; les places restantes vont aux offres
     * au meilleur score (`OfferRank`), les plus récentes à score égal, paiement appliqué ou non (décision
     * 2026-12-03-offre-hors-periode-fiche : le paiement n'entre plus dans les requêtes de visibilité).
     *
     * @return list<array<string, mixed>>
     */
    public function featuredOffers(?int $count = null): array
    {
        // Des cartes de la taille de celles des villes, deux par ligne : la conversion de l'accueil.
        $this->photoConversion = 'home';
        $count ??= Setting::homeFeatured();
        $offers = $this->base()->featured()->inRandomOrder()->limit($count)->get();
        $missing = $count - $offers->count();
        if ($missing > 0) {
            $offers = $offers->concat($this->base()
                ->whereKeyNot($offers->modelKeys())
                // Un seul avis à 5 ne suffit pas (contrat 2026-12-26-ordre-des-annonces-par-note).
                ->orderByDesc('rank_score')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit($missing)
                ->get());
        }

        // Le premier bloc de l'accueil, toutes ses cartes affichées : chacune compte une vue dès qu'elle est choisie, côté
        // serveur ; celles à la une, aussi dans ce bloc (« bloc a la une vues doit compter coté serveur une fois que les 4
        // annonces sont sélectionnées », décision 2026-12-20-vues-a-la-une-au-tirage).
        // Toutes dans ce bloc, à la une par leur abonnement ou en complément : leurs vues et leurs clics là, dans les
        // colonnes « À la une » (décision 2026-12-20-zones-sans-abonnement).
        app(OfferCounterService::class)->countViews($offers, $this->user, Offer::FEATURED_ZONE);

        return $offers->map(fn (Offer $offer): array => $this->zoneItem($offer, Offer::FEATURED_ZONE))->values()->all();
    }

    /**
     * Sa carte ; dans une zone de mise en avant, son lien la dit (`/offers/12?from=featured`), pour compter ses ouvertures
     * depuis là (décision 2026-12-20-statistiques-zones-mises-en-avant).
     *
     * @return array<string, mixed>
     */
    private function zoneItem(Offer $offer, ?string $zone): array
    {
        $item = $this->item($offer);
        // En tête du carrousel de sa région par son abonnement : « Sponsorisé » ; pas dans le bloc « À la une », dont le
        // titre le dit déjà (décision 2026-12-20-annonce-sponsorisee).
        if ($zone === Offer::BOOSTED_ZONE) {
            self::sponsored($item);
        }
        $item = $item->toArray();
        if ($zone !== null) {
            $item['link'] = '/offers/'.$offer->getKey().'?from='.$zone;
        }

        return $item;
    }

    /** Le nombre de cartes du bloc « Récemment consultés » de l'accueil. */
    public const RECENT_ON_HOME = 10;

    /**
     * Le bloc « Récemment consultés » de l'accueil (décision 2026-11-27-listes-de-favoris) : ses dernières offres
     * visibles de la liste `$recent`, la dernière ouverte d'abord, en cartes comme l'accueil. Pas de vue comptée : la
     * fiche a déjà compté son clic.
     *
     * @return list<array<string, mixed>>
     */
    public function recentOffers(Wishlist $recent, int $limit = self::RECENT_ON_HOME): array
    {
        $this->photoConversion = 'home';

        return $this->base()
            ->whereIn('id', $recent->items()->select('offer_id'))
            ->orderByDesc(WishlistItem::query()->select('updated_at')->where('wishlist_id', $recent->getKey())->whereColumn('wishlist_items.offer_id', 'offers.id')->limit(1))
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Offer $offer): array => $this->item($offer)->toArray())
            ->values()
            ->all();
    }

    /**
     * Les offres de la recherche, les vedettes épinglées comprises, comptent une vue quand l'app voit leur carte
     * apparaître (décisions 2026-11-25-compteurs-offres et 2026-12-20-vues-reelles).
     */
    public function seen(): ?array
    {
        return OfferCounterService::seenTarget('search');
    }

    /**
     * Sous les filtres, le nombre d'offres trouvées, recherche et filtres compris (« 12 logements »), comme les autres
     * listes (décision 2026-11-25-recherche-nombre).
     *
     * @return array{title: string|null, subtitle: string|null}
     */
    public function headingFor(array $filters, ?string $search = null): array
    {
        $count = $this->countFor($search, $filters);
        // Au-delà de 1000 : « Plus de 1000 logements » (décision 2026-11-25-recherche-plus-de-1000).
        $cap = (int) config('offer.browse_count_cap', 1000);
        if ($count > $cap) {
            return ['title' => __('offer::offer.list.count_over', ['count' => $cap]), 'subtitle' => null];
        }

        return ['title' => trans_choice('offer::offer.list.count', $count, ['count' => $count]), 'subtitle' => null];
    }

    public function item(Model $record): ListItem
    {
        /** @var Offer $record */
        $domain = app(DomainRegistry::class)->require();
        // « 60 000 FCFA / jour » : le prix et son unité, selon le domaine.
        $price = $domain->formattedPrice($record, app()->getLocale());

        // Le titre saisi ; dessous, la ligne du type (« Location meublée · Studio · Douala ») ; en gras,
        // les détails puis le prix (« 80 000 FCFA / mois », décisions 2026-11-21-cartes-titre-saisi-ligne-type
        // et 2026-11-19-ombre-coeur-onglets-offre).
        [$title, $line] = OfferCardTitle::composedFirst($record, app()->getLocale());
        $item = ListItem::make($record->getKey(), $title, $line)
            ->image(MediaUrl::onRequestHost($record->photoUrl($this->photoConversion)))
            ->rating($record->reviews_avg_rating, (int) $record->reviews_count)
            ->highlight(implode(' · ', array_filter([...$domain->itemDetails($record), $price])) ?: null)
            ->link('/offers/'.$record->getKey());

        // Un cœur pour un membre connecté, ses propres annonces comprises (décision 2026-12-19-favoris-ses-propres-annonces).
        if ($this->user !== null) {
            $item->favorite((bool) $record->is_favorite, $record->favoriteRemoval(), ...$record->favoritePicker());
        }
        // En tête de la recherche par son abonnement (« À la une », « En vedette ») : « Sponsorisé » sur sa photo (décision
        // 2026-12-20-annonce-sponsorisee). Seules les épinglées de cette recherche le sont (`pinnedIds()` déjà calculé).
        if (in_array((int) $record->getKey(), $this->pinnedIds ?? [], true)) {
            self::sponsored($item);
        }

        return $item;
    }

    /**
     * « Sponsorisé », en doré sur sa photo : sa place vient d'un abonnement de mise en avant (« oui, fais-le avec
     * « Sponsorisé » », décision 2026-12-20-annonce-sponsorisee).
     */
    private static function sponsored(ListItem $item): ListItem
    {
        return $item->tag((string) __('offer::offer.sponsored'), 'gold', onImage: true);
    }
}
