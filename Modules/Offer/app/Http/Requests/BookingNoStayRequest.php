<?php

namespace Modules\Offer\Http\Requests;

use Modules\Offer\Forms\BookingNoStayForm;

/** Un séjour déclaré « n'a pas eu lieu » : le message seul, obligatoire (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu). */
class BookingNoStayRequest extends BookingCancelRequest
{
    protected const FORM = BookingNoStayForm::class;
}
