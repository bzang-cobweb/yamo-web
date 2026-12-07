<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\MemberRating;

/**
 * Noter le membre, depuis la page d'une demande terminée sur une de ses offres (décision 2026-12-07-noter-le-membre) :
 * `?record=` est la demande. Une note de 1 à 5 au dixième, comme un avis, et un commentaire facultatif ; prérempli avec
 * sa note s'il en a donné une. Envoyé à `PUT /api/v1/bookings/{booking}/member-rating`.
 */
class BookingRateMemberForm extends Form
{
    private ?Booking $booking = null;

    private ?MemberRating $rating = null;

    public static function name(): string
    {
        return 'offer.booking.rate-member';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function forRecord(string $key): static
    {
        $booking = Booking::query()->with(['offer', 'user', 'memberRating'])->whereKey($key)->first() ?? abort(404);
        Gate::forUser($this->user)->authorize('rateMember', $booking);
        $this->booking = $booking;
        $this->rating = $booking->memberRating;

        return $this;
    }

    public function fields(): array
    {
        return [
            // Comme un avis : la note en grand et le curseur, sans étoiles (décision 2026-11-27-avis-sans-etoiles).
            Field::rating('rating')
                ->label(__('offer::member_rating.rating'))
                ->ratingRange(1, 5, 0.1)
                ->stars(false)
                ->default($this->rating === null ? null : number_format($this->rating->rating, 1, '.', ''))
                ->required(),
            Field::textarea('comment')
                ->label(__('offer::member_rating.comment'))
                ->placeholder(__('offer::member_rating.comment_placeholder'))
                ->default($this->rating?->comment)
                ->maxLength(MemberRating::COMMENT_MAX_LENGTH),
        ];
    }

    public function title(): string
    {
        return __('offer::member_rating.'.($this->rating === null ? 'create_title' : 'edit_title'));
    }

    /** Le membre et les dates, comme « Inviter à donner son avis ». */
    public function subtitle(): ?string
    {
        return $this->booking === null ? null : $this->booking->user->display_name.' · '.$this->booking->period(app()->getLocale());
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submission(): ?Submission
    {
        return $this->booking === null ? null : Submission::toRoute(
            'api.v1.bookings.member-rating.save',
            SuccessAction::BACK,
            __('offer::member_rating.saved'),
            parameters: ['booking' => $this->booking->getKey()],
        );
    }

    public function submitLabel(): string
    {
        return __('offer::member_rating.save');
    }
}
