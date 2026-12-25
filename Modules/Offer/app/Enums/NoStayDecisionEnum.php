<?php

namespace Modules\Offer\Enums;

/** Ce que l'équipe décide d'un séjour déclaré « n'a pas eu lieu » et contesté (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu). */
enum NoStayDecisionEnum: string
{
    /** Il n'a pas eu lieu : la réservation reste annulée. */
    case CONFIRMED = 'confirmed';

    /** Il a eu lieu : la réservation redevient acceptée, ou terminée. */
    case RESTORED = 'restored';

    public function label(): string
    {
        return (string) __('offer::booking.no_stay.decisions.'.$this->value);
    }

    /** L'étape écrite dans le fil de la réservation. */
    public function step(): string
    {
        return 'no_stay_'.$this->value;
    }
}
