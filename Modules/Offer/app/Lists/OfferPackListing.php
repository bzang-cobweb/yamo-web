<?php

namespace Modules\Offer\Lists;

use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Offer;
use Modules\Offer\Support\OfferSpaceMenu;
use Modules\Subscription\Forms\PackAddForm;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;

/**
 * Les offres d'un pack, ouvertes depuis « Mes packs » (décision 2026-12-14-mes-packs) : en tête, les informations du
 * pack (« Pack 10 offres », puis sur leur ligne « 4/10 offres » et « Jusqu'au … ») ; ses offres en cartes, comme celles d'une liste de
 * favoris (photo, titre, note, détails et prix), qui ouvrent leur page ; la croix sur la photo les retire, après confirmation ;
 * « Ajouter des offres » dans le menu ⋮ et en bas, s'il court, a une place et qu'une offre peut y entrer. Le pack par
 * un filtre caché, `pack` ; un pack d'un autre compte : aucune carte.
 */
class OfferPackListing extends Listing
{
    public const PACK = 'pack';

    private ?SubscriptionPack $chosen = null;

    private ?string $chosenFor = null;

    public static function name(): string
    {
        return 'offer.pack';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function title(): string
    {
        return (string) __('subscription::subscription.pack.page_title');
    }

    public function searchPlaceholder(): ?string
    {
        return null;
    }

    public function emptyText(): string
    {
        return (string) __('subscription::subscription.pack.no_offer');
    }

    public function filters(): array
    {
        return [Field::hidden(self::PACK)];
    }

    /** @return Builder<Offer> */
    public function query(): Builder
    {
        return Offer::query()->with(['address', 'media', 'country'])->withReviewSummary()->orderByDesc('id');
    }

    protected function constrain(Builder $query, array $filters): void
    {
        $pack = $this->chosenPack($filters);
        if ($pack === null) {
            $query->whereRaw('1 = 0');

            return;
        }
        $query->where('subscription_pack_id', $pack->getKey());
    }

    /** Avant la liste, les informations du pack : sa taille, ses places et sa période. */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        $pack = $this->chosenPack($filters);
        if ($pack === null) {
            return null;
        }
        $locale = app()->getLocale();

        // « Pack 5 offres », puis chacune sur sa ligne « 1/5 offres » et « Jusqu'au … » (demande de l'humain du 2026-12-14).
        // En grand et centré (« Pack 5 offres en grand style titre, tout est centré »).
        return ['title' => $pack->titleLabel($locale), 'subtitle' => implode("\n", array_filter([$pack->occupiedLabel($locale), $pack->periodLabel($locale)])), 'title_style' => 'title', 'align' => 'center'];
    }

    /** Deux petites cartes par ligne, comme « Récemment consultés » des favoris (« faire des cards petits comme les favoris »). */
    public function columnsFor(array $filters): int
    {
        return 2;
    }

    public function headerActionsFor(array $filters): array
    {
        $pack = $this->addablePack($filters);

        return $pack === null ? [] : [$this->headerAction((string) __('subscription::subscription.pack.add'), form: PackAddForm::name(), record: $pack->getKey())];
    }

    public function footerFor(array $filters): ?array
    {
        $pack = $this->addablePack($filters);

        return $pack === null ? null : ['label' => (string) __('subscription::subscription.pack.add'), 'form' => PackAddForm::name(), 'link' => null, 'record' => (string) $pack->getKey()];
    }

    public function item(Model $record): ListItem
    {
        /** @var Offer $record */
        $domain = app(DomainRegistry::class)->require();
        $locale = app()->getLocale();
        // Comme une carte de favoris (décision 2026-11-21-favoris-titre-saisi-ligne-type), mais vers sa page de propriétaire.
        [$title, $line] = OfferCardTitle::composedFirst($record, $locale);
        $pack = $record->subscription_pack_id;

        return ListItem::make($record->getKey(), $title, $line)
            ->image(MediaUrl::onRequestHost($record->photoUrl('list')))
            ->rating($record->reviews_avg_rating, (int) $record->reviews_count)
            ->highlight(implode(' · ', array_filter([...$domain->itemDetails($record), $domain->formattedPrice($record, $locale)])) ?: null)
            ->link(OfferSpaceMenu::link($record))
            // La croix sur la photo, « Retirer du pack », après confirmation (« on doit confirmer le retrait du pack ») ; elle
            // n'est plus affichée.
            ->delete(
                (string) __('subscription::subscription.pack.remove_one'),
                (string) __('subscription::subscription.pack.remove_confirm'),
                Submission::toRoute('api.v1.subscription-packs.offers.destroy', SuccessAction::BACK, (string) __('subscription::subscription.pack.removed'), true, ['pack' => $pack, 'offer' => $record->getKey()]),
                onImage: true,
                confirmOnImage: true,
            );
    }

    /** Le pack des filtres, s'il est au compte. */
    private function chosenPack(array $filters): ?SubscriptionPack
    {
        $value = $filters[self::PACK] ?? null;
        if (! is_scalar($value) || ! ctype_digit((string) $value)) {
            return null;
        }
        if ($this->chosenFor !== (string) $value) {
            $this->chosenFor = (string) $value;
            $this->chosen = SubscriptionPack::query()->whereKey((int) $value)->where('user_id', (int) ($this->user?->getAuthIdentifier() ?? 0))->first();
        }

        return $this->chosen;
    }

    /** Le pack, s'il court, a une place et qu'une offre peut y entrer. */
    private function addablePack(array $filters): ?SubscriptionPack
    {
        $pack = $this->chosenPack($filters);

        return $pack !== null && $pack->freePlaces() > 0 && app(SubscriptionService::class)->candidatesFor($pack)->isNotEmpty() ? $pack : null;
    }
}
