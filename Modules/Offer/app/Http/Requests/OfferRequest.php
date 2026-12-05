<?php

namespace Modules\Offer\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Offer\Forms\OfferForm;
use Modules\Offer\Models\Offer;

/**
 * Ajout ou changement d'une offre, validé par le formulaire `offer.offer` :
 * champs communs et attributs du domaine actif, une seule source de règles.
 */
class OfferRequest extends FormBackedRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Pour une modification, le formulaire de l'offre : ses photos enregistrées
     * sont acceptées dans la valeur du champ `photos`.
     */
    protected function form(): OfferForm
    {
        $form = new OfferForm($this->user());
        $offer = $this->route('offer');

        // Une seule étape : ses règles seulement (décision 2026-12-05-page-offre-etapes).
        $section = $this->route('section');

        return $offer instanceof Offer ? $form->forRecord($offer->getKey().(is_string($section) && $section !== '' ? '.'.$section : '')) : $form;
    }
}
