<?php

namespace Modules\Auth\Forms\Concerns;

use Bza\Form\Support\Field;
use Modules\Auth\Support\AuthChannels;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Location\Support\CurrentCountry;

/**
 * Identifiant du compte (connexion, mot de passe oublié), selon les canaux de
 * l'application :
 * - l'e-mail seul : un champ e-mail (clavier e-mail) ;
 * - le téléphone seul : le pays et le numéro sur une ligne (`phone`, `phone_country`) ;
 * - les deux : un sélecteur « E-mail | Téléphone » (`channel`) et le seul champ choisi
 *   (décision 2026-11-20-pays-unique-identifiant-double).
 */
trait HasIdentifierField
{
    /**
     * `$hideLabels` : le sélecteur, l'e-mail et le téléphone sans libellé affiché, le libellé des deux champs passé en
     * indication dans le champ
     * (panneau de connexion, décision 2026-11-28-connexion-champs-sans-libelle) ; il reste celui des messages d'erreur.
     *
     * @return list<Field>
     */
    protected function identifierFields(bool $hideLabels = false): array
    {
        $email = Field::email('email')->label(__('auth::user.email'))->required()->rules(['max:255']);
        $phone = Field::phone('phone')->label(__('auth::user.phone'))->options(PhoneNumbers::countryOptions())->required()
            // Le pays courant d'office (décision 2026-11-18-espace-pays).
            ->default(['country' => CurrentCountry::get()?->code, 'number' => null]);

        if ($hideLabels) {
            $email->hideLabel()->placeholder(__('auth::user.email'));
            $phone->hideLabel()->placeholder(__('auth::user.phone'));
        }

        if (! AuthChannels::both()) {
            return [AuthChannels::email() ? $email : $phone];
        }

        $channel = Field::segmented('channel')
            ->label(__('auth::user.identifier'))
            ->options(['email' => __('auth::user.channel_email'), 'phone' => __('auth::user.channel_phone')])
            ->default('email')
            ->required()
            // Ses options disent déjà ce qu'il choisit.
            ->hideLabel($hideLabels);

        return [
            $channel,
            $email->visibleWhen('channel', 'email'),
            $phone->visibleWhen('channel', 'phone'),
        ];
    }
}
