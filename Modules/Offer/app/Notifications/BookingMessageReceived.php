<?php

namespace Modules\Offer\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Auth\Support\NotificationSettings;
use Modules\Notification\Contracts\HasNotificationThread;
use Modules\Notification\Contracts\HasNotificationUser;
use Modules\Offer\Enums\BookingStepEnum;
use Modules\Offer\Forms\BookingMessageForm;
use Modules\Offer\Models\Booking;

/**
 * Un message dans le fil d'une demande (décision 2026-12-04-messages-demande), comme ceux d'une offre ou d'un
 * abonnement : du membre à l'auteur de l'offre, ou l'inverse ; une seule notification, à l'autre partie, dans le fil de
 * la demande (`booking:12`) ; son auteur (`user_id`) la retrouve dans son fil ; le texte est la bulle (`message`). La
 * carte dit la demande (« Demande de séjour ») et son statut réel, comme ses autres étapes.
 */
class BookingMessageReceived extends Notification implements HasNotificationThread, HasNotificationUser, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Booking $booking, public readonly User $sender, public readonly string $text)
    {
        $this->afterCommit();
    }

    /** Le formulaire « Écrire » d'une demande, ouvert en panneau. */
    public static function writeLink(Booking $booking): string
    {
        return '/profile/'.BookingMessageForm::name().'?record='.$booking->getKey();
    }

    /**
     * Dans l'onglet avant la réponse de l'API : l'auteur retrouve son message dès son retour ; e-mail et SMS en file.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? ['database', ...$notifiable->notificationChannels(NotificationSettings::MESSAGES)] : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => BookingNotification::title(BookingStepEnum::RECEIVED, false, $this->booking->type),
            'body' => $this->text,
            'summary' => $this->text,
            'message' => $this->text,
            'booking_id' => (int) $this->booking->getKey(),
            'booking_type' => $this->booking->type->value,
            'offer_id' => (int) $this->booking->offer_id,
            'link' => self::writeLink($this->booking),
            'link_label' => (string) __('offer::booking.message.write'),
            'text_links' => [],
            'links' => [],
        ];
    }

    public function notificationThread(object $notifiable): ?string
    {
        return $this->booking->thread();
    }

    public function notificationUserId(object $notifiable): ?int
    {
        return (int) $this->sender->getKey();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = (string) $this->booking->offer?->getTranslation('title', app()->getLocale());

        return (new MailMessage)
            ->subject((string) __('offer::booking.message.subject', ['title' => $title]))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line(__('offer::booking.notify.message', ['message' => $this->text]))
            ->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        $title = (string) $this->booking->offer?->getTranslation('title', app()->getLocale());

        return (string) __('offer::booking.message.subject', ['title' => $title]).' : '.$this->text;
    }
}
