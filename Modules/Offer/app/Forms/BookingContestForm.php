<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Submission;

/**
 * Contester qu'un séjour n'a pas eu lieu, une fois, avec un message obligatoire (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
 * Envoyé à `POST /api/v1/bookings/{booking}/contest`.
 */
class BookingContestForm extends BookingCancelForm
{
    protected const ABILITY = 'contestNoStay';

    public static function name(): string
    {
        return 'offer.booking.contest';
    }

    protected function messagePlaceholder(): string
    {
        return (string) __('offer::booking.no_stay.contest_placeholder');
    }

    public function notice(): ?string
    {
        return null;
    }

    public function description(): ?string
    {
        return $this->editing === null ? null : (string) __('offer::booking.no_stay.contest_note', ['app' => (string) config('app.name')]);
    }

    public function submitLabel(): string
    {
        return (string) __('offer::booking.no_stay.contest');
    }

    public function submission(): ?Submission
    {
        return $this->editing === null ? null : Submission::toRoute(
            'api.v1.bookings.contest',
            SuccessAction::BACK,
            (string) __('offer::booking.no_stay.contest_done'),
            parameters: ['booking' => $this->editing->getKey()],
        );
    }
}
