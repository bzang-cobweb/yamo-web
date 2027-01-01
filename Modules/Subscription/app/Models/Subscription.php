<?php

namespace Modules\Subscription\Models;

use App\Models\Concerns\HasLocalDay;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Location\Models\Country;
use Modules\Subscription\Database\Factories\SubscriptionFactory;
use Modules\Subscription\Support\SubscribableTypes;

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
 * @property int $max_items
 * @property int $price
 * @property bool $active
 * @property Carbon|null $starts_at
 * @property Carbon|null $expires_at
 * @property bool $once_per_target
 */
#[Fillable(['type', 'country_id', 'months', 'max_items', 'price', 'active', 'starts_at', 'expires_at', 'once_per_target'])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    use HasLocalDay;

    protected static function newFactory(): SubscriptionFactory
    {
        return SubscriptionFactory::new();
    }

    protected function casts(): array
    {
        return [
            'months' => 'integer',
            'max_items' => 'integer',
            'price' => 'integer',
            'active' => 'boolean',
            'starts_at' => 'date',
            'expires_at' => 'date',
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
     * Les formules proposées pour le type `$type` dans le pays `$countryId` : actives, dans leur période, la moins chère
     * d'abord.
     *
     * @param  Builder<Subscription>  $query
     */
    public function scopeOfferedFor(Builder $query, string $type, int $countryId): void
    {
        $query->where('type', $type)->where('country_id', $countryId)->where('active', true)
            // Dans sa période, si elle en a une : à partir de son début, jusqu'à sa fin comprise (décision
            // 2026-12-14-formule-periode).
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhereRaw('date(starts_at) <= '.self::localTodaySql()))
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhereRaw('date(expires_at) >= '.self::localTodaySql()))
            // Un pack payant dure un mois ; seul son nombre d'offres change (décision 2026-12-14-packs-mensuels) ; un pack à 0
            // dit ses mois (décision 2026-12-14-pack-gratuit-en-mois).
            // Pas une mise en avant : ses formules disent leur durée, comme dans le back-office (contrat
            // 2026-12-20-partenaire-en-vedette).
            ->when(app(SubscribableTypes::class)->isPacked($type) && ! app(SubscribableTypes::class)->isPromotion($type), fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('months', 1)->orWhere('price', 0)))
            // Du moins cher au plus cher, le gratuit d'abord (décision 2026-12-14-tarifs-prix-croissant).
            ->orderBy('price')
            ->orderBy('months')
            ->orderBy('max_items');
    }

    /** Sa période de proposition : « Du 1 janv. 2027 au 31 mars 2027 », « À partir du … », « Jusqu'au … » ; sans dates, `null`. */
    public function periodLabel(?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $date = fn (Carbon $day): string => $day->copy()->locale($locale)->isoFormat('ll');

        return match (true) {
            $this->starts_at !== null && $this->expires_at !== null => (string) __('subscription::subscription.plans.period_between', ['from' => $date($this->starts_at), 'until' => $date($this->expires_at)], $locale),
            $this->starts_at !== null => (string) __('subscription::subscription.plans.period_from', ['date' => $date($this->starts_at)], $locale),
            $this->expires_at !== null => (string) __('subscription::subscription.plans.period_until', ['date' => $date($this->expires_at)], $locale),
            default => null,
        };
    }

    /** Sa durée lisible (« 1 mois », « 12 mois »). */
    public function durationLabel(?string $locale = null): string
    {
        return trans_choice('subscription::subscription.months', $this->months, ['count' => $this->months], $locale);
    }

    /**
     * Son prix par cible et par mois : son prix par mois divisé par son nombre de cibles, arrondi ; ce qui se compare
     * d'une formule à l'autre (décision 2026-12-14-packs-mensuels). Pour un partenaire (une cible), son prix par mois.
     */
    public function unitPrice(): int
    {
        return (int) round($this->monthlyPrice() / max(1, (int) $this->max_items));
    }

    /** « 20 000 FCFA par mois » ; gratuite, « Essai gratuit pendant 3 mois » (décision 2026-12-14-pack-gratuit-en-mois). */
    public function perMonthLabel(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return (int) $this->price === 0
            ? trans_choice('subscription::subscription.pack.free_for', $this->months, ['count' => $this->months], $locale)
            : (string) __('subscription::subscription.pricing.per_month', ['price' => $this->priceLabel($locale)], $locale);
    }

    /** « Soit 4 000 FCFA par offre » pour un pack de plusieurs offres, payant ; sinon `null`. */
    public function perItemLabel(?string $locale = null): ?string
    {
        if ((int) $this->max_items <= 1 || (int) $this->price === 0) {
            return null;
        }
        $locale ??= app()->getLocale();

        return (string) __('subscription::subscription.pack.per_item', ['price' => UserSubscription::formatAmount($this->unitPrice(), $this->country?->currency, $locale)], $locale);
    }

    /** Le nombre de cibles qu'elle couvre : « 5 offres » (contrat 2026-12-14-abonnements-packs). */
    public function itemsLabel(?string $locale = null): string
    {
        return trans_choice('subscription::subscription.pack.items', $this->max_items, ['count' => $this->max_items], $locale);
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
