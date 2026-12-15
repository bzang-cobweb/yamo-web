<?php

namespace Modules\Subscription\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Models\User;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Services\SubscriptionService;

/**
 * « Prendre ce pack », ouvert depuis une formule de « Tarifs » dans un panneau à la hauteur de son contenu (contrat
 * 2026-12-14-acheter-un-pack, « dans un panel avec hauteur adaptée ») : `?record={formule}`. Le pack, son prix, ce qui
 * suit (le paiement, ou l'essai qui démarre) ; envoyé à `POST /api/v1/subscription-plans/{plan}/packs`.
 */
final class PackBuyForm extends Form
{
    private ?Subscription $plan = null;

    public static function name(): string
    {
        return 'subscription.pack.buy';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    /** Une formule que son compte peut acheter ; sinon introuvable. */
    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key) && $this->user instanceof User, 404);
        $plan = Subscription::query()->find((int) $key);
        $buyable = $plan instanceof Subscription
            && app(SubscriptionService::class)->plansForHolder((int) $this->user->getAuthIdentifier(), (string) $plan->type, (int) $plan->country_id)->contains('id', $plan->getKey());
        abort_unless($buyable, 404);
        $this->plan = $plan;

        return $this;
    }

    /** Son nom, obligatoire, 50 caractères au plus (décision 2026-12-15-nom-du-pack). */
    public function fields(): array
    {
        return [
            Field::text(PackRenameForm::FIELD)
                ->label(__('subscription::subscription.pack.name_label'))
                ->placeholder($this->plan === null ? null : trans_choice('subscription::subscription.pack.title', max(1, (int) $this->plan->max_items), ['count' => max(1, (int) $this->plan->max_items)]))
                ->maxLength(PackRenameForm::MAX)
                ->required(),
        ];
    }

    private function free(): bool
    {
        return $this->plan !== null && (int) $this->plan->price === 0;
    }

    public function navigationTitle(): string
    {
        return (string) __('subscription::subscription.pack.buy_one');
    }

    /** « Pack 5 offres ». */
    public function title(): string
    {
        $items = max(1, (int) ($this->plan?->max_items ?? 1));

        return trans_choice('subscription::subscription.pack.title', $items, ['count' => $items]);
    }

    /** « 1 500 FCFA par mois », « Essai gratuit pendant 6 mois ». */
    public function subtitle(): ?string
    {
        return $this->plan?->perMonthLabel();
    }

    /** Payant : la référence et le paiement suivent ; gratuit : il démarre aujourd'hui. */
    public function description(): ?string
    {
        return $this->plan === null ? null : (string) __('subscription::subscription.pack.'.($this->free() ? 'buy_free_text' : 'buy_text'));
    }

    public function titleAlign(): string
    {
        return 'center';
    }

    /** Un panneau à la hauteur de son contenu. */
    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('subscription::subscription.pack.'.($this->free() ? 'buy_free_submit' : 'buy_one'));
    }

    public function submission(): ?Submission
    {
        if ($this->plan === null) {
            return null;
        }

        // Le panneau se ferme, le message s'affiche.
        return Submission::toRoute('api.v1.subscription-plans.packs.store', SuccessAction::CLOSE, (string) __('subscription::subscription.pack.'.($this->free() ? 'bought_free' : 'bought')), parameters: ['plan' => $this->plan->getKey()]);
    }
}
