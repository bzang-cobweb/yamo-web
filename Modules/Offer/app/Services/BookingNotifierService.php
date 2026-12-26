<?php

namespace Modules\Offer\Services;

use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Enums\BookingStepEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Notifications\BookingNotification;

/**
 * Les notifications d'une demande, à chacune de ses étapes (décision 2026-11-19-notifications-reservations) : une
 * seule par action, à l'autre partie. Celle qui agit la retrouve dans son fil sans la recevoir : elle en est l'auteur
 * (`user_id`, décision 2026-11-24-notifications-fil-de-groupe).
 */
class BookingNotifierService
{
    /** Une demande : le propriétaire est prévenu. */
    public function ownerOfRequest(Booking $booking): void
    {
        $booking->host?->notify(BookingNotification::for($booking, BookingStepEnum::RECEIVED));
    }

    /**
     * Une demande modifiée : le propriétaire est prévenu (décision 2026-11-21-demande-modifiee-notification).
     */
    public function ownerOfUpdate(Booking $booking, bool $edited): void
    {
        $booking->host?->notify(BookingNotification::for($booking, BookingStepEnum::UPDATED, edited: $edited));
    }

    /** Annulée par un des deux : l'autre est prévenu, l'annonceur ou le client (contrat 2026-12-25-annulation-tardive). */
    public function memberCancellation(Booking $booking, BookingCancellationEnum $reason): void
    {
        $other = $reason->byHost() ? $booking->user : $booking->host;
        $other?->notify(BookingNotification::for($booking, BookingStepEnum::CANCELLED));
    }

    /** Annulée par Stay à cause de `$about` : l'autre membre est prévenu, selon ses préférences. */
    public function otherOfCancellation(Booking $booking, User $about, BookingCancellationEnum $reason, bool $accepted): void
    {
        $this->tellOther($booking, $about, $reason->subjectKey(), $reason->textKey($this->toGuest($booking, $about), $accepted));
    }

    /** Ce que lit l'autre membre, dans son fil, d'une réservation annulée par Stay ; son alerte nomme l'équipe (`otherOfCancellation`). */
    public function cancellationText(Booking $booking, User $about, BookingCancellationEnum $reason, bool $accepted): string
    {
        return $this->textAbout($booking, $about, $reason->textKey($this->toGuest($booking, $about), $accepted), inThread: true);
    }

    /** L'équipe a décidé d'une contestation : les deux sont prévenus, avec son mot (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu). */
    public function bothOfNoStayDecision(Booking $booking): void
    {
        $text = $booking->noStayKey('decided.'.$booking->no_stay_decision->value.($booking->isCompleted() ? '_over' : ''));
        foreach (array_filter([$booking->user, $booking->host]) as $member) {
            $this->tellOther($booking, $member, $booking->noStayKey('decided.subject'), $text, $booking->no_stay_note);
        }
    }

    /** L'autre membre que `$about` : une alerte selon ses préférences, dans sa langue. */
    public function tellOther(Booking $booking, User $about, string $subject, string $text, ?string $note = null): void
    {
        $other = $booking->otherThan($about);
        $message = $note === null ? '' : "\n\n".__('offer::booking.notify.message', ['message' => $note], $other?->preferredLocale());
        $other?->notify(new MemberNotice($this->textAbout($booking, $about, $subject), $this->textAbout($booking, $about, $text).$message));
    }

    /** Un texte de `booking` sur `$about`, dans la langue de l'autre membre ; `$inThread` : signé Stay, il ne nomme pas l'équipe. */
    public function textAbout(Booking $booking, User $about, string $key, bool $inThread = false): string
    {
        $locale = $booking->otherThan($about)?->preferredLocale();

        return (string) __('offer::booking.'.$key, [
            'cancelled' => (string) __('offer::booking.cancelled_by_team.'.($inThread ? 'thread' : 'alert'), ['app' => (string) config('app.name')], $locale),
            'app' => (string) config('app.name'),
            'name' => (string) $about->display_name,
            'offer' => (string) $booking->offerTitle($locale ?? app()->getLocale()),
            'request' => (string) __('offer::booking.notify.request_lower.'.$booking->type->value, [], $locale),
            'deadline' => $booking->reviewDeadline()->locale($locale ?? app()->getLocale())->isoFormat('ll'),
        ], $locale);
    }

    private function toGuest(Booking $booking, User $about): bool
    {
        return (int) $booking->user_id !== (int) $about->getKey();
    }

    /** Une réponse : le membre est prévenu, acceptée ou refusée. */
    public function guestOfAnswer(Booking $booking): void
    {
        $booking->user?->notify(BookingNotification::for($booking, BookingStepEnum::answer($booking->status)));
    }
}
