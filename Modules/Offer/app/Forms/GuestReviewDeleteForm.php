<?php

namespace Modules\Offer\Forms;

/**
 * Supprimer son avis sur un client, avec les mêmes textes et les mêmes règles que lui le sien (décision
 * 2027-01-01-annonceur-supprime-son-avis). `?record=` est la réservation.
 */
final class GuestReviewDeleteForm extends ReviewDeleteForm
{
    protected const ABILITY = 'deleteGuestReview';

    protected const ROUTE = 'api.v1.bookings.guest-review.destroy';

    public static function name(): string
    {
        return 'offer.booking.review-guest.delete';
    }
}
