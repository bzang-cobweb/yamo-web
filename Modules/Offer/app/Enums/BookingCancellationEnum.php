<?php

namespace Modules\Offer\Enums;

use Modules\Offer\Services\BookingService;

/**
 * Pourquoi une réservation est annulée : par le client, ou par Stay. La même annulation et le même évènement
 * (`BookingCancelled`) pour tous ; seul change ce qui est dit, et à qui.
 */
enum BookingCancellationEnum: string
{
    /** Le client annule la sienne : l'annonceur est prévenu. */
    case GUEST = 'guest';

    /** L'équipe a fermé le compte d'un des deux : l'autre est prévenu. */
    case ACCOUNT_CLOSED = 'account_closed';

    /** Un des deux a supprimé son compte : l'autre est prévenu. */
    case ACCOUNT_DELETED = 'account_deleted';

    /** L'équipe a suspendu un des deux : l'autre est prévenu, sans un mot sur la suspension. */
    case ACCOUNT_SUSPENDED = 'account_suspended';

    /** L'équipe a désactivé l'annonce : le client est prévenu, sans un mot sur la règle enfreinte. */
    case OFFER_DEACTIVATED = 'offer_deactivated';

    /** L'étape écrite dans le fil de la réservation. */
    public function step(): string
    {
        return match ($this) {
            self::GUEST => 'cancelled',
            self::ACCOUNT_DELETED => BookingService::ACCOUNT_DELETED,
            default => BookingService::TEAM_CANCELLED,
        };
    }

    /** Le texte pour le membre à cause de qui Stay annule, composé quand il lit le fil. */
    public function ownTextKey(): string
    {
        return 'cancelled_because_of_you.'.$this->value;
    }

    public function subjectKey(): string
    {
        return $this === self::ACCOUNT_DELETED ? 'account_deleted.subject' : 'team_cancelled.subject';
    }

    /** Le texte pour l'autre membre ; acceptée, le client lit aussi de ne rien verser. */
    public function textKey(bool $toGuest, bool $accepted): string
    {
        $reader = match (true) {
            ! $toGuest => 'host',
            $accepted => 'guest_accepted',
            default => 'guest',
        };

        return match ($this) {
            self::ACCOUNT_DELETED => 'account_deleted.'.$reader,
            self::ACCOUNT_SUSPENDED => 'team_unavailable.'.$reader,
            self::OFFER_DEACTIVATED => 'team_offer_removed.'.$reader,
            self::GUEST, self::ACCOUNT_CLOSED => 'team_cancelled.text',
        };
    }
}
