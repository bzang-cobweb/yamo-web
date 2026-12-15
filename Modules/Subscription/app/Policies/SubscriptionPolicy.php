<?php

namespace Modules\Subscription\Policies;

use Filament\Facades\Filament;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Policies\Concerns\HasBeforeAbility;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Les abonnements proposés au back-office (décision 2026-12-04-formules-abonnement) : `subscriptions.view` pour les voir,
 * `subscriptions.update` pour les créer et les modifier. Pas de suppression : décoché, un abonnement n'est plus proposé,
 * et ceux déjà pris le gardent.
 */
class SubscriptionPolicy
{
    use HasBeforeAbility { before as superAdminBefore; }

    public function before(User $user, string $ability): ?bool
    {
        return in_array($ability, ['delete', 'deleteAny'], true) ? null : $this->superAdminBefore($user, $ability);
    }

    /**
     * Acheter un pack de cette formule depuis « Tarifs » (contrat 2026-12-14-acheter-un-pack) : une formule d'un type en
     * packs ; qu'elle lui soit proposée, le service le vérifie.
     */
    public function buy(User $user, Subscription $subscription): bool
    {
        return app(SubscribableTypes::class)->isPacked($subscription->type);
    }

    public function viewAny(User $user): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::VIEW_SUBSCRIPTIONS);
    }

    public function view(User $user, Subscription $subscription): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::UPDATE_SUBSCRIPTIONS);
    }

    public function update(User $user, Subscription $subscription): bool
    {
        return $this->create($user);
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
