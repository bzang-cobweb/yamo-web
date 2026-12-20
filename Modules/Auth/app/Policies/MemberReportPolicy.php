<?php

namespace Modules\Auth\Policies;

use Filament\Facades\Filament;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Policies\Concerns\HasBeforeAbility;

/**
 * Les signalements de membres, dans le back-office seulement (décision 2026-12-20-signaler-un-membre) : les lire avec la
 * permission de voir les comptes, les marquer traités avec celle de les modifier, les supprimer avec celle de les
 * supprimer ; ils ne se créent que depuis l'app.
 */
class MemberReportPolicy
{
    // Le super administrateur a tous les droits, comme partout (« le super admin […] doit tout voir et faire »).
    use HasBeforeAbility;

    public function viewAny(User $user): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::VIEW_USERS);
    }

    public function view(User $user, MemberReport $report): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Lire les conversations entre les deux membres (contrat 2026-12-20-conversations-signalees) : avec une permission à
     * part, en plus de celle de lire le signalement.
     */
    public function viewConversations(User $user, MemberReport $report): bool
    {
        return $this->view($user, $report) && $user->hasPermissionTo(PermissionEnum::VIEW_REPORTED_CONVERSATIONS);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MemberReport $report): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::UPDATE_USERS);
    }

    /** Le supprimer (« ajouter la suppression ») : avec la permission de supprimer des comptes. */
    public function delete(User $user, MemberReport $report): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::DELETE_USERS);
    }

    public function deleteAny(User $user): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::DELETE_USERS);
    }
}
