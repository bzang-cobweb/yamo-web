<?php

namespace Modules\Auth\Support;

/**
 * Les réglages de confidentialité d'un compte (décision 2026-11-27-confidentialite), un seul domicile pour leurs clés
 * et leurs défauts :
 * - `profile_visibility` : qui voit sa page publique, parmi `VISIBILITIES` (tout le monde par défaut) ;
 * - `show_location` : montrer sa ville et son pays sur son profil (oui par défaut ; jamais sous ses avis, décision
 *   2026-12-19-lieu-sur-le-profil) ;
 * - `show_birth_year` : montrer son année de naissance sur son profil (non par défaut, décision
 *   2026-12-19-annee-de-naissance-sur-le-profil) ;
 * - `show_photo` : montrer sa photo de profil aux autres membres (oui par défaut, décision
 *   2026-11-29-identifies-et-photo-de-profil) ;
 * - `show_description` : montrer sa description sur sa page publique (oui par défaut, décision
 *   2026-12-07-afficher-ma-description) ;
 * - `show_offers` : montrer ses biens publiés sur sa page publique (oui par défaut, décision 2026-12-07-afficher-mes-biens).
 * Enregistrés dans `users.privacy_settings` ; une clé absente (ou la colonne vide) vaut son défaut.
 */
final class PrivacySettings
{
    public const VISIBILITY = 'profile_visibility';

    /** Tout membre connecté. */
    public const ANYONE = 'anyone';

    /** Les membres identifiés (décision 2026-11-29-identifies-et-photo-de-profil). */
    public const IDENTIFIED = 'identified';

    /**
     * Personne d'autre que ceux avec qui il a un échange : qu'il a contactés, ou à qui il a répondu (décision
     * 2026-12-07-visibilite-du-profil). Ceux-là le voient aussi avec les autres choix.
     */
    public const CONNECTIONS = 'connections';

    /** @var list<string> */
    public const VISIBILITIES = [self::ANYONE, self::IDENTIFIED, self::CONNECTIONS];

    public const SHOW_LOCATION = 'show_location';

    public const SHOW_PHOTO = 'show_photo';

    public const SHOW_DESCRIPTION = 'show_description';

    public const SHOW_OFFERS = 'show_offers';

    public const SHOW_BIRTH_YEAR = 'show_birth_year';

    /**
     * @return array{profile_visibility: string, show_location: bool, show_photo: bool, show_description: bool, show_offers: bool, show_birth_year: bool}
     */
    public static function defaults(): array
    {
        return [
            self::VISIBILITY => self::ANYONE,
            self::SHOW_LOCATION => true,
            self::SHOW_PHOTO => true,
            self::SHOW_DESCRIPTION => true,
            self::SHOW_OFFERS => true,
            self::SHOW_BIRTH_YEAR => false,
        ];
    }

    /**
     * Les réglages enregistrés, complétés par les défauts ; une valeur inconnue est ignorée.
     *
     * @param  array<string, mixed>|null  $stored
     * @return array{profile_visibility: string, show_location: bool, show_photo: bool, show_description: bool, show_offers: bool, show_birth_year: bool}
     */
    public static function resolve(?array $stored): array
    {
        $settings = self::defaults();

        if (isset($stored[self::VISIBILITY]) && in_array($stored[self::VISIBILITY], self::VISIBILITIES, true)) {
            $settings[self::VISIBILITY] = $stored[self::VISIBILITY];
        }

        if (isset($stored[self::SHOW_LOCATION])) {
            $settings[self::SHOW_LOCATION] = (bool) $stored[self::SHOW_LOCATION];
        }

        if (isset($stored[self::SHOW_PHOTO])) {
            $settings[self::SHOW_PHOTO] = (bool) $stored[self::SHOW_PHOTO];
        }

        if (isset($stored[self::SHOW_DESCRIPTION])) {
            $settings[self::SHOW_DESCRIPTION] = (bool) $stored[self::SHOW_DESCRIPTION];
        }

        if (isset($stored[self::SHOW_OFFERS])) {
            $settings[self::SHOW_OFFERS] = (bool) $stored[self::SHOW_OFFERS];
        }

        if (isset($stored[self::SHOW_BIRTH_YEAR])) {
            $settings[self::SHOW_BIRTH_YEAR] = (bool) $stored[self::SHOW_BIRTH_YEAR];
        }

        return $settings;
    }

    /**
     * Les réglages saisis, posés sur ceux déjà enregistrés : une clé non envoyée ne change pas.
     *
     * @param  array<string, mixed>|null  $stored
     * @param  array<string, mixed>  $input  données validées
     * @return array{profile_visibility: string, show_location: bool, show_photo: bool, show_description: bool, show_offers: bool, show_birth_year: bool}
     */
    public static function merge(?array $stored, array $input): array
    {
        return self::resolve([...self::resolve($stored), ...array_filter($input, fn (mixed $value): bool => $value !== null)]);
    }
}
