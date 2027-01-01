<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Support\ReviewPanel;

/**
 * Son avis sur une offre (décision 2026-11-19-contrat-avis-offres), pour un séjour (décision
 * 2026-12-07-avis-par-sejour) : `?record=` est la réservation. Prérempli avec son avis s'il
 * en a un ; envoyé à `PUT /api/v1/bookings/{booking}/review`, qui le crée ou le
 * remplace ; il s'y supprime aussi. Le séjour d'un autre répond 404.
 */
class OfferReviewForm extends Form
{
    private ?Offer $offer = null;

    private ?OfferReview $review = null;

    public static function name(): string
    {
        return 'offer.review';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    /** Le séjour noté (décision 2026-12-07-avis-par-sejour). */
    private ?Booking $booking = null;

    /** `?record=` est le séjour : son avis, un par séjour (décision 2026-12-07-avis-par-sejour). */
    public function forRecord(string $key): static
    {
        $booking = Booking::query()->with(['offer', 'host', 'offerReview', 'guestReview', 'givenOfferReview', 'givenGuestReview'])->whereKey($key)->first() ?? abort(404);
        Gate::forUser($this->user)->authorize('review', $booking);

        $this->booking = $booking;
        $this->offer = $booking->offer;
        $this->review = $booking->offerReview;

        return $this;
    }

    public function fields(): array
    {
        return [
            Field::rating('rating')
                ->label(__('offer::review.rating'))
                // De 1 à 5, au dixième, sans étoiles : la note en grand et le curseur (décisions 2026-11-27-note-au-dixieme,
                // 2026-11-27-note-bornes-etoiles et 2026-11-27-avis-sans-etoiles).
                ->ratingRange(1, 5, 0.1)
                ->stars(false)
                // 1 à la création (décision 2026-12-08-note-par-defaut-1).
                ->default(number_format($this->review?->rating ?? 1, 1, '.', ''))
                ->required(),
            Field::textarea('comment')
                ->label(__('offer::review.comment'))
                ->placeholder(__('offer::review.comment_placeholder'))
                ->default($this->review?->comment)
                ->required()
                ->maxLength(OfferReview::COMMENT_MAX_LENGTH),
        ];
    }

    /**
     * « Donner votre avis » ou « Modifier votre avis » (décision 2026-12-08-avis-proprietaire-titre) : sous la photo de
     * l'offre, dans l'en-tête (décision 2026-12-10-avis-photo-et-regle) ; en titre seulement sans séjour.
     */
    public function title(): string
    {
        // Le titre de l'offre est sous la barre (décision 2026-12-18-avis-titre-annonce-sous-la-barre).
        return $this->booking === null ? $this->heading() : '';
    }

    private function heading(): string
    {
        return (string) __('offer::review.'.($this->review === null ? 'create_title' : 'edit_title'));
    }

    /** La photo de l'offre, le titre et le séjour (décision 2026-12-10-avis-photo-et-regle). */
    public function avatar(): ?array
    {
        return $this->booking === null ? null : ReviewPanel::avatar($this->booking);
    }

    /** Jusqu'à quand il se modifie (décision 2026-12-10-avis-photo-et-regle). */
    public function description(): ?string
    {
        return $this->booking === null ? null : ReviewPanel::rule($this->booking, owner: false);
    }

    /** L'action, « Donner / Modifier votre avis », dans la barre du panneau (décision 2026-12-10-avis-photo-et-regle). */
    public function navigationTitle(): ?string
    {
        return $this->heading();
    }

    /** Sous « Donner votre avis », le titre de l'offre (décision 2026-12-18-avis-titre-annonce-sous-la-barre). */
    public function navigationSubtitle(): ?string
    {
        return ReviewPanel::navigationSubtitle($this->booking);
    }

    /** Sous l'en-tête, tout à gauche (décision 2026-12-22-entete-a-gauche). */
    public function titleAlign(): string
    {
        return 'start';
    }

    /** Le séjour, sous la photo de l'offre (décision 2026-12-10-avis-photo-et-regle). */
    public function subtitle(): ?string
    {
        return $this->booking === null ? null : ReviewPanel::lines($this->booking);
    }

    /**
     * Le propriétaire a déjà donné le sien : il se lira une fois celui-ci envoyé (à l'aveugle, décisions
     * 2026-12-08-avis-a-l-aveugle et 2026-12-09-avis-formulaire-note).
     */
    public function notice(): ?string
    {
        return $this->review === null && $this->booking?->guestReview !== null ? __('offer::review.other_given') : null;
    }

    /** Dans un panneau, à la hauteur du formulaire (décision 2026-12-01-panneau-hauteur-servie). */
    public function fitsContent(): bool
    {
        return true;
    }

    /**
     * Sans offre (`?record=` absent), le formulaire n'a nulle part où aller : aucun envoi.
     */
    public function submission(): ?Submission
    {
        return $this->booking === null ? null : Submission::toRoute(
            'api.v1.bookings.review.save',
            SuccessAction::BACK,
            ReviewPanel::saved($this->booking, owner: false),
            parameters: ['booking' => $this->booking->getKey()],
        );
    }

    public function submitLabel(): string
    {
        return __('offer::review.save');
    }

    /** « Supprimer », sous le commentaire, une fois donné. */
    public function afterSubmit(): array
    {
        return $this->booking === null ? [] : ReviewPanel::deleteAction($this->booking, $this->user);
    }
}
