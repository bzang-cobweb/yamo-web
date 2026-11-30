<?php

namespace Modules\Auth\Forms;

use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Forms\Concerns\HasIdentifierField;

/**
 * S'inscrire, première étape (décision 2026-11-30-connexion-et-inscription-separees) : e-mail ou téléphone. Un code part
 * toujours vers cet identifiant (formulaire `auth.code`), compte connu ou non ; viennent ensuite le mot de passe, puis
 * « Entrez vos informations ». Un identifiant qui a déjà un compte l'apprend après le code. Sous le bouton : « Déjà un
 * compte ? Se connecter ».
 */
class RegisterStartForm extends Form
{
    use HasIdentifierField;

    public static function name(): string
    {
        return 'auth.register.start';
    }

    public function fields(): array
    {
        return $this->identifierFields(hideLabels: true);
    }

    /**
     * @return list<FormAction>
     */
    public function afterSubmit(): array
    {
        return [
            FormAction::link(__('auth::mobile.auth.panel.signIn'))->key('sign-in')->prefix(__('auth::form.register_start.has_account'))
                ->form(LoginForm::name()),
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
        return __('auth::form.register_start.submit');
    }

    public function navigationTitle(): string
    {
        return __('auth::mobile.auth.panel.signUp');
    }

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
