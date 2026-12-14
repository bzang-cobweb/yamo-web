<?php

namespace Modules\Subscription\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Location\Models\Country;
use Modules\Subscription\Database\Factories\SubscriptionFactory;

/**
 * Une formule d'abonnement (table `subscriptions`, décision 2026-12-04-formules-abonnement) : ce qu'elle prolonge
 * (`type` : `offer`, `partner`), son pays, sa durée en mois et son prix dans la devise du pays (0 : gratuite), réglés au
 * back-office. L'app propose les formules actives du type et du pays de l'offre ou du partenaire à prolonger ; une
 * formule « une seule fois » (`once_per_target`) ne l'est plus à une cible qui l'a déjà eue (décision
 * 2026-12-13-formule-une-seule-fois).
 *
 * @property int $id
 * @property string $type
 * @property int $country_id
 * @property int $months
 * @property int $price
 * @property bool $active
 * @property bool $once_per_target
 */
#[Fillable(['type', 'country_id', 'months', 'price', 'active', 'once_per_target'])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    protected static function newFactory(): SubscriptionFactory
    {
        return SubscriptionFactory::new();
    }

    protected function casts(): array
    {
        return [
            'months' => 'integer',
            'price' => 'integer',
            'active' => 'boolean',
            'once_per_target' => 'boolean',
        ];
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** Les abonnements pris avec elle. @return HasMany<UserSubscription, $this> */
    public function userSubscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    /**
     * Les formules proposées pour le type `$type` dans le pays `$countryId` : actives, la plus courte d'abord.
     *
     * @param  Builder<Subscription>  $query
     */
    public function scopeOfferedFor(Builder $query, string $type, int $countryId): void
    {
        $query->where('type', $type)->where('country_id', $countryId)->where('active', true)->orderBy('months');
    }

    /** Sa durée lisible (« 1 mois », « 12 mois »). */
    public function durationLabel(?string $locale = null): string
    {
        return trans_choice('subscription::subscription.months', $this->months, ['count' => $this->months], $locale);
    }

    /** Son prix lisible dans la devise de son pays (« 5 000 FCFA ») ; 0, « Gratuit ». */
    public function priceLabel(?string $locale = null): string
    {
        return UserSubscription::formatAmount($this->price, $this->country?->currency, $locale ?? app()->getLocale());
    }

    /** Le prix par mois : son prix divisé par sa durée, arrondi (décision 2026-12-14-tarifs-ligne-a-partir-de). */
    public function monthlyPrice(): int
    {
        return (int) round($this->price / max(1, (int) $this->months));
    }

    /**
     * « 7 500 FCFA par mois », pour une formule de plus d'un mois ; `null` pour un mois ou gratuite (décision
     * 2026-12-14-tarifs-prix-mensuel).
     */
    public function monthlyLabel(?string $locale = null): ?string
    {
        if ((int) $this->months <= 1 || (int) $this->price === 0) {
            return null;
        }
        $locale ??= app()->getLocale();

        return (string) __('subscription::subscription.pricing.per_month', ['price' => UserSubscription::formatAmount($this->monthlyPrice(), $this->country?->currency, $locale)], $locale);
    }

    /** L'option de l'écran « Prolonger » : « 3 mois · 15 000 FCFA ». */
    public function optionLabel(?string $locale = null): string
    {
        return $this->durationLabel($locale).' · '.$this->priceLabel($locale);
    }
}
