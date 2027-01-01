<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\DisplayTime;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Offer\Models\Booking;

/**
 * Supprimer son avis sur un séjour, dans un panneau par-dessus le sien (décision 2027-01-01-supprimer-avis-formulaire) :
 * rien à remplir, ce qui se passera ensuite et le bouton rouge. Ni logement ni séjour : le panneau dessous les montre.
 * `?record=` est la réservation.
 */
class ReviewDeleteForm extends Form
{
    /** Le droit demandé sur la réservation (`BookingPolicy`). */
    protected const ABILITY = 'deleteReview';

    /** Ses textes. */
    protected const TEXTS = 'offer::review.';

    /** La route de suppression. */
    protected const ROUTE = 'api.v1.bookings.review.destroy';

    protected ?Booking $booking = null;

    public static function name(): string
    {
        return 'offer.review.delete';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function forRecord(string $key): static
    {
        $booking = ctype_digit($key) ? Booking::query()->with(['offer', 'offerReview.givenReply', 'givenOfferReview', 'givenGuestReview'])->find((int) $key) : null;
        abort_if($booking === null, 404);
        Gate::forUser($this->user)->authorize(static::ABILITY, $booking);
        $this->booking = $booking;

        return $this;
    }

    public function fields(): array
    {
        return [];
    }

    public function navigationTitle(): string
    {
        return (string) __(static::TEXTS.'delete_form.title');
    }

    public function title(): string
    {
        return '';
    }

    /** Ce qui se passera : il pourra en donner un autre, ou plus. */
    public function description(): ?string
    {
        if ($this->booking === null) {
            return null;
        }

        return (string) __('offer::review.delete_form.'.($this->booking->reviewsOpen() ? 'again' : 'last'), [
            'date' => DisplayTime::day($this->booking->reviewDeadline()->toDateString(), 'll', app()->getLocale()),
        ]);
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __(static::TEXTS.'delete');
    }

    public function submission(): ?Submission
    {
        return $this->booking === null ? null : Submission::toRoute(
            static::ROUTE,
            SuccessAction::BACK,
            (string) __(static::TEXTS.'deleted'),
            destructive: true,
            parameters: ['booking' => $this->booking->getKey()],
        );
    }
}
