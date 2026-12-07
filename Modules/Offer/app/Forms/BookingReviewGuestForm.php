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
        $booking = Booking::query()->with(['offer', 'user', 'guestReview'])->whereKey($key)->first() ?? abort(404);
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
                ->default($this->rating === null ? null : number_format($this->rating->rating, 1, '.', ''))
                ->required(),
            Field::textarea('comment')
                ->label(__('offer::guest_review.comment'))
                ->placeholder(__('offer::guest_review.comment_placeholder'))
                ->default($this->rating?->comment)
                ->maxLength(GuestReview::COMMENT_MAX_LENGTH),
        ];
    }

    public function title(): string
    {
        // « Demande de séjour » ; les dates dessous (décision 2026-12-07-panneau-membre-titre-type).
        return $this->booking === null ? __('offer::guest_review.'.($this->rating === null ? 'create_title' : 'edit_title')) : __('offer::booking.notify.card_title.'.$this->booking->type->value);
    }

    /** Le membre, dans la barre du panneau (décision 2026-12-07-panneau-membre-titre-type). */
    public function navigationTitle(): ?string
    {
        $name = (string) $this->booking?->user?->display_name;

        return $name !== '' ? $name : __('offer::guest_review.'.($this->rating === null ? 'create_title' : 'edit_title'));
    }

    /** Le membre et les dates, comme « Inviter à donner son avis ». */
    public function subtitle(): ?string
    {
        return $this->booking?->period(app()->getLocale());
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
