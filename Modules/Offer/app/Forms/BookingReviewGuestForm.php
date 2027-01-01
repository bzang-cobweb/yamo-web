<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Support\ReviewPanel;

/**
 * Noter le membre, depuis la page d'une demande terminée sur une de ses offres (décision 2026-12-07-noter-le-membre) :
 * `?record=` est la demande. Une note de 1 à 5 au dixième, comme un avis, et un commentaire facultatif ; prérempli avec
 * sa note s'il en a donné une. Envoyé à `PUT /api/v1/bookings/{booking}/guest-review`.
 */
class BookingReviewGuestForm extends Form
{
    private ?Booking $booking = null;

    private ?GuestReview $rating = null;

    public static function name(): string
    {
        return 'offer.booking.review-guest';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function forRecord(string $key): static
    {
        $booking = Booking::query()->with(['offer', 'user', 'guestReview', 'offerReview', 'givenOfferReview', 'givenGuestReview'])->whereKey($key)->first() ?? abort(404);
        Gate::forUser($this->user)->authorize('reviewGuest', $booking);
        $this->booking = $booking;
        $this->rating = $booking->guestReview;

        return $this;
    }

    public function fields(): array
    {
        return [
            // Comme un avis : la note en grand et le curseur, sans étoiles (décision 2026-11-27-avis-sans-etoiles).
            Field::rating('rating')
                ->label(__('offer::guest_review.rating'))
                ->ratingRange(1, 5, 0.1)
                ->stars(false)
                // 1 à la création (décision 2026-12-08-note-par-defaut-1).
                ->default(number_format($this->rating->rating ?? 1, 1, '.', ''))
                ->required(),
            Field::textarea('comment')
                ->label(__('offer::guest_review.comment'))
                ->placeholder(__('offer::guest_review.comment_placeholder'))
                ->default($this->rating?->comment)
                // Obligatoire, comme l'avis d'un membre (décision 2026-12-08-avis-commentaire-obligatoire).
                ->required()
                ->maxLength(GuestReview::COMMENT_MAX_LENGTH),
        ];
    }

    /**
     * « Laisser votre avis » ou « Modifier votre avis », en titre du formulaire, centré ; les dates dessous (décision
     * 2026-12-08-avis-proprietaire-titre).
     */
    public function title(): string
    {
        // Le voyageur noté en tête, pas de titre à part (décision 2026-12-10-avis-hote-voyageur).
        return $this->booking === null ? $this->heading() : '';
    }

    private function heading(): string
    {
        return (string) __('offer::guest_review.'.($this->rating === null ? 'create_title' : 'edit_title'));
    }

    /** La photo de l'offre, le titre et le séjour (décision 2026-12-10-avis-photo-et-regle). */
    public function avatar(): ?array
    {
        // Le voyageur qu'il note, le séjour dessous (décision 2026-12-10-avis-hote-voyageur) ; le titre de l'offre est sous
        // le titre de la barre (décision 2026-12-17-avis-titre-offre-sous-la-barre).
        // Le titre de l'annonce passe sous la barre du panneau (« déplacer le titre de l'annonce dans le sous-titre du panel »).
        return $this->booking?->user === null ? null : ReviewPanel::personAvatar($this->booking, $this->booking->user);
    }

    /** Envoyé, il ne se modifie plus (décision 2026-12-10-avis-photo-et-regle). */
    public function description(): ?string
    {
        return $this->booking === null ? null : ReviewPanel::rule($this->booking, owner: true);
    }

    /** Sous l'en-tête, tout à gauche (décision 2026-12-22-entete-a-gauche). */
    public function titleAlign(): string
    {
        return 'start';
    }

    /** L'action, « Laisser / Modifier votre avis », dans la barre du panneau (décision 2026-12-10-avis-photo-et-regle). */
    public function navigationTitle(): ?string
    {
        return $this->heading();
    }

    /** Sous « Laisser / Modifier votre avis », le titre de l'annonce, comme l'avis du client sur le logement. */
    public function navigationSubtitle(): ?string
    {
        return ReviewPanel::navigationSubtitle($this->booking);
    }

    /** Le séjour, à gauche sous le voyageur (décision 2026-12-22-entete-a-gauche). */
    public function subtitle(): ?string
    {
        return $this->booking === null ? null : ReviewPanel::lines($this->booking);
    }

    /**
     * Le membre a déjà donné le sien : il se lira une fois celui-ci envoyé (à l'aveugle, décisions
     * 2026-12-08-avis-a-l-aveugle et 2026-12-09-avis-formulaire-note).
     */
    public function notice(): ?string
    {
        return $this->rating === null && $this->booking?->offerReview !== null ? __('offer::guest_review.other_given') : null;
    }

    /** Son avis déjà donné : le supprimer (décision 2027-01-01-annonceur-supprime-son-avis). */
    public function afterSubmit(): array
    {
        return $this->booking === null ? [] : ReviewPanel::deleteAction($this->booking, $this->user);
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submission(): ?Submission
    {
        return $this->booking === null ? null : Submission::toRoute(
            'api.v1.bookings.guest-review.save',
            SuccessAction::BACK,
            ReviewPanel::saved($this->booking, owner: true),
            parameters: ['booking' => $this->booking->getKey()],
        );
    }

    public function submitLabel(): string
    {
        return __('offer::guest_review.save');
    }
}
