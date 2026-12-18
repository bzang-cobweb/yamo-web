<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Wishlist;

/**
 * « Supprimer la liste » d'une liste de favoris, dans un panneau à la hauteur de son contenu (décision
 * 2026-12-18-favoris-supprimer-en-panneau), ouvert par « Supprimer » de son menu ⋮ : `?record={wishlist}` ; son nom sous
 * le titre de la barre, ce qui disparaît, puis « Supprimer » en rouge, envoyé à `DELETE /api/v1/wishlists/{wishlist}`.
 */
final class WishlistDeleteForm extends Form
{
    private ?Wishlist $wishlist = null;

    public static function name(): string
    {
        return 'offer.wishlist.delete';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function forRecord(string $key): static
    {
        $wishlist = Wishlist::query()->whereKey($key)->first() ?? abort(404);
        Gate::forUser($this->user)->authorize('delete', $wishlist);
        $this->wishlist = $wishlist;

        return $this;
    }

    public function fields(): array
    {
        return [];
    }

    public function title(): ?string
    {
        return null;
    }

    /** « Supprimer la liste », dans la barre. */
    public function navigationTitle(): ?string
    {
        return (string) __('offer::offer.wishlists.delete_title');
    }

    /** Son nom, sous le titre de la barre. */
    public function navigationSubtitle(): ?string
    {
        return $this->wishlist?->displayName();
    }

    /** Ce qui disparaît : la liste, pas les offres. */
    public function description(): ?string
    {
        return (string) __('offer::offer.wishlists.delete_text');
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('offer::offer.wishlists.delete');
    }

    /** Supprimée, retour aux listes. */
    public function submission(): ?Submission
    {
        return $this->wishlist === null ? null : Submission::toRoute('api.v1.wishlists.destroy', SuccessAction::BACK, (string) __('offer::offer.wishlists.deleted'), true, ['wishlist' => $this->wishlist->getKey()]);
    }
}
