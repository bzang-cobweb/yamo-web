<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Models\User;
use Modules\Auth\Services\EmailChangeService;
use Modules\Auth\Support\AuthChannels;
use Modules\Auth\Support\ProofNotice;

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
            // Sans libellé affiché, le libellé en placeholder (décision 2026-11-29-email-sans-libelle).
            Field::email('email')
                ->label(__('auth::user.email'))
                ->hideLabel()
                ->placeholder(__('auth::user.email'))
                // Sans adresse, l'aide est en sous-titre : pas deux fois.
                ->help($user?->email === null ? null : __('auth::form.email.help'))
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
     * Où part le premier code, celui du titulaire (décisions 2026-11-29-changement-email-securise et
     * 2026-11-29-sous-titres-des-codes) : « Un code de confirmation sera envoyé à l'adresse e-mail actuelle » (vérifiée),
     * sinon « … par SMS au numéro actuel » (vérifié), destination masquée ; sans l'un ni l'autre, rien. Sans adresse,
     * l'aide du champ (« Un e-mail vous sera envoyé à cette adresse. »).
     */
    public function subtitle(): ?string
    {
        if (! $this->user instanceof User) {
            return null;
        }

        if ($this->user->email === null) {
            return __('auth::form.email.help');
        }

        return ProofNotice::for(EmailChangeService::holderProof($this->user));
    }

    /**
     * L'adresse actuelle non vérifiée : « Cette adresse e-mail n'est pas encore vérifiée. » en note (décision
     * 2026-11-29-notes-non-verifie).
     */
    public function notice(): ?string
    {
        if (! $this->user instanceof User || $this->user->email === null || $this->user->email_verified_at !== null) {
            return null;
        }

        return __('auth::form.email.not_verified_notice');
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
