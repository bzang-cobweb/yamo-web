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
 * Une demande a expiré sans réponse de l'hôte (décision 2026-12-12-avertir-expiration) : au membre qui l'a faite et à
 * l'hôte, par e-mail et SMS selon les canaux de chacun ; le bouton ouvre la page de la réservation. Hors du fil : rien
 * n'est écrit dans la conversation.
 */
final class BookingExpired extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    /** `$host` : l'avertissement de l'hôte ; sinon celui du membre qui a demandé. */
    public function __construct(public readonly Booking $booking, public readonly bool $host = false)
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
            ->subject(__('offer::booking.notify.expired.subject'.$this->key(), BookingText::replacements($this->booking)))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line(__('offer::booking.notify.expired.body'.$this->key(), BookingText::replacements($this->booking)))
            ->action(__('offer::booking.notify.expired.button'), AppLink::to(BookingSpaceMenu::link($this->booking)))
            // Sa référence, comme sur son reçu (décision 2026-12-12-reference-page-et-mails).
            ->lineIf(BookingText::referenceLine($this->booking) !== null, (string) BookingText::referenceLine($this->booking))
            ->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return BookingText::withSmsReference(__('offer::booking.notify.expired.sms'.$this->key(), BookingText::replacements($this->booking)), $this->booking);
    }

    /** `_host` pour l'hôte. */
    private function key(): string
    {
        return $this->host ? '_host' : '';
    }
}
