<?php

namespace Modules\Partner\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Notification\Concerns\RetriesDelivery;
use Modules\Partner\Models\Partner;

/**
 * Un invité a accepté de rejoindre le partenaire (décision 2026-12-05-invitation-acceptee-administrateurs) : dans son fil,
 * « Nouveau membre » et « Jean Mbarga a rejoint « Yamo » sur invitation de Awa Ngono. » (décision
 * 2026-12-05-nouveau-membre-invite-par), en bulle de son auteur, le nouveau membre. Comme les autres
 * notifications du fil : une seule dans l'onglet (un administrateur), les autres administrateurs par e-mail et SMS ;
 * tous les membres la lisent dans le fil.
 */
class PartnerMemberJoined extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    public function __construct(
        public readonly Partner $partner,
        public readonly User $member,
        // Celui qui l'a invité, nommé dans le texte ; `null` (compte supprimé) : « … a rejoint le groupe. ».
        public readonly ?User $inviter = null,
    ) {
        $this->afterCommit();
    }

    /** « Jean Mbarga a rejoint « Yamo » sur invitation de Awa Ngono. », sinon « Jean Mbarga a rejoint « Yamo ». ». */
    public static function body(Partner $partner, string $memberName, ?User $inviter): string
    {
        $replace = ['name' => $memberName, 'partner' => (string) $partner->getTranslation('name', app()->getLocale())];

        return $inviter === null
            ? (string) __('partner::partner.invitation.joined_body', $replace)
            : (string) __('partner::partner.invitation.joined_body_by', [...$replace, 'inviter' => (string) $inviter->full_name]);
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        if (! $notifiable instanceof User) {
            return [];
        }
        $channels = $notifiable->notificationChannels();

        // Plus d'onglet « Notifications » (décision 2026-12-09-contrat-sans-notifications) : ses canaux seulement.
        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $replace = $this->replacements();

        return (new MailMessage)
            ->subject(__('partner::partner.invitation.joined_subject', $replace))
            ->greeting(__('partner::partner.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line(self::body($this->partner, (string) $this->member->full_name, $this->inviter))
            ->salutation(__('partner::partner.notify.salutation', $replace));
    }

    public function toSms(object $notifiable): string
    {
        return (string) __('partner::partner.invitation.joined_sms', $this->replacements());
    }

    /** @return array{app: string, name: string, partner: string} */
    private function replacements(): array
    {
        return [
            'app' => (string) config('app.name'),
            'name' => (string) $this->member->full_name,
            'partner' => (string) $this->partner->getTranslation('name', app()->getLocale()),
        ];
    }
}
