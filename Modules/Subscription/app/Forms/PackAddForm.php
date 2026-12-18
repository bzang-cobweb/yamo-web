<?php

namespace Modules\Subscription\Forms;

use App\Support\MediaUrl;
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
 * « Ajouter des offres » à un pack, depuis ses offres (décisions 2026-12-14-mes-packs et 2026-12-14-selecteur-offres-ouvert) :
 * `?record={pack}` ; ses offres qui ne sont dans aucun pack, choisies dans la fenêtre du sélecteur, dans la limite de ses
 * places libres. Envoyé à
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
        // Le pack d'un partenaire ne se renomme ni ne se remplit (décision 2026-12-16-pack-partenaire).
        abort_if($pack->owner() !== null, 404);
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
            // Ses offres, choisies dans la fenêtre du sélecteur comme le pays, avec leur photo et leur adresse, plusieurs
            // d'un coup (décision 2026-12-14-selecteur-offres-ouvert).
            Field::multiselect(self::FIELD)
                ->label(__('subscription::subscription.pack.offers_field'))
                ->placeholder(__('subscription::subscription.pack.offers_placeholder'))
                ->options($this->choices()->mapWithKeys(fn (Model $target): array => [(string) $target->getKey() => array_filter([
                    'label' => $target instanceof Packable ? $target->subscriptionTitle($locale) : (string) $target->getKey(),
                    // Son adresse dessous, en gris, et cherchée elle aussi (« mettre adresse en dessous du titre »).
                    'hint' => $target instanceof Packable ? $target->subscriptionLocation($locale) : null,
                    'image' => method_exists($target, 'photoUrl') ? MediaUrl::onRequestHost($target->photoUrl('list')) : null,
                ])])->all())
                ->searchable()
                // Ouvert dans le panneau : sa recherche et ses offres à cocher, sans fenêtre de plus (décision
                // 2026-12-15-selecteur-dans-le-panneau).
                ->inList()
                // Au plus ses places libres.
                ->maxSelected($this->pack?->freePlaces() ?? 0)
                ->hideLabel()
                ->required(),
        ];
    }

    /** « Sélectionner des annonces » dans la barre ; le bouton qui l'ouvre garde « Ajouter des annonces ». */
    public function navigationTitle(): string
    {
        return (string) __('subscription::subscription.pack.add_title');
    }

    /** Son nom sous la barre (décision 2026-12-18-pack-ajouter-retirer-sous-titre). */
    public function navigationSubtitle(): ?string
    {
        return $this->pack?->displayLabel();
    }

    public function title(): ?string
    {
        return null;
    }

    /** Dans le contenu, ses places occupées sur ses places (« 1/5 places »). */
    public function subtitle(): ?string
    {
        if ($this->pack === null) {
            return null;
        }

        return trans_choice('subscription::subscription.pack.places_used', (int) $this->pack->max_items, ['used' => $this->pack->usedPlaces(), 'count' => $this->pack->max_items]);
    }

    /** À sa hauteur maximale : une longue liste d'offres à parcourir (« le panel du sélecteur avec hauteur max »). */
    public function fitsContent(): bool
    {
        return false;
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
