<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Models\User;
use Modules\Auth\Support\AuthChannels;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Location\Support\CurrentCountry;

/**
 * Ajouter ou changer son numéro principal, depuis sa carte de « Mes numéros » : titre de page « Changer de numéro »,
 * sans sous-titre, le nouveau à saisir (pays + numéro), avec l'aide de l'ajout (décision 2026-11-28-profil-pages). Le
 * numéro est enregistré tout de suite, non vérifié, puis un code part vers lui pour le vérifier (décision
 * 2026-11-28-numero-enregistre-avant-le-code).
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
                ->help(__('auth::phones.form.help'))
                ->options($options)
                ->default(['country' => $defaultCountry, 'number' => null])
                ->required(),
        ];
    }

    /**
     * Le titre de la page (décision 2026-11-28-profil-pages).
     */
    public function navigationTitle(): string
    {
        return __('auth::mobile.profile.changePhone');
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
