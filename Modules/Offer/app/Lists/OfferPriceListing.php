<?php

namespace Modules\Offer\Lists;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Modules\Auth\Models\User;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Forms\OfferPriceForm;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferPrice;

/**
 * « Prix par période » d'une offre meublée (décision 2026-12-11-prix-par-periode), ouverte depuis sa page : ses
 * périodes à venir, dans l'ordre des dates, chacune « Supprimer » ; « Ajouter une période » en bas. L'offre est un filtre
 * caché (`?filter[offer]=12`) ; une offre qui n'est pas la sienne : rien.
 */
class OfferPriceListing extends Listing
{
    public const OFFER = 'offer';

    public static function name(): string
    {
        return 'offer.prices';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function title(): string
    {
        return __('offer::offer.prices.title');
    }

    public function emptyText(): string
    {
        return __('offer::offer.prices.empty');
    }

    /** @return list<Field> */
    public function filters(): array
    {
        return [Field::hidden(self::OFFER)];
    }

    public function query(): Builder
    {
        return OfferPrice::query()->whereDate('ends_on', '>=', today()->toDateString())->orderBy('starts_on')->orderBy('id');
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        $query->where('offer_id', (int) ($filters[self::OFFER] ?? 0));
    }

    /** Son offre seulement. */
    protected function constrain(Builder $query, array $filters): void
    {
        if ($this->chosenOffer($filters) === null) {
            $query->whereRaw('1 = 0');
        }
    }

    /**
     * « Ajouter une période », pour son offre.
     *
     * @return array{label: string, form: string|null, link: string|null, record?: string}|null
     */
    public function footerFor(array $filters): ?array
    {
        $offer = $this->chosenOffer($filters);

        return $offer === null ? null : ['label' => __('offer::offer.prices.create'), 'form' => OfferPriceForm::name(), 'link' => null, 'record' => (string) $offer->getKey()];
    }

    public function item(Model $record): ListItem
    {
        /** @var OfferPrice $record */
        $locale = $this->locale();
        $offer = $record->offer;
        $price = Number::currency((float) $record->price, (string) $offer?->currency, $locale).' / '.__('offer::rental.price_units.day', [], $locale);

        return ListItem::make($record->getKey(), OfferPrice::periodLabel($record, $locale), $price)
            ->action(__('offer::offer.prices.delete', [], $locale), 'destructive', confirm: __('offer::offer.prices.delete_confirm', [], $locale), submission: Submission::toRoute(
                'api.v1.offers.prices.destroy',
                SuccessAction::BACK,
                __('offer::offer.prices.deleted', [], $locale),
                destructive: true,
                parameters: ['offer' => $record->offer_id, 'price' => $record->getKey()],
            ));
    }

    private function locale(): string
    {
        return $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
    }

    /** L'offre des filtres, si elle est à lui. */
    private function chosenOffer(array $filters): ?Offer
    {
        $key = $filters[self::OFFER] ?? null;
        $offer = is_scalar($key) && ctype_digit((string) $key) ? Offer::query()->find((int) $key) : null;

        return $offer !== null && $this->user !== null && Gate::forUser($this->user)->allows('update', $offer) ? $offer : null;
    }
}
