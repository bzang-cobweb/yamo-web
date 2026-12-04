<?php

namespace Modules\Subscription\Policies;

use Filament\Facades\Filament;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Policies\Concerns\HasBeforeAbility;
use Modules\Subscription\Models\UserSubscription;

/**
 * Les abonnements au back-office (décision 2026-12-03-abonnements) : `subscriptions.view` pour les voir,
 * `subscriptions.update` pour valider ou refuser un paiement, tant qu'il attend. Ni création ni suppression : un
 * abonnement naît de « Prolonger » dans l'app, et reste comme preuve.
 */
class UserSubscriptionPolicy
{
    use HasBeforeAbility { before as superAdminBefore; }

    /** Le super administrateur voit et traite tout ; il ne crée ni ne supprime. */
    public function before(User $user, string $ability): ?bool
    {
        return in_array($ability, ['create', 'delete', 'deleteAny', 'message', 'reply'], true) ? null : $this->superAdminBefore($user, $ability);
    }

    public function viewAny(User $user): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::VIEW_SUBSCRIPTIONS);
    }

    public function view(User $user, UserSubscription $subscription): bool
    {
        return $this->viewAny($user);
    }

    /** Valider ou refuser son paiement : en attente seulement. */
    public function update(User $user, UserSubscription $subscription): bool
    {
        return Filament::isServing() && $subscription->isPending() && $user->hasPermissionTo(PermissionEnum::UPDATE_SUBSCRIPTIONS);
    }

    /**
     * Écrire à l'équipe depuis l'app (décision 2026-12-04-messages-abonnement) : qui le gère (l'auteur d'une offre, les
     * administrateurs d'un partenaire).
     */
    public function message(User $user, UserSubscription $subscription): bool
    {
        $owners = $subscription->target()?->subscriptionOwners() ?? collect();

        return $owners->contains(fn (User $owner): bool => (int) $owner->getKey() === (int) $user->getKey());
    }

    /** Lui répondre depuis le back-office : qui peut traiter les abonnements, à tout moment. */
    public function reply(User $user, UserSubscription $subscription): bool
    {
        return Filament::isServing() && ($user->isSuperAdmin() || $user->hasPermissionTo(PermissionEnum::UPDATE_SUBSCRIPTIONS));
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, UserSubscription $subscription): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
