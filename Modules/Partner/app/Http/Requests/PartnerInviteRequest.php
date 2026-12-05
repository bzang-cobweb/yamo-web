<?php

namespace Modules\Partner\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Partner\Forms\PartnerInviteForm;

/**
 * « Inviter un membre », validé par le formulaire `partner.invite` (décision 2026-12-05-invitations-partenaire) ; les
 * droits sont vérifiés sur la route (`PartnerPolicy::manageMembers()`).
 */
class PartnerInviteRequest extends FormBackedRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function form(): PartnerInviteForm
    {
        return new PartnerInviteForm($this->user());
    }
}
