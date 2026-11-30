<?php

namespace Modules\Auth\Forms;

use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Validation\Rules\Password;
use Modules\Auth\Enums\VerificationPurpose;
use Modules\Auth\Forms\Concerns\ReadsChallenge;

/**
 * Choisir un mot de passe à l'étape du mot de passe, après le code (décision 2026-11-28-connexion-panneau) : nouveau
 * compte (`mode: register`), compte sans mot de passe (`create`), ou mot de passe oublié (`sign-in` avec
 * `reset: true`, servi par `?reset=1` dans le champ caché `reset`, décision 2026-11-28-actions-sous-formulaire). L'app
 * l'envoie à `POST /auth/session` avec le défi et les valeurs.
 */
class SessionNewPasswordForm extends Form
{
    use ReadsChallenge;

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
            // « Mot de passe oublié ? » : l'app le renvoie avec les valeurs.
            Field::hidden('reset')->default(request()->boolean('reset')),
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
     * « Mot de passe oublié ? » (`?reset=1`) : titre et liens centrés, comme le mot de passe d'où il vient (décision
     * 2026-11-30-mot-de-passe-oublie-centre). Sinon à gauche (décision 2026-11-30-connexion-en-haut-a-gauche).
     */
    public function titleAlign(): string
    {
        return request()->boolean('reset') ? 'center' : 'start';
    }

    /**
     * Dans le panneau de connexion, le bouton sous les champs (décision 2026-11-28-bouton-dans-le-contenu).
     */
    public function submitInline(): bool
    {
        return true;
    }

    /**
     * L'en-tête du panneau de connexion : « S'inscrire » pour un nouveau compte, sinon « Se connecter ».
     */
    public function navigationTitle(): string
    {
        if ($this->challenge()?->purpose === VerificationPurpose::REGISTER) {
            return __('auth::mobile.auth.panel.signUp');
        }

        return __('auth::mobile.auth.panel.signIn');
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
