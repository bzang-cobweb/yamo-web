<?php

namespace Modules\Auth\Policies;

use Filament\Facades\Filament;
use Illuminate\Auth\Access\Response;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Policies\Concerns\HasBeforeAbility;

class UserPolicy
{
    use HasBeforeAbility {
        before as superAdminBefore;
    }

    public function before(User $user, string $ability, mixed ...$arguments): ?bool
    {
        // Dans le back-office, personne, pas même le super administrateur, ne
        // supprime son propre compte : depuis l'app, c'est `deleteMe`.
        if (in_array($ability, ['delete', 'forceDelete'], true) && ($arguments[0] ?? null) instanceof User && $arguments[0]->is($user)) {
            return false;
        }

        // Vidé, un compte ne se restaure plus et n'a plus rien à modifier (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        if (in_array($ability, ['restore', 'forceDelete', 'update', 'delete'], true) && ($arguments[0] ?? null) instanceof User && $arguments[0]->isEmptied()) {
            return false;
        }

        return $this->superAdminBefore($user, $ability);
    }

    public function viewAny(User $user): bool
    {
        if (Filament::isServing()) {
            return $user->hasPermissionTo(PermissionEnum::VIEW_USERS);
        }

        // Site et API : pas de liste des comptes.
        return false;
    }

    public function view(User $user, User $model): bool
    {
        if (Filament::isServing()) {
            return $user->hasPermissionTo(PermissionEnum::VIEW_USERS);
        }

        // Site et API : chacun voit son propre compte.
        return $model->is($user);
    }

    /**
     * Bloquer ou débloquer `$member` depuis l'app (contrat 2026-12-20-bloquer-un-membre) : tout compte connecté, pas
     * soi-même (404).
     */
    public function block(User $user, User $member): Response
    {
        return $user->is($member) ? Response::denyAsNotFound() : Response::allow();
    }

    /**
     * Consulter son propre compte (`GET /api/v1/auth/me`) : même règle que
     * voir ce compte-là.
     */
    public function me(User $user): bool
    {
        return $this->view($user, $user);
    }

    /**
     * Modifier son propre compte (informations personnelles, mot de passe,
     * préférences, photo) : même règle que
     * modifier ce compte-là.
     */
    public function updateMe(User $user): bool
    {
        return $this->update($user, $user);
    }

    public function create(User $user): bool
    {
        if (Filament::isServing()) {
            return $user->hasPermissionTo(PermissionEnum::CREATE_USERS);
        }

        // Site et API : un compte connecté ne crée pas d'autre compte.
        return false;
    }

    public function update(User $user, User $model): bool
    {
        if (Filament::isServing()) {
            return $user->hasPermissionTo(PermissionEnum::UPDATE_USERS);
        }

        // Site et API : chacun modifie son propre compte.
        return $model->is($user);
    }

    public function delete(User $user, User $model): bool
    {
        if (Filament::isServing()) {
            // On ne supprime pas son propre compte depuis le back-office.
            return $user->hasPermissionTo(PermissionEnum::DELETE_USERS) && ! $model->is($user);
        }

        // Site et API : on ne supprime que son propre compte (`deleteMe`).
        return false;
    }

    /**
     * Supprimer son propre compte depuis l'app (`DELETE /api/v1/auth/me`) :
     * tout compte connecté. Le dernier super administrateur est refusé par le
     * service, avec un message qui l'explique.
     */
    public function deleteMe(User $user): bool
    {
        return true;
    }

    /**
     * Restaurer un compte supprimé, tant qu'il n'est pas vidé.
     */
    public function restore(User $user, User $model): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::DELETE_USERS);
    }

    /**
     * Vider un compte supprimé sans attendre la fin du délai.
     */
    public function forceDelete(User $user, User $model): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::DELETE_USERS) && ! $model->is($user);
    }

    public function restoreAny(User $user): bool
    {
        return $this->deleteAny($user);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $this->deleteAny($user);
    }

    public function deleteAny(User $user): bool
    {
        if (Filament::isServing()) {
            return $user->hasPermissionTo(PermissionEnum::DELETE_USERS);
        }

        // Site et API : pas de suppression groupée.
        return false;
    }
}
