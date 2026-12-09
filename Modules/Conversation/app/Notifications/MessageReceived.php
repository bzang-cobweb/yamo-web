<?php

namespace Modules\Conversation\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Auth\Support\NotificationSettings;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Notification\Concerns\RetriesDelivery;

/**
 * « X vous a écrit » : une alerte par e-mail ou SMS, selon ses préférences pour les messages ; sans ligne dans
 * `notifications`, le message étant dans sa conversation (chantier 2026-12-08-conversations).
 */
final class MessageReceived extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    public function __construct(public readonly ConversationMessage $message)
    {
        // Envoyée une fois la transaction validée.
        $this->afterCommit();
    }

    /** Ses canaux pour les messages, sans `database`. @return list<string> */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? $notifiable->notificationChannels(NotificationSettings::MESSAGES) : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = (string) $this->message->user?->display_name;

        return (new MailMessage)
            ->subject((string) __('conversation::message.subject', ['name' => $name]))
            ->greeting((string) __('conversation::message.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line((string) $this->message->body)
            ->line((string) __('conversation::message.open_app'))
            ->salutation((string) __('conversation::message.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return (string) __('conversation::message.sms', [
            'app' => (string) config('app.name'),
            'name' => (string) $this->message->user?->display_name,
            'text' => Str::limit((string) $this->message->body, 120),
        ]);
    }
}
