<?php

namespace Modules\Offer\Http\Controllers\Api;

use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Modules\Offer\Http\Requests\OfferPriceRequest;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferPrice;

/**
 * Les prix par période d'une offre (décision 2026-12-11-prix-par-periode) : en ajouter un, en supprimer un. Deux
 * périodes ne se chevauchent pas : pour changer un prix, on supprime la période et on en ajoute une autre.
 */
final class OfferPriceController
{
    public function store(OfferPriceRequest $request, Offer $offer): Response
    {
        $data = $request->validated();
        $overlap = $offer->prices()
            ->whereDate('starts_on', '<=', (string) $data['ends_on'])
            ->whereDate('ends_on', '>=', (string) $data['starts_on'])
            ->first();
        if ($overlap !== null) {
            throw ValidationException::withMessages(['starts_on' => __('offer::offer.prices.overlap', ['period' => OfferPrice::periodLabel($overlap, app()->getLocale())])]);
        }
        $offer->prices()->create(['starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on'], 'price' => $data['price']]);

        return response()->noContent();
    }

    public function destroy(Offer $offer, OfferPrice $price): Response
    {
        abort_unless((int) $price->offer_id === (int) $offer->getKey(), 404);
        $price->delete();

        return response()->noContent();
    }
}
