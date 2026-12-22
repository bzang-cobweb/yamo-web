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
        // Le titre de l'annonce sous la barre, comme « Laisser votre avis » (décision 2026-12-20-avis-hote-titre-sous-la-barre).
        return $this->booking?->user === null ? null : ReviewPanel::personAvatar($this->booking, $this->booking->user);
    }

    /** L'action, « Inviter à donner un avis », dans la barre du panneau, comme « Laisser votre avis ». */
    public function navigationTitle(): ?string
    {
        return (string) __('offer::booking.invite_review.title');
    }

    /** Sous l'action, le titre de l'annonce, comme « Laisser votre avis ». */
    public function navigationSubtitle(): ?string
    {
        return ReviewPanel::navigationSubtitle($this->booking);
    }

    /** Le séjour, à gauche sous le membre (décision 2026-12-22-entete-a-gauche). */
    public function subtitle(): ?string
    {
        return $this->booking === null ? null : ReviewPanel::lines($this->booking);
    }

    /** Sous l'en-tête, tout à gauche (décision 2026-12-22-entete-a-gauche). */
    public function titleAlign(): string
    {
        return 'start';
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
