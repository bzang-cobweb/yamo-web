<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;

/**
 * « Ajouter un prix par période » (décision 2026-12-11-prix-par-periode), ouvert depuis « Prix par période » de la page
 * d'une offre meublée (`?record=` : l'offre) : le premier et le dernier jour, compris, et le prix d'un jour. Retour à la
 * liste des périodes.
 */
class OfferPriceForm extends Form
{
    private ?Offer $offer = null;

    public static function name(): string
    {
        return 'offer.price';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    /** Son offre seulement : un autre compte, 404. */
    public function forRecord(string $key): static
    {
        $offer = Offer::query()->whereKey($key)->first();
        abort_if($offer === null || Gate::forUser($this->user)->denies('update', $offer), 404);
        $this->offer = $offer;

        return $this;
    }

    public function title(): string
    {
        return __('offer::offer.prices.create');
    }

    public function fields(): array
    {
        $today = $this->offer?->country?->today() ?? today();
        $latest = $today->copy()->addDays(Booking::MAX_DAYS)->toDateString();

        return [
            Field::date('starts_on')
                ->label(__('offer::offer.prices.starts_on'))
                ->dateRange($today->toDateString(), $latest)
                ->required()
                ->rules(['date', 'after_or_equal:'.$today->toDateString(), 'before_or_equal:'.$latest]),
            Field::date('ends_on')
                ->label(__('offer::offer.prices.ends_on'))
                ->dateRange($today->toDateString(), $latest)
                ->required()
                ->rules(['date', 'after_or_equal:starts_on', 'before_or_equal:'.$latest]),
            Field::number('price')
                ->label(__('offer::offer.prices.price'))
                ->money(__('offer::rental.price_units.day'))
                ->required()
                ->rules(['numeric', 'min:0', 'max:100000000']),
        ];
    }

    public function submission(): Submission
    {
        return Submission::toRoute('api.v1.offers.prices.store', SuccessAction::BACK, __('offer::offer.prices.created'), parameters: ['offer' => $this->offer?->getKey()]);
    }

    public function submitLabel(): string
    {
        return __('offer::offer.prices.add');
    }
}
