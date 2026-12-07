<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Modules\Auth\Models\User;
use Modules\Auth\Support\PrivacySettings;

/**
 * « Visibilité du profil », dans « Confidentialité » (`PATCH /api/v1/auth/me/privacy/visibility`, décision
 * 2026-11-27-confidentialite) : un choix unique, en boutons radio, parmi tout le monde, les propriétaires, mes contacts,
 * les propriétaires et mes contacts (tout le monde par défaut) ; sa photo ; son lieu sous ses avis (décision
 * 2026-11-30-avis-dans-visibilite).
 */
class ProfileVisibilityForm extends Form
{
    public static function name(): string
    {
        return 'auth.profile.privacy.visibility';
    }

    public function fields(): array
    {
        $settings = $this->user instanceof User ? $this->user->privacySettings() : PrivacySettings::defaults();

        return [
            Field::radio(PrivacySettings::VISIBILITY)
                ->label(__('auth::privacy.visibility.label'))
                ->help(__('auth::privacy.visibility.help'))
                ->options(collect(PrivacySettings::VISIBILITIES)->mapWithKeys(fn (string $value): array => [$value => __('auth::privacy.visibility.options.'.$value, ['app' => config('app.name')])])->all())
                ->default($settings[PrivacySettings::VISIBILITY])
                ->required(),
            // Montrer sa photo de profil aux autres membres (décision 2026-11-29-identifies-et-photo-de-profil).
            Field::switch(PrivacySettings::SHOW_PHOTO)
                ->label(__('auth::privacy.visibility.show_photo'))
                ->help(__('auth::privacy.visibility.show_photo_help'))
                ->default($settings[PrivacySettings::SHOW_PHOTO]),
            // Sa description sur sa page publique (décision 2026-12-07-afficher-ma-description).
            Field::switch(PrivacySettings::SHOW_DESCRIPTION)
                ->label(__('auth::privacy.visibility.show_description'))
                ->help(__('auth::privacy.visibility.show_description_help'))
                ->default($settings[PrivacySettings::SHOW_DESCRIPTION]),
            // Ses biens publiés sur sa page publique (décision 2026-12-07-afficher-mes-biens).
            Field::switch(PrivacySettings::SHOW_OFFERS)
                ->label(__('auth::privacy.visibility.show_offers'))
                ->help(__('auth::privacy.visibility.show_offers_help'))
                ->default($settings[PrivacySettings::SHOW_OFFERS]),
            // Son lieu sous ses avis, venu de l'ancienne page « Avis » (décision 2026-11-30-avis-dans-visibilite).
            Field::switch(PrivacySettings::REVIEW_LOCATION)
                ->label(__('auth::privacy.reviews.label'))
                ->help(__('auth::privacy.reviews.help'))
                ->default($settings[PrivacySettings::REVIEW_LOCATION]),
        ];
    }

    public function title(): string
    {
        return __('auth::privacy.visibility.title');
    }

    /** Pas de sous-titre : le titre « Visibilité » et les champs suffisent (décision 2026-12-06-visibilite-sans-sous-titre). */
    public function subtitle(): ?string
    {
        return null;
    }

    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.auth.me.privacy.visibility.update', SuccessAction::PROFILE, __('auth::mobile.profile.saved'));
    }

    public function submitLabel(): string
    {
        return __('auth::form.save');
    }
}
