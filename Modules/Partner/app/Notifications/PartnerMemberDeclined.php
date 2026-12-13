<?php

namespace Modules\Partner\Notifications;

use Modules\Auth\Models\User;
use Modules\Partner\Models\Partner;

/**
 * Un invité a refusé de rejoindre le partenaire, signalé comme une acceptation (décision
 * 2026-12-13-invitation-refusee-signalee) : dans son fil, « Invitation refusée » et « Jean Mbarga a refusé de rejoindre
 * « Yamo ». », lu par tous les membres ; l'alerte à celui qui l'a invité seulement (sinon le premier administrateur).
 */
class PartnerMemberDeclined extends PartnerMemberJoined
{
    protected const KEY = 'declined';

    /** « Jean Mbarga a refusé de rejoindre « Yamo ». ». */
    public static function body(Partner $partner, string $memberName, ?User $inviter): string
    {
        return (string) __('partner::partner.invitation.declined_body', ['name' => $memberName, 'partner' => (string) $partner->getTranslation('name', app()->getLocale())]);
    }
}
