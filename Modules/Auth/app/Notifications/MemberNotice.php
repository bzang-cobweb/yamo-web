<?php

namespace Modules\Auth\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\Channels\SmsChannel;
use Modules\Auth\Support\AuthChannels;
use Modules\Auth\Support\NotificationSettings;
use Modules\Notification\Concerns\RetriesDelivery;

/**
 * Une alerte de l'équipe à un membre, le détail étant dans un fil de Messages (contrat
 * 2026-12-21-mesures-d-un-signalement) : par e-mail ou SMS selon ses préférences ; ou, `$forced` (compte suspendu ou
 * fermé, qui ne peut plus ouvrir l'app), par e-mail quelles que soient ses préférences, par SMS sans e-mail vérifié.
 */
final class MemberNotice extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    public function __construct(
        public readonly string $subject,
        public readonly string $text,
        public readonly string $group = NotificationSettings::ACCOUNT_ACTIVITY,
        public readonly bool $forced = false,
        /** Au-delà, le texte d'un SMS est coupé. */
        public readonly int $smsLimit = 140,
        /** Par e-mail quelles que soient ses préférences, s'il a une adresse vérifiée ; par SMS selon elles. */
        public readonly bool $alwaysMail = false,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        if (! $notifiable instanceof User) {
            return [];
        }
        if (! $this->forced) {
            $channels = $notifiable->notificationChannels($this->group);
            $mail = $this->alwaysMail && AuthChannels::email() && $notifiable->email !== null && $notifiable->email_verified_at !== null;

            return $mail ? array_values(array_unique(['mail', ...$channels])) : $channels;
        }

        return match (true) {
            AuthChannels::email() && $notifiable->email !== null && $notifiable->email_verified_at !== null => ['mail'],
            AuthChannels::phone() && $notifiable->phone !== null => [SmsChannel::class],
            $notifiable->email !== null => ['mail'],
            default => [],
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->subject)
            ->greeting((string) __('auth::measure.notify.greeting', ['name' => $notifiable instanceof User ? (string) $notifiable->first_name : '']));
        foreach (preg_split("/\n{2,}/", $this->text) ?: [] as $paragraph) {
            $mail->line($paragraph);
        }
        // Sauf quand le texte n'est déjà que cette invitation à ouvrir l'app, ou la contient (avis retiré).
        if (! $this->forced && ! $this->alwaysMail && $this->text !== (string) __('auth::measure.notify.see_messages')) {
            $mail->line((string) __('auth::measure.notify.open_app'));
        }

        return $mail->salutation((string) __('auth::measure.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return (string) __('auth::measure.notify.sms', ['app' => (string) config('app.name'), 'subject' => $this->subject, 'text' => Str::limit(str_replace("\n", ' ', $this->text), $this->smsLimit)]);
    }
}
