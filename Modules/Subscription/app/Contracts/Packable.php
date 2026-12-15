<?php

namespace Modules\Subscription\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * Une cible dont les abonnements sont des packs (contrat 2026-12-14-abonnements-packs) : une offre. Un abonnement validé
 * ouvre ou prolonge un pack du compte ; la cible y entre et en recopie les dates ; elle n'entre dans un pack existant
 * qu'à la main. Un partenaire ne l'est pas : ses abonnements restent les siens.
 */
interface Packable extends Subscribable
{
    /** @return BelongsTo<SubscriptionPack, Model> */
    public function subscriptionPack(): BelongsTo;

    /** Le compte qui détient ses packs : celui de la cible. */
    public function packHolderId(): ?int;

    /**
     * Peut-elle avoir une place dans un pack (décision 2026-12-14-brouillon-dans-un-pack) ? Publiée ou en brouillon : oui,
     * elle n'est affichée que publiée ; archivée : non.
     */
    public function canHoldPackPlace(): bool;
}
