<?php

namespace Modules\Subscription\Notifications;

use App\Models\Setting;
use App\Support\AppLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Auth\Support\NotificationSettings;
use Modules\Notification\Concerns\RetriesDelivery;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Support\PackReminderText;

/**
 * Un rappel d'un pack à celui qui le gère (contrat 2026-12-22-rappels-de-fin-de-pack) : bientôt terminé, le dernier jour, ou un
 * premier achat impayé. Par e-mail et SMS, selon ses canaux et son réglage « Rappels » ; le bouton ouvre le pack, ou la page
 * de l'annonce ou du partenaire. `$text` : le même que dans sa conversation, déjà dans sa langue.
 */
final class PackReminder extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    public const ENDING = 'ending';

    public const LAST_DAY = 'last_day';

    public const PAYMENT = 'payment';

    /** @var list<string> */
    public const EVENTS = [self::ENDING, self::LAST_DAY, self::PAYMENT];

    public function __construct(public readonly SubscriptionPack $pack, public readonly string $event, public readonly string $text)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? $notifiable->notificationChannels(NotificationSettings::REMINDERS) : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Un paiement attendu : comment payer, dans son pays.
        $instructions = $this->pack->pendingSubscription() === null ? null : Setting::paymentInstructions(app()->getLocale(), (int) $this->pack->country_id);

        return (new MailMessage)
            ->subject(PackReminderText::title($this->event))
            ->greeting(__('subscription::subscription.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->text)
            ->lineIf($instructions !== null, (string) $instructions)
            ->action(__('subscription::subscription.reminder.button'), AppLink::to($this->pack->pageLink()))
            ->salutation(__('subscription::subscription.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return $this->text;
    }
}
