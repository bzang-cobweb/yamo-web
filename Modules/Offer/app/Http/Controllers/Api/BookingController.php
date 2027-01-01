<?php

namespace Modules\Offer\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Offer\Forms\BookingAnswerForm;
use Modules\Offer\Forms\BookingMessageForm;
use Modules\Offer\Http\Requests\BookingAnswerRequest;
use Modules\Offer\Http\Requests\BookingCancelRequest;
use Modules\Offer\Http\Requests\BookingContestRequest;
use Modules\Offer\Http\Requests\BookingNoStayRequest;
use Modules\Offer\Http\Requests\BookingUpdateRequest;
use Modules\Offer\Http\Requests\GuestReviewRequest;
use Modules\Offer\Http\Requests\OfferBookingRequest;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\ReviewReceived;
use Modules\Offer\Services\BookingService;

/**
 * Les demandes de réservation ou de visite (décision 2026-11-19-contrat-reservations) :
 * demander (un membre, sur l'offre d'un autre), répondre (le propriétaire),
 * annuler (le membre). Les réponses sont vides : l'app affiche le message du
 * formulaire et recharge ses listes.
 */
class BookingController
{
    public function __construct(private readonly BookingService $bookingService) {}

    /**
     * Demander un séjour ou une visite.
     */
    public function store(OfferBookingRequest $request, Offer $offer): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->bookingService->request($user, $offer, $request->validated());

        return response()->noContent();
    }

    /**
     * Modifier sa demande en attente : dates, voyageurs, message (décision 2026-11-21-modifier-reservation).
     */
    public function update(BookingUpdateRequest $request, Booking $booking): Response
    {
        $this->bookingService->update($booking, $request->validated());

        return response()->noContent();
    }

    /**
     * Accepter ou refuser une demande en attente sur une de ses offres.
     */
    public function answer(BookingAnswerRequest $request, Booking $booking): Response
    {
        /** @var array{answer: string, refusal_message?: string|null, acceptance_message?: string|null, accept_other_visits?: bool|string|null, read?: string|null} $data */
        $data = $request->validated();
        $accept = $data['answer'] === BookingAnswerForm::ACCEPT;
        // Les demandes en conflit cochées, à refuser ; sans le champ, toutes (décision 2026-12-08-conflits-a-cocher).
        $listed = fn (string $name): ?array => $request->has($name) ? array_values(array_map('strval', (array) ($request->validate([$name => ['nullable', 'array'], $name.'.*' => ['string']])[$name] ?? []))) : null;
        $refuse = $listed('conflicts');
        // Les autres visites du jour sélectionnées, acceptées aussi (décision 2026-12-08-visites-a-cocher).
        $otherVisits = $listed('other_visits');
        try {
            $this->bookingService->answer(
                $booking,
                $accept,
                $accept ? ($data['acceptance_message'] ?? null) : ($data['refusal_message'] ?? null),
                $accept && filter_var($data['accept_other_visits'] ?? false, FILTER_VALIDATE_BOOL),
                $refuse,
                $accept ? $otherVisits : null,
                $data['read'] ?? null,
            );
        } catch (ValidationException $exception) {
            // Sous le champ du message, le seul visible des deux panneaux : l'app y défile. Sans champ, le texte s'écrit en bas du
            // formulaire, caché par la barre du bouton (décision 2027-01-01-repondre-a-ce-qu-on-a-lu).
            throw ValidationException::withMessages([$accept ? 'acceptance_message' : 'refusal_message' => $exception->errors()[BookingService::ERROR] ?? $exception->errors()]);
        }

        return response()->noContent();
    }

    /**
     * Accepter une demande en attente, sans formulaire (le bouton de sa carte).
     */
    public function accept(Booking $booking): Response
    {
        $this->bookingService->answer($booking, true);

        return response()->noContent();
    }

    /**
     * Inviter le membre à donner son avis, depuis la page d'une demande terminée (décision
     * 2026-11-22-inviter-avis-depuis-la-demande) : la même invitation que la tâche du matin.
     */
    public function inviteReview(Request $request, Booking $booking): Response
    {
        // Un mot facultatif, joint à l'invitation (décision 2026-12-08-inviter-avis-message).
        $message = trim((string) $request->validate(['message' => ['nullable', 'string', 'max:'.Booking::MESSAGE_MAX_LENGTH]])['message'] ?? '');
        app(BookingService::class)->inviteReview($booking, $message);

        return response()->noContent();
    }

    /**
     * Noter le membre, ou changer sa note (décision 2026-12-07-noter-le-membre). La première note le prévient.
     */
    public function reviewGuest(GuestReviewRequest $request, Booking $booking): Response
    {
        /** @var array{rating: int|string, comment?: string|null} $data */
        $data = $request->validated();
        $comment = trim((string) ($data['comment'] ?? ''));

        $rating = $booking->guestReview()->updateOrCreate([], [
            'user_id' => (int) $booking->host_id,
            'rating' => round((float) $data['rating'], 1),
            'comment' => $comment === '' ? null : $comment,
        ]);
        if ($rating->wasRecentlyCreated) {
            $booking->user->notify(new ReviewReceived($rating));
        }

        return response()->noContent();
    }

    /**
     * Retirer son avis sur le client pour ce séjour.
     */
    public function destroyGuestReview(Booking $booking): Response
    {
        // Par le modèle, pour que l'offre mette sa note à jour.
        $booking->guestReview?->delete();

        return response()->noContent();
    }

    /**
     * Afficher l'adresse du logement au demandeur (décision 2026-11-21-afficher-adresse).
     */
    public function showAddress(Booking $booking): Response
    {
        $this->bookingService->showAddress($booking, true);

        return response()->noContent();
    }

    /**
     * Masquer l'adresse du logement au demandeur (décision 2026-11-21-afficher-adresse).
     */
    public function hideAddress(Booking $booking): Response
    {
        $this->bookingService->showAddress($booking, false);

        return response()->noContent();
    }

    /**
     * Annuler sa demande, en attente ou acceptée et pas encore commencée.
     */
    public function cancel(BookingCancelRequest $request, Booking $booking): Response
    {
        /** @var User $user */
        $user = $request->user();
        $message = $request->validated('message');
        $this->bookingService->cancel($booking, is_string($message) ? $message : null, $user);

        return response()->noContent();
    }

    /**
     * Dire que le séjour n'a pas eu lieu.
     */
    public function noStay(BookingNoStayRequest $request, Booking $booking): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->bookingService->declareNoStay($booking, $user, (string) $request->validated('message'));

        return response()->noContent();
    }

    /**
     * Contester que le séjour n'a pas eu lieu.
     */
    public function contest(BookingContestRequest $request, Booking $booking): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->bookingService->contestNoStay($booking, $user, (string) $request->validated('message'));

        return response()->noContent();
    }

    /**
     * Un message dans le fil de la demande (décision 2026-12-04-messages-demande) : une seule notification, à l'autre
     * partie. La réponse est vide : l'app revient à la page.
     */
    public function message(Request $request, Booking $booking): Response
    {
        /** @var User $sender */
        $sender = $request->user();
        /** @var array{message: string} $data */
        $data = $request->validate(['message' => ['required', 'string', 'max:'.BookingMessageForm::MAX_LENGTH]]);
        $recipient = (int) $booking->user_id === (int) $sender->getKey() ? $booking->host : $booking->user;
        abort_if($recipient === null, 404);
        // Dans sa conversation, une seule ligne ; l'autre partie prévenue par e-mail ou SMS, sans notification dans l'onglet
        // (chantier 2026-12-08-conversations).
        app(MessageService::class)->send(app(ConversationService::class)->for($booking, Conversation::TOPIC_BOOKING), $sender, $data['message'], [$recipient]);

        return response()->noContent();
    }
}
