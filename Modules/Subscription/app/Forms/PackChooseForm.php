<?php

namespace Modules\Subscription\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Step;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Modules\Auth\Models\User;
use Modules\Location\Support\CurrentCountry;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Services\SubscriptionService;

/**
 * « Packs », ouvert par « Voir les packs » en bas de « Mes packs », dans un panneau (décision
 * 2026-12-16-les-packs-en-panneau), sans titre dans le contenu ; en deux étapes :
 *  1. le texte de « Packs », les formules proposées au compte dans le pays courant, sans recherche, rien de coché ;
 *     « Prendre ce pack » n'apparaît qu'une fois une formule choisie ;
 *  2. le nom du pack, à quoi il sert au-dessus ; « Enregistrer » prend le pack (sans offre : elles s'y ajoutent depuis
 *     « Mes packs »).
 * Envoyé à `POST /api/v1/subscription-packs`.
 */
final class PackChooseForm extends Form
{
    /** Le type de packs : les offres. */
    private const TYPE = 'offer';

    /** @var Collection<int, Subscription>|null */
    private ?Collection $plans = null;

    public static function name(): string
    {
        return 'subscription.pack.choose_plan';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    /** @return Collection<int, Subscription> les formules que son compte peut prendre dans le pays courant */
    private function plans(): Collection
    {
        $country = CurrentCountry::get();

        return $this->plans ??= ! $this->user instanceof User || $country === null
            ? new Collection
            : app(SubscriptionService::class)->plansForHolder((int) $this->user->getAuthIdentifier(), self::TYPE, (int) $country->getKey());
    }

    public function fields(): array
    {
        $locale = app()->getLocale();

        return [
            // Les formules, comme « Packs », sans recherche ; rien de coché (« Rien de coché »).
            Field::multiselect(PackTakeForm::PLAN)
                ->label(__('subscription::subscription.pack.plan_field'))
                ->options($this->plans()->mapWithKeys(fn (Subscription $plan): array => [(string) $plan->getKey() => ['label' => $plan->itemsLabel($locale), 'hint' => $plan->perMonthLabel($locale)]])->all())
                ->inList()
                ->maxSelected(1)
                ->hideLabel()
                ->required(),
            // Son nom, obligatoire, 50 caractères au plus (décision 2026-12-15-nom-du-pack).
            Field::text(PackRenameForm::FIELD)
                ->label(__('subscription::subscription.pack.name_label'))
                ->maxLength(PackRenameForm::MAX)
                ->required(),
        ];
    }

    public function steps(): array
    {
        return [
            // Le texte de « Packs » au-dessus des formules ; « Prendre ce pack » une fois une formule choisie (« afficher le
            // bouton prendre ce pack seulement si un pack est sélectionné »).
            Step::make(null, [PackTakeForm::PLAN])
                ->subtitle((string) __('subscription::subscription.pricing.offer_intro'))
                ->nextLabel((string) __('subscription::subscription.pack.buy_one'))
                ->submitWhenFilled(PackTakeForm::PLAN),
            // Le nom : à quoi il sert, le même texte que dans « Prendre un pack ».
            Step::make(null, [PackRenameForm::FIELD])->subtitle((string) __('subscription::subscription.pack.name_help')),
        ];
    }

    /** « Packs » dans la barre du panneau, comme la liste « Packs » ; sans titre dans le contenu (« enlever le titre x packs disponibles »). */
    public function navigationTitle(): string
    {
        return (string) __('subscription::subscription.pricing.offer_title');
    }

    /** Sans « Étape 2 sur 2 », comme « Prendre un pack ». */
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
        // Le panneau se ferme, le message s'affiche ; « Mes packs » se recharge.
        return Submission::toRoute('api.v1.subscription-packs.store', SuccessAction::CLOSE, (string) __('subscription::subscription.pack.taken'));
    }
}
