<?php

namespace Modules\Auth\Contracts;

use Modules\Auth\Models\User;

/**
 * Ce qu'un module efface d'un compte qu'on vide (contrat 2026-12-22-compte-vide-au-lieu-d-efface) : ses données
 * personnelles, jamais ce qui concerne aussi un autre membre ou la comptabilité. Chaque module déclare le sien sous
 * l'étiquette `TAG`.
 */
interface EmptiesAccount
{
    public const TAG = 'auth.empties-account';

    /** En base, dans la transaction qui vide le compte. */
    public function emptyAccount(User $user): void;

    /** Sur le disque, une fois la transaction validée ; peut être rappelé sans risque. */
    public function deleteFiles(User $user): void;
}
