<?php

namespace Modules\Subscription\Concerns;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * Sa place dans un pack (contrat 2026-12-14-abonnements-packs), pour une cible `Packable` : la colonne
 * `subscription_pack_id`, et les dates du pack recopiées dans `starts_at` et `expires_at`. Repassée en brouillon, elle
 * garde sa place et ses dates, sans être affichée (décision 2026-12-14-brouillon-dans-un-pack) ; archivée ou supprimée,
 * ou passée à un autre compte ou un autre pays, elle quitte son pack : sa place se libère, ses dates s'effacent.
 */
trait HasSubscriptionPack
{
    public static function bootHasSubscriptionPack(): void
    {
        static::saved(function (self $target): void {
            if ($target->wasChanged('status') && ! $target->canHoldPackPlace()) {
                $target->leavePack();

                return;
            }
            // Passée à un autre compte ou un autre pays (au back-office) : plus dans un pack de l'ancien.
            if ($target->wasChanged(['user_id', 'country_id']) && ! $target->fitsItsPack()) {
                $target->leavePack();
            }
        });
        static::deleted(fn (self $target) => $target->leavePack());
    }

    /** @return BelongsTo<SubscriptionPack, $this> */
    public function subscriptionPack(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPack::class);
    }

    /** Son pack, s'il en a un, est-il de son compte et de son pays ? Sans pack : oui. */
    public function fitsItsPack(): bool
    {
        $pack = SubscriptionPack::query()->find($this->getAttribute('subscription_pack_id'));

        return $pack === null || ((int) $pack->user_id === (int) $this->packHolderId() && (int) $pack->country_id === (int) $this->getAttribute('country_id'));
    }

    /** Entre dans `$pack` : ses dates recopiées. */
    public function joinPack(SubscriptionPack $pack): void
    {
        $this->forceFill(['subscription_pack_id' => $pack->getKey(), 'starts_at' => $pack->starts_at, 'expires_at' => $pack->expires_at])->saveQuietly();
        $this->setRelation('subscriptionPack', $pack);
    }

    /**
     * Quitte son pack : sa place libérée, plus de dates d'affichage. Sans pack : rien. Lu en base, pas sur le modèle chargé,
     * qui peut ne pas savoir qu'elle y est entrée.
     */
    public function leavePack(): void
    {
        $left = static::query()->withoutGlobalScopes()->whereKey($this->getKey())->whereNotNull('subscription_pack_id')
            ->update(['subscription_pack_id' => null, 'starts_at' => null, 'expires_at' => null]);
        if ($left > 0) {
            $this->setRawAttributes(array_merge($this->getAttributes(), ['subscription_pack_id' => null, 'starts_at' => null, 'expires_at' => null]), true);
            $this->unsetRelation('subscriptionPack');
        }
    }
}
