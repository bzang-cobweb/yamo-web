<?php

namespace Modules\Offer\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Traits\Localizable;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Events\BookingAnswered;
use Modules\Offer\Events\BookingCancelled;
use Modules\Offer\Events\BookingRequested;
use Modules\Offer\Events\BookingUpdated;
use Modules\Offer\Forms\OfferBookingForm;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingReminder;
use Modules\Offer\Notifications\BookingReviewInvitation;
use Modules\Offer\Notifications\GuestReviewInvitation;

/**
 * La règle des demandes (décision 2026-11-19-contrat-reservations) : le membre
 * demande (le prix est figé à l'envoi), le propriétaire accepte ou refuse, le
 * membre annule. Chaque étape est un événement (`BookingRequested`, `BookingAnswered`,
 * `BookingCancelled`) ; les notifications en découlent (décision
 * 2026-11-19-notifications-reservations).
 */
class BookingService
{
    use Localizable;

    /** Les étapes qui ne sont pas un statut (décision 2026-12-09-contrat-sans-notifications). */
    public const REMINDER = 'reminder';

    public const REVIEW_INVITED = 'review_invited';

    public const GUEST_REVIEW_INVITED = 'guest_review_invited';

    public function __construct(private readonly OfferAvailability $availability) {}

    /**
     * Une demande validée par `OfferBookingForm` : séjour (arrivée, départ,
     * voyageurs) ou visite (date), selon le domaine.
     *
     * @param  array<string, mixed>  $data
     */
    public function request(User $user, Offer $offer, array $data): Booking
    {
        // Le type choisi s'il est proposé (une meublée : séjour ou visite, décision 2026-12-06-contrat-vente), sinon le
        // premier que propose l'offre.
        $types = app(DomainRegistry::class)->require()->bookingTypes($offer);
        $chosen = BookingTypeEnum::tryFrom((string) ($data[OfferBookingForm::TYPE] ?? ''));
        $type = $chosen !== null && in_array($chosen, $types, true) ? $chosen : ($types[0] ?? BookingTypeEnum::VISIT);
        // Une visite au choix porte sa date dans `visit_date` ; sinon `check_in`.
        $checkIn = Carbon::parse((string) ($type === BookingTypeEnum::VISIT && filled($data[OfferBookingForm::VISIT_DATE] ?? null) ? $data[OfferBookingForm::VISIT_DATE] : $data['check_in']))->startOfDay();
        // Un séjour : le départ ; une visite : une seule date (décision 2026-11-22-visite-une-seule-date).
        $checkOut = $type === BookingTypeEnum::STAY && filled($data['check_out'] ?? null) ? Carbon::parse((string) $data['check_out'])->startOfDay() : null;
        $days = $type === BookingTypeEnum::STAY && $checkOut !== null ? (int) $checkIn->diffInDays($checkOut) : null;
        $message = trim((string) ($data['message'] ?? ''));
        $unitPrice = $type === BookingTypeEnum::STAY ? $offer->price : null;
        $guests = $type === BookingTypeEnum::STAY ? (int) ($data['guests'] ?? 1) : null;

        return DB::transaction(function () use ($user, $offer, $type, $checkIn, $checkOut, $days, $guests, $message, $unitPrice): Booking {
            // Un jour bloqué ou une nuit déjà prise : refusé (décision 2026-11-19-contrat-calendrier-offre).
            $this->lock($offer);
            if ($this->availability->conflicts($offer, $type, $checkIn, $checkOut)) {
                throw ValidationException::withMessages(['check_in' => __('offer::booking.unavailable')]);
            }

            $booking = $offer->bookings()->create([
                'user_id' => $user->getKey(),
                'type' => $type,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'guests' => $guests,
                'message' => $message === '' ? null : $message,
                'unit_price' => $unitPrice,
                'total' => $unitPrice === null || $days === null ? null : number_format((float) $unitPrice * $days, 2, '.', ''),
                'currency' => $unitPrice === null ? null : $offer->currency,
                'status' => BookingStatusEnum::PENDING,
                // L'adresse visible du demandeur, d'après le choix fait sur l'offre ; le propriétaire peut
                // la changer ensuite (décision 2026-11-21-afficher-adresse).
                'show_address' => $offer->show_address,
            ]);
            // Sa conversation, créée avec elle ; « Demande envoyée » en première étape, son message dedans (chantier
            // 2026-12-08-conversations).
            $this->step($booking, $user, 'requested', $booking->message, $booking->stepData());
            BookingRequested::dispatch($booking);

            return $booking;
        });
    }

    /**
     * Sa demande en attente, modifiée (décision 2026-11-21-modifier-reservation) : nouvelles dates (un séjour :
     * total recalculé au prix figé), voyageurs, message ; jamais sur un jour pris ou bloqué.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Booking $booking, array $data): Booking
    {
        $checkIn = Carbon::parse((string) $data['check_in'])->startOfDay();
        // Une visite : une seule date (décision 2026-11-22-visite-une-seule-date).
        $checkOut = $booking->type === BookingTypeEnum::STAY && filled($data['check_out'] ?? null) ? Carbon::parse((string) $data['check_out'])->startOfDay() : null;
        $stay = $booking->type === BookingTypeEnum::STAY;
        $days = $stay && $checkOut !== null ? (int) $checkIn->diffInDays($checkOut) : null;
        $message = trim((string) ($data['message'] ?? ''));

        return DB::transaction(function () use ($booking, $stay, $checkIn, $checkOut, $days, $message, $data): Booking {
            $offer = $booking->offer;
            $before = $booking->stepData();
            $previousMessage = $booking->message;
            $this->lock($offer);
            if ($this->availability->conflicts($offer, $booking->type, $checkIn, $checkOut, (int) $booking->getKey())) {
                throw ValidationException::withMessages(['check_in' => __('offer::booking.unavailable')]);
            }

            $booking->fill([
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'guests' => $stay ? (int) ($data['guests'] ?? $booking->guests ?? 1) : null,
                'message' => $message === '' ? null : $message,
                'total' => $booking->unit_price === null || $days === null ? null : number_format((float) $booking->unit_price * $days, 2, '.', ''),
            ])->save();

            // « Demande modifiée » : ce qui a changé, avant et après ; le message, s'il a changé (amendement A).
            $after = $booking->stepData();
            $changes = [];
            foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $key) {
                if (($before[$key] ?? null) !== ($after[$key] ?? null)) {
                    $changes[$key] = [$before[$key] ?? null, $after[$key] ?? null];
                }
            }
            $this->step($booking, $booking->user, 'updated', $booking->message !== $previousMessage ? $booking->message : null, $changes === [] ? null : $changes);
            BookingUpdated::dispatch($booking, $this->edited($booking, $booking->message !== $previousMessage));

            return $booking;
        });
    }

    /**
     * « Modifiée » (`edited`) : son message change maintenant, ou une modification précédente l'a changé (décisions
     * 2026-11-21-etape-modifiee-date et 2026-12-09-contrat-sans-notifications), lu dans sa conversation ; le propriétaire
     * est prévenu par e-mail et SMS (`BookingUpdated`).
     */
    private function edited(Booking $booking, bool $messageChanged): bool
    {
        return $messageChanged || (bool) $booking->conversation(Conversation::TOPIC_BOOKING)?->messages()
            ->where('event', 'updated')->whereNotNull('body')->exists();
    }

    /**
     * La réponse du propriétaire ; un refus comme une acceptation peut porter un message (décision
     * 2026-11-22-accepter-avec-message).
     */
    /**
     * @param  list<string>|null  $refuse  les demandes en conflit à refuser, cochées dans le formulaire ; les autres restent
     *                                     en attente ; `null` : toutes (décision 2026-12-08-conflits-a-cocher)
     * @param  list<string>|null  $otherVisits  les autres visites du jour à accepter aussi, sélectionnées ; `null` : selon
     *                                          `$acceptOtherVisits` (décision 2026-12-08-visites-a-cocher)
     */
    public function answer(Booking $booking, bool $accept, ?string $message = null, bool $acceptOtherVisits = false, ?array $refuse = null, ?array $otherVisits = null): Booking
    {
        return DB::transaction(function () use ($booking, $accept, $message, $acceptOtherVisits, $refuse, $otherVisits): Booking {
            if (! $accept) {
                return $this->settle($booking, false, $message, $booking->offer?->user);
            }

            // Accepter : jamais sur un jour bloqué ni sur un séjour déjà accepté ; les
            // demandes en attente qui chevauchent sont refusées, leurs membres prévenus
            // (décision 2026-11-19-contrat-calendrier-offre).
            $this->lock($booking->offer);
            if ($this->availability->conflicts($booking->offer, $booking->type, $booking->check_in, $booking->check_out, $booking->getKey())) {
                throw ValidationException::withMessages(['answer' => __('offer::booking.accept_unavailable')]);
            }
            $this->settle($booking, true, $message, $booking->offer->user);
            // Une visite : les autres visites en attente du même jour, acceptées aussi si on le demande, avec le même
            // message (décision 2026-11-22-accepter-autres-visites).
            if ($acceptOtherVisits || $otherVisits !== null) {
                foreach ($this->availability->sameDayPendingVisits($booking) as $visit) {
                    if ($otherVisits !== null && ! in_array((string) $visit->getKey(), $otherVisits, true)) {
                        continue;
                    }
                    $this->settle($visit, true, $message, $booking->offer->user);
                }
            }
            foreach ($this->availability->overlappingPending($booking) as $other) {
                if ($refuse !== null && ! in_array((string) $other->getKey(), $refuse, true)) {
                    continue;
                }
                $this->settle($other, false, __('offer::booking.overlap_refusal', [], $other->user->preferredLocale()));
            }

            return $booking;
        });
    }

    /**
     * Bloquer un jour que n'occupe aucun séjour accepté, sous le même verrou que
     * l'acceptation : un blocage et une acceptation simultanés passent l'un après
     * l'autre (décision 2026-11-19-contrat-calendrier-offre). Ses demandes en attente sont refusées.
     */
    public function block(Offer $offer, Carbon $day): void
    {
        DB::transaction(function () use ($offer, $day): void {
            $this->lock($offer);
            $occupied = $offer->bookings()
                ->where('status', BookingStatusEnum::ACCEPTED)
                ->overlapping($day, $day->copy()->addDay())
                ->exists();
            if ($occupied) {
                throw ValidationException::withMessages(['date' => __('offer::booking.calendar.block_accepted')]);
            }
            if (! $offer->blockedDates()->whereDate('date', $day->toDateString())->exists()) {
                $offer->blockedDates()->create(['date' => $day->toDateString()]);
            }
            // Ses demandes en attente ne peuvent plus être acceptées : elles sont refusées, leurs membres prévenus, comme
            // quand une autre demande est acceptée sur ces dates (décision 2026-12-02-indisponible-refuse-les-demandes).
            foreach ($this->availability->pendingOn($offer, $day) as $pending) {
                $this->settle($pending, false, __('offer::booking.overlap_refusal', [], $pending->user->preferredLocale()));
            }
        });
    }

    /**
     * Enregistre la réponse et la notifie ; un refus peut porter un message.
     */
    private function settle(Booking $booking, bool $accept, ?string $note = null, ?User $actor = null): Booking
    {
        $message = trim((string) $note);
        $booking->fill([
            'status' => $accept ? BookingStatusEnum::ACCEPTED : BookingStatusEnum::REFUSED,
            'refusal_message' => $accept || $message === '' ? null : $message,
            'acceptance_message' => ! $accept || $message === '' ? null : $message,
            'answered_at' => now(),
        ])->save();
        // « Acceptée » ou « Refusée », son mot ; sans auteur, un refus d'office (dates prises, jour bloqué).
        $this->step($booking, $actor, $accept ? 'accepted' : 'refused', $message === '' ? null : $message);
        BookingAnswered::dispatch($booking);

        return $booking;
    }

    /**
     * Verrouille l'offre jusqu'à la fin de la transaction : deux demandes ou deux
     * acceptations simultanées sur la même offre passent l'une après l'autre.
     */
    private function lock(Offer $offer): void
    {
        Offer::query()->withTrashed()->whereKey($offer->getKey())->lockForUpdate()->first();
    }

    /**
     * Le membre annule sa demande ; le propriétaire est prévenu.
     */
    public function cancel(Booking $booking, ?string $message = null): Booking
    {
        $message = trim((string) $message);

        return DB::transaction(function () use ($booking, $message): Booking {
            // Le message joint, pour le propriétaire (décision 2026-11-21-annuler-depuis-le-detail).
            $booking->fill(['status' => BookingStatusEnum::CANCELLED, 'cancelled_at' => now(), 'cancel_message' => $message === '' ? null : $message])->save();
            $this->step($booking, $booking->user, 'cancelled', $message === '' ? null : $message);
            BookingCancelled::dispatch($booking);

            return $booking;
        });
    }

    /**
     * Une étape de la demande, une seule fois, dans sa conversation (créée au besoin) : `requested`, `updated`,
     * `accepted`, `refused`, `cancelled` (chantier 2026-12-08-conversations, amendement A).
     *
     * @param  array<string, mixed>|null  $data
     */
    private function step(Booking $booking, ?User $actor, string $event, ?string $body = null, ?array $data = null, ?array $recipients = null, string $topic = Conversation::TOPIC_BOOKING): void
    {
        $conversation = app(ConversationService::class)->for($booking, $topic);
        app(MessageService::class)->record($conversation, $actor, $event, $body, $data, $recipients);
    }

    /**
     * La veille d'une demande acceptée (décision 2026-12-02-rappel-la-veille) : une étape « C'est demain » dans sa
     * conversation, non lue chez les deux, et le rappel par leurs canaux (décision 2026-12-09-contrat-sans-notifications).
     */
    public function remind(Booking $booking): void
    {
        $this->step($booking, null, self::REMINDER);
        $booking->user?->notify(new BookingReminder($booking));
        $booking->offer?->user?->notify(new BookingReminder($booking, host: true));
        $booking->forceFill(['reminded_at' => now()])->save();
    }

    /**
     * Le membre est invité à donner son avis, par le propriétaire (`$by`, avec son mot) ou par la tâche du soir : une
     * étape de la conversation de ses avis, non lue chez lui seul ; le mot y est gardé (décisions
     * 2026-12-09-contrat-sans-notifications et 2026-12-09-conversation-avis).
     */
    public function inviteReview(Booking $booking, ?User $by = null, ?string $message = null): void
    {
        $message = $message === null || trim($message) === '' ? null : trim($message);
        $this->step($booking, $by, self::REVIEW_INVITED, $message, null, array_filter([$booking->user]), Conversation::TOPIC_REVIEW);
        $booking->user?->notify(new BookingReviewInvitation($booking, $message));
        $booking->forceFill(['review_invited_at' => now()])->save();
    }

    /**
     * Le membre a donné son avis sur le logement (`$updated` : il l'a modifié) : une étape de la conversation des avis,
     * sans son contenu (les avis restent à l'aveugle jusqu'à ce que les deux soient donnés), non lue chez le propriétaire
     * (décision 2026-12-09-conversation-avis).
     */
    public function reviewGiven(Booking $booking, bool $updated = false): void
    {
        $this->step($booking, $booking->user, $updated ? 'review_updated' : 'review_given', null, null, array_filter([$booking->offer?->user]), Conversation::TOPIC_REVIEW);
    }

    /** Le propriétaire a noté le membre (`$updated` : il a changé sa note) : une étape, non lue chez le membre. */
    public function guestReviewGiven(Booking $booking, bool $updated = false): void
    {
        $this->step($booking, $booking->offer?->user, $updated ? 'guest_review_updated' : 'guest_review_given', null, null, array_filter([$booking->user]), Conversation::TOPIC_REVIEW);
    }

    /** Le propriétaire est invité à noter le membre : une étape de la conversation, non lue chez lui seul. */
    public function inviteGuestReview(Booking $booking): void
    {
        $owner = $booking->offer?->user;
        $this->step($booking, null, self::GUEST_REVIEW_INVITED, null, null, array_filter([$owner]), Conversation::TOPIC_REVIEW);
        $owner?->notify(new GuestReviewInvitation($booking));
        $booking->forceFill(['guest_review_invited_at' => now()])->save();
    }

    /**
     * Afficher ou masquer l'adresse du logement au demandeur (décision 2026-11-21-afficher-adresse).
     */
    public function showAddress(Booking $booking, bool $show): Booking
    {
        $booking->forceFill(['show_address' => $show])->save();

        return $booking;
    }
}
