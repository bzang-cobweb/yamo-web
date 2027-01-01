<?php

namespace Modules\Offer\Notifications;

use App\Support\AppLink;
use Bza\Form\Support\DisplayTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Notification\Concerns\RetriesDelivery;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\BookingText;

/**
 * L'invitation à donner son avis, le lendemain de la fin d'un séjour ou d'une visite (décision
 * 2026-11-22-invitation-avis) : dans l'onglet, et par e-mail et SMS selon les canaux du membre ; elle ouvre le
 * formulaire d'avis du logement ; `$reminder` : le rappel avant la date limite (contrat 2026-12-25-moderation-et-delai-des-avis). Hors du fil de la demande : une carte à elle.
 */
final class BookingReviewInvitation extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    /** @param  string|null  $message  le mot du propriétaire, joint à l'invitation (décision 2026-12-08-inviter-avis-message) */
    public function __construct(public readonly Booking $booking, public readonly ?string $message = null, public readonly bool $reminder = false)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? $notifiable->notificationChannels() : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->reminder ? $this->reminderText('subject') : __('offer::booking.notify.review.subject', BookingText::replacements($this->booking)))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->body())
            ->lineIf($this->message !== null, __('offer::booking.notify.message', ['message' => (string) $this->message]))
            // Le bouton ouvre la page de la réservation dans l'app, où « Laisser un avis » est en bas (décision
            // 2026-12-09-avis-lien-direct-email, contrat 2026-12-09-avis-sans-conversation).
            ->action(__('offer::booking.review_cta'), AppLink::to(BookingSpaceMenu::link($this->booking)))
            // Sa référence, comme sur son reçu (décision 2026-12-12-reference-page-et-mails).
            ->lineIf(BookingText::referenceLine($this->booking) !== null, (string) BookingText::referenceLine($this->booking))
            ->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return BookingText::withSmsReference($this->reminder ? $this->reminderText('sms') : __('offer::booking.notify.review.sms'.$this->suffix(), BookingText::replacements($this->booking)), $this->booking);
    }

    private function body(): string
    {
        return $this->reminder ? $this->reminderText('body') : __('offer::booking.notify.review.body'.$this->suffix(), BookingText::replacements($this->booking));
    }

    /** `_visit` pour une visite. */
    private function suffix(): string
    {
        return $this->booking->type === BookingTypeEnum::VISIT ? '_visit' : '';
    }

    private function reminderText(string $key): string
    {
        return (string) __('offer::review.reminder.'.$key, [
            ...BookingText::replacements($this->booking),
            'date' => DisplayTime::day($this->booking->reviewDeadline()->toDateString(), 'll', app()->getLocale()),
        ]);
    }
}
