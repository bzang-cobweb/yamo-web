<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Models\User;
use Modules\Auth\Support\AuthChannels;
use Modules\Auth\Support\Masks;

/**
 * « Adresse e-mail » (décision 2026-11-28-formulaires-profil-simplifies) : sans titre ; en sous-titre, l'adresse
 * vérifiée masquée, ou « pas encore vérifiée » ; un seul champ, prérempli par l'adresse non vérifiée. Un code part vers
 * l'adresse saisie : une nouvelle adresse n'est enregistrée qu'une fois le code validé ; l'adresse actuelle non
 * vérifiée renvoyée telle quelle reçoit le code qui la vérifie.
 */
class EmailChangeForm extends Form
{
    public static function name(): string
    {
        return 'auth.profile.email';
    }

    public function fields(): array
    {
        $user = $this->user instanceof User ? $this->user : null;
        $unverified = $user !== null && $user->email !== null && $user->email_verified_at === null;

        return [
            Field::email('email')
                ->label(__('auth::user.email'))
                ->help(__('auth::form.email.help'))
                ->default($unverified ? $user->email : null)
                ->required()
                ->rules(['max:255']),
        ];
    }

    /**
     * Le titre de la page (décision 2026-11-28-profil-pages).
     */
    public function navigationTitle(): string
    {
        return __('auth::mobile.profile.email');
    }

    /**
     * L'adresse vérifiée, masquée (décision 2026-11-27-email-telephone-masques) ; non vérifiée, un avertissement ; sans
     * adresse, rien.
     */
    public function subtitle(): ?string
    {
        if (! $this->user instanceof User || $this->user->email === null) {
            return null;
        }

        if ($this->user->email_verified_at === null) {
            return __('auth::form.email.not_verified_subtitle');
        }

        return Masks::email($this->user->email);
    }

    /**
     * L'app envoie le formulaire à `api.v1.auth.me.email.store`
     * (décision 2026-11-17-formulaires-profil-generiques).
     */
    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me.email.store', SuccessAction::PROFILE, __('auth::mobile.profile.emailSaved'));
    }

    public function submitLabel(): string
    {
        return __('auth::form.confirm');
    }

    /**
     * Un compte connecté, si le canal est actif dans l'application.
     */
    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user !== null && AuthChannels::email();
    }
}
