<?php

namespace Modules\Offer\Support;

use Illuminate\Support\Facades\URL;
use Modules\Offer\Models\Offer;

/**
 * Le lien signé du calendrier d'une offre (décision 2026-12-11-exporter-le-calendrier) : sans échéance, pour qu'un
 * agenda ou une autre plateforme le suive ; donné au propriétaire seul, sur la page de l'offre.
 */
final class OfferLinks
{
    public static function calendar(Offer $offer, string $locale): string
    {
        $path = URL::signedRoute('offer.offers.calendar', ['offer' => $offer->getKey(), 'lang' => $locale], absolute: false);

        return request()->getSchemeAndHttpHost().$path;
    }
}
