<?php

namespace Modules\Auth\Forms;

use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Forms\Concerns\HasIdentifierField;

/**
 * Se connecter (décision 2026-11-30-connexion-et-inscription-separees) : e-mail ou téléphone (l'indicatif du pays courant
 * d'office, tous les pays proposés) et mot de passe, sur la même page, sans code. Sous le bouton : « Mot de passe
 * oublié ? » et « Pas encore de compte ? S'inscrire ».
 */
class LoginForm extends Form
{
    use HasIdentifierField;

    public static function name(): string
    {
        return 'auth.login';
    }

    public function fields(): array
    {
        return [
            ...$this->identifierFields(hideLabels: true),
            // Sans libellé, comme l'identifiant (décision 2026-11-29-mot-de-passe-sans-libelle).
            Field::password('password')->label(__('auth::user.password'))->hideLabel()->placeholder(__('auth::user.password'))
                ->required()->rules(['string', 'max:255']),
        ];
    }

    /**
     * « Mot de passe oublié ? », puis le bouton « S'inscrire » : chacun ouvre sa page dans le panneau.
     *
     * @return list<FormAction>
     */
    public function afterSubmit(): array
    {
        return [
            FormAction::link(__('auth::mobile.auth.forgotPassword'))->key('forgot-password')->form(ForgotPasswordForm::name()),
            FormAction::button(__('auth::mobile.auth.panel.signUp'))->key('sign-up')->spaced()->form(RegisterStartForm::name()),
        ];
    }

    /**
     * Dans le panneau de connexion, le bouton sous les champs (décision 2026-11-28-bouton-dans-le-contenu).
     */
    public function submitInline(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return __('auth::form.login.submit');
    }

    /**
     * Le titre du panneau, au-dessus du formulaire (décisions 2026-11-30-titre-du-panneau-de-connexion,
     * 2026-11-30-connexion-et-inscription-separees).
     */
    public function navigationTitle(): string
    {
        return __('auth::form.login.title');
    }

    /**
     * Titre, sous-titre et notes centrés, comme toute l'étape du panneau de connexion (décision
     * 2026-11-28-formulaire-sans-bouton).
     */
    public function titleAlign(): string
    {
        return 'center';
    }

    /**
     * Public : c'est le formulaire qu'on remplit avant d'être connecté.
     */
    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return true;
    }
}
