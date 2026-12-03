<?php

namespace Modules\Subscription\Policies;

use Filament\Facades\Filament;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Policies\Concerns\HasBeforeAbility;
use Modules\Subscription\Models\Subscription;

/**
 * Les abonnements au back-office (décision 2026-12-03-abonnements) : `subscriptions.view` pour les voir,
 * `subscriptions.update` pour valider ou refuser un paiement, tant qu'il attend. Ni création ni suppression : un
 * abonnement naît de « Prolonger » dans l'app, et reste comme preuve.
 */
class SubscriptionPolicy
{
    use HasBeforeAbility { before as superAdminBefore; }

    /** Le super administrateur voit et traite tout ; il ne crée ni ne supprime. */
    public function before(User $user, string $ability): ?bool
    {
        return in_array($ability, ['create', 'delete', 'deleteAny'], true) ? null : $this->superAdminBefore($user, $ability);
    }

    public function viewAny(User $user): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::VIEW_SUBSCRIPTIONS);
    }

    public function view(User $user, Subscription $subscription): bool
    {
        return $this->viewAny($user);
    }

    /** Valider ou refuser son paiement : en attente seulement. */
    public function update(User $user, Subscription $subscription): bool
    {
        return Filament::isServing() && $subscription->isPending() && $user->hasPermissionTo(PermissionEnum::UPDATE_SUBSCRIPTIONS);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Subscription $subscription): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
