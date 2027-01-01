<?php

namespace Modules\Offer\Http\Controllers\Api;

use Illuminate\Http\Response;
use Modules\Offer\Http\Requests\ReviewReplyRequest;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\ReviewReplyService;

/** La réponse publique de l'annonceur à l'avis d'un client sur ce séjour (contrat 2026-12-29-repondre-publiquement-a-un-avis). */
class ReviewReplyController
{
    public function __construct(private readonly ReviewReplyService $replies) {}

    /** La publier, ou remplacer celle qu'il a déjà. */
    public function save(ReviewReplyRequest $request, Booking $booking): Response
    {
        $this->replies->publish($booking, (string) $request->validated('reply'));

        return response()->noContent();
    }

    /** La supprimer ; sans réponse, rien à faire (204 quand même). */
    public function destroy(Booking $booking): Response
    {
        $this->replies->delete($booking);

        return response()->noContent();
    }
}
