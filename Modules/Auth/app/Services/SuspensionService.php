<?php

namespace Modules\Auth\Services;

use Modules\Auth\Models\User;

/**
 * Suspendre et réactiver un compte depuis le back-office (contrat 2026-12-20-suspension-et-suite-des-signalements) :
 * suspendu, ses sessions se ferment (ses jetons partent) et il ne peut plus se connecter (`Challenges::token`) ; ses
 * annonces et sa page sont masquées aux autres. Rien n'est supprimé : réactivé, tout revient.
 */
final class SuspensionService
{
    public function suspend(User $user, string $reason, ?User $by): User
    {
        $user->forceFill(['suspended_at' => now(), 'suspension_reason' => trim($reason), 'suspended_by' => $by?->getKey()])->save();
        $user->tokens()->delete();

        return $user;
    }

    public function reactivate(User $user): User
    {
        $user->forceFill(['suspended_at' => null, 'suspension_reason' => null, 'suspended_by' => null])->save();

        return $user;
    }
}
