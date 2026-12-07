<?php

namespace Modules\Offer\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Offer\Forms\BookingRateMemberForm;

/**
 * La note d'un membre, validée par le formulaire `offer.booking.rate-member` : la note obligatoire, le commentaire
 * facultatif. Le droit est vérifié par la route (`rateMember`).
 */
class MemberRatingRequest extends FormBackedRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function form(): BookingRateMemberForm
    {
        return new BookingRateMemberForm($this->user());
    }
}
