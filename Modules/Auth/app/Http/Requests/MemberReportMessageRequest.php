<?php

namespace Modules\Auth\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Auth\Forms\MemberReportMessageForm;

/** Un message de l'auteur d'un signalement à l'équipe, validé par le formulaire `member.report.message`. */
class MemberReportMessageRequest extends FormBackedRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function form(): MemberReportMessageForm
    {
        return new MemberReportMessageForm($this->user());
    }
}
