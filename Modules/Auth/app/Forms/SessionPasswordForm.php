<?php

namespace Modules\Auth\Forms;

use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Forms\Concerns\ReadsChallenge;

/**
 * L'étape du mot de passe d'un compte qui en a un (`mode: sign-in`), après le code (décision
 * 2026-11-28-connexion-panneau). L'app l'envoie à `POST /auth/session` avec le défi ; « Mot de passe oublié ? », servi
 * sous le formulaire (décision 2026-11-28-actions-sous-formulaire), ouvre `auth.session.new-password?reset=1`, envoyé
 * avec `reset: true`.
 */
class SessionPasswordForm extends Form
{
    use ReadsChallenge;

    public static function name(): string
    {
        return 'auth.session.password';
    }

    public function fields(): array
    {
        return [
            // Sans libellé affiché, le libellé en placeholder, comme l'identifiant de la connexion (décision
            // 2026-11-29-mot-de-passe-sans-libelle).
            Field::password('password')->label(__('auth::user.password'))->hideLabel()->placeholder(__('auth::user.password'))
                ->required()->rules(['string', 'max:255']),
        ];
    }

    /**
     * Le titre de contenu, remis (décision 2026-11-30-connexion-en-haut-a-gauche).
     */
    public function title(): string
    {
        return __('auth::form.session.password.title');
    }

    /**
     * Titre et liens centrés (décision 2026-11-30-mot-de-passe-centre).
     */
    public function titleAlign(): string
    {
        return 'center';
    }

    /**
     * Dans le panneau de connexion, le bouton sous les champs (décision 2026-11-28-bouton-dans-le-contenu).
     */
    public function submitInline(): bool
    {
        return true;
    }

    /**
     * L'en-tête du panneau de connexion.
     */
    public function navigationTitle(): string
    {
        return __('auth::mobile.auth.panel.signIn');
    }

    /**
     * « Mot de passe oublié ? » : le formulaire du nouveau mot de passe, au même défi, à la place de celui-ci. Sans défi
     * lisible, rien.
     */
    public function afterSubmit(): array
    {
        $challenge = $this->challenge();

        if ($challenge === null) {
            return [];
        }

        return [
            FormAction::link(__('auth::mobile.auth.forgotPassword'))->key('forgot-password')
                ->form(SessionNewPasswordForm::name(), ['challenge' => $challenge->challenge, 'reset' => 1]),
        ];
    }

    public function submitLabel(): string
    {
        return __('auth::form.session.password.submit');
    }

    /**
     * Public : c'est le formulaire qu'on remplit avant d'être connecté.
     */
    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return true;
    }
}
