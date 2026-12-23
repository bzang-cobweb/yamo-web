<?php

namespace Modules\Subscription\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;

/**
 * « Annuler la prolongation » (contrat 2026-12-23-annuler-une-prolongation-impayee) : `?record={abonnement}`, la demande
 * elle-même et non son pack, pour ne jamais annuler celle qui l'aurait remplacée. Dans un panneau : sa formule, son montant, sa
 * référence, puis `POST /api/v1/subscriptions/{abonnement}/cancel`. Qui gère le pack, tant qu'elle est en attente.
 */
final class PackCancelExtensionForm extends Form
{
    private const KEY = 'subscription::subscription.cancel_extension.';

    private ?UserSubscription $subscription = null;

    public static function name(): string
    {
        return 'subscription.extension.cancel';
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $subscription = UserSubscription::query()->with('pack')->find((int) $key) ?? abort(404);
        Gate::forUser($this->user)->authorize('cancel', $subscription);
        $this->subscription = $subscription;

        return $this;
    }

    /**
     * Le lien rouge de la page du pack ou de l'abonnement, au-dessus de « Supprimer » ; sans prolongation à annuler, `null`.
     *
     * @return array<string, mixed>|null
     */
    public static function link(SubscriptionPack $pack, User $user): ?array
    {
        $pending = $pack->pendingSubscription();
        if ($pending === null || Gate::forUser($user)->denies('cancel', $pending)) {
            return null;
        }

        return ['key' => 'cancel_extension', 'label' => (string) __(self::KEY.'title'), 'icon' => null, 'description' => null, 'form' => self::name(), 'record' => (string) $pending->getKey(), 'opens_in' => 'sheet', 'destructive' => true];
    }

    public function fields(): array
    {
        if ($this->subscription === null) {
            return [];
        }
        $locale = app()->getLocale();

        return [
            Field::text('plan')
                ->label(__('subscription::subscription.form.field'))
                ->default(trans_choice('subscription::subscription.months', $this->subscription->months, ['count' => $this->subscription->months], $locale).' · '.$this->subscription->formattedAmount($locale))
                ->readonly(),
            Field::text('reference')
                ->label(__('subscription::subscription.fields.reference'))
                ->default($this->subscription->reference)
                ->readonly(),
        ];
    }

    public function navigationTitle(): string
    {
        return (string) __(self::KEY.'title');
    }

    /** Comme « Supprimer » : le nom du pack ou du partenaire, le titre de l'annonce mise en avant. */
    public function navigationSubtitle(): ?string
    {
        $pack = $this->subscription?->pack;

        return $pack?->promotedTarget()?->subscriptionTitle(app()->getLocale()) ?? $pack?->displayLabel(app()->getLocale());
    }

    public function description(): ?string
    {
        $pack = $this->subscription?->pack;

        return (string) __(self::KEY.($pack !== null && ($pack->isOwned() || $pack->isPromotion()) ? 'confirm' : 'confirm_pack'));
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __(self::KEY.'title');
    }

    public function submission(): ?Submission
    {
        return $this->subscription === null ? null : Submission::toRoute('api.v1.subscriptions.cancel', SuccessAction::BACK, (string) __(self::KEY.'done'), true, ['userSubscription' => $this->subscription->getKey()]);
    }
}
