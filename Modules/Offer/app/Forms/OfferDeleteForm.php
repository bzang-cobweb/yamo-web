<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Offer;

/**
 * « Supprimer l'offre » depuis sa page, dans un panneau à la hauteur de son contenu, comme pour un pack (« lien supprimer
 * en rouge en bas faire la même chose pour supprimer une offre avec un formulaire ») : `?record={offre}` ; la question,
 * puis « Supprimer » en rouge, envoyé à `DELETE /api/v1/offers/{offer}`, puis retour à « Mes offres ». Quand son
 * propriétaire peut la supprimer (sans demande en cours).
 */
final class OfferDeleteForm extends Form
{
    private ?Offer $offer = null;

    public static function name(): string
    {
        return 'offer.delete';
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $offer = Offer::query()->find((int) $key) ?? abort(404);
        Gate::forUser($this->user)->authorize('delete', $offer);
        $this->offer = $offer;

        return $this;
    }

    public function fields(): array
    {
        return [];
    }

    /** Dans la barre du panneau : « Supprimer l'offre ». */
    public function navigationTitle(): string
    {
        return (string) __('offer::offer.space.remove_title');
    }

    /** Le titre du formulaire : celui de l'offre, comme sur sa page (« titre du formulaire le titre de l'offre »). */
    public function title(): ?string
    {
        return $this->offer === null ? null : OfferCardTitle::of($this->offer, app()->getLocale())[0];
    }

    /**
     * Sous le titre, son titre composé (« Location · Appartement · Douala »), puis son adresse, comme sur sa carte de « Mes
     * offres » (« mettre l'adresse comme sous-titre du formulaire », « mettre le titre composé avant l'adresse »).
     */
    public function subtitle(): ?string
    {
        if ($this->offer === null) {
            return null;
        }
        $lines = array_filter([OfferCardTitle::of($this->offer, app()->getLocale())[1] ?? null, $this->offer->addressLine()]);

        return $lines === [] ? null : implode("\n", $lines);
    }

    /**
     * Ses conséquences : elle disparaît de « Mes offres », des recherches et des favoris, sa place de pack se libère, et
     * elle ne se récupère pas (« supprimer l'offre formulaire mettre une description qui explique les conséquences »).
     */
    public function description(): ?string
    {
        return (string) __('offer::offer.space.remove_text');
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('offer::offer.space.remove');
    }

    public function submission(): ?Submission
    {
        return $this->offer === null ? null : Submission::toRoute('api.v1.offers.destroy', SuccessAction::BACK, (string) __('offer::offer.space.removed'), true, ['offer' => $this->offer->getKey()]);
    }
}
