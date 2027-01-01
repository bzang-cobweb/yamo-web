<?php

namespace Modules\Offer\Policies;

use Filament\Facades\Filament;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Policies\Concerns\HasBeforeAbility;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\OfferReviewReply;

/**
 * Modération des avis dans le back-office (décision 2026-11-19-contrat-avis-offres) :
 * voir (`offer_reviews.view`), retirer et remettre (`offer_reviews.delete`), jamais
 * créer ni modifier ; les avis des annonceurs aussi (contrat
 * 2026-12-25-moderation-et-delai-des-avis), et leurs réponses (contrat 2026-12-29-repondre-publiquement-a-un-avis). Dans
 * l'app, un membre gère son avis par les règles `review` et `deleteReview` de `BookingPolicy`.
 */
class OfferReviewPolicy
{
    use HasBeforeAbility { before as superAdminBefore; }

    /**
     * Le super administrateur a tous les droits, sauf créer ou modifier un avis :
     * un avis n'appartient qu'à son auteur ; et signaler suit les mêmes règles pour tout compte.
     */
    public function before(User $user, string $ability): ?bool
    {
        return in_array($ability, ['create', 'update', 'report'], true) ? null : $this->superAdminBefore($user, $ability);
    }

    public function viewAny(User $user): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::VIEW_OFFER_REVIEWS);
    }

    public function view(User $user, OfferReview|GuestReview|OfferReviewReply $review): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Le signaler, dans l'app (contrat 2027-01-01-signaler-un-avis) : un avis public, ou sa réponse, que ce compte lit quelque
     * part et qui n'est pas de lui ; sinon 404.
     */
    public function report(User $user, OfferReview|GuestReview|OfferReviewReply $review): Response
    {
        $given = $review instanceof OfferReviewReply ? $review->review : $review;
        if ($given === null || (int) $review->user_id === (int) $user->getKey() || $review->isRemoved() || $given->isRemoved() || ! $given->isRevealed()) {
            return Response::denyAsNotFound();
        }

        return $this->reads($user, $given) ? Response::allow() : Response::denyAsNotFound();
    }

    /** Un avis public : les deux du séjour, puis ceux qui ouvrent l'annonce, ou la page du membre où il s'affiche. */
    private function reads(User $user, OfferReview|GuestReview $review): bool
    {
        $stay = $review->booking;
        if (in_array((int) $user->getKey(), [(int) $stay->user_id, (int) $stay->host_id], true)) {
            return true;
        }
        $member = $review instanceof OfferReview ? $stay->host : $stay->user;
        if ($member !== null && Gate::forUser($user)->allows('viewMember', $member)) {
            return true;
        }
        $offer = $review instanceof OfferReview ? $stay->offer : null;

        // `offer` comprend les annonces supprimées : leurs avis ne se lisent plus là.
        if ($offer === null || $offer->trashed()) {
            return false;
        }

        return $offer->showsReviews() && Gate::forUser($user)->allows('show', $offer);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, OfferReview|GuestReview|OfferReviewReply $review): bool
    {
        return false;
    }

    /** Le retirer ou le remettre (contrat 2026-12-25-moderation-et-delai-des-avis) : l'équipe ne l'efface plus. */
    public function delete(User $user, OfferReview|GuestReview|OfferReviewReply $review): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::DELETE_OFFER_REVIEWS);
    }

    public function deleteAny(User $user): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::DELETE_OFFER_REVIEWS);
    }
}
