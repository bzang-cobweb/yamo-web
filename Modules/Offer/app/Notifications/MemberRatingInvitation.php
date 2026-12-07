<?php

namespace Modules\Offer\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Notification\Contracts\HasNotificationUser;
use Modules\Offer\Forms\BookingRateMemberForm;
use Modules\Offer\Models\Booking;
use Modules\Offer\Support\BookingText;

/**
 * L'invitation du propriétaire à noter le membre, le lendemain de la fin d'un séjour (décision
 * 2026-12-07-invitations-avis-sejour) : dans l'onglet (type « Avis »), et par e-mail et SMS selon ses canaux ; elle
 * ouvre le formulaire « Noter le membre ». Qui agit : le membre. Une carte à elle, hors du fil de la demande.
 */
final class MemberRatingInvitation extends Notification implements HasNotificationUser, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Booking $booking)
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

    /** Qui agit : le membre à noter. */
    public function notificationUserId(object $notifiable): ?int
    {
        return (int) $this->booking->user_id;
    }

    /**
     * @return array{title: string, body: string, offer_id: int, link: string, link_label: string, text_links: list<array{text: string, link: string}>, links: list<array{label: string, link: string}>}
     */
    public function toArray(object $notifiable): array
    {
        $body = $this->body();

        return [
            'title' => __('offer::member_rating.invite.title'),
            'body' => $body,
            // Sans `booking_id` : la carte de la demande s'ouvre sur son fil, pas sur l'invitation.
            'offer_id' => (int) $this->booking->offer_id,
            'link' => '/profile/'.BookingRateMemberForm::name().'?record='.$this->booking->getKey(),
            'link_label' => __('offer::member_rating.button'),
            // Le nom du logement, dans le texte, mène à l'annonce.
            'text_links' => BookingText::offerLink($this->booking, $body),
            'links' => [],
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('offer::member_rating.invite.subject', BookingText::replacements($this->booking)))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->body())
            ->line(__('offer::member_rating.invite.open_app'))
            ->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return __('offer::member_rating.invite.sms', BookingText::replacements($this->booking));
    }

    private function body(): string
    {
        return __('offer::member_rating.invite.body', BookingText::replacements($this->booking));
    }
}
