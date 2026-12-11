<?php

namespace Modules\Offer\Policies;

use Filament\Facades\Filament;
use Illuminate\Auth\Access\Response;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Policies\Concerns\HasBeforeAbility;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingStatusEnum;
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
     * ne répond ou n'annule à la place des intéressés.
     */
    public function before(User $user, string $ability): ?bool
    {
        return in_array($ability, ['viewAny', 'view'], true) ? $this->superAdminBefore($user, $ability) : null;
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
     * Annuler sa demande : la sienne (sinon 404), encore annulable (sinon 403).
     */
    public function cancel(User $user, Booking $booking): Response
    {
        if ((int) $booking->user_id !== (int) $user->getKey()) {
            return Response::denyAsNotFound();
        }

        if ($booking->isCancellable()) {
            return Response::allow();
        }
        // Acceptée, trop près de l'arrivée : le délai le dit (décision 2026-12-02-annulation-48-heures).
        if ($booking->status === BookingStatusEnum::ACCEPTED && $booking->check_in->copy()->startOfDay()->isAfter(today())) {
            [$unit, $count] = Booking::noticeWording($booking->cancelNoticeHours());

            return Response::deny(trans_choice('offer::booking.cancel_too_late'.$unit, $count, ['count' => $count]));
        }

        return Response::deny(__($booking->isExpired() ? $booking->expiredMessageKey() : 'offer::booking.not_cancellable'));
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
     * (sinon 404), le logement visible des autres (404) et pas à vendre (403), un séjour terminé (403), son avis encore
     * modifiable s'il en a donné un (403).
     */
    public function review(User $user, Booking $booking): Response
    {
        // Dans sa période d'affichage : hors période, ses avis se lisent, on n'en donne pas (décision
        // 2026-12-03-offre-hors-periode-fiche).
        if ((int) $booking->user_id !== (int) $user->getKey() || $booking->offer === null || ! $booking->offer->isVisibleToOthers()) {
            return Response::denyAsNotFound();
        }

        if (app(DomainRegistry::class)->require()->isSale($booking->offer)) {
            return Response::deny(__('offer::review.not_for_sale'));
        }

        if ($booking->type !== BookingTypeEnum::STAY || ! $booking->isCompleted()) {
            return Response::deny(__('offer::review.not_completed'));
        }

        $review = $booking->offerReview;

        if ($review === null || $review->isEditable()) {
            return Response::allow();
        }

        // Figé par l'avis du propriétaire, ou par le délai (décision 2026-12-08-avis-figes-une-fois-les-deux-donnes).
        return Response::deny(__($booking->guestReview !== null ? 'offer::review.locked' : 'offer::review.edit_expired'));
    }

    /**
     * Noter le membre (décision 2026-12-07-noter-le-membre) : sur une de ses offres (sinon 404), pas sa propre demande,
     * un séjour terminé, pas une visite (décision 2026-12-07-invitations-avis-sejour), et sa note encore modifiable s'il
     * en a donné une (sinon 403).
     */
    public function reviewGuest(User $user, Booking $booking): Response
    {
        if ((int) $booking->offer->user_id !== (int) $user->getKey()) {
            return Response::denyAsNotFound();
        }

        if ((int) $booking->user_id === (int) $user->getKey() || $booking->type !== BookingTypeEnum::STAY || ! $booking->isCompleted()) {
            return Response::deny(__('offer::guest_review.not_completed'));
        }

        $rating = $booking->guestReview;

        if ($rating === null || $rating->isEditable()) {
            return Response::allow();
        }

        return Response::deny(__($booking->offerReview !== null ? 'offer::review.locked' : 'offer::guest_review.edit_expired'));
    }

    /**
     * Inviter le membre à donner son avis (décision 2026-11-22-inviter-avis-depuis-la-demande) : sur une de ses offres
     * (sinon 404), la demande terminée et le membre sans avis sur le logement (sinon 403).
     */
    public function inviteReview(User $user, Booking $booking): Response
    {
        if ((int) $booking->offer->user_id !== (int) $user->getKey()) {
            return Response::denyAsNotFound();
        }

        return $booking->canInviteReview() ? Response::allow() : Response::deny(__('offer::booking.invite_review.not_possible'));
    }

    /**
     * Répondre à une demande : sur une de ses offres (sinon 404), encore en attente (sinon 403).
     */
    public function answer(User $user, Booking $booking): Response
    {
        if ((int) $booking->offer->user_id !== (int) $user->getKey()) {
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
        return (int) $booking->offer->user_id === (int) $user->getKey() ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Écrire dans le fil d'une demande (décision 2026-12-04-messages-demande) : le membre qui l'a faite ou l'auteur de
     * l'offre ; un autre : 404.
     */
    public function message(User $user, Booking $booking): Response
    {
        $participant = (int) $booking->user_id === (int) $user->getKey() || (int) $booking->offer?->user_id === (int) $user->getKey();
        if (! $participant) {
            return Response::denyAsNotFound();
        }

        // Plus d'écriture dans une demande close : refusée, annulée, expirée, terminée (décision
        // 2026-12-08-contrat-conversations, question 1 ; amendement E).
        return $booking->acceptsMessages(Conversation::TOPIC_BOOKING) ? Response::allow() : Response::deny(__('conversation::message.closed'));
    }
}
