<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Modules\Auth\Models\User;
use Modules\Auth\Models\UserAddress;
use Modules\Location\Models\Country;
use Modules\Location\Support\CurrentCountry;

/**
 * « Adresse de résidence », dans « Informations personnelles » (`PUT /api/v1/auth/me/residence`, décision
 * 2026-11-27-adresse-de-residence) : les champs d'une adresse du compte, sans le destinataire, avec le pays (décision
 * 2026-11-28-residence-avec-pays) : la région dépend du pays choisi et n'apparaît qu'avec lui ; la région (décision
 * 2026-12-07-adresse-pays-region-facultative) et le NPA sont facultatifs.
 * Le pays : tous les pays, même inactifs ; il est celui de l'adresse, jamais enregistré sur le compte
 * (`users.country_id`, décision 2026-11-28-profil-pages).
 * Préremplis par l'adresse de résidence enregistrée, qui est créée ou modifiée.
 */
class ResidenceForm extends Form
{
    public static function name(): string
    {
        return 'auth.profile.residence';
    }

    public function fields(): array
    {
        $residence = $this->residence();
        $address = $residence?->address;
        // Le pays de la résidence, sinon le pays courant (décision 2026-11-18-espace-pays).
        $country = $address?->country ?? CurrentCountry::get();
        $countries = Country::allOptions();

        return [
            Field::select('country_id')
                ->label(__('auth::user.country'))
                ->options($countries)
                ->searchable()
                ->default($country === null ? null : (string) $country->getKey())
                ->required(),
            UserAddressForm::streetField($address),
            Field::text('zip')
                ->label(__('location::address.zip'))
                ->default($address?->zip === '' ? null : $address?->zip)
                ->maxLength(20),
            // Les régions actives de chaque pays, celles du pays choisi seules offertes et acceptées ; affichée
            // une fois un pays choisi. Son nom dans le pays de la résidence, sinon du pays courant (décision
            // 2026-11-25-region-label-partout) : l'app ne change pas le libellé quand le pays change.
            Field::select('region')
                ->label($country instanceof Country ? $country->regionLabel() : __('auth::user.region'))
                ->options(PersonalInfoForm::regionOptions(allCountries: true))
                ->dependsOn('country_id')
                ->visibleWhen('country_id', array_map('strval', array_keys($countries)))
                ->searchable()
                // Facultative (décision 2026-12-07-adresse-pays-region-facultative).
                ->default($address?->region_id === null ? null : (string) $address->region_id),
            UserAddressForm::cityField($address),
            UserAddressForm::indicationField($residence),
        ];
    }

    /**
     * Le titre de la page, dans la barre du haut : un titre de navigation, sans titre de contenu, pour que le sous-titre
     * reste en gris (décision 2026-11-29-residence-sous-titre).
     */
    public function navigationTitle(): string
    {
        return __('auth::residence.title');
    }

    /**
     * Le sous-titre (l'ancienne note) ; plus de note (décision 2026-11-29-residence-sous-titre).
     */
    public function subtitle(): ?string
    {
        return __('auth::residence.subtitle');
    }

    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me.residence.update', SuccessAction::BACK, __('auth::residence.saved'));
    }

    public function submitLabel(): string
    {
        return __('auth::form.save');
    }

    private function residence(): ?UserAddress
    {
        return $this->user instanceof User ? $this->user->residence()->with('address.country')->first() : null;
    }
}
