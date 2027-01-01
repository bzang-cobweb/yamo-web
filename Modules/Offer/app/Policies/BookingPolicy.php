<?php

namespace Modules\Offer\Policies;

use Filament\Facades\Filament;
use Illuminate\Auth\Access\Response;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Policies\Concerns\HasBeforeAbility;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;

/**
 * Les demandes de réservation (décision 2026-11-19-contrat-reservations). Au
 * back-office : en lecture, pour qui voit les offres ; jamais créées, modifiées
 * ni supprimées (la décision reste au propriétaire). Dans l'app : le membre annule
 * la sienne (`cancel`), le propriétaire de l'offre répond (`answer`).
 */
class BookingPolicy
{
    use HasBeforeAbility { before as superAdminBefore; }

    /**
     * Le super administrateur voit tout, mais ne crée, ne modifie, ne supprime, ni
     * ne répond ou n'annule à la place des intéressés ; il décide d'une contestation, comme l'équipe.
     */
    public function before(User $user, string $ability): ?bool
    {
        return in_array($ability, ['viewAny', 'view', 'decideNoStay'], true) ? $this->superAdminBefore($user, $ability) : null;
    }

    public function viewAny(User $user): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::VIEW_OFFERS);
    }

    public function view(User $user, Booking $booking): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Booking $booking): bool
    {
        return false;
    }

    public function delete(User $user, Booking $booking): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Annuler : le client, la sienne, en attente ou acceptée ; l'annonceur, une réservation acceptée (en attente, il la refuse) ; pas
     * commencée (sinon 403) ; un autre : 404 (contrat 2026-12-25-annulation-tardive).
     */
    public function cancel(User $user, Booking $booking): Response
    {
        $mine = (int) $booking->user_id === (int) $user->getKey();
        if (! $mine && (int) $booking->host_id !== (int) $user->getKey()) {
            return Response::denyAsNotFound();
        }
        if ($mine ? $booking->isCancellable() : $booking->isAcceptedNotStarted()) {
            return Response::allow();
        }

        return Response::deny(__($booking->isExpired() ? $booking->expiredMessageKey() : 'offer::booking.not_cancellable'));
    }

    /** Dire que le séjour n'a pas eu lieu : le client ou l'annonceur (un autre : 404), dans les deux jours (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu). */
    public function declareNoStay(User $user, Booking $booking): Response
    {
        if ($this->isStranger($user, $booking)) {
            return Response::denyAsNotFound();
        }

        return $booking->isNoStayDeclarable() ? Response::allow() : Response::deny($booking->noStayText('not_declarable'));
    }

    /** Le contester : l'autre que celui qui l'a dit, une fois, avant la date limite (sinon 403) ; un tiers : 404. */
    public function contestNoStay(User $user, Booking $booking): Response
    {
        if ($this->isStranger($user, $booking)) {
            return Response::denyAsNotFound();
        }

        return $booking->canContestNoStay($user) ? Response::allow() : Response::deny(__('offer::booking.no_stay.not_contestable'));
    }

    /** Décider d'une contestation, au back-office : ceux qui traitent les signalements. */
    public function decideNoStay(User $user, Booking $booking): bool
    {
        return Filament::isServing() && $user->hasPermissionTo(PermissionEnum::UPDATE_USERS);
    }

    private function isStranger(User $user, Booking $booking): bool
    {
        return ! in_array((int) $user->getKey(), [(int) $booking->user_id, (int) $booking->host_id], true);
    }

    /**
     * Modifier sa demande (sinon 404), encore en attente (sinon 403) (décision 2026-11-21-modifier-reservation).
     */
    public function edit(User $user, Booking $booking): Response
    {
        if ((int) $booking->user_id !== (int) $user->getKey()) {
            return Response::denyAsNotFound();
        }

        return $booking->isAwaitingAnswer() ? Response::allow() : Response::deny(__($booking->isExpired() ? $booking->expiredMessageKey() : 'offer::booking.not_editable'));
    }

    /**
     * Donner ou modifier son avis sur le logement pour ce séjour (décision 2026-12-07-avis-par-sejour) : sa demande
     * (sinon 404), l'annonceur ni suspendu, ni supprimé, ni en blocage avec lui (404), un séjour terminé (403), son avis
     * encore modifiable s'il en a donné un (403). Ce que devient l'annonce n'y change rien : en brouillon, archivée, sans
     * pack, supprimée ou effacée (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
     */
    public function review(User $user, Booking $booking): Response
    {
        $listing = $booking->listing();
        if ((int) $booking->user_id !== (int) $user->getKey() || ! $listing->hasAvailableAuthor()) {
            return Response::denyAsNotFound();
        }

        if (app(DomainRegistry::class)->require()->isSale($listing)) {
            return Response::deny(__('offer::review.not_for_sale'));
        }

        if ($booking->type !== BookingTypeEnum::STAY || ! $booking->isCompleted()) {
            return Response::deny(__('offer::review.not_completed'));
        }

        return $booking->canWriteReview(owner: false) ? Response::allow() : Response::deny($booking->reviewClosedMessage(owner: false));
    }

    /**
     * Retirer son avis sur ce séjour (sinon 404) : possible même après le délai (décision 2026-12-02-avis-modifiable-14-jours),
     * plus une fois que l'annonceur a donné le sien (décision 2026-12-08-avis-figes-une-fois-les-deux-donnes).
     */
    public function deleteReview(User $user, Booking $booking): Response
    {
        if ((int) $booking->user_id !== (int) $user->getKey() || $booking->offerReview === null) {
            return Response::denyAsNotFound();
        }

        return $booking->givenGuestReview === null ? Response::allow() : Response::deny(__('offer::review.locked'));
    }

    /**
     * Retirer son avis sur le client, comme lui le sien (décision 2027-01-01-annonceur-supprime-son-avis) : possible même après le
     * délai, plus une fois que le client a donné le sien.
     */
    public function deleteGuestReview(User $user, Booking $booking): Response
    {
        if ((int) $booking->host_id !== (int) $user->getKey() || $booking->guestReview === null) {
            return Response::denyAsNotFound();
        }

        return $booking->givenOfferReview === null ? Response::allow() : Response::deny(__('offer::review.locked'));
    }

    /**
     * Noter le membre (décision 2026-12-07-noter-le-membre) : sur une de ses offres (sinon 404), pas sa propre demande,
     * un séjour terminé, pas une visite (décision 2026-12-07-invitations-avis-sejour), et sa note encore modifiable s'il
     * en a donné une (sinon 403).
     */
    public function reviewGuest(User $user, Booking $booking): Response
    {
        if ((int) $booking->host_id !== (int) $user->getKey()) {
            return Response::denyAsNotFound();
        }

        if ((int) $booking->user_id === (int) $user->getKey() || $booking->type !== BookingTypeEnum::STAY || ! $booking->isCompleted()) {
            return Response::deny(__('offer::guest_review.not_completed'));
        }

        return $booking->canWriteReview(owner: true) ? Response::allow() : Response::deny($booking->reviewClosedMessage(owner: true));
    }

    /**
     * Répondre publiquement à l'avis du client, modifier ou supprimer sa réponse (contrat
     * 2026-12-29-repondre-publiquement-a-un-avis) : l'annonceur du séjour (sinon 404), un avis ni retiré ni encore caché
     * (404 : il ne le lit pas), une réponse que l'équipe n'a pas retirée (sinon 403). Sans date limite, même en cas de blocage.
     */
    public function replyToReview(User $user, Booking $booking): Response
    {
        $review = $booking->offerReview;
        if ((int) $booking->host_id !== (int) $user->getKey() || $review === null || ! $review->isRevealed()) {
            return Response::denyAsNotFound();
        }

        return $review->givenReply?->isRemoved() === true ? Response::deny(__('offer::review.reply.removed')) : Response::allow();
    }

    /**
     * Inviter le membre à donner son avis (décision 2026-11-22-inviter-avis-depuis-la-demande) : sur une de ses offres
     * (sinon 404), la demande terminée et le membre sans avis sur le logement (sinon 403).
     */
    public function inviteReview(User $user, Booking $booking): Response
    {
        if ((int) $booking->host_id !== (int) $user->getKey()) {
            return Response::denyAsNotFound();
        }

        return $booking->canInviteReview() ? Response::allow() : Response::deny(__('offer::booking.invite_review.not_possible'));
    }

    /**
     * Répondre à une demande : sur une de ses offres (sinon 404), encore en attente (sinon 403).
     */
    public function answer(User $user, Booking $booking): Response
    {
        if ((int) $booking->host_id !== (int) $user->getKey()) {
            return Response::denyAsNotFound();
        }

        return $booking->isAwaitingAnswer() ? Response::allow() : Response::deny(__($booking->isExpired() ? $booking->expiredMessageKey() : 'offer::booking.already_answered'));
    }

    /**
     * Afficher ou masquer l'adresse au demandeur : sur une de ses offres (sinon 404), quel que soit le statut
     * (décision 2026-11-21-afficher-adresse).
     */
    public function manageAddress(User $user, Booking $booking): Response
    {
        return (int) $booking->host_id === (int) $user->getKey() ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Écrire dans le fil d'une demande (décision 2026-12-04-messages-demande) : le membre qui l'a faite ou l'auteur de
     * l'offre ; un autre : 404.
     */
    public function message(User $user, Booking $booking): Response
    {
        $participant = (int) $booking->user_id === (int) $user->getKey() || (int) $booking->host_id === (int) $user->getKey();
        if (! $participant) {
            return Response::denyAsNotFound();
        }

        // Son fil reste ouvert, sauf exceptions (décision 2026-12-25-fil-de-reservation-toujours-ouvert).
        return $booking->acceptsMessages(Conversation::TOPIC_BOOKING) ? Response::allow() : Response::deny(__('conversation::message.closed'));
    }
}
