<?php

namespace Modules\Offer\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Offer\Forms\ReviewShowForm;

/** La réponse de l'annonceur à un avis, validée par le panneau de cet avis (`offer.review.show`) ; les droits sont sur la route. */
class ReviewReplyRequest extends FormBackedRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function form(): ReviewShowForm
    {
        return (new ReviewShowForm($this->user()))->forRecord($this->route('booking')->getKey().'.'.ReviewShowForm::RECEIVED);
    }
}
