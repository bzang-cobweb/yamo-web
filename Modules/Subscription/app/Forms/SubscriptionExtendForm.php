<?php

namespace Modules\Subscription\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * « Prolonger » une offre ou un partenaire (décision 2026-12-04-formules-abonnement) : `?record={type}.{id}`
 * (`offer.3`, `partner.5`). Les formules de son type et de son pays, une seule à choisir (une carte : « 3 mois », « 15 000 FCFA ») ;
 * envoyé à la route du type (`POST /api/v1/offers/{offer}/extend`), avec les droits de sa policy (`extend`).
 */
class SubscriptionExtendForm extends Form
{
    /** Le champ de la formule choisie. */
    public const FIELD = 'subscription';

    private (Model&Subscribable)|null $target = null;

    private ?string $type = null;

    public static function name(): string
    {
        return 'subscription.extend';
    }

    public function forRecord(string $key): static
    {
        [$type, $id] = array_pad(explode('.', $key, 2), 2, '');
        abort_unless($type !== '' && ctype_digit($id), 404);
        $target = app(SubscribableTypes::class)->find($type, (int) $id) ?? abort(404);
        Gate::forUser($this->user)->authorize('extend', $target);
        $this->target = $target;
        $this->type = $type;

        return $this;
    }

    public function fields(): array
    {
        $locale = app()->getLocale();
        $plans = $this->target === null ? collect() : app(SubscriptionService::class)->plansFor($this->target);

        return [
            // En cartes, une par abonnement : sa durée en gras, son prix dessous (décision 2026-12-04-abonnements-en-cartes).
            Field::radio(self::FIELD)
                ->label(__('subscription::subscription.form.field'))
                ->options($plans->mapWithKeys(fn (Subscription $plan): array => [(string) $plan->getKey() => ['label' => $plan->durationLabel($locale), 'hint' => $plan->priceLabel($locale)]])->all())
                ->cards()
                ->required(),
        ];
    }

    /** « Prolonger « Studio meublé à Akwa » ». */
    public function title(): string
    {
        $name = $this->target?->subscriptionTitle(app()->getLocale()) ?? '';

        return $name === '' ? (string) __('subscription::subscription.extend') : (string) __('subscription::subscription.form.title', ['name' => $name]);
    }

    /** Jusqu'à quand il est affiché, et comment se paie une formule payante. */
    public function description(): ?string
    {
        if ($this->target === null) {
            return null;
        }
        $end = $this->target->getAttribute('expires_at');
        $locale = app()->getLocale();
        $until = $end !== null && $this->target->isDisplayRunning()
            ? __('subscription::subscription.form.until', ['date' => $end->copy()->locale($locale)->isoFormat('LL')])
            : __('subscription::subscription.form.ended');

        return $until.' '.__('subscription::subscription.form.payment');
    }

    /** Dans un panneau, à la hauteur des formules. */
    public function fitsContent(): bool
    {
        return true;
    }

    public function submission(): ?Submission
    {
        $route = $this->type === null ? null : app(SubscribableTypes::class)->route($this->type);
        if ($this->target === null || $route === null) {
            return null;
        }

        return Submission::toRoute($route['route'], SuccessAction::BACK, __('subscription::subscription.form.sent'), parameters: [$route['parameter'] => $this->target->getKey()]);
    }

    public function submitLabel(): string
    {
        return __('subscription::subscription.form.submit');
    }
}
