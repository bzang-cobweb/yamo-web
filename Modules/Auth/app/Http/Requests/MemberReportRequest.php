<?php

namespace Modules\Auth\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Auth\Forms\MemberReportForm;

/** Un signalement de membre, validé par le formulaire `member.report` : un motif, un message facultatif. */
class MemberReportRequest extends FormBackedRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function form(): MemberReportForm
    {
        return new MemberReportForm($this->user());
    }
}
