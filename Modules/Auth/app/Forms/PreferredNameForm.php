<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Validation\Rule;
use Modules\Auth\Models\User;

/**
 * « Nom d'utilisateur » (ex-« Prénom d'usage », décision 2026-11-29-nom-d-utilisateur), dans « Informations personnelles » (`PATCH /api/v1/auth/me/preferred-name`, décision
 * 2026-11-28-menu-profil-ligne) : le seul pseudonyme (`users.name`, unique), facultatif ; vide, l'actuel est gardé.
 */
class PreferredNameForm extends Form
{
    public static function name(): string
    {
        return 'auth.profile.preferred-name';
    }

    /**
     * Le pseudonyme, prérempli : facultatif (vide, il ne change pas), unique parmi les comptes, même en attente de
     * suppression ; 30 caractères au plus. Repris par « Mes informations » (`PersonalInfoForm`).
     */
    public static function nameField(?User $user): Field
    {
        return Field::text('name')
            ->label(__('auth::user.name'))
            ->default($user?->name)
            ->maxLength(User::NAME_MAX_LENGTH)
            ->rules([Rule::unique(User::class, 'name')->ignore($user?->getKey())]);
    }

    /**
     * Le champ sans libellé affiché ; « Nom d'utilisateur » en placeholder (décision 2026-11-29-nom-d-utilisateur).
     */
    public function fields(): array
    {
        return [
            self::nameField($this->user instanceof User ? $this->user : null)
                ->hideLabel()
                ->placeholder(__('auth::mobile.profile.preferredName')),
        ];
    }

    /**
     * Le titre de la page, dans la barre du haut : un titre de navigation, sans titre de contenu, pour que le sous-titre
     * reste en gris sous la barre (décision 2026-11-29-nom-d-utilisateur), comme l'e-mail.
     */
    public function navigationTitle(): string
    {
        return __('auth::mobile.profile.preferredName');
    }

    /**
     * À qui le nom se montre (décision 2026-11-29-prenom-d-usage-sous-titre).
     */
    public function subtitle(): string
    {
        return __('auth::form.preferred_name.subtitle');
    }

    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me.preferred-name.update', SuccessAction::BACK, __('auth::mobile.profile.saved'));
    }

    public function submitLabel(): string
    {
        return __('auth::form.confirm');
    }
}
