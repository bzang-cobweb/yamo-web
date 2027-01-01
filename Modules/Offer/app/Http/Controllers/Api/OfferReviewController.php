<?php

namespace Modules\Offer\Http\Controllers\Api;

use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Http\Requests\OfferReviewRequest;
use Modules\Offer\Http\Resources\OfferReviewPageResource;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Notifications\ReviewReceived;

/**
 * Les avis d'une offre, à lire ; le sien se donne, se modifie et se retire depuis la réservation, un par séjour
 * (décision 2027-01-01-avis-depuis-la-reservation). Les réponses sont vides : l'app recharge la page.
 */
class OfferReviewController
{
    /** Avis par page de la liste complète. */
    public const PER_PAGE = 20;

    /**
     * Tous les avis d'une offre publiée, du plus récent au plus ancien, par pages
     * (décision 2026-11-19-nuit-tous-les-avis). Ouvert sans connexion, avec les
     * règles de la fiche ; une offre non publiée n'a pas d'avis : 404.
     *
     * @unauthenticated
     */
    #[QueryParameter('cursor', description: 'Curseur de la page voulue, tel que servi dans `next_cursor` ; absent : première page.', type: 'string', required: false)]
    public function index(Request $request, Offer $offer): OfferReviewPageResource
    {
        Gate::forUser($request->user('sanctum'))->authorize('show', $offer);
        abort_unless($offer->showsReviews(), 404);

        return new OfferReviewPageResource(
            $offer->reviews()->revealed()->with('user')->orderByDesc('offer_reviews.updated_at')->orderByDesc('offer_reviews.id')->cursorPaginate(self::PER_PAGE),
        )->forOffer($offer);
    }

    /**
     * Donner son avis sur le logement pour ce séjour, ou le remplacer (décision 2026-12-07-avis-par-sejour).
     */
    public function save(OfferReviewRequest $request, Booking $booking): Response
    {
        /** @var array{rating: int|string, comment: string} $data */
        $data = $request->validated();

        $review = OfferReview::query()->updateOrCreate(
            ['booking_id' => $booking->getKey()],
            ['user_id' => $booking->user_id, 'rating' => round((float) $data['rating'], 1), 'comment' => trim($data['comment'])],
        );
        // Le premier avis prévient l'annonceur, pas ses changements (décision 2026-12-25-annonceur-prevenu-d-un-avis).
        if ($review->wasRecentlyCreated) {
            $booking->host?->notify(new ReviewReceived($review));
        }

        return response()->noContent();
    }

    /**
     * Retirer son avis sur ce séjour.
     */
    public function destroy(Booking $booking): Response
    {
        // Par le modèle, pour que l'offre mette sa note à jour (décision 2026-11-25-accueil-a-grande-echelle).
        $booking->offerReview?->delete();

        return response()->noContent();
    }
}
