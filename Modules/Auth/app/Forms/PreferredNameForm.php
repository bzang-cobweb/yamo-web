<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Validation\Rule;
use Modules\Auth\Models\User;

/**
 * « Prénom d'usage », dans « Informations personnelles » (`PATCH /api/v1/auth/me/preferred-name`, décision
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
     * suppression. Repris par « Mes informations » (`PersonalInfoForm`).
     */
    public static function nameField(?User $user): Field
    {
        return Field::text('name')
            ->label(__('auth::user.name'))
            ->default($user?->name)
            ->maxLength(255)
            ->rules([Rule::unique(User::class, 'name')->ignore($user?->getKey())]);
    }

    public function fields(): array
    {
        return [self::nameField($this->user instanceof User ? $this->user : null)];
    }

    public function title(): string
    {
        return __('auth::mobile.profile.preferredName');
    }

    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me.preferred-name.update', SuccessAction::PROFILE, __('auth::mobile.profile.saved'));
    }

    public function submitLabel(): string
    {
        return __('auth::form.confirm');
    }
}
