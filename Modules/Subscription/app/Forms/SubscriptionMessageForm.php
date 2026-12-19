<?php

namespace Modules\Subscription\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;

/**
 * « Écrire » à l'équipe au sujet d'un abonnement (décision 2026-12-04-messages-abonnement), depuis la page de sa
 * notification : un message, dans un panneau ; `record` : l'abonnement pris. Pour qui le gère (l'auteur d'une offre, les
 * administrateurs d'un partenaire).
 */
class SubscriptionMessageForm extends Form
{
    /** « Écrire » au sujet d'un abonnement, ouvert en panneau. */
    public static function link(UserSubscription $subscription): string
    {
        return AppScreen::form(self::name(), $subscription->getKey());
    }

    public const MAX_LENGTH = 1000;

    private ?UserSubscription $subscription = null;

    public static function name(): string
    {
        return 'subscription.message';
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $subscription = UserSubscription::query()->find((int) $key) ?? abort(404);
        Gate::forUser($this->user)->authorize('message', $subscription);
        $this->subscription = $subscription;

        return $this;
    }

    public function fields(): array
    {
        return [
            Field::textarea('message')
                ->label(__('subscription::subscription.message.field'))
                ->hideLabel()
                ->placeholder(__('subscription::subscription.message.placeholder'))
                ->required()
                ->maxLength(self::MAX_LENGTH),
        ];
    }

    /**
     * « Écrire à l'équipe » ; pour un pack, le nom de l'app (« Stay »), comme l'auteur de ses messages dans le fil (« titre
     * panel du bouton écrire dans le fil mettre le nom de l'app à la place de écrire à l'équipe dans un pack »).
     */
    public function title(): string
    {
        if ($this->subscription?->target() instanceof SubscriptionPack) {
            return (string) config('app.name');
        }

        return (string) __('subscription::subscription.message.form_title');
    }

    /** L'abonnement dont on parle : « Référence STAY-AB12CD ». */
    public function subtitle(): ?string
    {
        return $this->subscription === null ? null : (string) __('subscription::subscription.message.about', ['reference' => $this->subscription->reference]);
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submission(): ?Submission
    {
        return $this->subscription === null ? null : Submission::toRoute(
            'api.v1.subscriptions.messages.store',
            SuccessAction::BACK,
            __('subscription::subscription.message.sent'),
            parameters: ['userSubscription' => $this->subscription->getKey()],
        );
    }

    public function submitLabel(): string
    {
        return __('subscription::subscription.message.submit');
    }
}
