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
use Modules\Auth\Support\PhoneNumbers;
use Modules\Location\Support\CurrentCountry;

/**
 * Ajouter ou changer son numéro principal, depuis sa carte de « Numéros de téléphone » : sans titre, l'actuel masqué en
 * sous-titre s'il y en a un (décision 2026-11-28-formulaires-profil-simplifies), le nouveau à saisir (pays + numéro).
 * Un code part vers le nouveau numéro ; rien ne change avant sa validation.
 */
class PhoneChangeForm extends Form
{
    public static function name(): string
    {
        return 'auth.profile.phone';
    }

    public function fields(): array
    {
        $user = $this->user instanceof User ? $this->user : null;
        $options = PhoneNumbers::countryOptions();
        // Le pays courant d'office (décision 2026-11-18-espace-pays).
        $defaultCountry = CurrentCountry::get()?->code ?? $user?->phoneCountry?->code ?? $user?->country?->code;

        return [
            Field::phone('phone')
                ->label(__('auth::user.new_phone'))
                ->options($options)
                ->default(['country' => $defaultCountry, 'number' => null])
                ->required(),
        ];
    }

    /**
     * Le numéro actuel, masqué (décision 2026-11-27-email-telephone-masques) ; sans numéro, rien.
     */
    public function subtitle(): ?string
    {
        return $this->user instanceof User ? Masks::phone($this->user->phone) : null;
    }

    /**
     * L'app envoie le formulaire à `api.v1.auth.me.phone.store`
     * (décision 2026-11-17-formulaires-profil-generiques), puis revient à « Mes numéros », d'où il est ouvert
     * (décision 2026-11-27-plusieurs-numeros).
     */
    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me.phone.store', SuccessAction::BACK, __('auth::mobile.profile.phoneSaved'));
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
        return $user !== null && AuthChannels::phone();
    }
}
