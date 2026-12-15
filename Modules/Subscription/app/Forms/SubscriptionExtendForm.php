<?php

namespace Modules\Subscription\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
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
        $service = app(SubscriptionService::class);
        // Une offre choisit seulement un pack de son compte qui a une place ; un pack, une formule de sa taille (contrat
        // 2026-12-14-acheter-un-pack) ; un partenaire, ses formules.
        $plans = $this->target === null || $this->target instanceof Packable ? collect() : $service->plansFor($this->target);
        // Son pack actuel coché, s'il en a un (« pack actuel coché si l'offre est déjà dans un pack »).
        $packs = $this->target === null ? collect() : $service->packChoicesFor($this->target);
        $current = $this->target instanceof Packable ? $this->target->getAttribute('subscription_pack_id') : null;
        $packed = $this->target instanceof SubscriptionPack;

        return [
            // En cartes, une par abonnement : sa durée en gras, son prix dessous (décision 2026-12-04-abonnements-en-cartes).
            Field::radio(self::FIELD)
                ->label(__('subscription::subscription.form.field'))
                // Pour l'accessibilité seulement : les cartes se suffisent (décision 2026-12-04-prolonger-note-par-type).
                ->hideLabel()
                // `+` garde les clés : celles des formules sont numériques.
                ->options(
                    // « Ajouter à mon pack de 5 offres » ; « 2 places libres · jusqu'au 4 déc. 2026 ».
                    $packs->mapWithKeys(fn (SubscriptionPack $pack): array => ['pack.'.$pack->getKey() => ['label' => $pack->displayLabel($locale), 'hint' => $this->packHint($pack, $locale)]])->all()
                    // En packs, d'un mois : « 5 offres », « 20 000 FCFA par mois » (décision 2026-12-14-packs-mensuels).
                    + $plans->mapWithKeys(fn (Subscription $plan): array => [(string) $plan->getKey() => $packed ? ['label' => $plan->itemsLabel($locale), 'hint' => $plan->perMonthLabel($locale)] : ['label' => $plan->durationLabel($locale), 'hint' => (int) $plan->price === 0 ? (string) __('subscription::subscription.pricing.trial_short', [], $locale) : $plan->priceLabel($locale)]])->all()
                )
                ->cards()
                ->default($current === null || ! $packs->contains('id', (int) $current) ? null : 'pack.'.$current)
                ->required(),
        ];
    }

    /** Le titre du panneau : « Abonnement » (décision 2026-12-04-formulaire-abonnement-titres). */
    /**
     * Sous le nom d'un pack (« choisir un pack, ajouter le nom du pack dans la radio button ») : sa taille quand il a un
     * nom (sans nom, elle est déjà son libellé), son prix par mois (« ajouter aussi le prix »), puis ses places libres et
     * son échéance.
     */
    private function packHint(SubscriptionPack $pack, string $locale): string
    {
        $named = trim((string) $pack->name) !== '';

        return implode(' · ', array_filter([$named ? $pack->titleLabel($locale) : null, $pack->priceLabel($locale), $pack->placesLabel($locale)]));
    }

    public function navigationTitle(): string
    {
        return (string) __(match (true) {
            $this->target instanceof Packable => 'subscription::subscription.pack.choose_title',
            $this->target instanceof SubscriptionPack => 'subscription::subscription.pack.extend',
            default => 'subscription::subscription.history.title',
        });
    }

    /**
     * Le titre du formulaire, en gras en tête : le nom de l'offre ou du partenaire (« Studio meublé à Akwa ») ; sans nom,
     * « Prolonger » (décisions 2026-12-04-prolonger-titre-note et 2026-12-04-formulaire-abonnement-titres).
     */
    public function title(): string
    {
        $name = trim($this->target?->subscriptionTitle(app()->getLocale()) ?? '');

        return $name === '' ? (string) __('subscription::subscription.extend') : $name;
    }

    /** Sous le titre : le titre composé d'une offre (décision 2026-12-04-page-abonnement-sous-titre) ; un partenaire, aucun. */
    public function subtitle(): ?string
    {
        return $this->target?->subscriptionSubtitle(app()->getLocale());
    }

    /**
     * En note, sa fin d'affichage dans les mots de son type : « En ligne jusqu'au 4 déc. 2026 » pour un partenaire,
     * « Publiée jusqu'au 4 déc. 2026 » pour une offre (décision 2026-12-04-prolonger-note-par-type) ; hors de sa
     * période, « Plus affiché pour l'instant. », ou « Pas affiché pour l'instant. » sans abonnement encore.
     */
    public function notice(): ?string
    {
        if ($this->target === null) {
            return null;
        }

        $until = $this->target->displayUntilDateLabel();
        if ($until !== null) {
            return $until;
        }
        // Jamais affiché (sans dates) : « Pas encore affiché. » (décision 2026-12-05-formules-pas-encore-affiche).
        if ($this->target->getAttribute('expires_at') === null) {
            return (string) __('subscription::subscription.form.never');
        }
        // Fini sans avoir jamais eu d'abonnement (la période gratuite) : « Pas affiché pour l'instant. » (décision
        // 2026-12-05-pas-affiche-sans-abonnement).
        if ($this->target->hasNoSubscriptionYet()) {
            return (string) __('subscription::subscription.form.not_subscribed');
        }

        // Fini après un abonnement : « Plus affiché pour l'instant. ».
        return (string) __('subscription::subscription.form.ended');
    }

    /** Comment se paie un abonnement payant. */
    public function description(): ?string
    {
        // Choisir un pack ne se paie pas.
        return $this->target === null || $this->target instanceof Packable ? null : (string) __('subscription::subscription.form.payment');
    }

    /** Le titre, la note et la description centrés, comme le formulaire d'un partenaire (décision 2026-12-05-formules-centrees). */
    public function titleAlign(): string
    {
        return 'center';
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
        return $this->target instanceof Packable ? (string) __('subscription::subscription.pack.choose_submit') : (string) __('subscription::subscription.form.submit');
    }
}
