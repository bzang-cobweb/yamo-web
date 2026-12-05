<?php

namespace Modules\Partner\Enums;

/**
 * Le statut d'une invitation à rejoindre un partenaire (décision 2026-12-05-invitations-partenaire). « Expirée » n'est
 * pas enregistrée : une invitation en attente dont la date est passée (`PartnerInvitation::isOpen()`).
 */
enum PartnerInvitationStatusEnum: string
{
    case PENDING = 'pending';
    case ACCEPTED = 'accepted';
    case DECLINED = 'declined';
    case CANCELLED = 'cancelled';
}
