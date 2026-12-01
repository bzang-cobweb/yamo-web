<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\Wishlist;

/**
 * « Créer une liste », ouvert par le pied de page d'« Enregistrer dans une liste » (décision
 * 2026-12-01-panneau-favoris-servi) : `?record=` est l'offre à ranger. Le nom de la nouvelle liste ; envoyé à
 * `PUT /api/v1/offers/{offer}/favorite`, qui crée la liste et y range l'offre, puis le panneau se ferme.
 */
class WishlistCreateForm extends Form
{
    private ?Offer $offer = null;

    public static function name(): string
    {
        return 'offer.wishlist.create';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function forRecord(string $key): static
    {
        $offer = Offer::query()->whereKey($key)->first() ?? abort(404);
        Gate::forUser($this->user)->authorize('favorite', $offer);
        $this->offer = $offer;

        return $this;
    }

    public function fields(): array
    {
        return [
            // « Nom de la liste » dans le champ, sans libellé affiché ; gardé pour l'accessibilité et les messages
            // (décision 2026-12-01-creer-liste-placeholder-50).
            Field::text('name')
                ->label(__('offer::offer.wishlists.name'))
                ->hideLabel()
                ->placeholder(__('offer::offer.wishlists.name'))
                ->required()
                ->maxLength(Wishlist::NAME_MAX_LENGTH),
        ];
    }

    public function title(): ?string
    {
        return null;
    }

    /** « Créer une liste », dans la barre du panneau. */
    public function navigationTitle(): ?string
    {
        return __('offer::offer.wishlists.create');
    }

    public function submitLabel(): string
    {
        return __('offer::offer.wishlists.create_submit');
    }

    /** Dans le panneau, à la hauteur du formulaire (décision 2026-12-01-creer-liste-hauteur-contenu). */
    public function fitsContent(): bool
    {
        return true;
    }

    /** Sans offre (`?record=` absent), aucun envoi. */
    public function submission(): ?Submission
    {
        return $this->offer === null ? null : Submission::toRoute(
            'api.v1.offers.favorite.save',
            SuccessAction::CLOSE,
            __('offer::offer.wishlists.created'),
            parameters: ['offer' => $this->offer->getKey()],
        );
    }
}
