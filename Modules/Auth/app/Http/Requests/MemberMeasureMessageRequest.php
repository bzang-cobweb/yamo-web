<?php

namespace Modules\Auth\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Auth\Forms\MemberMeasureMessageForm;

/** Un message du membre visé par une mesure, validé par le formulaire `member.measure.message`. */
class MemberMeasureMessageRequest extends FormBackedRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function form(): MemberMeasureMessageForm
    {
        return new MemberMeasureMessageForm($this->user());
    }
}
