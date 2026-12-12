<?php

namespace Modules\Offer\Notifications;

use App\Support\AppLink;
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
 * Le rappel à l'hôte d'une réservation sans réponse dont l'échéance approche (décision 2026-12-10-delai-de-reponse) :
 * par e-mail et SMS selon ses canaux, une seule fois ; le bouton ouvre la page de la réservation, où il accepte ou
 * refuse. Hors du fil : rien n'est écrit dans la conversation.
 */
final class BookingAnswerReminder extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    public function __construct(public readonly Booking $booking)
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
            ->subject(__('offer::booking.notify.answer_reminder.subject', $this->replacements()))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line(__('offer::booking.notify.answer_reminder.body', $this->replacements()))
            ->action(__('offer::booking.notify.answer_reminder.button'), AppLink::to(BookingSpaceMenu::link($this->booking)))
            // Sa référence, comme sur son reçu (décision 2026-12-12-reference-page-et-mails).
            ->lineIf(BookingText::referenceLine($this->booking) !== null, (string) BookingText::referenceLine($this->booking))
            ->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return BookingText::withSmsReference(__('offer::booking.notify.answer_reminder.sms', $this->replacements()), $this->booking);
    }

    /** @return array<string, string> */
    private function replacements(): array
    {
        return [...BookingText::replacements($this->booking), 'left' => (string) $this->booking->answerTimeLeft(app()->getLocale())];
    }
}
