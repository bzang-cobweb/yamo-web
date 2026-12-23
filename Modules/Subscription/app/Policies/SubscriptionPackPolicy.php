<?php

namespace Modules\Subscription\Policies;

use Filament\Facades\Filament;
use Illuminate\Auth\Access\Response;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Policies\Concerns\HasBeforeAbility;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * Un pack se gère et se prolonge par son détenteur seul (décision 2026-12-14-mes-packs), celui d'un partenaire par ses
 * administrateurs (décision 2026-12-22-abonnement-au-partenaire) ; un autre compte : introuvable.
 * Le pack d'un partenaire, par ses administrateurs, et il ne se supprime pas (décision 2026-12-16-pack-partenaire).
 * Au back-office (contrat 2026-12-22-page-packs-back-office), il se voit et se répond avec les permissions des abonnements.
 */
class SubscriptionPackPolicy
{
    use HasBeforeAbility { before as superAdminBefore; }

    /**
     * Le super administrateur voit tous les packs, y répond et leur ajoute des jours, au back-office seulement : dans l'app, un pack reste à qui le
     * gère.
     */
    public function before(User $user, string $ability): ?bool
    {
        return Filament::isServing() && in_array($ability, ['viewAny', 'view', 'reply', 'addDays'], true) ? $this->superAdminBefore($user, $ability) : null;
    }

    public function viewAny(User $user): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::VIEW_SUBSCRIPTIONS);
    }

    public function view(User $user, SubscriptionPack $pack): bool
    {
        return $this->viewAny($user);
    }

    /** Répondre à son détenteur : qui peut traiter les abonnements. */
    public function reply(User $user, SubscriptionPack $pack): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::UPDATE_SUBSCRIPTIONS);
    }

    /** Lui ajouter des jours (contrat 2026-12-23-ajouter-des-jours-a-un-pack) : qui valide les paiements. */
    public function addDays(User $user, SubscriptionPack $pack): bool
    {
        return $this->reply($user, $pack);
    }

    /** Il s'achète dans l'app. */
    public function create(User $user): bool
    {
        return false;
    }

    /** Son détenteur ; celui d'un partenaire, mise en avant comprise : ses administrateurs du moment, eux seuls. */
    public function manage(User $user, SubscriptionPack $pack): Response
    {
        return $pack->subscriptionOwners()->contains(fn (User $owner): bool => (int) $owner->getKey() === (int) $user->getKey())
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Lire son paiement et son fil : qui le gère, et les simples membres d'un partenaire (contrat
     * 2026-12-23-ce-que-peut-un-membre-d-un-partenaire).
     */
    public function read(User $user, SubscriptionPack $pack): Response
    {
        return $pack->subscriptionReaders()->contains(fn (User $reader): bool => (int) $reader->getKey() === (int) $user->getKey())
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Le supprimer (décision 2026-12-14-supprimer-un-pack) : qui le gère, quand il n'est pas en cours ; celui d'un
     * partenaire aussi (décision 2026-12-18-supprimer-abonnement-partout).
     */
    public function delete(User $user, SubscriptionPack $pack): Response
    {
        $manage = $this->manage($user, $pack);

        return $manage->denied() || ! $pack->isRunning() ? $manage : Response::deny();
    }

    /** « Prolonger ce pack » (contrat 2026-12-14-acheter-un-pack) : son détenteur, quand il est prolongeable. */
    public function extend(User $user, SubscriptionPack $pack): Response
    {
        $manage = $this->manage($user, $pack);

        return $manage->denied() || $pack->canExtendDisplay() ? $manage : Response::deny();
    }
}
