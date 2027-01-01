<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\OfferReviewReply;

/**
 * « Répondre », puis le crayon de sa réponse (décision 2027-01-01-repondre-dans-son-panneau) : la réponse publique de
 * l'annonceur à l'avis d'un client, par-dessus le panneau de cet avis, à la hauteur de son contenu. `?record={demande}` ; un
 * avis auquel ce compte ne répond pas : 404 ; sa réponse retirée par l'équipe : refusé.
 */
final class ReviewReplyForm extends Form
{
    private ?Booking $booking = null;

    public static function name(): string
    {
        return 'offer.review.reply';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function forRecord(string $key): static
    {
        $booking = ctype_digit($key) ? Booking::query()->with('offerReview.givenReply')->find((int) $key) : null;
        abort_if($booking === null, 404);
        Gate::forUser($this->user)->authorize('replyToReview', $booking);
        $this->booking = $booking;

        return $this;
    }

    private function reply(): ?OfferReviewReply
    {
        return $this->booking?->offerReview?->givenReply;
    }

    public function fields(): array
    {
        return [
            Field::textarea('reply')
                ->label(__('offer::review.reply.mine'))
                ->placeholder(__('offer::review.reply.placeholder'))
                ->help(__('offer::review.reply.help'))
                ->default($this->reply()?->comment)
                ->required()
                ->maxLength(OfferReviewReply::COMMENT_MAX_LENGTH),
        ];
    }

    /** À qui il répond : l'auteur de l'avis. */
    public function navigationTitle(): string
    {
        return (string) $this->booking?->offerReview?->user?->display_name;
    }

    public function title(): string
    {
        return '';
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('offer::review.reply.'.($this->reply() === null ? 'publish' : 'save'));
    }

    public function submission(): ?Submission
    {
        return $this->booking === null ? null : Submission::toRoute(
            'api.v1.bookings.review-reply.save',
            SuccessAction::BACK,
            (string) __('offer::review.reply.'.($this->reply() === null ? 'published' : 'saved')),
            parameters: ['booking' => $this->booking->getKey()],
        );
    }

    /** « Supprimer », en rouge, au centre, sous le champ, vers son formulaire. */
    public function afterSubmit(): array
    {
        if ($this->reply() === null) {
            return [];
        }

        return [
            FormAction::link((string) __('offer::review.reply.delete'))
                ->key('delete-reply')
                ->centered()
                ->destructive()
                ->form(ReviewReplyDeleteForm::name(), ['record' => (string) $this->booking->getKey()], AppScreen::SHEET),
        ];
    }
}
