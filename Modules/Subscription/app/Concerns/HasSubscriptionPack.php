<?php

namespace Modules\Subscription\Concerns;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Sa place dans un pack (contrat 2026-12-14-abonnements-packs), pour une cible `Packable` : la colonne
 * `subscription_pack_id` ; ses dates sont celles du pack (`DisplaysPackPeriod`, décision
 * 2026-12-17-periode-lue-sur-le-pack). Quel que soit son statut, elle garde sa place, sans être affichée si elle n'est pas
 * publiée (décision 2026-12-22-statut-sans-effet-sur-les-packs) ; supprimée, ou passée à un autre compte ou un autre pays,
 * elle quitte son pack : sa place se libère, elle n'a plus de période.
 *
 * Une offre a aussi ses packs de mise en avant, un par type, chacun sur sa colonne (`featured_pack_id`,
 * `boosted_pack_id` ; contrat 2026-12-18-mise-en-avant-par-packs) : elle les garde et les quitte de même.
 */
trait HasSubscriptionPack
{
    public static function bootHasSubscriptionPack(): void
    {
        static::saved(function (self $target): void {
            foreach (app(SubscribableTypes::class)->packedTypesOf($target) as $type) {
                // Son statut n'y touche pas : archivée ou désactivée, elle garde ses packs, qui ne la montrent que publiée
                // (décision 2026-12-22-statut-sans-effet-sur-les-packs). Passée à un autre compte ou un autre pays : plus dans
                // un pack de l'ancien ; le back-office ne le permet plus, un filet de sécurité.
                if ($target->wasChanged(['user_id', 'country_id']) && ! $target->fitsItsPack($type)) {
                    $target->leavePack($type);
                }
            }
        });
        static::deleted(fn (self $target) => $target->leaveAllPacks());
    }

    /** @return BelongsTo<SubscriptionPack, $this> */
    public function subscriptionPack(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPack::class);
    }

    /** L'identifiant de son pack du type `$type` (son pack de publication par défaut), ou `null`. */
    public function packIdFor(?string $type = null): ?int
    {
        $id = $this->getAttribute(app(SubscribableTypes::class)->column($type ?? app(SubscribableTypes::class)->typeOf($this)));

        return $id === null ? null : (int) $id;
    }

    /** Son pack du type `$type`, s'il en a un, est-il de son compte et de son pays ? Sans pack : oui. */
    public function fitsItsPack(?string $type = null): bool
    {
        $pack = SubscriptionPack::query()->find($this->packIdFor($type));

        return $pack === null || ((int) $pack->user_id === (int) $this->packHolderId() && (int) $pack->country_id === (int) $this->getAttribute('country_id'));
    }

    /** Entre dans `$pack`, sur la colonne de son type : un pack de publication, elle en prend la période. */
    public function joinPack(SubscriptionPack $pack): void
    {
        $column = app(SubscribableTypes::class)->column($pack->type);
        $this->forceFill([$column => $pack->getKey()])->saveQuietly();
        $this->setRelation(self::packRelation($column), $pack);
    }

    /**
     * Quitte son pack du type `$type` (son pack de publication par défaut) : sa place libérée ; un pack de publication,
     * plus de dates d'affichage. Sans pack : rien. Lu en base, pas sur le modèle chargé, qui peut ne pas savoir qu'elle y
     * est entrée.
     */
    public function leavePack(?string $type = null): void
    {
        $column = app(SubscribableTypes::class)->column($type ?? app(SubscribableTypes::class)->typeOf($this));
        $left = static::query()->withoutGlobalScopes()->whereKey($this->getKey())->whereNotNull($column)
            ->update([$column => null]);
        if ($left > 0) {
            $this->setRawAttributes(array_merge($this->getAttributes(), [$column => null]), true);
            $this->unsetRelation(self::packRelation($column));
        }
    }

    /** Quitte tous ses packs, de publication et de mise en avant. */
    public function leaveAllPacks(): void
    {
        foreach (app(SubscribableTypes::class)->packedTypesOf($this) as $type) {
            $this->leavePack($type);
        }
    }

    /** La relation d'une colonne de pack : `subscription_pack_id` → `subscriptionPack`, `featured_pack_id` → `featuredPack`. */
    private static function packRelation(string $column): string
    {
        return Str::camel(Str::beforeLast($column, '_id'));
    }
}
