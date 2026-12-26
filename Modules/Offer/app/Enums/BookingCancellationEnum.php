<?php

namespace Modules\Offer\Enums;

use Modules\Offer\Services\BookingService;

/**
 * Pourquoi une réservation est annulée : par le client, par l'annonceur, ou par Stay. La même annulation et le même évènement
 * (`BookingCancelled`) pour tous ; seul change ce qui est dit, et à qui.
 */
enum BookingCancellationEnum: string
{
    /** Le client annule la sienne : l'annonceur est prévenu. */
    case GUEST = 'guest';

    /** L'annonceur annule une réservation acceptée : le client est prévenu (contrat 2026-12-25-annulation-tardive). */
    case HOST = 'host';

    /** L'équipe a fermé le compte d'un des deux : l'autre est prévenu. */
    case ACCOUNT_CLOSED = 'account_closed';

    /** Un des deux a supprimé son compte : l'autre est prévenu. */
    case ACCOUNT_DELETED = 'account_deleted';

    /** L'équipe a suspendu un des deux : l'autre est prévenu, sans un mot sur la suspension. */
    case ACCOUNT_SUSPENDED = 'account_suspended';

    /** L'équipe a désactivé l'annonce : le client est prévenu, sans un mot sur la règle enfreinte. */
    case OFFER_DEACTIVATED = 'offer_deactivated';

    /** L'annonceur dit que le client n'est pas venu : le client est prévenu (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu). */
    case GUEST_ABSENT = 'guest_absent';

    /** Le client dit qu'il n'a pas pu séjourner : l'annonceur est prévenu. */
    case NO_ACCESS = 'no_access';

    /** Par un des deux membres, et non par Stay. */
    public function byMember(): bool
    {
        return in_array($this, [self::GUEST, self::HOST, self::GUEST_ABSENT, self::NO_ACCESS], true);
    }

    /** Par l'annonceur : le client est prévenu, et non l'inverse. */
    public function byHost(): bool
    {
        return $this === self::HOST || $this === self::GUEST_ABSENT;
    }

    /** Le séjour n'a pas eu lieu, dit une fois commencé : jamais tardive, et l'autre peut contester. */
    public function isNoStay(): bool
    {
        return $this === self::GUEST_ABSENT || $this === self::NO_ACCESS;
    }

    /** La clé de ses textes : d'une visite, le client n'a pas pu « visiter », et aucune nuit ne se libère. */
    public function textKeyFor(BookingTypeEnum $type): string
    {
        return $this === self::NO_ACCESS && $type === BookingTypeEnum::VISIT ? 'no_access_visit' : $this->value;
    }

    /** Qui a annulé et pourquoi, au back-office. */
    public function label(BookingTypeEnum $type): string
    {
        return (string) __('offer::booking.cancellation_reasons.'.$this->textKeyFor($type), ['app' => (string) config('app.name')]);
    }

    /** L'étape écrite dans le fil de la réservation. */
    public function step(): string
    {
        return match ($this) {
            self::GUEST, self::HOST => 'cancelled',
            self::GUEST_ABSENT, self::NO_ACCESS => $this->value,
            self::ACCOUNT_DELETED => BookingService::ACCOUNT_DELETED,
            default => BookingService::TEAM_CANCELLED,
        };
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
            self::GUEST, self::HOST, self::GUEST_ABSENT, self::NO_ACCESS, self::ACCOUNT_CLOSED => 'team_cancelled.text',
        };
    }
}
