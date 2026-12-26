<?php

namespace Modules\Subscription\Notifications;

use App\Support\AppLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Notification\Concerns\RetriesDelivery;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Support\PackDaysText;

/**
 * Des jours ajoutés à son pack par l'équipe (contrat 2026-12-23-ajouter-des-jours-a-un-pack), par les canaux d'un abonnement
 * validé. `$text` : celui de sa conversation, en nommant l'équipe, déjà dans sa langue.
 */
final class PackDaysAdded extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    public const EVENT = 'days_added';

    public function __construct(public readonly SubscriptionPack $pack, public readonly string $text)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? $notifiable->notificationChannels() : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(PackDaysText::title())
            ->greeting(__('subscription::subscription.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->text)
            ->action(__('subscription::subscription.reminder.button'), AppLink::to($this->pack->pageLink()))
            ->salutation(__('subscription::subscription.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return $this->text;
    }
}
