<?php

namespace Modules\Partner\Forms;

/**
 * Un membre d'un partenaire, ouvert depuis le fil du partenaire (une personne touchée) : le même panneau que depuis la
 * liste des membres (photo, « Depuis le … », téléphone, e-mail), sans « Attribuer / Retirer rôle administrateur » ni
 * « Retirer membre » (décision 2026-12-14-fil-partenaire-panneau-membre).
 */
final class PartnerMemberCardForm extends PartnerMemberForm
{
    public static function name(): string
    {
        return 'partner.member.card';
    }

    protected function withActions(): bool
    {
        return false;
    }
}
