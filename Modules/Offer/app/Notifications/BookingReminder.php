<?php

namespace Modules\Offer\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Notification\Concerns\RetriesDelivery;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Support\BookingText;

/**
 * Le rappel de la veille d'un séjour ou d'une visite accepté (décision 2026-12-02-rappel-la-veille) : au membre qui l'a
 * demandé (vers « Mes réservations ») et à l'hôte (vers le calendrier de l'offre, sur ce jour) ; dans l'onglet, et par
 * e-mail et SMS selon les canaux de chacun. Hors du fil de la demande : une carte à elle.
 */
final class BookingReminder extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    /** `$host` : le rappel de l'hôte ; sinon celui du membre qui a demandé. */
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
        $mail = (new MailMessage)
            ->subject(__('offer::booking.notify.reminder.subject', BookingText::replacements($this->booking)))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->body());
        // Au client, les instructions d'arrivée du propriétaire, en entier (décision 2026-12-11-rappel-instructions-arrivee).
        $arrival = $this->arrival();
        if ($arrival !== null) {
            $mail->line(__('offer::booking.notify.reminder.arrival', ['instructions' => $arrival]));
        }

        // Sa référence, comme sur son reçu (décision 2026-12-12-reference-page-et-mails).
        $mail->lineIf(BookingText::referenceLine($this->booking) !== null, (string) BookingText::referenceLine($this->booking));

        return $mail->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        $sms = __('offer::booking.notify.reminder.sms'.$this->key(), BookingText::replacements($this->booking));

        // Les instructions d'arrivée : dans l'app, pas dans le SMS (un digicode n'a pas à y passer).
        return BookingText::withSmsReference($this->arrival() === null ? $sms : $sms.' '.__('offer::booking.notify.reminder.sms_arrival'), $this->booking);
    }

    /** Les instructions d'arrivée de l'offre, au client seulement ; `null` sans texte ou pour l'hôte. */
    private function arrival(): ?string
    {
        $text = trim((string) $this->booking->offer?->detail('arrival_instructions'));

        return $this->host || $text === '' ? null : $text;
    }

    private function body(): string
    {
        return __('offer::booking.notify.reminder.body'.$this->key(), BookingText::replacements($this->booking));
    }

    /** `_host` pour l'hôte, `_visit` pour une visite. */
    private function key(): string
    {
        return ($this->host ? '_host' : '').($this->booking->type === BookingTypeEnum::VISIT ? '_visit' : '');
    }
}
