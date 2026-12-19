<?php

namespace Modules\Subscription\Forms;

use App\Models\Setting;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Illuminate\Support\Facades\Gate;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Support\SubscribableTypes;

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
     * Le lien de l'app vers l'étape de confirmation de `$subscription`, rendu par l'envoi (`next`) : dans le panneau des
     * formules d'où il vient (décision 2026-12-17-formules-partenaire-en-panneau).
     */
    public static function link(UserSubscription $subscription): string
    {
        return AppScreen::form(self::name(), $subscription->getKey());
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
            // Un pack d'annonces : sa taille et son prix par mois, « Pack 5 annonces · 15 000 FCFA par mois » (décision
            // 2026-12-18-prendre-un-pack-confirmation) ; un partenaire, sa durée et son prix.
            // Une mise en avant : sa durée et son prix, comme un partenaire, sous son nom (« À la une »).
            $this->isOfferPack() && app(SubscribableTypes::class)->isPromotion($this->pack?->type) ? Field::text('plan')
                ->label(__('subscription::subscription.promotion.'.$this->pack?->type.'.label'))
                ->default(implode(' · ', [
                    trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale),
                    $subscription->amount > 0 ? $subscription->formattedAmount($locale) : (string) __('subscription::subscription.free', [], $locale),
                ]))
                ->readonly() : ($this->isOfferPack() ? Field::text('plan')
                ->label(__('subscription::subscription.pack.page_title'))
                ->default($this->pack?->titleLabel($locale).' · '.SubscriptionPack::monthlyPrice($subscription, $locale))
                ->readonly() : Field::text('plan')
                ->label(__('subscription::subscription.form.field'))
                ->default(implode(' · ', [
                    trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale),
                    $subscription->amount > 0 ? $subscription->formattedAmount($locale) : (string) __('subscription::subscription.free', [], $locale),
                ]))
                ->readonly()),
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

    /** L'annonce d'un pack d'annonces qui n'en a qu'une ; sinon `null`. */
    private function singleOffer(): ?Subscribable
    {
        if (! $this->isOfferPack() || $this->pack?->members()->count() !== 1) {
            return null;
        }
        $offer = $this->pack->members()->first();

        return $offer instanceof Subscribable ? $offer : null;
    }

    /** Un pack d'annonces (de publication ou de mise en avant), pas celui d'un partenaire. */
    private function isOfferPack(): bool
    {
        return $this->pack !== null && $this->pack->owner() === null;
    }

    /**
     * Comme le panneau d'où il vient : « Choisir un abonnement » d'un partenaire ; « Prendre un pack », « Mettre à la une »
     * d'une annonce.
     */
    public function navigationTitle(): string
    {
        if ($this->isOfferPack()) {
            $type = (string) $this->pack?->type;

            return (string) __(app(SubscribableTypes::class)->isPromotion($type) ? 'subscription::subscription.promotion.'.$type.'.buy' : 'subscription::subscription.pack.buy');
        }

        return (string) __('subscription::subscription.form.choose_title');
    }

    /** Ce qui est abonné : le nom du partenaire. */
    public function navigationSubtitle(): ?string
    {
        // Un pack d'annonces pris depuis une annonce (sa seule annonce) ou un abonnement de mise en avant : le titre de
        // l'annonce, comme le panneau d'où il vient (décision 2026-12-18-confirmation-sous-titre-annonce).
        $name = trim((string) ($this->singleOffer()?->subscriptionTitle(app()->getLocale()) ?? $this->pack?->displayLabel()));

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
        if ($this->subscription === null) {
            return null;
        }
        // Un pack d'annonces : il démarre dès réception du paiement.
        // Une mise en avant : sur la page de l'annonce, plus dans « Mes packs ».
        if ($this->isOfferPack() && app(SubscribableTypes::class)->isPromotion($this->pack?->type)) {
            return (string) __($this->pending() ? 'subscription::subscription.promotion.pending_text' : 'subscription::subscription.promotion.validated_text');
        }
        if ($this->isOfferPack()) {
            return (string) __($this->pending() ? 'subscription::subscription.confirm.pack_pending_text' : 'subscription::subscription.confirm.pack_validated_text');
        }

        return (string) __($this->pending() ? 'subscription::subscription.confirm.pending_text' : 'subscription::subscription.confirm.validated_text');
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
