<?php

namespace Modules\Auth\Services;

use Illuminate\Support\Collection;
use Modules\Auth\Enums\ProfileMenuKey;
use Modules\Auth\Models\User;
use Modules\Auth\Support\ProfileMenuLinks;
use Modules\Auth\Support\ProfileSubMenus;

/**
 * Menu du profil d'un utilisateur, défini ici et non dans le back-office
 * (décision 2026-11-17-regions-alphabetiques-menu-en-code) : les liens de `MENU`,
 * dans cet ordre, sans ceux d'un canal désactivé, chacun avec son libellé traduit,
 * son icône et ce qu'il ouvre (`form`, `list` ou `menu`), que l'app affiche sans le
 * connaître d'avance (décisions 2026-11-17-formulaires-profil-generiques et
 * 2026-11-27-menu-profil-icones-sous-menus). Un sous-menu (`SUBMENUS`) a sa page.
 */
class ProfileMenuService
{
    /**
     * Les liens du menu, dans l'ordre affiché. Retirer une ligne masque le lien.
     *
     * @var list<ProfileMenuKey>
     */
    public const MENU = [
        ProfileMenuKey::PERSONAL,
        ProfileMenuKey::PRIVACY,
        ProfileMenuKey::NOTIFICATIONS,
        ProfileMenuKey::PREFERENCES,
        ProfileMenuKey::ADDRESSES,
    ];

    /**
     * Les sous-menus : leur nom (la clé du lien qui les ouvre) et leurs liens, dans l'ordre.
     *
     * @var array<string, list<ProfileMenuKey>>
     */
    public const SUBMENUS = [
        // « Informations personnelles » : e-mail, mot de passe, identité y sont rangés (demande du 2026-11-27).
        'personal' => [
            ProfileMenuKey::DETAILS,
            // Le pseudonyme, après « Mes informations » (décision 2026-11-28-menu-profil-ligne).
            ProfileMenuKey::PREFERRED_NAME,
            ProfileMenuKey::EMAIL,
            ProfileMenuKey::PHONE,
            ProfileMenuKey::PASSWORD,
            ProfileMenuKey::RESIDENCE,
            ProfileMenuKey::EMERGENCY_CONTACT,
            ProfileMenuKey::IDENTITY,
        ],
        // « Confidentialité » : visibilité, avis, données, suppression (décision 2026-11-27-confidentialite).
        'privacy' => [
            ProfileMenuKey::PROFILE_VISIBILITY,
            ProfileMenuKey::PERSONAL_DATA,
            // Ses signalements, s'il en a fait (contrat 2026-12-20-suivi-des-signalements).
            ProfileMenuKey::REPORTS,
            // Les membres qu'il a bloqués, s'il en a (contrat 2026-12-20-bloquer-un-membre).
            ProfileMenuKey::BLOCKED,
            // Les textes juridiques, avant la suppression (décision 2026-11-29-consentements).
            ProfileMenuKey::LEGAL,
            ProfileMenuKey::DELETE_ACCOUNT,
        ],
    ];

    /**
     * Les sous-menus dont les liens n'ont pas d'icône (`icon: null`, décision 2026-11-28-profil-pages).
     *
     * @var list<string>
     */
    public const WITHOUT_ICONS = ['personal', 'privacy'];

    /**
     * Le menu de l'onglet à l'icône du logo, après Recherche (demande du 2026-12-01) : les liens des autres modules
     * (`ProfileMenuLinks` : réservations, favoris, offres, partenaires), sortis du menu du profil.
     */
    public const SPACE = 'space';

    /**
     * Chaque lien porte `form`, `list` ou `menu` : une version de l'app qui ne
     * connaît pas une cible ignore le lien.
     *
     * @return Collection<int, array{key: string, label: string, icon: array{ios: string, android: string}|null, description: string|null, form?: string, list?: string, menu?: string, group: array{key: string, label: string}}>
     */
    public function for(User $user): Collection
    {
        // Les liens des autres modules sont dans le menu de l'onglet `SPACE`, plus ici.
        return $this->links($user, self::MENU);
    }

    /**
     * Le menu de l'onglet `SPACE` : les liens des autres modules (`ProfileMenuLinks`), rangés par groupe dans l'ordre
     * déclaré, l'ordre d'inscription dans chaque groupe.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function space(User $user): Collection
    {
        $links = app(ProfileMenuLinks::class);

        return collect($links->for($user))
            ->sortBy(fn (array $link, int $index): array => [$links->order($link['group']['key']), $index])
            ->values();
    }

    /**
     * Un sous-menu : son titre (le libellé du lien qui l'ouvre) et ses liens ; `null` s'il n'existe pas.
     *
     * @return array<string, mixed>|null
     */
    public function submenu(User $user, string $menu): ?array
    {
        if ($menu === self::SPACE) {
            // Titré par groupe, « Voyageur », « Hôte », « Partenaires » (décision 2026-12-10-mon-espace-groupes) ; le
            // menu du profil reste une seule liste (décision 2026-11-21-menu-profil-sans-groupes).
            return ['title' => __('auth::mobile.tabs.space'), 'grouped' => true, 'data' => $this->space($user)->all()];
        }

        $key = ProfileMenuKey::tryFrom($menu);

        if ($key === null || ! isset(self::SUBMENUS[$menu])) {
            // Un sous-menu d'un autre module (`partner.12`, décision 2026-12-05-page-partenaire).
            return app(ProfileSubMenus::class)->resolve($user, $menu);
        }

        return ['title' => $key->labelFor($user), 'data' => $this->links($user, self::SUBMENUS[$menu], ! in_array($menu, self::WITHOUT_ICONS, true))->all()];
    }

    /**
     * @param  list<ProfileMenuKey>  $keys
     * @return Collection<int, array<string, mixed>>
     */
    private function links(User $user, array $keys, bool $withIcons = true): Collection
    {
        $group = app(ProfileMenuLinks::class)->group(ProfileMenuLinks::ACCOUNT);

        return collect($keys)
            ->filter(fn (ProfileMenuKey $key): bool => $key->isAvailableFor($user))
            ->map(fn (ProfileMenuKey $key): array => [
                'key' => $key->value,
                'label' => $key->labelFor($user),
                'icon' => $withIcons ? $key->icon() : null,
                // La ligne grise sous le libellé ; `null` : aucune (décision 2026-11-28-menu-profil-ligne).
                'description' => $key->descriptionFor($user),
                ...$key->target(),
                // Les liens d'Auth : le groupe « Compte » (décision 2026-11-19-contrat-reservations-logements-profil).
                'group' => $group,
            ])
            ->values();
    }
}
