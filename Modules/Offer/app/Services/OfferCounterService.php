<?php

namespace Modules\Offer\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Modules\Offer\Models\Offer;

/**
 * Les vues et les clics d'une offre, sur les mêmes critères que les partenaires (décision
 * 2026-11-25-compteurs-offres). Une vue : sa carte est apparue à l'écran dans un carrousel de l'accueil, le bloc « À la
 * une » ou la recherche, signalée par l'app (décision 2026-12-20-vues-reelles). Un clic : sa fiche est ouverte, par n'importe quel lien (décision 2026-11-25-clic-a-l-ouverture). Rien pour
 * son propriétaire. Le clic d'un membre connecté range aussi l'offre dans ses « Récemment consultés ».
 */
class OfferCounterService
{
    /** Où l'app signale les cartes vues : un carrousel d'une région, le bloc « À la une », la recherche. */
    public const SEEN_ZONES = ['region', 'featured', 'search'];

    /** Au plus ce nombre de cartes par signalement. */
    public const SEEN_MAX = 50;

    /** L'adresse servie avec une liste ou un carrousel, où l'app signale ses cartes vues. */
    public static function seenTarget(string $zone): array
    {
        return ['endpoint' => '/v1/offers/views', 'zone' => $zone];
    }

    /**
     * Des cartes apparues à l'écran dans `$zone` (décision 2026-12-20-vues-reelles) : une vue chacune, parmi les offres
     * que les autres voient ; dans un carrousel de région, celles en vedette dans la région aussi là ; dans le bloc
     * « À la une », celles à la une aussi là.
     *
     * @param  list<int>  $ids
     */
    public function seen(array $ids, ?Authenticatable $viewer, string $zone): void
    {
        $ids = array_slice(array_values(array_unique(array_map('intval', $ids))), 0, self::SEEN_MAX);
        if ($ids === []) {
            return;
        }
        $offers = Offer::query()->visibleToOthers()->whereKey($ids)->with(['featuredPack', 'boostedPack'])->get();

        $promotedZone = match ($zone) {
            'region' => Offer::BOOSTED_ZONE,
            'featured' => Offer::FEATURED_ZONE,
            default => null,
        };
        if ($promotedZone === null) {
            $this->countViews($offers, $viewer);

            return;
        }
        $promoted = $offers->filter(fn (Offer $offer): bool => $this->stillPromotedIn($offer, $promotedZone));
        $this->countViews($offers->diff($promoted), $viewer);
        $this->countViews($promoted, $viewer, $promotedZone);
    }

    /**
     * Une vue de plus pour chaque offre affichée, sauf celles de `$viewer`.
     *
     * @param  iterable<Model>  $offers
     */
    public function countViews(iterable $offers, ?Authenticatable $viewer, ?string $zone = null): void
    {
        $viewerId = $viewer?->getAuthIdentifier();
        $ids = [];
        foreach ($offers as $offer) {
            /** @var Offer $offer */
            if ($viewerId !== null && (int) $offer->user_id === (int) $viewerId) {
                continue;
            }
            $ids[] = (int) $offer->getKey();
        }
        if ($ids === []) {
            return;
        }

        Offer::query()->whereKey($ids)->increment('views_count');
        // Et jour par jour, pour les 7 et 30 derniers jours (décision 2026-12-11-statistiques-offre).
        OfferStatistics::record($ids, 'views');
        // Dans une zone de mise en avant de l'accueil (`featured`, `boosted`) : aussi ses apparitions là (décision
        // 2026-12-20-statistiques-zones-mises-en-avant).
        if ($zone !== null) {
            OfferStatistics::record($ids, $zone.'_views');
        }
    }

    /**
     * La fiche ouverte : un clic de plus, sauf pour son propriétaire. Faux si sa fiche ne s'ouvre pas pour les autres ;
     * hors de sa période d'affichage, elle s'ouvre sans compter (décision 2026-12-03-offre-hors-periode-fiche).
     */
    public function click(Offer $offer, ?Authenticatable $viewer, ?string $zone = null): bool
    {
        if (! $offer->isViewableByOthers()) {
            return false;
        }
        if ($viewer !== null && (int) $offer->user_id === (int) $viewer->getAuthIdentifier()) {
            return true;
        }
        if (! $offer->isInDisplayPeriod()) {
            return true;
        }

        $offer->increment('clicks_count');
        OfferStatistics::record([(int) $offer->getKey()], 'clicks');
        // Ouverte depuis une zone de mise en avant de l'accueil, toujours mise en avant : une ouverture de plus là (décision
        // 2026-12-20-statistiques-zones-mises-en-avant).
        if ($this->stillPromotedIn($offer, $zone)) {
            OfferStatistics::record([(int) $offer->getKey()], $zone.'_clicks');
        }
        // Un membre connecté : l'offre entre en tête de ses « Récemment consultés » (décision 2026-11-27-listes-de-favoris).
        if ($viewer !== null) {
            app(WishlistService::class)->recordView($viewer, $offer);
        }

        return true;
    }

    /** `$zone` est une zone de mise en avant de l'accueil où l'offre l'est toujours. */
    private function stillPromotedIn(Offer $offer, ?string $zone): bool
    {
        if ($zone === Offer::FEATURED_ZONE) {
            return $offer->isFeatured();
        }
        if ($zone === Offer::BOOSTED_ZONE) {
            return $offer->isBoosted();
        }

        return false;
    }
}
