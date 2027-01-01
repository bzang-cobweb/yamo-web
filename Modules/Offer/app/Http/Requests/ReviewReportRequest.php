<?php

namespace Modules\Offer\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Offer\Forms\ReviewReportForm;

/** Le signalement d'un avis ou d'une réponse, validé par le formulaire `offer.review.report` : un motif, un message. */
class ReviewReportRequest extends FormBackedRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function form(): ReviewReportForm
    {
        return new ReviewReportForm($this->user());
    }
}
