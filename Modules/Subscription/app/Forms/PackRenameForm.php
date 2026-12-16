<?php

namespace Modules\Subscription\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * « Renommer le pack » (décision 2026-12-15-nom-du-pack) : `?record={pack}` ; son nom, obligatoire, 50 caractères au
 * plus. Envoyé à `PUT /api/v1/subscription-packs/{pack}`, son détenteur seul.
 */
final class PackRenameForm extends Form
{
    public const FIELD = 'name';

    public const MAX = 50;

    private ?SubscriptionPack $pack = null;

    public static function name(): string
    {
        return 'subscription.pack.rename';
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $pack = SubscriptionPack::query()->find((int) $key) ?? abort(404);
        // Le pack d'un partenaire ne se renomme ni ne se remplit (décision 2026-12-16-pack-partenaire).
        abort_if($pack->owner() !== null, 404);
        Gate::forUser($this->user)->authorize('manage', $pack);
        $this->pack = $pack;

        return $this;
    }

    public function fields(): array
    {
        return [
            Field::text(self::FIELD)
                ->label(__('subscription::subscription.pack.name_label'))
                ->placeholder($this->pack?->titleLabel())
                ->maxLength(self::MAX)
                ->default($this->pack?->name)
                ->required(),
        ];
    }

    public function navigationTitle(): string
    {
        return (string) __('subscription::subscription.pack.rename');
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('subscription::subscription.pack.rename_submit');
    }

    public function submission(): ?Submission
    {
        return $this->pack === null ? null : Submission::toRoute('api.v1.subscription-packs.update', SuccessAction::BACK, (string) __('subscription::subscription.pack.renamed'), parameters: ['pack' => $this->pack->getKey()]);
    }
}
