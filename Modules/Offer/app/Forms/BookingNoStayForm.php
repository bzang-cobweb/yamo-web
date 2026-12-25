<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Submission;

/**
 * Dire qu'un séjour n'a pas eu lieu, depuis la page de la réservation (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu) : l'annonceur,
 * « Le client n'est pas venu » ; le client, « Je n'ai pas pu séjourner ». Le panneau d'« Annuler », avec un message obligatoire.
 * Envoyé à `POST /api/v1/bookings/{booking}/no-stay`.
 */
class BookingNoStayForm extends BookingCancelForm
{
    protected const ABILITY = 'declareNoStay';

    public static function name(): string
    {
        return 'offer.booking.no-stay';
    }

    protected function messagePlaceholder(): string
    {
        return (string) __('offer::booking.no_stay.message_placeholder');
    }

    /** Il n'y a plus de paiement à éviter. */
    public function notice(): ?string
    {
        return null;
    }

    public function description(): ?string
    {
        if ($this->editing === null) {
            return null;
        }
        $warning = (string) __('offer::booking.no_stay.warning', ['app' => (string) config('app.name')]);

        return $this->byHost() ? $warning : $warning."\n\n".__('offer::booking.no_stay.report_hint');
    }

    public function submitLabel(): string
    {
        return (string) __('offer::booking.no_stay.buttons.'.($this->byHost() ? 'host' : 'guest'));
    }

    public function submission(): ?Submission
    {
        return $this->editing === null ? null : Submission::toRoute(
            'api.v1.bookings.no-stay',
            SuccessAction::BACK,
            (string) __('offer::booking.no_stay.done'),
            destructive: true,
            parameters: ['booking' => $this->editing->getKey()],
        );
    }
}
