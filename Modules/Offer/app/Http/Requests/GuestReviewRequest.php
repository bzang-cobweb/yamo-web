<?php

namespace Modules\Offer\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Offer\Forms\BookingReviewGuestForm;

/**
 * La note d'un membre, validée par le formulaire `offer.booking.review-guest` : la note obligatoire, le commentaire
 * facultatif. Le droit est vérifié par la route (`reviewGuest`).
 */
class GuestReviewRequest extends FormBackedRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function form(): BookingReviewGuestForm
    {
        return new BookingReviewGuestForm($this->user());
    }
}
