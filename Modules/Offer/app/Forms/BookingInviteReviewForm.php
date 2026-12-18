<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Booking;
use Modules\Offer\Support\ReviewPanel;

/**
 * Inviter le membre à donner son avis, depuis la page d'une demande terminée (décision
 * 2026-11-22-inviter-avis-depuis-la-demande) : `?record=` est la demande. Un message facultatif ; le membre dans la barre,
 * sans sous-titre, puis « Envoyer l'invitation », qui part à `POST /api/v1/bookings/{booking}/invite-review`.
 */
class BookingInviteReviewForm extends Form
{
    private ?Booking $booking = null;

    public static function name(): string
    {
        return 'offer.booking.invite-review';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function forRecord(string $key): static
    {
        $booking = Booking::query()->with(['offer', 'user'])->whereKey($key)->first() ?? abort(404);
        Gate::forUser($this->user)->authorize('inviteReview', $booking);
        $this->booking = $booking;

        return $this;
    }

    /** Un message facultatif au membre, joint à l'invitation (décision 2026-12-08-inviter-avis-message). */
    public function fields(): array
    {
        return [
            Field::textarea('message')
                ->label(__('offer::booking.invite_review.message'))
                ->maxLength(Booking::MESSAGE_MAX_LENGTH),
        ];
    }

    /** Le membre en tête, comme « Laisser votre avis » : pas de titre à part (décision 2026-12-12-inviter-avis-comme-laisser). */
    public function title(): string
    {
        return $this->booking === null ? (string) __('offer::booking.invite_review.title') : '';
    }

    /** Le membre invité, l'offre et le séjour dessous, comme « Laisser votre avis » (décision 2026-12-12-inviter-avis-comme-laisser). */
    public function avatar(): ?array
    {
        if ($this->booking?->user === null) {
            return null;
        }
        $avatar = ReviewPanel::personAvatar($this->booking, $this->booking->user);

        // Le titre de l'offre est sous la barre (décision 2026-12-17-avis-titre-offre-sous-la-barre).
        return [...$avatar, 'subtitle' => ReviewPanel::lines($this->booking)];
    }

    /** L'action, « Inviter à donner un avis », dans la barre du panneau, comme « Laisser votre avis ». */
    public function navigationTitle(): ?string
    {
        return (string) __('offer::booking.invite_review.title');
    }

    /** Sous la barre, le titre de l'offre, comme « Laisser votre avis ». */
    public function navigationSubtitle(): ?string
    {
        $title = $this->booking === null ? '' : trim(ReviewPanel::title($this->booking));

        return $title === '' ? null : $title;
    }

    public function subtitle(): ?string
    {
        return null;
    }

    /** Le titre et les dates centrés, comme les autres formulaires d'une demande. */
    public function titleAlign(): string
    {
        return 'center';
    }

    /** Dans un panneau, à la hauteur du formulaire (décision 2026-12-01-panneau-hauteur-servie). */
    public function fitsContent(): bool
    {
        return true;
    }

    public function submission(): ?Submission
    {
        return $this->booking === null ? null : Submission::toRoute(
            'api.v1.bookings.invite-review',
            SuccessAction::BACK,
            __('offer::booking.invite_review.sent'),
            parameters: ['booking' => $this->booking->getKey()],
        );
    }

    public function submitLabel(): string
    {
        return __('offer::booking.invite_review.submit');
    }
}
