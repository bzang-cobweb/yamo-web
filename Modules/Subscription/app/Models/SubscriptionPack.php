<?php

namespace Modules\Subscription\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Un pack (contrat 2026-12-14-abonnements-packs) : ouvert par un abonnement validé d'une formule de `max_items` cibles,
 * détenu par un compte, dans un pays. Il garde la période d'affichage ; ses membres (les cibles qui y sont entrées, au
 * plus `max_items`) en recopient les dates. Le prolonger les prolonge tous.
 *
 * @property int $id
 * @property string $type
 * @property int $user_id
 * @property int $country_id
 * @property int|null $subscription_id
 * @property int $max_items
 * @property Carbon|null $starts_at
 * @property Carbon|null $expires_at
 */
#[Fillable(['type', 'user_id', 'country_id', 'subscription_id', 'max_items', 'starts_at', 'expires_at'])]
class SubscriptionPack extends Model
{
    protected function casts(): array
    {
        return [
            'max_items' => 'integer',
            'starts_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** La formule qui l'a ouvert ; supprimée depuis, `null`. @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** Les abonnements qui l'ont ouvert ou prolongé. @return HasMany<UserSubscription, $this> */
    public function userSubscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    /** Ses membres : les cibles de son type qui y sont. @return HasMany<Model, $this> */
    public function members(): HasMany
    {
        $models = app(SubscribableTypes::class)->models();
        // Sans type (le modèle vide d'un `withCount`) : le premier type en packs.
        /** @var class-string<Model> $class */
        $class = $models[$this->type ?? ''] ?? collect($models)->first(fn (string $model): bool => is_subclass_of($model, Packable::class));

        return $this->hasMany($class, 'subscription_pack_id');
    }

    /**
     * Ceux qui courent encore (leur fin aujourd'hui ou plus tard), du compte `$userId`, du type `$type` et du pays
     * `$countryId`.
     *
     * @param  Builder<SubscriptionPack>  $query
     */
    public function scopeRunningFor(Builder $query, string $type, int $userId, int $countryId): void
    {
        $query->where('type', $type)->where('user_id', $userId)->where('country_id', $countryId)->whereDate('expires_at', '>=', today());
    }

    public function isRunning(): bool
    {
        return $this->expires_at !== null && $this->expires_at->gte(today());
    }

    /** Ses places occupées. */
    public function usedPlaces(): int
    {
        return $this->members()->count();
    }

    public function freePlaces(): int
    {
        return max(0, $this->max_items - $this->usedPlaces());
    }

    /** Son abonnement en attente de paiement, s'il en a un. */
    public function pendingSubscription(): ?UserSubscription
    {
        return $this->userSubscriptions()->where('status', SubscriptionStatusEnum::PENDING)->latest('id')->first();
    }

    /**
     * Le prolonge de `$months` mois, comme une offre (`HasDisplayPeriod::extendDisplay`) : une période qui court
     * s'allonge, son début gardé ; finie ou sans dates, une nouvelle commence aujourd'hui. Ses membres recopient ses dates.
     */
    public function extend(int $months): void
    {
        $months = max(1, $months);
        if ($this->starts_at !== null && $this->isRunning()) {
            $this->expires_at = $this->expires_at->copy()->addMonthsNoOverflow($months);
        } else {
            $this->starts_at = today();
            $this->expires_at = today()->addMonthsNoOverflow($months)->subDay();
        }
        $this->save();
        $this->syncMembers();
    }

    /** Ses dates recopiées sur chacun de ses membres. */
    public function syncMembers(): void
    {
        $this->members()->update(['starts_at' => $this->starts_at, 'expires_at' => $this->expires_at]);
    }

    /** « Ajouter à mon pack de 5 offres ». */
    public function joinLabel(?string $locale = null): string
    {
        return trans_choice('subscription::subscription.pack.join', $this->max_items, ['count' => $this->max_items], $locale);
    }

    /** « 2 places libres · jusqu'au 4 déc. 2026 ». */
    public function placesLabel(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $free = $this->freePlaces();

        return trans_choice('subscription::subscription.pack.places', $free, ['count' => $free, 'date' => $this->expires_at?->copy()->locale($locale)->isoFormat('ll') ?? ''], $locale);
    }

    /** « Pack · 3 offres sur 5 ». */
    public function usedLabel(?string $locale = null): string
    {
        return trans_choice('subscription::subscription.pack.used', $this->max_items, ['used' => $this->usedPlaces(), 'count' => $this->max_items], $locale);
    }

    /** « Pack 10 offres » (décision 2026-12-14-mes-packs). */
    public function titleLabel(?string $locale = null): string
    {
        return trans_choice('subscription::subscription.pack.title', $this->max_items, ['count' => $this->max_items], $locale);
    }

    /** « 4/10 offres » ; `$used` : ses places occupées, déjà comptées, sinon comptées ici. */
    public function occupiedLabel(?string $locale = null, ?int $used = null): string
    {
        return trans_choice('subscription::subscription.pack.occupied', $this->max_items, ['used' => $used ?? $this->usedPlaces(), 'count' => $this->max_items], $locale);
    }

    /** « Jusqu'au 13 janv. 2027 » ; fini, « Terminé le 2 déc. 2026 » ; sans dates, `null`. */
    public function periodLabel(?string $locale = null): ?string
    {
        if ($this->expires_at === null) {
            return null;
        }
        $locale ??= app()->getLocale();

        return (string) __('subscription::subscription.pack.'.($this->isRunning() ? 'until' : 'ended_on'), ['date' => $this->expires_at->copy()->locale($locale)->isoFormat('ll')], $locale);
    }
}
