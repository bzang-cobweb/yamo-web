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
    /**
     * Où l'app signale les cartes vues : un carrousel d'une région, la recherche. Pas le bloc « À la une », compté au choix
     * de ses cartes (décision 2026-12-20-vues-a-la-une-au-tirage).
     */
    public const SEEN_ZONES = ['region', 'search'];

    /** Au plus ce nombre de cartes par signalement. */
    public const SEEN_MAX = 50;

    /** L'adresse servie avec une liste ou un carrousel, où l'app signale ses cartes vues. */
    public static function seenTarget(string $zone): array
    {
        return ['endpoint' => '/v1/offers/views', 'zone' => $zone];
    }

    /**
     * Des cartes apparues à l'écran dans `$zone` (décision 2026-12-20-vues-reelles) : une vue chacune, parmi les offres
     * que les autres voient ; dans un carrousel de région, toutes aussi là (décision 2026-12-20-vues-carrousel-region), et
     * celles en vedette dans la région aussi en vedette ; dans le bloc « À la une », celles à la une aussi là.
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
            default => null,
        };
        $ids = $this->countViews($offers, $viewer);
        if ($zone === Offer::REGION_ZONE) {
            OfferStatistics::record($ids, Offer::REGION_ZONE.'_views');
        }
        if ($promotedZone !== null) {
            $promoted = $offers->filter(fn (Offer $offer): bool => $this->stillPromotedIn($offer, $promotedZone))->modelKeys();
            OfferStatistics::record(array_values(array_intersect($ids, array_map('intval', $promoted))), $promotedZone.'_views');
        }
    }

    /**
     * Une vue de plus pour chaque offre affichée, sauf celles de `$viewer` : les offres comptées.
     *
     * @param  iterable<Model>  $offers
     * @return list<int>
     */
    public function countViews(iterable $offers, ?Authenticatable $viewer, ?string $zone = null): array
    {
        $ids = $this->notOwnedBy($offers, $viewer);
        if ($ids === []) {
            return [];
        }

        Offer::query()->whereKey($ids)->increment('views_count');
        // Et jour par jour, pour les 7 et 30 derniers jours (décision 2026-12-11-statistiques-offre).
        OfferStatistics::record($ids, 'views');
        // Dans une zone de mise en avant de l'accueil (`featured`, `boosted`) : aussi ses apparitions là (décision
        // 2026-12-20-statistiques-zones-mises-en-avant).
        if ($zone !== null) {
            OfferStatistics::record($ids, $zone.'_views');
        }

        return $ids;
    }

    /**
     * Des offres tirées dans le carrousel de leur région, vues ou non (« apparition ça veut dire que [l'élément] est dans
     * la liste random du carousel », décision 2026-12-20-apparitions-et-vues) : une apparition chacune, sauf celles de
     * `$viewer`.
     *
     * @param  iterable<Model>  $offers
     */
    public function drawn(iterable $offers, ?Authenticatable $viewer): void
    {
        OfferStatistics::record($this->notOwnedBy($offers, $viewer), Offer::REGION_ZONE.'_appearances');
    }

    /**
     * Les identifiants de ces offres, sauf celles de `$viewer` (rien ne compte pour son propriétaire).
     *
     * @param  iterable<Model>  $offers
     * @return list<int>
     */
    private function notOwnedBy(iterable $offers, ?Authenticatable $viewer): array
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

        return $ids;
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
        // Ouverte depuis une zone de l'accueil (son lien le dit) : un clic de cette zone, abonnement ou non (« même s'il n'y
        // a pas d'abonnement les vues et les clics à l'accueil doivent aller dans les bonnes colonnes », décision
        // 2026-12-20-zones-sans-abonnement).
        if (in_array($zone, [Offer::FEATURED_ZONE, Offer::BOOSTED_ZONE], true)) {
            OfferStatistics::record([(int) $offer->getKey()], $zone.'_clicks');
        }
        // Ouverte depuis le carrousel de sa région, en vedette là ou non : un clic de ce carrousel (décision
        // 2026-12-20-clics-carrousel-region).
        if (in_array($zone, [Offer::REGION_ZONE, Offer::BOOSTED_ZONE], true)) {
            OfferStatistics::record([(int) $offer->getKey()], Offer::REGION_ZONE.'_clicks');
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
