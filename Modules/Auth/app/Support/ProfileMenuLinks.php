<?php

namespace Modules\Auth\Support;

use Closure;
use Modules\Auth\Models\User;

/**
 * Liens du menu du profil ajoutés par d'autres modules (ex. « Mes logements » du
 * module Offer), placés après ceux d'Auth (`ProfileMenuService::MENU`). Auth ne
 * connaît pas ces modules : ce sont eux qui s'inscrivent ici (décision
 * 2026-11-18-offres-et-domaines).
 *
 * Le menu est rangé en groupes titrés (décision
 * 2026-11-19-contrat-reservations-logements-profil) : chaque module déclare les
 * siens (`addGroup`, avec leur rang) et range ses liens dedans ; Auth déclare
 * « Compte » (`ACCOUNT`), en tête.
 */
final class ProfileMenuLinks
{
    /** Le groupe des liens d'Auth (informations, e-mail, mot de passe…). */
    public const ACCOUNT = 'account';

    /** @var array<string, array{label: Closure(): string, order: int}> */
    private array $groups = [];

    /** @var array<string, array{label: Closure(User): string, list: Closure(User): ?string, available: Closure(User): bool, group: string, icon: array{ios: string, android: string}|null, description: (Closure(User): ?string)|null, filter: array<string, string>|(Closure(User): array<string, string>)|null, attention: (Closure(User): int)|null}> */
    private array $links = [];

    /**
     * Un groupe du menu : son titre, et son rang (les plus petits en tête).
     *
     * @param  Closure(): string  $label
     */
    public function addGroup(string $key, Closure $label, int $order): void
    {
        $this->groups[$key] = ['label' => $label, 'order' => $order];
    }

    /**
     * Un lien vers une liste : son libellé selon le compte, le nom de la liste,
     * s'il est proposé, et son groupe.
     *
     * @param  Closure(User): string  $label
     * @param  Closure(User): ?string  $list  le nom de la liste, selon le compte (« Mes avis » ouvre « À donner » ou
     *                                        « Donnés », contrat 2026-12-10-mes-avis)
     * @param  (Closure(User): bool)|null  $available  proposé à ce compte ?
     * @param  array{ios: string, android: string}|null  $icon  le symbole devant le libellé : SF Symbols (iOS), Material
     *                                                          (Android) — décision 2026-11-27-menu-profil-icones-sous-menus
     * @param  (Closure(User): ?string)|null  $description  la ligne grise sous le libellé, selon le compte ; `null` : aucune
     *                                                      (décision 2026-11-28-menu-profil-ligne)
     * @param  array<string, string>|(Closure(User): array<string, string>)|null  $filter  les filtres posés à l'ouverture, à
     *                                                                                     la place de ceux gardés par l'app,
     *                                                                                     selon le compte au besoin ; une
     *                                                                                     valeur vide efface (décision
     *                                                                                     2026-12-08-demandes-recues-sans-filtre-garde)
     * @param  (Closure(User): int)|null  $attention  ce qui attend le compte dans ce lien (« Avis à donner ») : un point sur
     *                                                l'onglet de l'espace tant que le total n'est pas nul (contrat
     *                                                2026-12-09-avis-sans-conversation)
     * @param  (Closure(User): ?array<string, mixed>)|null  $opens  selon le compte, une autre cible à la place de la liste
     *                                                              (un formulaire en panneau : `form`, `opens_in`) ; `null` : la
     *                                                              liste (décision 2026-12-16-mes-packs-sans-pack-ouvre-les-packs)
     */
    public function addList(string $key, Closure $label, Closure $list, ?Closure $available = null, string $group = self::ACCOUNT, ?array $icon = null, ?Closure $description = null, array|Closure|null $filter = null, ?Closure $attention = null, ?Closure $opens = null): void
    {
        $this->links[$key] = ['label' => $label, 'list' => $list, 'available' => $available ?? fn (): bool => true, 'group' => $group, 'icon' => $icon, 'description' => $description, 'filter' => $filter, 'attention' => $attention, 'opens' => $opens];
    }

    /** Ce qui attend le compte dans le menu : la somme de ses liens qui le disent (le point de l'onglet de l'espace, où sont ces liens). */
    public function attention(User $user): int
    {
        $total = 0;
        foreach ($this->links as $link) {
            if ($link['attention'] !== null && ($link['list'])($user) !== null) {
                $total += max(0, ($link['attention'])($user));
            }
        }

        return $total;
    }

    /**
     * Le groupe `$key` tel que servi : sa clé et son titre ; un groupe non déclaré
     * prend sa clé pour titre.
     *
     * @return array{key: string, label: string}
     */
    public function group(string $key): array
    {
        return ['key' => $key, 'label' => isset($this->groups[$key]) ? ($this->groups[$key]['label'])() : $key];
    }

    /**
     * Le rang d'un groupe ; non déclaré : à la fin.
     */
    public function order(string $key): int
    {
        return $this->groups[$key]['order'] ?? PHP_INT_MAX;
    }

    /**
     * Les liens proposés au compte, dans l'ordre d'inscription.
     *
     * @return list<array<string, mixed>>
     */
    public function for(User $user): array
    {
        $links = [];

        foreach ($this->links as $key => $link) {
            $list = ($link['list'])($user);

            if ($list !== null && ($link['available'])($user)) {
                // Une autre cible selon le compte (un formulaire en panneau) ; sinon la liste.
                $opens = $link['opens'] === null ? null : ($link['opens'])($user);
                $links[] = [
                    'key' => $key,
                    'label' => ($link['label'])($user),
                    'icon' => $link['icon'],
                    'description' => $link['description'] === null ? null : ($link['description'])($user),
                    ...($opens ?? ['list' => $list]),
                    'group' => $this->group($link['group']),
                    ...($link['filter'] === null ? [] : ['filter' => $link['filter'] instanceof Closure ? ($link['filter'])($user) : $link['filter']]),
                ];
            }
        }

        return $links;
    }
}
