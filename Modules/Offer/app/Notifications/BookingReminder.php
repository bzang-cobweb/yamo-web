<?php

namespace Modules\Offer\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Lists\BookingListing;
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
        return $notifiable instanceof User ? ['database', ...$notifiable->notificationChannels()] : [];
    }

    /**
     * @return array{title: string, body: string, offer_id: int, link: string, link_label: string, text_links: list<array{text: string, link: string}>, links: list<array{label: string, link: string}>}
     */
    public function toArray(object $notifiable): array
    {
        $body = $this->body();

        return [
            'title' => __('offer::booking.notify.reminder.title'),
            'body' => $body,
            'offer_id' => (int) $this->booking->offer_id,
            'link' => $this->host
                ? '/offers/'.$this->booking->offer_id.'/calendar?day='.$this->booking->check_in->toDateString()
                : BookingListing::link(),
            'link_label' => $this->host ? __('offer::booking.calendar.button') : __('offer::booking.list.mine'),
            // Le nom du logement, dans le texte, mène à l'annonce.
            'text_links' => BookingText::offerLink($this->booking, $body),
            'links' => [],
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('offer::booking.notify.reminder.subject', BookingText::replacements($this->booking)))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->body())
            ->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return __('offer::booking.notify.reminder.sms'.$this->key(), BookingText::replacements($this->booking));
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
