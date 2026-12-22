<?php

namespace Modules\Subscription\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\SuspendedTime;
use Modules\Auth\Models\User;
use Modules\Subscription\Contracts\OwnsPack;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Les jours de suspension rendus aux packs d'un compte (contrat 2026-12-22-suspension-et-packs) : la fin de chacun est
 * repoussée des jours où il courait pendant la suspension ; terminé entre-temps, il retrouve ainsi les jours qui lui
 * restaient. Ni un pack fini avant, ni un achat pas encore payé, ni l'abonnement d'un partenaire, resté visible.
 */
final class SuspendedPackTime implements SuspendedTime
{
    public function __construct(private readonly SubscribableTypes $types) {}

    public function lost(User $member): array
    {
        return self::summary($this->days($member));
    }

    public function restore(User $member): array
    {
        return DB::transaction(function () use ($member): array {
            $days = $this->days($member);
            // Les achats passés gardent leurs dates : seule la fin du pack bouge.
            SubscriptionPack::query()->whereKey($days->keys())->get()
                ->each(fn (SubscriptionPack $pack) => $pack->forceFill(['expires_at' => $pack->expires_at->copy()->addDays($days[$pack->getKey()])])->save());

            return self::summary($days);
        });
    }

    /**
     * Les jours perdus par chacun de ses packs.
     *
     * @return Collection<int, int> pack => jours
     */
    private function days(User $member): Collection
    {
        if ($member->suspended_at === null) {
            return collect();
        }
        $suspended = $member->suspended_at->copy()->startOfDay();
        $partners = array_keys(array_filter($this->types->models(), fn (string $model): bool => is_subclass_of($model, OwnsPack::class)));

        return SubscriptionPack::query()
            ->where('user_id', $member->getKey())
            ->whereNotIn('type', $partners)
            ->whereNotNull('starts_at')
            ->whereDate('expires_at', '>=', $suspended)
            ->get()
            // Commencé pendant la suspension (son paiement validé entre-temps) : depuis son début seulement.
            ->mapWithKeys(fn (SubscriptionPack $pack): array => [$pack->getKey() => (int) $suspended->max($pack->starts_at)->diffInDays(today())])
            ->filter(fn (int $days): bool => $days > 0);
    }

    /**
     * @param  Collection<int, int>  $days
     * @return array{packs: int, days: int, same: bool}
     */
    private static function summary(Collection $days): array
    {
        return ['packs' => $days->count(), 'days' => (int) $days->max(), 'same' => $days->unique()->count() <= 1];
    }
}
