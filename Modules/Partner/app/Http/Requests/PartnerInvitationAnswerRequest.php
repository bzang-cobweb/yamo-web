<?php

namespace Modules\Partner\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Partner\Forms\PartnerInvitationAnswerForm;

/** La réponse à une invitation : `accept` ou `decline` (décision 2026-12-05-invitations-partenaire). */
class PartnerInvitationAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['answer' => ['required', 'string', Rule::in([PartnerInvitationAnswerForm::ACCEPT, PartnerInvitationAnswerForm::DECLINE])]];
    }
}
