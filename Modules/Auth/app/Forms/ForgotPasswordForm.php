<?php

namespace Modules\Auth\Forms;

use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Forms\Concerns\HasIdentifierField;
use Modules\Auth\Support\AuthChannels;

/**
 * Mot de passe oublié, première étape : l'e-mail ou le téléphone du compte. Un code
 * y part si un compte correspond ; la réponse est la même dans tous les cas.
 */
class ForgotPasswordForm extends Form
{
    use HasIdentifierField;

    public static function name(): string
    {
        return 'auth.password.forgot';
    }

    public function fields(): array
    {
        return [
            // Sans libellé, comme à la connexion (décision 2026-11-30-connexion-et-inscription-separees).
            ...$this->identifierFields(hideLabels: true),
        ];
    }

    public function title(): string
    {
        return __('auth::form.password_forgot.title');
    }

    public function subtitle(): string
    {
        return match (true) {
            AuthChannels::both() => __('auth::form.password_forgot.subtitle'),
            AuthChannels::email() => __('auth::form.password_forgot.subtitle_email'),
            default => __('auth::form.password_forgot.subtitle_phone'),
        };
    }

    public function submitLabel(): string
    {
        return __('auth::form.code.send');
    }

    /**
     * Sous le bouton : « Se connecter », retour à la connexion avec l'identifiant saisi (décision
     * 2026-11-30-connexion-et-inscription-separees).
     *
     * @return list<FormAction>
     */
    public function afterSubmit(): array
    {
        return [
            FormAction::link(__('auth::mobile.auth.panel.signIn'))->key('sign-in')->form(LoginForm::name()),
        ];
    }

    /**
     * Dans le panneau de connexion (décision 2026-11-30-connexion-et-inscription-separees) : son titre de barre, le
     * bouton sous les champs, le contenu centré comme « Se connecter ».
     */
    public function navigationTitle(): string
    {
        return __('auth::form.password_forgot.title');
    }

    public function submitInline(): bool
    {
        return true;
    }

    public function titleAlign(): string
    {
        return 'center';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return true;
    }
}
