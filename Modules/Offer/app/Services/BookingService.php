<?php

namespace Modules\Offer\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Traits\Localizable;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Enums\NoStayDecisionEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Events\BookingAnswered;
use Modules\Offer\Events\BookingCancelled;
use Modules\Offer\Events\BookingRequested;
use Modules\Offer\Events\BookingUpdated;
use Modules\Offer\Forms\OfferBookingForm;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingAnswerReminder;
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

    public function __construct(private readonly OfferAvailability $availability, private readonly StayPricing $pricing, private readonly BookingNotifierService $notifier) {}

    /**
     * Le total et la réduction d'un séjour modifié, au prix par jour figé à l'envoi ; une visite : rien.
     *
     * @return array{total?: string|null, discount?: string|null}
     */
    private function totals(Booking $booking, Carbon $checkIn, ?Carbon $checkOut, ?int $days): array
    {
        if ($booking->unit_price === null || $days === null || $checkOut === null || $booking->offer === null) {
            return ['total' => null, 'discount' => null];
        }
        $quote = $this->pricing->quote($booking->offer, $checkIn, $checkOut, (float) $booking->unit_price);

        return [
            'total' => number_format($quote['total'], 2, '.', ''),
            'discount' => $quote['discount'] <= 0 ? null : number_format($quote['discount'], 2, '.', ''),
        ];
    }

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

        $quote = $unitPrice === null || $days === null || $checkOut === null ? null : $this->pricing->quote($offer, $checkIn, $checkOut);

        return DB::transaction(function () use ($user, $offer, $type, $checkIn, $checkOut, $guests, $message, $unitPrice, $quote): Booking {
            // Un jour bloqué ou une nuit déjà prise : refusé (décision 2026-11-19-contrat-calendrier-offre).
            $this->lock($offer);
            // Retirée pendant l'envoi : la demande ne serait jamais refusée (contrat
            // 2026-12-23-supprimer-ou-archiver-une-annonce).
            if (Offer::query()->whereKey($offer->getKey())->where('status', OfferStatusEnum::PUBLISHED)->lockForUpdate()->first() === null) {
                throw ValidationException::withMessages(['check_in' => __('offer::booking.offer_unavailable')]);
            }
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
                // Le total au prix de chaque jour (sa période, sinon celui de l'offre), réduction déduite (décisions
                // 2026-12-11-prix-par-periode et 2026-12-11-reductions-semaine-mois).
                'total' => $quote === null ? null : number_format($quote['total'], 2, '.', ''),
                'discount' => $quote === null || $quote['discount'] <= 0 ? null : number_format($quote['discount'], 2, '.', ''),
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
            $this->ensurePending($booking);
            if ($this->availability->conflicts($offer, $booking->type, $checkIn, $checkOut, (int) $booking->getKey())) {
                throw ValidationException::withMessages(['check_in' => __('offer::booking.unavailable')]);
            }

            $booking->fill([
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'guests' => $stay ? (int) ($data['guests'] ?? $booking->guests ?? 1) : null,
                'message' => $message === '' ? null : $message,
                // Recalculé au prix figé, les périodes et la réduction de l'offre comprises (décisions
                // 2026-12-11-prix-par-periode et 2026-12-11-reductions-semaine-mois).
                ...$this->totals($booking, $checkIn, $checkOut, $days),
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
     * @param  string|null  $read  l'empreinte de la demande que l'annonceur a lue (`Booking::readStamp`) ; `null` : pas de formulaire
     */
    public function answer(Booking $booking, bool $accept, ?string $message = null, bool $acceptOtherVisits = false, ?array $refuse = null, ?array $otherVisits = null, ?string $read = null): Booking
    {
        return DB::transaction(function () use ($booking, $accept, $message, $acceptOtherVisits, $refuse, $otherVisits, $read): Booking {
            if ($booking->offer !== null) {
                $this->lock($booking->offer);
            }
            $this->ensurePending($booking);
            // Relue sous le verrou : le client a pu la modifier depuis que l'annonceur a ouvert le panneau.
            $booking->refresh();
            if ($read !== null && $read !== $booking->readStamp()) {
                throw ValidationException::withMessages([self::ERROR => __('offer::booking.answer_changed')]);
            }
            if (! $accept) {
                return $this->settle($booking, false, $message, $booking->host);
            }

            // Accepter : jamais sur un jour bloqué ni sur un séjour déjà accepté ; les
            // demandes en attente qui chevauchent sont refusées, leurs membres prévenus
            // (décision 2026-11-19-contrat-calendrier-offre).
            if ($this->availability->conflicts($booking->offer, $booking->type, $booking->check_in, $booking->check_out, $booking->getKey())) {
                throw ValidationException::withMessages([self::ERROR => __('offer::booking.accept_unavailable')]);
            }
            $this->settle($booking, true, $message, $booking->host);
            // Une visite : les autres visites en attente du même jour, acceptées aussi si on le demande, avec le même
            // message (décision 2026-11-22-accepter-autres-visites).
            if ($acceptOtherVisits || $otherVisits !== null) {
                foreach ($this->availability->sameDayPendingVisits($booking) as $visit) {
                    if ($otherVisits !== null && ! in_array((string) $visit->getKey(), $otherVisits, true)) {
                        continue;
                    }
                    $this->settle($visit, true, $message, $booking->host);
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
     * Retirer une annonce (la supprimer, l'archiver, la repasser en brouillon) : ses réservations en attente sont refusées,
     * leurs clients prévenus comme pour tout refus ; une réservation acceptée, pas terminée, l'empêche, même acceptée au
     * même instant (le verrou), et aucune n'est alors refusée (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
     */
    public function withdraw(Offer $offer): void
    {
        DB::transaction(function () use ($offer): void {
            $this->lock($offer);
            // Lectures verrouillées : elles voient ce qui vient d'être accepté, même si la transaction a lu avant.
            if ($offer->bookings()->acceptedNotOver()->lockForUpdate()->first() !== null) {
                throw ValidationException::withMessages(['status' => __('offer::offer.accepted_locked')]);
            }
            foreach ($offer->bookings()->awaitingAnswer()->with(['host', 'user'])->orderBy('id')->lockForUpdate()->get() as $pending) {
                $this->settle($pending, false, __('offer::booking.offer_unavailable', [], $pending->user?->preferredLocale()));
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
     * Sous le verrou de l'annonce, la réservation est-elle encore en attente ? Relue verrouillée, donc à jour : refusée
     * entre-temps parce que l'annonce est retirée, ou annulée par le client, elle ne change plus (contrat
     * 2026-12-23-supprimer-ou-archiver-une-annonce).
     */
    private function ensurePending(Booking $booking): void
    {
        $status = Booking::query()->whereKey($booking->getKey())->lockForUpdate()->value('status');
        if ($status !== BookingStatusEnum::PENDING) {
            throw ValidationException::withMessages([self::ERROR => __('offer::booking.already_answered')]);
        }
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
     * Un des deux membres annule : le client, ou l'annonceur (`$by`) une réservation acceptée ; l'autre est prévenu, avec le message
     * joint (décision 2026-11-21-annuler-depuis-le-detail, contrat 2026-12-25-annulation-tardive).
     */
    public function cancel(Booking $booking, ?string $message = null, ?User $by = null): Booking
    {
        $message = trim((string) $message);
        $reason = $by === null || $this->isGuest($booking, $by) ? BookingCancellationEnum::GUEST : BookingCancellationEnum::HOST;
        if (! $this->markCancelled($booking, $reason, message: $message === '' ? null : $message)) {
            throw ValidationException::withMessages(['message' => __('offer::booking.not_cancellable')]);
        }

        return $booking;
    }

    /** La clé d'une réponse impossible, sans champ : le contrôleur d'un formulaire la pose sous celui qu'on voit. */
    public const ERROR = 'booking';

    /** L'étape d'une contestation dans le fil. */
    public const CONTESTED = 'no_stay_contested';

    /**
     * Un des deux dit que le séjour n'a pas eu lieu (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu) : l'annulation de tous, avec sa
     * raison ; les nuits qui restent se libèrent, l'autre est prévenu et peut contester.
     */
    public function declareNoStay(Booking $booking, User $by, string $message): Booking
    {
        return DB::transaction(function () use ($booking, $by, $message): Booking {
            $this->reread($booking);
            $reason = $this->isGuest($booking, $by) ? BookingCancellationEnum::NO_ACCESS : BookingCancellationEnum::GUEST_ABSENT;
            if (! $booking->isNoStayDeclarable() || ! $this->markCancelled($booking, $reason, message: trim($message))) {
                throw ValidationException::withMessages(['message' => $booking->noStayText('not_declarable')]);
            }

            return $booking;
        });
    }

    /** L'autre conteste, une fois : rien ne change tant que l'équipe n'a pas décidé ; celui qui a déclaré est prévenu. */
    public function contestNoStay(Booking $booking, User $by, string $message): Booking
    {
        return DB::transaction(function () use ($booking, $by, $message): Booking {
            $this->reread($booking);
            if (! $booking->canContestNoStay($by)) {
                throw ValidationException::withMessages(['message' => __('offer::booking.no_stay.not_contestable')]);
            }
            $booking->forceFill(['contested_at' => now(), 'contest_message' => trim($message)])->save();
            $this->step($booking, $by, self::CONTESTED, $booking->contest_message);
            $this->notifier->tellOther($booking, $by, $booking->noStayKey('contested.subject'), $booking->noStayKey('contested.text'));

            return $booking;
        });
    }

    /**
     * L'équipe décide d'une contestation, une fois pour toutes. Rétablie : acceptée, ou terminée si sa fin est passée ; refusé tant que
     * le séjour court si ses nuits ont été relouées, deux séjours acceptés ne se chevauchant jamais.
     */
    public function decideNoStay(Booking $booking, NoStayDecisionEnum $decision, ?User $by, ?string $note = null): Booking
    {
        $note = trim((string) $note);

        return DB::transaction(function () use ($booking, $decision, $by, $note): Booking {
            if ($booking->offer !== null) {
                $this->lock($booking->offer);
            }
            $this->reread($booking);
            if (! $booking->awaitsNoStayDecision()) {
                throw ValidationException::withMessages(['decision' => __('offer::booking.no_stay.already_decided')]);
            }
            $booking->forceFill(['no_stay_decision' => $decision, 'no_stay_note' => $note === '' ? null : $note, 'no_stay_decided_at' => now(), 'no_stay_decided_by' => $by?->getKey()]);
            if ($decision === NoStayDecisionEnum::RESTORED) {
                $this->restore($booking);
            }
            $booking->save();
            $this->step($booking, null, $decision->step(), $booking->no_stay_note);
            $this->notifier->bothOfNoStayDecision($booking);

            return $booking;
        });
    }

    /** Sous le verrou de l'annonce : son statut d'avant ; ses nuits de nouveau prises, les demandes qui les veulent sont refusées. */
    private function restore(Booking $booking): void
    {
        if ($booking->lastDay()->copy()->startOfDay()->lessThan($booking->localToday())) {
            $booking->status = BookingStatusEnum::COMPLETED;

            return;
        }
        // Une visite n'occupe rien : personne n'a pu prendre sa place, personne n'est refusé.
        if ($booking->type === BookingTypeEnum::VISIT) {
            $booking->status = BookingStatusEnum::ACCEPTED;

            return;
        }
        $rebooked = $booking->offer_id !== null && Booking::query()->where('offer_id', $booking->offer_id)->whereKeyNot($booking->getKey())
            ->whereIn('status', [BookingStatusEnum::ACCEPTED, BookingStatusEnum::COMPLETED])
            ->overlapping($booking->check_in, $booking->check_out)->lockForUpdate()->first() !== null;
        if ($rebooked) {
            throw ValidationException::withMessages(['decision' => __('offer::booking.no_stay.rebooked', ['date' => $booking->lastDay()->copy()->locale(app()->getLocale())->isoFormat('ll')])]);
        }
        $booking->status = BookingStatusEnum::ACCEPTED;
        foreach ($booking->offer_id === null ? [] : $this->availability->overlappingPending($booking) as $pending) {
            $this->settle($pending, false, __('offer::booking.overlap_refusal', [], $pending->user?->preferredLocale()));
        }
    }

    /** Relit la réservation verrouillée : ce qu'un autre vient d'y écrire compte. */
    private function reread(Booking $booking): void
    {
        $booking->setRawAttributes(Booking::query()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail()->getAttributes(), true);
    }

    /**
     * Annulée, le compte de `$deleted` (le client ou l'annonceur) étant supprimé (contrat
     * 2026-12-22-compte-vide-au-lieu-d-efface) ; par l'équipe, elle le dit ; par lui-même, qu'il a supprimé son compte.
     */
    public function cancelForDeletion(Booking $booking, User $deleted): Booking
    {
        $this->markCancelled($booking, $deleted->isClosed() ? BookingCancellationEnum::ACCOUNT_CLOSED : BookingCancellationEnum::ACCOUNT_DELETED, $deleted);

        return $booking;
    }

    /** Annulée par l'équipe, le compte de `$suspended` étant suspendu (contrat 2026-12-22-suspension-et-reservations). */
    public function cancelForSuspension(Booking $booking, User $suspended): Booking
    {
        $this->markCancelled($booking, BookingCancellationEnum::ACCOUNT_SUSPENDED, $suspended);

        return $booking;
    }

    /** Annulée par l'équipe, qui a désactivé l'annonce (contrat 2026-12-25-reservations-d-une-annonce-desactivee). */
    public function cancelForOffer(Booking $booking): Booking
    {
        $this->markCancelled($booking, BookingCancellationEnum::OFFER_DEACTIVATED, $booking->host);

        return $booking;
    }

    /**
     * L'annulation, la même pour le client, l'annonceur et Stay (décision 2026-12-25-un-seul-evenement-d-annulation) : le statut,
     * l'étape dans le fil, puis `BookingCancelled`, qui prévient. Relue verrouillée, en attente ou acceptée seulement :
     * refusée ou annulée entre-temps, elle le reste, et rien n'est dit. Pas de paiement en ligne : rien à rembourser.
     *
     * @param  User|null  $about  le membre à cause de qui Stay annule ; l'autre est prévenu. `null` quand un des deux annule
     */
    private function markCancelled(Booking $booking, BookingCancellationEnum $reason, ?User $about = null, ?string $message = null): bool
    {
        return DB::transaction(function () use ($booking, $reason, $about, $message): bool {
            $before = Booking::query()->whereKey($booking->getKey())->lockForUpdate()->value('status');
            // Terminée, seulement une visite qui n'a pas eu lieu (`Booking::isNoStayDeclarable`).
            if (! in_array($before, [BookingStatusEnum::PENDING, BookingStatusEnum::ACCEPTED, ...($reason->isNoStay() ? [BookingStatusEnum::COMPLETED] : [])], true)) {
                return false;
            }
            $accepted = $before !== BookingStatusEnum::PENDING;
            $byHost = $reason->byHost();
            // En attente, l'annonceur refuse : il n'annule qu'une réservation acceptée.
            if ($byHost && ! $accepted) {
                return false;
            }
            // Le statut relu : acceptée au même instant, elle peut être tardive. Par l'annonceur seulement (`isLateToCancel`).
            $late = $reason === BookingCancellationEnum::HOST && $booking->setAttribute('status', $before)->isLateToCancel();
            $booking->fill([
                'status' => BookingStatusEnum::CANCELLED, 'cancelled_at' => now(), 'cancel_message' => $message,
                'cancellation_reason' => $reason, 'cancelled_late' => $late,
            ])->save();
            if ($about === null) {
                $this->step($booking, $byHost ? $booking->host : $booking->user, $reason->step(), $message);
            } else {
                $other = $booking->otherThan($about);
                $this->step($booking, null, $reason->step(), $this->notifier->cancellationText($booking, $about, $reason, $accepted), ['about' => (int) $about->getKey(), 'reason' => $reason->value], $other === null ? [] : [$other]);
            }
            BookingCancelled::dispatch($booking, $reason, $about, $accepted);

            return true;
        });
    }

    /**
     * Un séjour commencé, l'autre membre étant suspendu ou supprimé : il continue, avec ses coordonnées sur la page de la
     * réservation. Déjà dit (suspendu, puis supprimé) : rien de plus.
     */
    public function tellUnreachable(Booking $booking, User $suspended): void
    {
        if ($this->lastReachability($booking) === self::UNREACHABLE) {
            return;
        }
        $this->tell($booking, $suspended, self::UNREACHABLE, 'team_unreachable.subject', 'team_unreachable.'.($this->isGuest($booking, $suspended) ? 'host' : 'guest'));
    }

    /** Le compte réactivé ou récupéré, son séjour encore en cours : seulement à qui a appris qu'il n'était plus joignable. */
    public function tellReachable(Booking $booking, User $member): void
    {
        if ($this->lastReachability($booking) === self::UNREACHABLE) {
            $this->tell($booking, $member, self::REACHABLE, 'team_unreachable.subject', 'team_reachable');
        }
    }

    /** Joignable ou non : la dernière étape qui le dit dans son fil ; `null` si rien n'a été dit. */
    private function lastReachability(Booking $booking): ?string
    {
        return $booking->conversation(Conversation::TOPIC_BOOKING)?->messages()->whereIn('event', [self::UNREACHABLE, self::REACHABLE])->reorder()->latest('id')->value('event');
    }

    /** Les étapes d'une réservation annulée par l'équipe (compte suspendu ou fermé, annonce désactivée), ou par un compte supprimé. */
    public const TEAM_CANCELLED = 'team_cancelled';

    public const ACCOUNT_DELETED = 'account_deleted';

    /** Les étapes de l'équipe sur un séjour commencé dont un membre est suspendu ou supprimé, puis de retour. */
    public const UNREACHABLE = 'team_unreachable';

    public const REACHABLE = 'team_reachable';

    private function isGuest(Booking $booking, User $member): bool
    {
        return (int) $booking->user_id === (int) $member->getKey();
    }

    /** Une étape signée Stay à l'autre membre que `$about`, dans sa langue, et une alerte selon ses préférences. */
    private function tell(Booking $booking, User $about, string $event, string $subject, string $text): void
    {
        $other = $booking->otherThan($about);
        $this->step($booking, null, $event, $this->notifier->textAbout($booking, $about, $text), ['about' => (int) $about->getKey()], $other === null ? [] : [$other]);
        $this->notifier->tellOther($booking, $about, $subject, $text);
    }

    /**
     * Une étape de la demande, une seule fois, dans sa conversation (créée au besoin) : `requested`, `updated`,
     * `accepted`, `refused`, `cancelled` (chantier 2026-12-08-conversations, amendement A).
     *
     * @param  array<string, mixed>|null  $data
     */
    private function step(Booking $booking, ?User $actor, string $event, ?string $body = null, ?array $data = null, ?array $recipients = null): void
    {
        $conversation = app(ConversationService::class)->for($booking, Conversation::TOPIC_BOOKING);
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
        $booking->host?->notify(new BookingReminder($booking, host: true));
        $booking->forceFill(['reminded_at' => now()])->save();
    }

    /** L'annonceur n'a pas encore répondu (décision 2026-12-23-rappel-sans-reponse-72-heures) : rappelé une fois. */
    public function remindAnswer(Booking $booking): void
    {
        $booking->host?->notify(new BookingAnswerReminder($booking));
        $booking->forceFill(['answer_reminded_at' => now()])->save();
    }

    /**
     * Le membre est invité à donner son avis, par le propriétaire (son mot joint) ou par la tâche du soir : une alerte
     * seulement, par ses canaux ; rien n'est écrit dans une conversation, le mot n'est pas gardé (contrat
     * 2026-12-09-avis-sans-conversation).
     */
    public function inviteReview(Booking $booking, ?string $message = null): void
    {
        $message = $message === null || trim($message) === '' ? null : trim($message);
        $booking->user?->notify(new BookingReviewInvitation($booking, $message));
        $booking->forceFill(['review_invited_at' => now()])->save();
    }

    /** Le propriétaire est invité à noter le membre : une alerte seulement, par ses canaux (contrat 2026-12-09-avis-sans-conversation). */
    public function inviteGuestReview(Booking $booking): void
    {
        $owner = $booking->host;
        $owner?->notify(new GuestReviewInvitation($booking));
        $booking->forceFill(['guest_review_invited_at' => now()])->save();
    }

    /** « Derniers jours pour donner votre avis », au client (contrat 2026-12-25-moderation-et-delai-des-avis). */
    public function remindReview(Booking $booking): void
    {
        $booking->user?->notify(new BookingReviewInvitation($booking, reminder: true));
        $booking->forceFill(['review_reminded_at' => now()])->save();
    }

    /** Le même, à l'annonceur. */
    public function remindGuestReview(Booking $booking): void
    {
        $booking->host?->notify(new GuestReviewInvitation($booking, reminder: true));
        $booking->forceFill(['guest_review_reminded_at' => now()])->save();
    }

    /**
     * Le système peut-il demander leur avis aux deux membres ? Pas quand il serait refusé : un compte supprimé, l'annonceur suspendu,
     * ou les deux en blocage ; quel que soit l'état de l'annonce, même supprimée ou effacée (contrat
     * 2026-12-23-supprimer-ou-archiver-une-annonce).
     */
    public function canAskForReviews(Booking $booking): bool
    {
        if ($booking->user === null || $booking->user->trashed()) {
            return false;
        }
        if ($booking->host === null || ! $booking->host->hasPage()) {
            return false;
        }

        return ! MemberBlock::between((int) $booking->user_id, (int) $booking->host_id);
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
