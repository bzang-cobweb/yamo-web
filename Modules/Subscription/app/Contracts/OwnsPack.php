<?php

namespace Modules\Subscription\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * Une cible qui s'abonne par un pack à elle, d'une seule place (décision 2026-12-16-pack-partenaire) : un partenaire. Son
 * premier abonnement crée le pack, de son type, sans compte détenteur : ceux qui la gèrent le gèrent (décision
 * 2026-12-22-abonnement-au-partenaire) ; elle en est l'unique membre, les suivants le prolongent : elle garde toujours le même. Ses abonnements sont ceux de son
 * pack, son fil d'abonnement celui du pack ; elle ne choisit ni ne change de pack.
 */
interface OwnsPack extends Subscribable
{
    /** @return BelongsTo<SubscriptionPack, Model> */
    public function subscriptionPack(): BelongsTo;

    /**
     * Les comptes qui en gèrent au moins une.
     *
     * @return list<int>
     */
    public static function subscriptionOwnerIds(): array;
}
