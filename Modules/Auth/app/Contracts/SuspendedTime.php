<?php

namespace Modules\Auth\Contracts;

use Modules\Auth\Models\User;

/**
 * Le temps payé d'un compte, en pause pendant sa suspension (contrat 2026-12-22-suspension-et-packs). Fourni par le module
 * Subscription : le module Auth ne connaît pas les packs.
 */
interface SuspendedTime
{
    /** Fait reprendre les packs de `$member` avec les jours qui leur restaient, avant d'effacer sa suspension ; leur nombre. */
    public function resume(User $member): int;
}
