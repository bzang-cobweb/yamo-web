<?php

namespace Modules\Partner\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Notification\Concerns\RetriesDelivery;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;

/**
 * L'invitation à rejoindre un partenaire, reçue par un compte (décision 2026-12-05-invitations-partenaire), par ses
 * canaux (e-mail, SMS) ; il répond depuis « Invitations en attente » (`invitations.{id}`, décision
 * 2026-12-09-sans-notifications-execution). Elle nomme le partenaire, jamais l'administrateur qui invite.
 */
class PartnerInvitationReceived extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    public function __construct(public readonly PartnerInvitation $invitation)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        if (! $notifiable instanceof User) {
            return [];
        }

        return $notifiable->notificationChannels();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $partner = self::partnerName($this->invitation->partner);

        return (new MailMessage)
            ->subject(__('partner::partner.invitation.subject', ['partner' => $partner, 'app' => (string) config('app.name')]))
            ->greeting(__('partner::partner.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line(__('partner::partner.invitation.body', ['partner' => $partner]))
            ->line(__('partner::partner.invitation.open_app', ['app' => (string) config('app.name'), 'days' => PartnerInvitation::days()]))
            ->salutation(__('partner::partner.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return (string) __('partner::partner.invitation.sms', ['partner' => self::partnerName($this->invitation->partner), 'app' => (string) config('app.name')]);
    }

    private static function partnerName(Partner $partner): string
    {
        return (string) $partner->getTranslation('name', app()->getLocale());
    }
}
