<?php

namespace Modules\Partner\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Notification\Contracts\HasNotificationThread;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;

/**
 * L'invitation à rejoindre un partenaire, reçue par un compte (décision 2026-12-05-invitations-partenaire) : dans le
 * fil du partenaire (`partner:group:5`), mais lue par son seul destinataire, pas par les membres
 * (`NotificationThreads::registerRecipientOnly`) ; « Accepter » et « Refuser » sur sa page. Elle nomme le partenaire,
 * jamais l'administrateur qui invite. Aussi par les canaux du destinataire (e-mail, SMS).
 */
class PartnerInvitationReceived extends Notification implements HasNotificationThread, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly PartnerInvitation $invitation)
    {
        $this->afterCommit();
    }

    /**
     * Les données d'une invitation, dans la langue courante : « Invitation », le texte et le partenaire ; le texte aussi en
     * bulle sur sa page (`message`), qui sans lui ne disait que « Invitation » (demande du 2026-12-05).
     *
     * @return array{title: string, body: string, summary: string, message: string, partner_id: int, invitation_id: int, link: null, link_label: null, text_links: list<array{text: string, link: string}>, links: list<array{label: string, link: string}>}
     */
    public static function data(Partner $partner, int $invitationId): array
    {
        $body = (string) __('partner::partner.invitation.body', ['partner' => self::partnerName($partner)]);

        return [
            'title' => (string) __('partner::partner.invitation.card_title'),
            'body' => $body,
            'summary' => $body,
            'message' => $body,
            'partner_id' => (int) $partner->getKey(),
            'invitation_id' => $invitationId,
            'link' => null,
            'link_label' => null,
            'text_links' => [],
            'links' => [],
        ];
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        if (! $notifiable instanceof User) {
            return [];
        }

        return ['database', ...$notifiable->notificationChannels()];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return self::data($this->invitation->partner, (int) $this->invitation->getKey());
    }

    public function notificationThread(object $notifiable): ?string
    {
        return $this->invitation->partner->groupThread();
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
