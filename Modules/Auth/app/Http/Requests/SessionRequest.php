<?php

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Le mot de passe choisi après le code de l'inscription (`POST /auth/session`). Il est validé ensuite par le service,
 * avec les règles du formulaire (`auth.session.new-password`), que seul le défi désigne.
 */
class SessionRequest extends FormRequest
{
    /**
     * Route publique, limitée en fréquence (`throttle:auth-login`) ; le défi validé par un code fait foi.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            /** Le défi dont le code vient d'être validé. */
            'challenge' => ['required', 'uuid'],
            'password' => ['required', 'string', 'max:255'],
            /** La confirmation du mot de passe choisi. */
            'password_confirmation' => ['nullable', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
