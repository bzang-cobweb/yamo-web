<?php

namespace Modules\Auth\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Support\NotificationSettings;
use Modules\Notification\Concerns\RetriesDelivery;

/**
 * Du nouveau sur son signalement, pour son auteur (contrat 2026-12-20-suivi-des-signalements) : une réponse de l'équipe,
 * ou son traitement ; par e-mail ou SMS selon ses préférences, le texte étant dans le fil du signalement.
 */
final class MemberReportUpdated extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    public function __construct(
        public readonly MemberReport $report,
        public readonly string $text,
        public readonly string $group = NotificationSettings::ACCOUNT_ACTIVITY,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? $notifiable->notificationChannels($this->group) : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject())
            ->greeting((string) __('auth::report.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->text)
            ->line((string) __('auth::report.notify.open_app'))
            ->salutation((string) __('auth::report.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return (string) __('auth::report.notify.sms', ['app' => (string) config('app.name'), 'subject' => $this->subject(), 'text' => Str::limit($this->text, 120)]);
    }

    /** « Votre signalement de <membre> ». */
    private function subject(): string
    {
        return (string) __('auth::report.notify.'.($this->report->isAboutReview() ? 'subject_review' : 'subject'), ['name' => $this->report->subjectName()]);
    }
}
