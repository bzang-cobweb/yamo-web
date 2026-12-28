<?php

namespace Modules\Offer\Http\Resources;

use App\Support\MediaUrl;
use Bza\Form\Support\DisplayTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Offer\Models\OfferReview;

/**
 * Un avis tel que l'app l'affiche (décision 2026-11-19-contrat-avis-offres) : le
 * nom d'utilisateur de l'auteur (et son lieu, s'il l'autorise), la note, le commentaire, la date. Même forme sur la fiche
 * (5 derniers) et dans la liste complète.
 *
 * @property OfferReview $resource
 */
class OfferReviewResource extends JsonResource
{
    /**
     * @return array{id: string, author: string, author_photo: string|null, author_location: string|null, rating: float, comment: string, created_at: string|null, date: string|null}
     */
    public function toArray(Request $request): array
    {
        $review = $this->resource;

        return [
            'id' => (string) $review->getKey(),
            /** Le nom d'utilisateur de l'auteur, jamais son prénom. */
            'author' => (string) $review->user->display_name,
            /** Sa photo, s'il la montre ; sinon `null`, l'icône d'une personne (« carte avis dans page annonce mettre une personne »). */
            'author_photo' => MediaUrl::onRequestHost($review->user->publicAvatarUrl('list')),
            /** Son pays, sa région et sa ville (« Douala, Littoral, Cameroun »), s'il l'autorise ; `null` sinon (décision 2026-11-27-confidentialite). */
            // Toujours vide : jamais de ville ni de pays sous un avis (décision 2026-12-19-lieu-sur-le-profil) ; gardée pour l'app.
            'author_location' => null,
            'rating' => $review->rating,
            'comment' => $review->comment,
            'created_at' => $review->created_at?->toIso8601String(),
            /** La date, formatée (« 18 nov. 2026 »), la même que dans la liste des avis (décision 2026-11-25-dates-formatees-serveur). */
            'date' => DisplayTime::date($review->created_at),
        ];
    }
}
