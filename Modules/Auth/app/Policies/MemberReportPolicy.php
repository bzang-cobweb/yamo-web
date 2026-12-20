<?php

namespace Modules\Auth\Policies;

use Filament\Facades\Filament;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;

/**
 * Les signalements de membres, dans le back-office seulement (décision 2026-12-20-signaler-un-membre) : les lire avec la
 * permission de voir les comptes, les marquer traités avec celle de les modifier ; ils ne se créent que depuis l'app et
 * ne se suppriment pas.
 */
class MemberReportPolicy
{
    public function viewAny(User $user): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::VIEW_USERS);
    }

    public function view(User $user, MemberReport $report): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MemberReport $report): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::UPDATE_USERS);
    }

    public function delete(User $user, MemberReport $report): bool
    {
        return false;
    }
}
