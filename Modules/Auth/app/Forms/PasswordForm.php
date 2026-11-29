<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Validation\Rules\Password;

/**
 * Changer son mot de passe, depuis le profil de l'app mobile
 * (`PUT /api/v1/auth/me/password`) : l'ancien, le nouveau et sa confirmation. Un compte connecté a toujours un mot de
 * passe : la connexion en fait choisir un à qui n'en a pas (décision 2026-11-29-mot-de-passe-toujours-renseigne).
 */
class PasswordForm extends Form
{
    public static function name(): string
    {
        return 'auth.profile.password';
    }

    public function fields(): array
    {
        return [
            // `current_password` vise le garde de la requête : sanctum sur l'API.
            Field::password('current_password')
                ->label(__('auth::user.current_password'))
                ->required()
                ->rules(['current_password']),
            Field::password('password')
                ->label(__('auth::user.new_password'))
                ->help(__('auth::form.password.help'))
                ->required()
                ->rules([Password::defaults(), 'confirmed', 'different:current_password']),
            Field::password('password_confirmation')
                ->label(__('auth::user.password_confirmation'))
                ->required(),
        ];
    }

    /**
     * Le titre de la page (décision 2026-11-28-profil-pages).
     */
    public function navigationTitle(): string
    {
        return __('auth::form.password.page_title');
    }

    /**
     * L'app envoie le formulaire à `api.v1.auth.me.password.update`
     * (décision 2026-11-17-formulaires-profil-generiques).
     */
    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me.password.update', SuccessAction::PROFILE, __('auth::mobile.profile.passwordSaved'));
    }

    public function submitLabel(): string
    {
        // Sans titre, « Confirmer » (décision 2026-11-28-formulaires-profil-simplifies).
        return __('auth::form.confirm');
    }
}
