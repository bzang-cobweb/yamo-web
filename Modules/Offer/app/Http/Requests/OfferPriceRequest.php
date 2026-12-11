<?php

namespace Modules\Offer\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Offer\Forms\OfferPriceForm;
use Modules\Offer\Models\Offer;

/** Un prix par période, validé par le formulaire `offer.price` de l'offre de la route (décision 2026-12-11-prix-par-periode). */
class OfferPriceRequest extends FormBackedRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function form(): OfferPriceForm
    {
        $form = new OfferPriceForm($this->user());
        $offer = $this->route('offer');

        return $offer instanceof Offer ? $form->forRecord((string) $offer->getKey()) : $form;
    }
}
