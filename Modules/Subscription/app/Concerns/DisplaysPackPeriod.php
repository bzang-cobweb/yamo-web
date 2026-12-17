<?php

namespace Modules\Subscription\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Modules\Auth\Models\User;
use Modules\Subscription\Contracts\OwnsPack;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Sa période d'affichage est celle de son pack (décision 2026-12-17-periode-lue-sur-le-pack) : plus de colonnes
 * `starts_at` et `expires_at` sur une offre ni sur un partenaire, des copies qui divergeaient. Sans pack, pas de période.
 *
 * `starts_at` et `expires_at` restent des attributs, lus sur le pack (chargé d'office, `$with`). Les poser (le
 * back-office, une fabrique) écrit les dates du pack à l'enregistrement ; sans pack, il en reçoit un à lui, d'une
 * place, de son type et de son pays, détenu par son compte (une offre) ou son premier administrateur (un partenaire).
 */
trait DisplaysPackPeriod
{
    /** Les dates posées, écrites sur le pack à l'enregistrement. @var array<string, mixed> */
    private array $pendingPackPeriod = [];

    public static function bootDisplaysPackPeriod(): void
    {
        static::saved(fn (self $target) => $target->savePendingPackPeriod());
    }

    protected function startsAt(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->periodPack()?->starts_at,
            set: function (mixed $value): array {
                $this->pendingPackPeriod['starts_at'] = $value;

                return [];
            },
        );
    }

    protected function expiresAt(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->periodPack()?->expires_at,
            set: function (mixed $value): array {
                $this->pendingPackPeriod['expires_at'] = $value;

                return [];
            },
        );
    }

    /** Son pack, s'il en a un, celui de `subscription_pack_id`. */
    private function periodPack(): ?SubscriptionPack
    {
        if ($this->getAttribute('subscription_pack_id') === null) {
            return null;
        }
        $pack = $this->getRelationValue('subscriptionPack');

        return $pack instanceof SubscriptionPack ? $pack : null;
    }

    /** Les dates posées, écrites sur son pack ; sans pack, un pack à lui. */
    private function savePendingPackPeriod(): void
    {
        if ($this->pendingPackPeriod === []) {
            return;
        }
        $dates = $this->pendingPackPeriod;
        $this->pendingPackPeriod = [];
        // Sans pack, il faut ses deux dates : pas de pack pour une période qui n'existe pas.
        $filled = fn (string $key): bool => ($dates[$key] ?? null) !== null && $dates[$key] !== '';
        if ($this->periodPack() === null && ! ($filled('starts_at') && $filled('expires_at'))) {
            return;
        }
        $pack = $this->periodPack() ?? $this->newPeriodPack();
        if ($pack === null) {
            return;
        }
        $pack->forceFill($dates)->save();
        $this->setRelation('subscriptionPack', $pack);
    }

    /** Un pack à lui, d'une place, pour porter les dates posées ; d'un type inconnu, aucun. */
    private function newPeriodPack(): ?SubscriptionPack
    {
        $type = app(SubscribableTypes::class)->typeOf($this);
        if ($type === null) {
            return null;
        }
        $holder = $this instanceof OwnsPack
            ? $this->subscriptionOwners()->first()?->getKey()
            : $this->getAttribute('user_id');
        $pack = SubscriptionPack::query()->create([
            'type' => $type,
            'user_id' => $holder instanceof User ? $holder->getKey() : $holder,
            'country_id' => (int) $this->getAttribute('country_id'),
            'max_items' => 1,
        ]);
        $this->newQuery()->whereKey($this->getKey())->update(['subscription_pack_id' => $pack->getKey()]);
        $this->setAttribute('subscription_pack_id', $pack->getKey());
        $this->syncOriginalAttribute('subscription_pack_id');

        return $pack;
    }
}
