<?php

namespace Modules\Subscription\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Step;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * « Prendre un pack » depuis la page d'une offre, dans un panneau (décision 2026-12-16-prendre-un-pack-depuis-une-offre) :
 * `?record=offer.{id}`, quand aucun pack du compte n'a de place pour elle et qu'elle n'est dans aucun. Le nom de l'offre
 * sous le titre du panneau ; en étapes :
 *  1. s'il a des packs ouverts (en cours ou en attente de paiement), tous pleins : « 2 packs disponibles » en sous-titre
 *     du formulaire, « Aucun de vos packs n'a de place pour cette offre. » en description, « Prendre un nouveau pack »
 *     dessous ;
 *  2. les formules, le texte de « Packs » au-dessus, sans recherche, la gratuite cochée si elle est
 *     proposée, « Prendre ce pack » ;
 *  3. le nom du pack, à quoi il sert au-dessus, « Enregistrer » : le pack est pris et l'offre y entre.
 * Envoyé à `POST /api/v1/subscription-packs/take/{type}/{id}`.
 */
final class PackTakeForm extends Form
{
    /** La formule choisie. */
    public const PLAN = 'plan';

    private (Model&Subscribable&Packable)|null $target = null;

    private ?string $type = null;

    /** @var Collection<int, SubscriptionPack>|null */
    private ?Collection $open = null;

    /** @var \Illuminate\Database\Eloquent\Collection<int, Subscription>|null */
    private ?\Illuminate\Database\Eloquent\Collection $plans = null;

    public static function name(): string
    {
        return 'subscription.pack.take';
    }

    /**
     * Ce formulaire, ouvert pour `$target` (« offer.3 ») ; `$type`, un pack de ce type (« offer_featured.3 », contrat
     * 2026-12-18-mise-en-avant-par-packs).
     */
    public static function record(Model $target, ?string $type = null): ?string
    {
        $type ??= app(SubscribableTypes::class)->typeOf($target);

        return $type === null ? null : $type.'.'.$target->getKey();
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    /** Une cible en packs que son compte gère (la règle `extend`) ; sinon introuvable. */
    public function forRecord(string $key): static
    {
        [$type, $id] = array_pad(explode('.', $key, 2), 2, '');
        abort_unless($type !== '' && ctype_digit($id), 404);
        $target = app(SubscribableTypes::class)->find($type, (int) $id);
        abort_unless($target instanceof Packable && $target->canHoldPackPlace($type), 404);
        Gate::forUser($this->user)->authorize('extend', $target);
        $this->target = $target;
        $this->type = $type;

        return $this;
    }

    /** @return Collection<int, SubscriptionPack> */
    private function open(): Collection
    {
        return $this->open ??= $this->target === null ? collect() : app(SubscriptionService::class)->openPacksFor($this->target, $this->type);
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Subscription> */
    private function plans(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->plans ??= $this->target === null ? new \Illuminate\Database\Eloquent\Collection : app(SubscriptionService::class)->plansToBuyFor($this->target, $this->type);
    }

    public function fields(): array
    {
        $locale = app()->getLocale();
        $free = $this->plans()->firstWhere('price', 0);

        return array_values(array_filter([
            // Les formules, comme « Packs », sans recherche ; la gratuite cochée d'office (« pack gratuit sélectionné par
            // défaut s'il est dans la liste »).
            Field::multiselect(self::PLAN)
                ->label(__('subscription::subscription.pack.plan_field'))
                ->options($this->plans()->mapWithKeys(fn (Subscription $plan): array => [(string) $plan->getKey() => ['label' => $plan->itemsLabel($locale), 'hint' => $plan->perMonthLabel($locale)]])->all())
                ->inList()
                ->maxSelected(1)
                ->default($free === null ? [] : [(string) $free->getKey()])
                ->hideLabel()
                ->required(),
            // Son nom, obligatoire, 50 caractères au plus (décision 2026-12-15-nom-du-pack).
            Field::text(PackRenameForm::FIELD)
                ->label(__('subscription::subscription.pack.name_label'))
                ->maxLength(PackRenameForm::MAX)
                ->required(),
        ]));
    }

    public function steps(): array
    {
        $full = $this->open()->isNotEmpty();

        return array_values(array_filter([
            // Ses packs pleins : qu'il n'y a pas de place, une invitation à en prendre un nouveau, puis « Prendre un nouveau
            // pack ».
            // Sans champ : le texte seul, plus la liste de ses packs (« enlever le champ qui affiche les packs existants ») ;
            // son bouton dessous, dans le contenu (« mettre le bouton prendre un nouveau pack dans la zone de contenu »).
            // Ses packs pleins : le bouton seul, dans le contenu (« mettre le bouton prendre un nouveau pack dans la zone de
            // contenu ») ; combien il en a et qu'ils n'ont pas de place sont le sous-titre et la description du formulaire.
            $full ? Step::make(null, [])->nextLabel((string) __('subscription::subscription.pack.buy_new'))->inlineSubmit() : null,
            // Les formules, toujours avec le texte de « Packs » au-dessus : à quoi sert un pack, son paiement (« à chaque étape où
            // on affiche les packs de base il faut mettre le texte qui est dans packs »).
            Step::make(null, [self::PLAN])->subtitle((string) __('subscription::subscription.pricing.offer_intro'))->nextLabel((string) __('subscription::subscription.pack.buy_one')),
            // Le nom : à quoi il sert (« mettre plutôt un texte qui explique l'utilité de donner un nom à son pack »).
            Step::make(null, [PackRenameForm::FIELD])->subtitle((string) __('subscription::subscription.pack.name_help')),
        ]));
    }

    public function navigationTitle(): string
    {
        return (string) __('subscription::subscription.pack.buy');
    }

    /** Le nom de l'offre, sous le titre du panneau (« déplacer le titre de l'offre dans le sous-titre du panel »). */
    public function navigationSubtitle(): ?string
    {
        $name = trim($this->target?->subscriptionTitle(app()->getLocale()) ?? '');

        return $name === '' ? null : $name;
    }

    /**
     * Ses packs pleins : « 2 packs disponibles », en sous-titre du formulaire (« x packs disponibles […] utiliser plutôt le
     * sous-titre »).
     */
    public function subtitle(): ?string
    {
        $count = $this->open()->count();

        return $count === 0 ? null : trans_choice('subscription::subscription.pack.available', $count, ['count' => $count]);
    }

    /** Ses packs pleins : « Aucun de vos packs n'a de place pour cette offre. », en description (« le texte dans la description du formulaire »). */
    public function description(): ?string
    {
        if ($this->open()->isEmpty()) {
            return null;
        }

        return (string) __('subscription::subscription.pack.no_room');
    }

    /** « 2 packs disponibles » et « Aucun de vos packs n'a de place… » à la première étape seulement (« seulement la première »). */
    public function introOnFirstStepOnly(): bool
    {
        return true;
    }

    /** Sans « Étape 2 sur 3 » (« ne pas afficher l'étape x/y ») ; les textes à gauche (« ne pas centrer les textes »). */
    public function showsStepProgress(): bool
    {
        return false;
    }

    public function submitLabel(): string
    {
        return (string) __('subscription::subscription.pack.save');
    }

    public function submission(): ?Submission
    {
        if ($this->target === null || $this->type === null) {
            return null;
        }

        // Payant : l'étape suivante, la confirmation avec sa référence et comment payer, dans le même panneau (comme
        // l'abonnement d'un partenaire, décision 2026-12-18-prendre-un-pack-confirmation) ; gratuit, pas de suite : le
        // panneau se ferme, le message s'affiche ; la page de l'offre se recharge.
        return Submission::toRoute('api.v1.subscription-packs.take', SuccessAction::NEXT, (string) __('subscription::subscription.pack.taken_for_offer'), parameters: ['type' => $this->type, 'id' => $this->target->getKey()]);
    }
}
