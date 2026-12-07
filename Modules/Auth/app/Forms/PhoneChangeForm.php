<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Models\User;
use Modules\Auth\Services\PhoneChangeService;
use Modules\Auth\Support\AuthChannels;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Auth\Support\ProofNotice;
use Modules\Location\Support\CurrentCountry;

/**
 * « Numéro de téléphone » : ajouter, changer ou vérifier son numéro principal, ouvert depuis le lien du même nom, comme
 * l'e-mail (décision 2026-11-29-numero-et-numeros-supplementaires). En sous-titre, le numéro vérifié masqué, ou « pas
 * encore vérifié » ; un seul champ, toujours vide (décision 2026-11-29-numero-champ-vide). Le numéro est enregistré tout
 * de suite, non vérifié, puis un code part vers lui pour le vérifier (décision 2026-11-28-numero-enregistre-avant-le-code) ;
 * le numéro actuel non vérifié, saisi de nouveau, reçoit le code qui le vérifie.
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
        $defaultCountry = CurrentCountry::get()?->code ?? $user?->phoneCountry?->code ?? $user?->residenceAddress()?->country?->code;
        // Le champ toujours vide : le numéro actuel n'y est jamais montré (décision 2026-11-29-numero-champ-vide).
        $default = ['country' => $defaultCountry, 'number' => null];

        return [
            Field::phone('phone')
                // Sans numéro principal : « Numéro » ; sinon « Nouveau numéro ».
                ->label($user?->phone === null ? __('auth::phones.form.phone') : __('auth::user.new_phone'))
                ->help(__('auth::phones.form.help'))
                ->options($options)
                ->default($default)
                ->required(),
        ];
    }

    /**
     * Le titre de la page (décision 2026-11-28-profil-pages).
     */
    public function navigationTitle(): string
    {
        return __('auth::mobile.profile.phone');
    }

    /**
     * Où part le premier code, celui du titulaire (décisions 2026-11-29-changement-numero-securise et
     * 2026-11-29-sous-titres-des-codes) : « Un code de confirmation sera envoyé par SMS au numéro actuel » (vérifié),
     * sinon « … à l'adresse e-mail actuelle » (vérifiée), destination masquée ; sans l'un ni l'autre, rien.
     */
    public function subtitle(): ?string
    {
        if (! $this->user instanceof User) {
            return null;
        }

        return ProofNotice::for(PhoneChangeService::holderProof($this->user));
    }

    /**
     * Le numéro actuel non vérifié : « Ce numéro n'est pas encore vérifié. » en note (décision
     * 2026-11-29-notes-non-verifie).
     */
    public function notice(): ?string
    {
        if (! $this->user instanceof User || $this->user->phone === null || $this->user->phone_verified_at !== null) {
            return null;
        }

        return __('auth::form.phone.not_verified_notice');
    }

    /**
     * L'app envoie le formulaire à `api.v1.auth.me.phone.store`
     * (décision 2026-11-17-formulaires-profil-generiques), puis revient au menu, d'où il est ouvert.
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
