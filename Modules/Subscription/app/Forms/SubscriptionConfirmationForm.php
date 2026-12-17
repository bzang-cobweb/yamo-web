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
 * L'étape après « Choisir cet abonnement » (décision 2026-12-16-abonnement-partenaire-confirmation) :
 * `?record={achat}`, ouverte par l'app à la place du formulaire envoyé (suite `next`, décision
 * 2026-12-17-etape-apres-envoi). D'abord le succès (« Abonnement choisi » et ce qui suit), ensuite les informations de
 * paiement de cet achat-là, en lecture seule : sa formule et son prix, sa référence, son statut et les indications de
 * paiement de son pays. Sans bouton : la croix ferme. Pour ceux qui gèrent son pack.
 */
final class SubscriptionConfirmationForm extends Form
{
    private ?UserSubscription $subscription = null;

    private ?SubscriptionPack $pack = null;

    public static function name(): string
    {
        return 'subscription.confirmation';
    }

    /**
     * Le lien de l'app vers l'étape de confirmation de `$subscription`, rendu par l'envoi (`next`) : en page, comme les
     * formules d'où il vient (décision 2026-12-17-abonnement-partenaire-toujours-en-page).
     */
    public static function link(UserSubscription $subscription): string
    {
        return '/profile/page/'.self::name().'?record='.$subscription->getKey();
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $subscription = UserSubscription::query()->with('pack')->find((int) $key) ?? abort(404);
        $pack = $subscription->pack ?? abort(404);
        Gate::forUser($this->user)->authorize('manage', $pack);
        $this->subscription = $subscription;
        $this->pack = $pack;

        return $this;
    }

    private function pending(): bool
    {
        return $this->subscription?->status === SubscriptionStatusEnum::PENDING;
    }

    public function fields(): array
    {
        if ($this->subscription === null) {
            return [];
        }
        $locale = app()->getLocale();
        $subscription = $this->subscription;
        $instructions = $this->pending() ? Setting::paymentInstructions($locale, (int) $this->pack?->country_id) : null;

        return array_values(array_filter([
            Field::text('plan')
                ->label(__('subscription::subscription.form.field'))
                ->default(implode(' · ', [
                    trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale),
                    $subscription->amount > 0 ? $subscription->formattedAmount($locale) : (string) __('subscription::subscription.free', [], $locale),
                ]))
                ->readonly(),
            Field::text('reference')
                ->label(__('subscription::subscription.fields.reference'))
                ->default($subscription->reference)
                ->readonly(),
            Field::text('status')
                ->label(__('subscription::subscription.fields.status'))
                ->default($this->pending() ? (string) __('subscription::subscription.card_pending') : $subscription->status->label())
                ->readonly(),
            // En attente : comment payer, les indications de son pays.
            $instructions === null || trim($instructions) === '' ? null : Field::textarea('payment')
                ->label(__('subscription::subscription.info.menu'))
                ->default(trim($instructions))
                // En lecture seule : sans limite, donc sans compteur de caractères.
                ->maxLength(null)
                ->readonly(),
        ]));
    }

    /** « Abonnement », comme le panneau d'où il vient. */
    public function navigationTitle(): string
    {
        return (string) __('subscription::subscription.form.choose_title');
    }

    /** Ce qui est abonné : le nom du partenaire. */
    public function navigationSubtitle(): ?string
    {
        $name = trim((string) $this->pack?->displayLabel());

        return $name === '' ? null : $name;
    }

    /** D'abord le succès : « Abonnement choisi » ; gratuit, validé aussitôt, « Abonnement validé ». */
    public function title(): ?string
    {
        return $this->subscription === null ? null : (string) __($this->pending() ? 'subscription::subscription.confirm.pending_title' : 'subscription::subscription.confirm.validated_title');
    }

    /** Ce qui se passe ensuite ; les informations de paiement suivent, en champs. */
    public function description(): ?string
    {
        return $this->subscription === null ? null : (string) __($this->pending() ? 'subscription::subscription.confirm.pending_text' : 'subscription::subscription.confirm.validated_text');
    }

    public function titleAlign(): string
    {
        return 'start';
    }

    /** À la hauteur maximale, comme le panneau des formules d'où il vient : le panneau garde sa hauteur. */
    public function fitsContent(): bool
    {
        return false;
    }

    public function hidesSubmit(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('subscription::subscription.form.choose_title');
    }
}
