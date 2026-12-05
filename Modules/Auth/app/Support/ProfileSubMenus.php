<?php

namespace Modules\Auth\Support;

use Closure;
use Modules\Auth\Models\User;

/**
 * Sous-menus servis par d'autres modules (la page d'un partenaire, décision 2026-12-05-page-partenaire), ouverts par
 * `/profile/menu/{menu}` comme ceux d'Auth. Un module s'inscrit avec un préfixe : le menu `partner.12` va au module
 * inscrit sous `partner`, avec `12`. Auth ne connaît pas ces modules.
 */
final class ProfileSubMenus
{
    /** @var array<string, Closure(User, string): ?array<string, mixed>> */
    private array $resolvers = [];

    /**
     * @param  Closure(User, string): ?array<string, mixed>  $resolver  le sous-menu (`title`, `header` facultatif,
     *                                                                  `data`) ou `null` s'il n'existe pas
     */
    public function add(string $prefix, Closure $resolver): void
    {
        $this->resolvers[$prefix] = $resolver;
    }

    /** @return array<string, mixed>|null */
    public function resolve(User $user, string $menu): ?array
    {
        $prefix = strstr($menu, '.', true);
        if ($prefix === false || ! isset($this->resolvers[$prefix])) {
            return null;
        }

        return ($this->resolvers[$prefix])($user, substr($menu, strlen($prefix) + 1));
    }
}
