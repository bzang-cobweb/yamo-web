<?php

namespace Modules\Offer\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Offer\Forms\ReviewReplyForm;

/** La réponse de l'annonceur à un avis, validée par son formulaire (`offer.review.reply`) ; les droits sont sur la route. */
class ReviewReplyRequest extends FormBackedRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function form(): ReviewReplyForm
    {
        return (new ReviewReplyForm($this->user()))->forRecord((string) $this->route('booking')->getKey());
    }
}
