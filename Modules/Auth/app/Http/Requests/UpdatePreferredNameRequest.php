<?php

namespace Modules\Auth\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Auth\Forms\PreferredNameForm;
use Modules\Auth\Models\User;

/**
 * Modifier son pseudonyme. Règles et libellés : ceux du formulaire `PreferredNameForm`.
 */
class UpdatePreferredNameRequest extends FormBackedRequest
{
    /**
     * Même capacité que la garde de la route (`can:updateMe`).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('updateMe', User::class) ?? false;
    }

    protected function form(): PreferredNameForm
    {
        return new PreferredNameForm($this->user());
    }
}
