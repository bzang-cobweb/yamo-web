<?php

namespace Modules\Auth\Http\Requests;

use Bza\Form\Http\Requests\FormBackedRequest;
use Modules\Auth\Forms\RegisterStartForm;

/**
 * Un identifiant seul, pour recevoir un code : le départ de l'inscription, et la connexion par code de « Bon retour »
 * (décision 2026-11-30-connexion-et-inscription-separees). Règles du formulaire `auth.register.start`.
 */
class RegisterStartRequest extends FormBackedRequest
{
    /**
     * Route publique, limitée en fréquence.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function form(): RegisterStartForm
    {
        return new RegisterStartForm;
    }
}
