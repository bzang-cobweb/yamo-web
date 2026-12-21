<?php

namespace Modules\Offer\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Offer\Forms\OfferReportForm;

/** Un signalement d'annonce, validé par le formulaire `offer.report` : un motif d'annonce, un message. */
class OfferReportRequest extends FormBackedRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function form(): OfferReportForm
    {
        return new OfferReportForm($this->user());
    }
}
