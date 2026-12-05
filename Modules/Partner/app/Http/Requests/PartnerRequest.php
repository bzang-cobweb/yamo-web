<?php

namespace Modules\Partner\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Bza\Form\Support\Form;
use Modules\Partner\Forms\PartnerForm;
use Modules\Partner\Models\Partner;

/**
 * Un partenaire envoyé depuis l'app : les règles du formulaire `PartnerForm` (décision
 * 2026-11-24-partenaires-par-les-membres).
 */
class PartnerRequest extends FormBackedRequest
{
    protected function form(): Form
    {
        $form = new PartnerForm($this->user());
        $partner = $this->route('partner');

        if (! $partner instanceof Partner) {
            return $form;
        }
        // Une seule étape (`/partners/12/contact`, décision 2026-12-05-page-partenaire).
        $section = $this->route('section');

        return $form->forRecord(is_string($section) ? $partner->getKey().'.'.$section : (string) $partner->getKey());
    }
}
