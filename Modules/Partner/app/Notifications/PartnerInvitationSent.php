<?php

namespace Modules\Partner\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;

/**
 * L'invitation à rejoindre un partenaire, envoyée à un contact sans compte vérifié (décision
 * 2026-12-05-invitations-partenaire) : un e-mail ou un SMS qui l'invite à s'inscrire dans l'app avec ce contact ;
 * l'invitation l'y attend. Elle nomme le partenaire, jamais l'administrateur qui invite.
 */
class PartnerInvitationSent extends Notification implements ShouldQueue
{
    use Queueable;

    /** `$channel` : `mail`, ou le canal SMS. */
    public function __construct(public readonly Partner $partner, public readonly string $channel)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return [$this->channel];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $replace = $this->replacements();

        return (new MailMessage)
            ->subject(__('partner::partner.invitation.subject', $replace))
            ->greeting(__('partner::partner.invitation.greeting'))
            ->line(__('partner::partner.invitation.body', $replace))
            ->line(__('partner::partner.invitation.sign_up', $replace))
            ->salutation(__('partner::partner.notify.salutation', $replace));
    }

    public function toSms(object $notifiable): string
    {
        return (string) __('partner::partner.invitation.sms_sign_up', $this->replacements());
    }

    /** @return array{app: string, partner: string, days: int} */
    private function replacements(): array
    {
        return [
            'app' => (string) config('app.name'),
            'partner' => (string) $this->partner->getTranslation('name', app()->getLocale()),
            'days' => PartnerInvitation::days(),
        ];
    }
}
