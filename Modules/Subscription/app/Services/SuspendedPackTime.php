<?php

namespace Modules\Subscription\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\SuspendedTime;
use Modules\Auth\Models\User;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * Les packs d'un compte suspendu, en pause (contrat 2026-12-22-suspension-et-packs, `SubscriptionPack::pausedSince`). Leurs
 * dates ne bougent pas pendant la suspension : à la réactivation, leur fin est repoussée des jours de pause.
 */
final class SuspendedPackTime implements SuspendedTime
{
    public function resume(User $member): int
    {
        return DB::transaction(function () use ($member): int {
            // Les achats passés gardent leurs dates : seule la fin du pack bouge.
            return $this->packs($member)->each(fn (SubscriptionPack $pack) => $pack->forceFill([
                'expires_at' => $pack->expires_at->copy()->addDays((int) $pack->pausedSince()->diffInDays($pack->localToday())),
            ])->save())->count();
        });
    }

    /** @return Collection<int, SubscriptionPack> */
    private function packs(User $member): Collection
    {
        return SubscriptionPack::query()->where('user_id', $member->getKey())->get()
            ->each(fn (SubscriptionPack $pack) => $pack->setRelation('user', $member))
            ->filter(fn (SubscriptionPack $pack): bool => $pack->isPaused());
    }
}
