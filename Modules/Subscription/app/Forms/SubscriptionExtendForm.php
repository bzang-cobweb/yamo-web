<?php

namespace Modules\Subscription\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Contracts\Promotable;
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
        // Une mise en avant : la règle `promote` de sa cible quand elle en a une (un partenaire : affiché, contrat
        // 2026-12-20-partenaire-en-vedette) ; sinon `extend`.
        $policy = Gate::getPolicyFor($target);
        $ability = app(SubscribableTypes::class)->isPromotion($type) && $policy !== null && method_exists($policy, 'promote') ? 'promote' : 'extend';
        Gate::forUser($this->user)->authorize($ability, $target);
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
        // Une mise en avant d'une annonce : ses formules, comme un partenaire (décision
        // 2026-12-18-mise-en-avant-comme-abonnement-partenaire).
        $plans = match (true) {
            $this->target === null => collect(),
            $this->isPromotion() => $service->promotionPlansFor($this->target, (string) $this->type),
            $this->target instanceof Packable => collect(),
            default => $service->plansFor($this->target),
        };
        // Son pack actuel coché, s'il en a un (« pack actuel coché si l'offre est déjà dans un pack »).
        $packs = $this->target === null ? collect() : $service->packChoicesFor($this->target, $this->type);
        $current = $this->target instanceof Packable ? $this->target->packIdFor($this->type) : null;
        $packed = $this->target instanceof SubscriptionPack;

        // Une offre : ses packs dans la liste du panneau, comme « Ajouter des offres » (« utiliser ce genre de formulaire
        // pour choisir un pack ») : sa recherche, un seul pack coché, son pack actuel d'office.
        if ($this->target instanceof Packable && ! $this->isPromotion()) {
            return [
                Field::multiselect(self::FIELD)
                    ->label(__('subscription::subscription.pack.choose_title'))
                    ->options($packs->mapWithKeys(fn (SubscriptionPack $pack): array => ['pack.'.$pack->getKey() => ['label' => $pack->displayLabel($locale), 'hint' => self::packListHint($pack, $locale)]])->all())
                    ->searchable()
                    ->inList()
                    ->maxSelected(1)
                    ->default($current === null || ! $packs->contains('id', (int) $current) ? [] : ['pack.'.$current])
                    ->hideLabel()
                    ->required(),
            ];
        }

        // Un partenaire : ses formules dans la liste du panneau, comme les packs, une seule, sans recherche (« formulaire
        // affiche un sélecteur des abonnements », décision 2026-12-16-partenaire-choisir-un-abonnement).
        if (! $packed) {
            return [
                Field::multiselect(self::FIELD)
                    ->label(__('subscription::subscription.form.field'))
                    ->options($plans->mapWithKeys(fn (Subscription $plan): array => [(string) $plan->getKey() => ['label' => $plan->durationLabel($locale), 'hint' => (int) $plan->price === 0 ? (string) __('subscription::subscription.pricing.trial_short', [], $locale) : $plan->priceLabel($locale)]])->all())
                    ->inList()
                    ->maxSelected(1)
                    ->hideLabel()
                    ->required(),
            ];
        }

        return [
            // En cartes, une par abonnement : sa durée en gras, son prix dessous (décision 2026-12-04-abonnements-en-cartes).
            Field::radio(self::FIELD)
                ->label(__('subscription::subscription.form.field'))
                // Pour l'accessibilité seulement : les cartes se suffisent (décision 2026-12-04-prolonger-note-par-type).
                ->hideLabel()
                // `+` garde les clés : celles des formules sont numériques.
                ->options(
                    // En packs, d'un mois : « 5 offres », « 20 000 FCFA par mois » (décision 2026-12-14-packs-mensuels).
                    $plans->mapWithKeys(fn (Subscription $plan): array => [(string) $plan->getKey() => $packed ? ['label' => $plan->itemsLabel($locale), 'hint' => $plan->perMonthLabel($locale)] : ['label' => $plan->durationLabel($locale), 'hint' => (int) $plan->price === 0 ? (string) __('subscription::subscription.pricing.trial_short', [], $locale) : $plan->priceLabel($locale)]])->all()
                )
                ->cards()
                ->required(),
        ];
    }

    /** Le titre du panneau : « Abonnement » (décision 2026-12-04-formulaire-abonnement-titres). */
    /**
     * Sous son nom, dans la liste : ses offres sur ses places et sa fin (« 2/10 offres · jusqu'au 14 juin 2027 »).
     */
    public static function packListHint(SubscriptionPack $pack, string $locale): string
    {
        // Sans son prix : il est déjà payé, y entrer ne coûte rien (« oui, retirer le prix »).
        return implode(' · ', array_filter([
            // « 2/10 offres », à la place de « Pack 10 offres » (« mettre plutôt dans la 2e ligne x/y offres », « remplace
            // pack x offres »).
            $pack->occupiedLabel($locale),
            // Sa fin (« indiquer la date dans les options ») ; pas encore payé, « Paiement en attente ».
            $pack->expires_at === null ? ($pack->awaitsPayment() ? (string) __('subscription::subscription.pack.awaiting_payment', [], $locale) : null) : (string) __('subscription::subscription.notify.until', ['date' => $pack->expires_at->copy()->locale($locale)->isoFormat('ll')], $locale),
        ]));
    }

    public function navigationTitle(): string
    {
        return (string) __(match (true) {
            // Une mise en avant : « Mettre à la une » (décision 2026-12-18-mise-en-avant-comme-abonnement-partenaire).
            $this->isPromotion() => 'subscription::subscription.promotion.'.$this->type.'.buy',
            $this->target instanceof Packable => 'subscription::subscription.pack.choose_title',
            $this->target instanceof SubscriptionPack => 'subscription::subscription.pack.extend',
            // Un partenaire : « Choisir un abonnement » (décision 2026-12-16-partenaire-choisir-un-abonnement).
            default => 'subscription::subscription.form.choose_title',
        });
    }

    /**
     * « Choisir un pack » d'une offre, « Choisir un abonnement » d'un partenaire, « Prolonger ce pack » (décision
     * 2026-12-18-prolonger-pack-sous-titre) : son nom sous le titre du panneau.
     */
    public function navigationSubtitle(): ?string
    {
        if ($this->target === null) {
            return null;
        }
        // Un pack : son nom, comme sur sa carte (« Pack 5 offres » sans nom).
        $name = trim($this->target instanceof SubscriptionPack ? $this->target->displayLabel(app()->getLocale()) : $this->target->subscriptionTitle(app()->getLocale()));

        return $name === '' ? null : $name;
    }

    /**
     * Le titre du formulaire, en gras en tête : le nom de l'offre ou du partenaire (« Studio meublé à Akwa ») ; sans nom,
     * « Prolonger » (décisions 2026-12-04-prolonger-titre-note et 2026-12-04-formulaire-abonnement-titres).
     */
    public function title(): ?string
    {
        // « Choisir un pack » d'une offre : son nom sous le titre du panneau, plus dans le contenu (« déplacer le titre de
        // l'offre comme sous-titre du panel »).
        // Un partenaire, de même (« sous-titre le nom du partenaire »).
        // Un partenaire, plus de titre dans le contenu : ses pastilles sont sur sa page (décision
        // 2026-12-17-abonnement-partenaire-sans-titre).
        // Un pack : son nom sous le titre du panneau (décision 2026-12-18-prolonger-pack-sous-titre).
        if ($this->target instanceof Packable || $this->target instanceof SubscriptionPack || $this->isPartnerLike()) {
            return null;
        }
        $name = trim($this->target?->subscriptionTitle(app()->getLocale()) ?? '');

        return $name === '' ? (string) __('subscription::subscription.extend') : $name;
    }

    /** Sous le titre : le titre composé d'une offre (décision 2026-12-04-page-abonnement-sous-titre) ; un partenaire, aucun. */
    public function subtitle(): ?string
    {
        $locale = app()->getLocale();
        // Une offre : ni adresse (« enlever l'adresse »), ni titre composé, ni note ; son pack actuel est déjà coché dans la
        // liste.
        if ($this->target instanceof Packable || $this->target instanceof SubscriptionPack || $this->isPartnerLike()) {
            return null;
        }

        return $this->target?->subscriptionSubtitle($locale);
    }

    /**
     * En note, sa fin d'affichage dans les mots de son type : « En ligne jusqu'au 4 déc. 2026 » pour un partenaire,
     * « Publiée jusqu'au 4 déc. 2026 » pour une offre (décision 2026-12-04-prolonger-note-par-type) ; hors de sa
     * période, « Plus affiché pour l'instant. », ou « Pas affiché pour l'instant. » sans abonnement encore.
     */
    public function notice(): ?string
    {
        // « Choisir un pack » d'une offre : pas de note (« formulaire choisir un pack enlever la note ») ; un partenaire non
        // plus, son affichage est en pastille sur sa page (« enlever la note du formulaire abonnement d'un partenaire »,
        // décision 2026-12-16-abonnement-partenaire-sans-note).
        // Un pack non plus : ses pastilles sont sur sa page (décision 2026-12-18-prolonger-pack-sous-titre).
        if ($this->target === null || $this->target instanceof Packable || $this->target instanceof SubscriptionPack || $this->isPartnerLike()) {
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
        // Une mise en avant : à quoi elle sert et son paiement ; la première, ouverte directement depuis la page de l'annonce,
        // l'explique en détail (« pourquoi il y a 2 pages pour mettre à la une », décision 2026-12-19-mise-en-avant-directe).
        if ($this->isPromotion()) {
            $first = $this->target instanceof Promotable && $this->target->packIdFor((string) $this->type) === null;

            return (string) __('subscription::subscription.promotion.'.$this->type.($first ? '.details' : '.intro'));
        }
        // Choisir un pack ne se paie pas.
        if ($this->target === null || $this->target instanceof Packable) {
            return null;
        }

        // Un partenaire : à quoi sert un abonnement et son paiement, comme le texte de « Packs » (« changer le texte en
        // s'inspirant de celui de packs »).
        return (string) __($this->isPartnerLike() ? 'subscription::subscription.form.partner_intro' : 'subscription::subscription.form.payment');
    }

    /** Le titre, la note et la description centrés, comme le formulaire d'un partenaire (décision 2026-12-05-formules-centrees). */
    public function titleAlign(): string
    {
        // « Choisir un pack » compris : titre et sous-titre centrés (« centrer titre et sous titre formulaire ») ; celui d'un
        // partenaire, à gauche (« aligné à gauche », décision 2026-12-16-abonnement-partenaire-texte).
        // Un pack aussi (décision 2026-12-18-prolonger-pack-sous-titre).
        return $this->isPartnerLike() || $this->target instanceof SubscriptionPack ? 'start' : 'center';
    }

    /**
     * Dans un panneau, à la hauteur des formules ; « Choisir un pack », sa liste à la hauteur maximale (« formulaire
     * choisir un pack panel à la hauteur maximale »).
     */
    public function fitsContent(): bool
    {
        // Un partenaire : à la hauteur maximale, comme son étape de confirmation, pour que le panneau ne change pas de
        // hauteur en y passant (décision 2026-12-16-abonnement-partenaire-confirmation).
        return ! $this->target instanceof Packable && ! $this->isPartnerLike();
    }

    /**
     * Ni une offre (ses packs) ni un pack (ses formules en cartes) : un partenaire, ou la mise en avant d'une annonce,
     * choisis dans la liste des formules, puis leur confirmation.
     */
    private function isPartnerLike(): bool
    {
        if ($this->isPromotion()) {
            return true;
        }

        return $this->target !== null && ! $this->target instanceof Packable && ! $this->target instanceof SubscriptionPack;
    }

    /** La mise en avant d'une annonce (`offer_featured.3`), comme l'abonnement d'un partenaire. */
    private function isPromotion(): bool
    {
        return $this->target instanceof Promotable && app(SubscribableTypes::class)->isPromotion($this->type);
    }

    public function submission(): ?Submission
    {
        $route = $this->type === null ? null : app(SubscribableTypes::class)->route($this->type);
        if ($this->target === null || $route === null) {
            return null;
        }

        // Un partenaire : l'étape suivante, la confirmation de l'abonnement pris (son lien dans la réponse), dans le même
        // panneau (décision 2026-12-16-abonnement-partenaire-confirmation).
        $after = $this->isPartnerLike() ? SuccessAction::NEXT : SuccessAction::BACK;

        return Submission::toRoute($route['route'], $after, __(match (true) {
            $this->isPromotion() => 'subscription::subscription.promotion.chosen',
            $this->isPartnerLike() => 'subscription::subscription.form.chosen',
            default => 'subscription::subscription.form.sent',
        }), parameters: [...$route['parameters'], $route['parameter'] => $this->target->getKey()]);
    }

    /**
     * « Choisir un pack » d'une offre déjà dans un pack, sans autre pack où passer : son pack seul, coché, sans bouton —
     * l'envoyer ne changerait rien (« on ne l'envoie pas […] si on est capable de savoir s'il est possible de choisir un
     * autre pack »).
     */
    public function hidesSubmit(): bool
    {
        if (! $this->target instanceof Packable || $this->isPromotion() || $this->target->packIdFor($this->type) === null) {
            return false;
        }

        return app(SubscriptionService::class)->packsFor($this->target, $this->type)->isEmpty();
    }

    public function submitLabel(): string
    {
        if ($this->isPromotion()) {
            return (string) __('subscription::subscription.promotion.submit');
        }

        return $this->target instanceof Packable ? (string) __('subscription::subscription.pack.choose_submit') : (string) __('subscription::subscription.form.submit');
    }
}
