<?php

namespace Modules\Subscription\Models;

use App\Support\Reference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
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
 * @property int|null $user_id
 * @property int|null $subscription_id
 * @property int|null $subscription_pack_id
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
 * @property Carbon|null $payment_reminded_at
 */
#[Fillable(['user_id', 'subscription_id', 'subscription_pack_id', 'months', 'reference', 'status', 'amount', 'currency', 'payment_method', 'payment_reference', 'starts_at', 'expires_at', 'processed_by', 'processed_at', 'refusal_reason'])]
class UserSubscription extends Model
{
    /** @use HasFactory<UserSubscriptionFactory> */
    use HasFactory;

    protected $table = 'user_subscriptions';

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
            'payment_reminded_at' => 'datetime',
        ];
    }

    /**
     * Les packs dont le dernier abonnement a l'un des statuts `$statuses` : leurs identifiants, en sous-requête (le
     * filtre « Statut » de leur conversation d'abonnement, décision 2026-12-09-filtre-messages-statuts).
     *
     * @param  list<string>  $statuses
     * @return Builder<self>
     */
    public static function packsWhoseLatestIs(array $statuses): Builder
    {
        return self::query()->select('subscription_pack_id')
            ->whereIn('status', $statuses)
            ->whereIn('id', self::query()->selectRaw('max(id)')->groupBy('subscription_pack_id'));
    }

    /**
     * Une référence libre, « STAY-CMOFSB-4H8KQ2 » : le pays de la formule, le type de la cible (`OF` une offre, `PA` un
     * partenaire), `SB` (décision 2026-12-12-references) ; celles d'avant gardent leur forme « STAY-4H8KQ2 ».
     *
     * @param  class-string<Subscribable>|null  $target
     */
    public static function newReference(?string $country = null, ?string $target = null): string
    {
        $kind = ($target === null ? '' : $target::subscriptionReferenceCode()).Reference::SUBSCRIPTION;

        return Reference::make($country, $kind, fn (string $reference): bool => self::query()->where('reference', $reference)->exists());
    }

    /** La formule choisie ; supprimée depuis, `null`. @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** Le pack qu'il a ouvert ou prolongé (contrat 2026-12-14-abonnements-packs). @return BelongsTo<SubscriptionPack, $this> */
    public function pack(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPack::class, 'subscription_pack_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        // Supprimé compris : son nom d'utilisateur reste (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by')->withTrashed();
    }

    public function isPending(): bool
    {
        return $this->status === SubscriptionStatusEnum::PENDING;
    }

    /** Ce qui s'abonne : son pack (décision 2026-12-16-achat-rattache-au-pack). */
    public function target(): ?Subscribable
    {
        return $this->pack;
    }

    /** La période payée, « 27 nov. 2026 → 27 déc. 2026 » ; pas encore validé, `null`. */
    public function periodLabel(?string $locale = null): ?string
    {
        if ($this->starts_at === null || $this->expires_at === null) {
            return null;
        }
        $locale ??= app()->getLocale();

        return $this->starts_at->copy()->locale($locale)->isoFormat('ll').' → '.$this->expires_at->copy()->locale($locale)->isoFormat('ll');
    }

    /**
     * « Prolongé jusqu'au 16 janv. 2027 » : son pack finit après la période payée, ses jours de suspension rendus, ou des jours ajoutés par l'équipe
     * (décision 2026-12-22-fin-prolongee-au-back-office). Seulement sur le dernier abonnement du pack : la fin des
     * précédents est dépassée par les achats suivants, pas par ces jours-là.
     */
    public function extendedUntilLabel(?string $locale = null): ?string
    {
        $end = $this->pack?->expires_at;
        if ($end === null || $this->expires_at === null || $end->lte($this->expires_at)) {
            return null;
        }
        if ($this->pack->latestPeriod?->is($this) !== true) {
            return null;
        }
        $locale ??= app()->getLocale();

        return (string) __('subscription::subscription.pack.extended_until', ['date' => $end->copy()->locale($locale)->isoFormat('ll')], $locale);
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
