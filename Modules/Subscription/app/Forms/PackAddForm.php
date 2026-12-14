<?php

namespace Modules\Subscription\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;

/**
 * « Ajouter des offres » à un pack, depuis ses offres (décision 2026-12-14-mes-packs) : `?record={pack}` ; ses offres
 * publiées qui ne sont dans aucun pack, à cocher, dans la limite de ses places libres. Envoyé à
 * `POST /api/v1/subscription-packs/{pack}/offers`.
 */
final class PackAddForm extends Form
{
    public const FIELD = 'offers';

    private ?SubscriptionPack $pack = null;

    public static function name(): string
    {
        return 'subscription.pack.add';
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $pack = SubscriptionPack::query()->find((int) $key) ?? abort(404);
        Gate::forUser($this->user)->authorize('manage', $pack);
        $this->pack = $pack;

        return $this;
    }

    /** @return Collection<int, Model> */
    protected function choices(): Collection
    {
        return $this->pack === null ? collect() : app(SubscriptionService::class)->candidatesFor($this->pack);
    }

    public function fields(): array
    {
        $locale = app()->getLocale();

        return [
            Field::multiselect(self::FIELD)
                ->label(__('subscription::subscription.pack.offers_field'))
                ->placeholder(__('subscription::subscription.pack.offers_placeholder'))
                ->options($this->choices()->mapWithKeys(fn (Model $target): array => [(string) $target->getKey() => $target instanceof Packable ? $target->subscriptionTitle($locale) : (string) $target->getKey()])->all())
                ->required(),
        ];
    }

    public function title(): string
    {
        return (string) __('subscription::subscription.pack.add');
    }

    /** « Pack de 10 offres · 6 places libres ». */
    public function subtitle(): ?string
    {
        if ($this->pack === null) {
            return null;
        }
        $free = $this->pack->freePlaces();

        return $this->pack->titleLabel().' · '.trans_choice('subscription::subscription.pack.free_places', $free, ['count' => $free]);
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submission(): ?Submission
    {
        return $this->pack === null ? null : Submission::toRoute('api.v1.subscription-packs.offers.store', SuccessAction::BACK, (string) __('subscription::subscription.pack.added'), parameters: ['pack' => $this->pack->getKey()]);
    }

    public function submitLabel(): string
    {
        return (string) __('subscription::subscription.pack.add_submit');
    }
}
