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
        $booking = Booking::query()->with(['offer', 'user', 'guestReview', 'offerReview'])->whereKey($key)->first() ?? abort(404);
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
        return __('offer::guest_review.'.($this->rating === null ? 'create_title' : 'edit_title'));
    }

    public function titleAlign(): string
    {
        return 'center';
    }

    /** Le membre, dans la barre du panneau (décision 2026-12-07-panneau-membre-titre-type). */
    public function navigationTitle(): ?string
    {
        $name = (string) $this->booking?->user?->display_name;

        return $name !== '' ? $name : __('offer::guest_review.'.($this->rating === null ? 'create_title' : 'edit_title'));
    }

    /** Sans sous-titre, comme tous les formulaires d'avis (décision 2026-12-08-avis-formulaires-sans-sous-titre). */
    public function subtitle(): ?string
    {
        return null;
    }

    /**
     * Le membre a déjà donné le sien : il se lira une fois celui-ci envoyé (à l'aveugle, décisions
     * 2026-12-08-avis-a-l-aveugle et 2026-12-09-avis-formulaire-note).
     */
    public function notice(): ?string
    {
        return $this->rating === null && $this->booking?->offerReview !== null ? __('offer::guest_review.other_given') : null;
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
            __('offer::guest_review.saved'),
            parameters: ['booking' => $this->booking->getKey()],
        );
    }

    public function submitLabel(): string
    {
        return __('offer::guest_review.save');
    }
}
