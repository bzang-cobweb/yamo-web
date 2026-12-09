<?php

namespace Modules\Subscription\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Database\Factories\UserSubscriptionFactory;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;

/**
 * Un abonnement pris (table `user_subscriptions`, décisions 2026-12-03-abonnements et 2026-12-04-formules-abonnement) :
 * une formule (`Subscription`) choisie pour prolonger une offre ou un partenaire. Gratuite, il est validé dès sa demande ;
 * payante, il attend que l'équipe reçoive le paiement, fait hors de l'app avec sa référence, et le valide au back-office.
 * Il garde la preuve : formule, durée, montant, référence, moyen et référence du paiement, la période obtenue.
 *
 * @property int $id
 * @property string $subscribable_type
 * @property int $subscribable_id
 * @property int|null $user_id
 * @property int|null $subscription_id
 * @property int $months
 * @property string $reference
 * @property SubscriptionStatusEnum $status
 * @property int $amount
 * @property string|null $currency
 * @property PaymentMethodEnum|null $payment_method
 * @property string|null $payment_reference
 * @property Carbon|null $starts_at
 * @property Carbon|null $expires_at
 * @property int|null $processed_by
 * @property Carbon|null $processed_at
 * @property string|null $refusal_reason
 */
#[Fillable(['user_id', 'subscription_id', 'months', 'reference', 'status', 'amount', 'currency', 'payment_method', 'payment_reference', 'starts_at', 'expires_at', 'processed_by', 'processed_at', 'refusal_reason'])]
class UserSubscription extends Model
{
    /** @use HasFactory<UserSubscriptionFactory> */
    use HasFactory;

    protected $table = 'user_subscriptions';

    /** Le préfixe des références (« STAY-4821 »). */
    public const REFERENCE_PREFIX = 'STAY';

    protected static function newFactory(): UserSubscriptionFactory
    {
        return UserSubscriptionFactory::new();
    }

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatusEnum::class,
            'payment_method' => PaymentMethodEnum::class,
            'months' => 'integer',
            'amount' => 'integer',
            'starts_at' => 'date',
            'expires_at' => 'date',
            'processed_at' => 'datetime',
        ];
    }

    /** Une référence courte et libre : « STAY- » et six caractères sans ambiguïté (ni 0/O ni 1/I). */
    /**
     * Les cibles `$class` (une offre, un partenaire) dont le dernier abonnement a l'un des statuts `$statuses` : leurs
     * identifiants, en sous-requête (le filtre « Statut » de leur conversation d'abonnement, décision
     * 2026-12-09-filtre-messages-statuts).
     *
     * @param  class-string  $class
     * @param  list<string>  $statuses
     * @return Builder<self>
     */
    public static function targetsWhoseLatestIs(string $class, array $statuses): Builder
    {
        $type = (new $class)->getMorphClass();

        return self::query()->select('subscribable_id')
            ->where('subscribable_type', $type)
            ->whereIn('status', $statuses)
            ->whereIn('id', self::query()->selectRaw('max(id)')->where('subscribable_type', $type)->groupBy('subscribable_id'));
    }

    public static function newReference(): string
    {
        do {
            $reference = self::REFERENCE_PREFIX.'-'.Str::upper(Str::of(Str::random(12))->replaceMatches('/[^A-HJ-NP-Z2-9]/i', '')->substr(0, 6)->value());
        } while (strlen($reference) < strlen(self::REFERENCE_PREFIX) + 7 || self::query()->where('reference', $reference)->exists());

        return $reference;
    }

    /** @return MorphTo<Model, $this> */
    public function subscribable(): MorphTo
    {
        return $this->morphTo();
    }

    /** La formule choisie ; supprimée depuis, `null`. @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function isPending(): bool
    {
        return $this->status === SubscriptionStatusEnum::PENDING;
    }

    /** Ce qui s'abonne, s'il existe encore. */
    public function target(): ?Subscribable
    {
        $target = $this->subscribable;

        return $target instanceof Subscribable ? $target : null;
    }

    /** Son montant lisible, comme le prix d'une offre (« 5 000 FCFA ») ; gratuit, « Gratuit ». */
    public function formattedAmount(?string $locale = null): string
    {
        return self::formatAmount($this->amount, $this->currency, $locale ?? app()->getLocale());
    }

    /** Un montant lisible dans la devise `$currency` (« 5 000 FCFA ») ; 0, « Gratuit ». */
    public static function formatAmount(int $amount, ?string $currency, string $locale): string
    {
        if ($amount === 0) {
            return (string) __('subscription::subscription.free', [], $locale);
        }
        if ($currency === null || $currency === '') {
            return (string) Number::format($amount, locale: $locale);
        }

        return (string) Number::currency($amount, $currency, $locale);
    }
}
