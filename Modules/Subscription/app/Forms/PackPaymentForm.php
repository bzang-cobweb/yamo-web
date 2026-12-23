<?php

namespace Modules\Subscription\Forms;

use App\Models\Setting;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Illuminate\Support\Facades\Gate;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;

/**
 * « Paiement » depuis le menu ⋮ de la page d'un pack (« mettre le lien info paiement dans menu page pack »), comme
 * dans son fil : `?record={pack}` ; en lecture seule, le pack (« 10 offres · 2 000 FCFA / mois »), la référence et le
 * statut de son abonnement à payer (sinon le dernier), puis les indications de paiement de son pays. Son détenteur ; celui d'un partenaire,
 * tous ses membres.
 */
final class PackPaymentForm extends Form
{
    private ?SubscriptionPack $pack = null;

    private ?UserSubscription $subscription = null;

    public static function name(): string
    {
        return 'subscription.pack.payment';
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $pack = SubscriptionPack::query()->find((int) $key) ?? abort(404);
        Gate::forUser($this->user)->authorize('read', $pack);
        $this->pack = $pack;
        $this->subscription = $pack->pendingSubscription() ?? $pack->latestSubscription();

        return $this;
    }

    public function fields(): array
    {
        if ($this->pack === null || $this->subscription === null) {
            return [];
        }
        $locale = app()->getLocale();
        $status = $this->subscription->status;

        return [
            // Le pack d'un partenaire : « Abonnement », sa formule et son prix, comme sur sa page « Abonnement » (décision
            // 2026-12-17-paiement-abonnement-comme-pack).
            $this->pack->owner() !== null
                ? Field::text('pack')
                    ->label(__('subscription::subscription.form.field'))
                    ->default(implode(' · ', [
                        trans_choice('subscription::subscription.months', $this->subscription->months, ['count' => $this->subscription->months], $locale),
                        $this->subscription->amount > 0 ? $this->subscription->formattedAmount($locale) : (string) __('subscription::subscription.free', [], $locale),
                    ]))
                    ->readonly()
                : Field::text('pack')
                    ->label($this->pack->kindLabel($locale))
                    ->default($this->pack->infoLine($this->subscription, $locale))
                    ->readonly(),
            Field::text('reference')
                ->label(__('subscription::subscription.fields.reference'))
                ->default($this->subscription->reference)
                ->readonly(),
            Field::text('status')
                ->label(__('subscription::subscription.fields.status'))
                ->default($status === SubscriptionStatusEnum::PENDING ? (string) __('subscription::subscription.card_pending') : $status->label())
                ->readonly(),
            // Sa date (décision 2026-12-18-paiement-sous-titre-et-date) : demandé le, puis, validé, jusqu'à quand il vaut,
            // comme « Paiement » de son fil.
            Field::text('created_at')
                ->label(__('subscription::subscription.fields.created_at'))
                ->default($this->subscription->created_at?->copy()->locale($locale)->isoFormat('ll'))
                ->readonly(),
            ...($status === SubscriptionStatusEnum::VALIDATED && $this->subscription->expires_at !== null ? [
                Field::text('valid_until')
                    ->label(__('subscription::subscription.info.valid_until'))
                    ->default($this->subscription->expires_at->copy()->locale($locale)->isoFormat('ll'))
                    ->readonly(),
            ] : []),
        ];
    }

    public function navigationTitle(): string
    {
        return (string) __('subscription::subscription.info.menu');
    }

    /** Sous « Paiement », le nom du pack, ou du partenaire (décision 2026-12-18-paiement-sous-titre-et-date). */
    public function navigationSubtitle(): ?string
    {
        // Un abonnement de mise en avant : le nom de son annonce (décision 2026-12-18-mise-en-avant-terme-abonnement).
        $name = $this->pack === null ? '' : trim($this->pack->promotedTarget()?->subscriptionTitle(app()->getLocale()) ?? $this->pack->displayLabel(app()->getLocale()));

        return $name === '' ? null : $name;
    }

    /** Les indications de paiement du pays du pack, comme dans « Paiement » de son fil. */
    public function description(): ?string
    {
        $instructions = $this->pack === null ? null : Setting::paymentInstructions(app()->getLocale(), (int) $this->pack->country_id);

        return $instructions === null || trim($instructions) === '' ? null : $instructions;
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function hidesSubmit(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('subscription::subscription.info.menu');
    }
}
