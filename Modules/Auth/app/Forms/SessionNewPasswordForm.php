<?php

namespace Modules\Auth\Forms;

use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Validation\Rules\Password;

/**
 * Choisir un mot de passe après le code de l'inscription (décisions 2026-11-28-connexion-panneau,
 * 2026-11-30-connexion-et-inscription-separees) : nouveau compte (`mode: register`) ou compte sans mot de passe
 * (`create`). L'app l'envoie à `POST /auth/session` avec le défi et les valeurs. Le mot de passe oublié a sa page
 * (`auth.password.forgot`, puis `auth.password.reset`).
 */
class SessionNewPasswordForm extends Form
{
    public static function name(): string
    {
        return 'auth.session.new-password';
    }

    public function fields(): array
    {
        return [
            Field::password('password')
                ->label(__('auth::user.password'))
                ->help(__('auth::form.password.help'))
                ->required()
                ->rules([Password::defaults(), 'confirmed']),
            Field::password('password_confirmation')->label(__('auth::user.password_confirmation_plain'))->required(),
        ];
    }

    /**
     * Le titre de contenu, remis (décision 2026-11-30-connexion-en-haut-a-gauche).
     */
    public function title(): string
    {
        return __('auth::form.session.new_password.title');
    }

    /**
     * Dans le panneau de connexion, le bouton sous les champs (décision 2026-11-28-bouton-dans-le-contenu).
     */
    public function submitInline(): bool
    {
        return true;
    }

    /**
     * L'en-tête du panneau de connexion : « S'inscrire ».
     */
    public function navigationTitle(): string
    {
        // Atteint seulement depuis « S'inscrire », nouveau compte ou compte sans mot de passe (décision
        // 2026-11-30-connexion-et-inscription-separees).
        return __('auth::mobile.auth.panel.signUp');
    }

    public function submitLabel(): string
    {
        return __('auth::form.session.new_password.submit');
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return true;
    }
}
