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
use Modules\Offer\Models\Booking;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\BookingText;

/**
 * L'invitation du propriétaire à noter le membre, le lendemain de la fin d'un séjour (décision
 * 2026-12-07-invitations-avis-sejour) : une étape de la conversation de la demande, et par e-mail et SMS selon ses canaux ; elle
 * ouvre le formulaire « Noter le membre ». Qui agit : le membre. Une carte à elle, hors du fil de la demande.
 */
final class GuestReviewInvitation extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    /** @param  bool  $reminder  le rappel avant la date limite (contrat 2026-12-25-moderation-et-delai-des-avis) */
    public function __construct(public readonly Booking $booking, public readonly bool $reminder = false)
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
            ->subject($this->reminder ? $this->reminderText('subject') : __('offer::guest_review.invite.subject', BookingText::replacements($this->booking)))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->body())
            // Le bouton ouvre la page de la réservation dans l'app, où « Laisser un avis » est en bas (décision
            // 2026-12-09-avis-lien-direct-email, contrat 2026-12-09-avis-sans-conversation).
            ->action(__('offer::guest_review.button'), AppLink::to(BookingSpaceMenu::link($this->booking)))
            // Sa référence, comme sur son reçu (décision 2026-12-12-reference-page-et-mails).
            ->lineIf(BookingText::referenceLine($this->booking) !== null, (string) BookingText::referenceLine($this->booking))
            ->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return BookingText::withSmsReference($this->reminder ? $this->reminderText('sms') : __('offer::guest_review.invite.sms', BookingText::replacements($this->booking)), $this->booking);
    }

    private function body(): string
    {
        return $this->reminder ? $this->reminderText('body') : __('offer::guest_review.invite.body', BookingText::replacements($this->booking));
    }

    private function reminderText(string $key): string
    {
        return (string) __('offer::guest_review.reminder.'.$key, [
            ...BookingText::replacements($this->booking),
            'date' => DisplayTime::day($this->booking->reviewDeadline()->toDateString(), 'll', app()->getLocale()),
        ]);
    }
}
