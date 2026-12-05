<?php

namespace Modules\Partner\Forms;

/** Refuser l'invitation à rejoindre un partenaire, comme on l'accepte (décision 2026-12-05-invitations-partenaire). */
class PartnerInvitationDeclineForm extends PartnerInvitationAnswerForm
{
    public static function name(): string
    {
        return 'partner.invitation.decline';
    }

    protected function answer(): string
    {
        return self::DECLINE;
    }
}
