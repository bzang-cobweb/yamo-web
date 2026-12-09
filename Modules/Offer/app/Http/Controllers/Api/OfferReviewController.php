<?php

namespace Modules\Offer\Http\Controllers\Api;

use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Offer\Http\Requests\OfferReviewRequest;
use Modules\Offer\Http\Resources\OfferReviewPageResource;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Services\BookingService;

/**
 * Son avis sur une offre (décision 2026-11-19-contrat-avis-offres) : publiée, du
 * pays courant (sinon 404), et pas la sienne (403). Un seul avis par membre et
 * par offre. Les réponses sont vides : l'app recharge la fiche.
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
     * Donner son avis, ou remplacer celui qu'on a déjà donné.
     */
    public function save(OfferReviewRequest $request, Offer $offer): Response
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{rating: int|string, comment: string} $data */
        $data = $request->validated();

        // Le séjour à noter : son avis manque ou reste modifiable (décision 2026-12-07-avis-par-sejour), vérifié par `review`.
        $stay = $offer->reviewableStay($user->getKey()) ?? abort(403);

        return $this->saveFor($stay, $data);
    }

    /**
     * Donner son avis sur le logement pour ce séjour, ou le remplacer (décision 2026-12-07-avis-par-sejour).
     */
    public function saveForBooking(OfferReviewRequest $request, Booking $booking): Response
    {
        /** @var array{rating: int|string, comment: string} $data */
        $data = $request->validated();

        return $this->saveFor($booking, $data);
    }

    /** @param  array{rating: int|string, comment: string}  $data */
    private function saveFor(Booking $stay, array $data): Response
    {
        $review = OfferReview::query()->updateOrCreate(
            ['booking_id' => $stay->getKey()],
            ['user_id' => $stay->user_id, 'rating' => round((float) $data['rating'], 1), 'comment' => trim($data['comment'])],
        );
        // Une étape de la conversation des avis du séjour, s'il a changé (décision 2026-12-09-conversation-avis).
        if ($review->wasRecentlyCreated || $review->wasChanged()) {
            app(BookingService::class)->reviewGiven($stay, updated: ! $review->wasRecentlyCreated);
        }

        return response()->noContent();
    }

    /**
     * Retirer son avis ; sans avis, rien à faire (204 quand même).
     */
    public function destroy(Request $request, Offer $offer): Response
    {
        // Un par un, pour que l'offre mette sa note à jour (décision 2026-11-25-accueil-a-grande-echelle).
        // Son avis montré sur la fiche, le plus récent (décision 2026-12-07-avis-par-sejour).
        $offer->reviews()->where('offer_reviews.user_id', $request->user()?->getAuthIdentifier())->latest('offer_reviews.updated_at')->latest('offer_reviews.id')->first()?->delete();

        return response()->noContent();
    }
}
