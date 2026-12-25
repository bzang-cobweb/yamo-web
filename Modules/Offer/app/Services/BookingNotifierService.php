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
        $other = $reason === BookingCancellationEnum::HOST ? $booking->user : $booking->host;
        $other?->notify(BookingNotification::for($booking, BookingStepEnum::CANCELLED));
    }

    /** Annulée par Stay à cause de `$about` : l'autre membre est prévenu, selon ses préférences. */
    public function otherOfCancellation(Booking $booking, User $about, BookingCancellationEnum $reason, bool $accepted): void
    {
        $this->tellOther($booking, $about, $reason->subjectKey(), $reason->textKey($this->toGuest($booking, $about), $accepted));
    }

    /** Ce que lit l'autre membre d'une réservation annulée par Stay, le même dans son fil et dans son alerte. */
    public function cancellationText(Booking $booking, User $about, BookingCancellationEnum $reason, bool $accepted): string
    {
        return $this->textAbout($booking, $about, $reason->textKey($this->toGuest($booking, $about), $accepted));
    }

    /** L'autre membre que `$about` : une alerte selon ses préférences, dans sa langue. */
    public function tellOther(Booking $booking, User $about, string $subject, string $text): void
    {
        $booking->otherThan($about)?->notify(new MemberNotice($this->textAbout($booking, $about, $subject), $this->textAbout($booking, $about, $text)));
    }

    /** Un texte de `booking` sur `$about`, dans la langue de l'autre membre. */
    public function textAbout(Booking $booking, User $about, string $key): string
    {
        $locale = $booking->otherThan($about)?->preferredLocale();

        return (string) __('offer::booking.'.$key, [
            'app' => (string) config('app.name'),
            'name' => (string) $about->display_name,
            'offer' => (string) $booking->offerTitle($locale ?? app()->getLocale()),
            'request' => (string) __('offer::booking.notify.request_lower.'.$booking->type->value, [], $locale),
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
