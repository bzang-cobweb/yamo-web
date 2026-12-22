<?php

namespace Modules\Auth\Contracts;

use Modules\Auth\Models\User;

/**
 * Le temps payé qu'une suspension a fait perdre à un compte, rendu à sa réactivation si l'équipe le décide (contrat
 * 2026-12-22-suspension-et-packs). Fourni par le module Subscription : le module Auth ne connaît pas les packs.
 */
interface SuspendedTime
{
    /**
     * Ce qui serait rendu à `$member`, encore suspendu : ses packs, le plus grand nombre de jours rendus à l'un
     * d'eux, et s'il est le même pour tous.
     *
     * @return array{packs: int, days: int, same: bool}
     */
    public function lost(User $member): array;

    /**
     * Rend ces jours à ses packs, avant la fin de sa suspension.
     *
     * @return array{packs: int, days: int, same: bool}
     */
    public function restore(User $member): array;
}
