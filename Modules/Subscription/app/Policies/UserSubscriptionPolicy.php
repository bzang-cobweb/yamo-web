<?php

namespace Modules\Subscription\Policies;

use Filament\Facades\Filament;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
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
        return in_array($ability, ['create', 'delete', 'deleteAny', 'message', 'cancel'], true) ? null : $this->superAdminBefore($user, $ability);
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
     * Écrire à l'équipe depuis l'app (décision 2026-12-04-messages-abonnement) : qui le lit (l'auteur d'une offre, tous
     * les membres d'un partenaire, contrat 2026-12-23-ce-que-peut-un-membre-d-un-partenaire).
     */
    public function message(User $user, UserSubscription $subscription): bool
    {
        $readers = $subscription->target()?->subscriptionReaders() ?? collect();

        return $readers->contains(fn (User $reader): bool => (int) $reader->getKey() === (int) $user->getKey());
    }

    /**
     * Annuler sa prolongation dans l'app (contrat 2026-12-23-annuler-une-prolongation-impayee) : qui gère le pack, en attente
     * seulement. Un pack jamais validé se supprime.
     */
    public function cancel(User $user, UserSubscription $subscription): Response
    {
        $pack = $subscription->pack;
        $manage = $pack === null ? Response::denyAsNotFound() : Gate::forUser($user)->inspect('manage', $pack);
        if ($manage->denied()) {
            return $manage;
        }

        return $subscription->isPending() && $pack->expires_at !== null ? $manage : Response::deny((string) __('subscription::subscription.cancel_extension.processed'));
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
