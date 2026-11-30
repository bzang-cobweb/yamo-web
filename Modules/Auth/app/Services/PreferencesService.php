<?php

namespace Modules\Auth\Services;

use Modules\Auth\Models\User;

/**
 * Préférences de l'utilisateur connecté : la langue et l'apparence (décision 2026-11-30-preference-apparence).
 */
final class PreferencesService
{
    /**
     * @param  array{locale: string, appearance?: string}  $data  données validées
     */
    public function update(User $user, array $data): User
    {
        $user->update(['locale' => $data['locale'], 'appearance' => $data['appearance'] ?? $user->appearance ?? 'system']);

        return $user;
    }
}
