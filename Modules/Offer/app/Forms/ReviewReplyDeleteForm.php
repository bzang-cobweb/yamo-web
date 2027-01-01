<?php

namespace Modules\Offer\Forms;

/**
 * Supprimer sa réponse à l'avis d'un client, dans un panneau par-dessus elle, comme son avis (décision
 * 2027-01-01-supprimer-avis-formulaire). `?record=` est la réservation ; sans réponse : 404.
 */
final class ReviewReplyDeleteForm extends ReviewDeleteForm
{
    protected const ABILITY = 'replyToReview';

    protected const TEXTS = 'offer::review.reply.';

    protected const ROUTE = 'api.v1.bookings.review-reply.destroy';

    public static function name(): string
    {
        return 'offer.review.reply.delete';
    }

    public function forRecord(string $key): static
    {
        parent::forRecord($key);
        abort_if($this->booking?->offerReview?->givenReply === null, 404);

        return $this;
    }

    /** Une réponse n'a pas de date limite : il pourra en publier une autre. */
    public function description(): ?string
    {
        return $this->booking === null ? null : (string) __('offer::review.reply.delete_form.again');
    }
}
