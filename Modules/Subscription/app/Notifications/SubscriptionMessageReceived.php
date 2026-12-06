<?php

namespace Modules\Subscription\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Auth\Support\NotificationSettings;
use Modules\Notification\Contracts\HasNotificationThread;
use Modules\Notification\Contracts\HasNotificationUser;
use Modules\Subscription\Forms\SubscriptionMessageForm;
use Modules\Subscription\Models\UserSubscription;

/**
 * Un message d'un abonnement (décision 2026-12-04-messages-abonnement), comme ceux d'une offre : du propriétaire à
 * l'équipe, ou de l'équipe au propriétaire. Une seule notification par message, envoyée à l'autre partie, dans le fil de
 * l'abonnement (`subscription:offer:3` ; pour un partenaire, son fil de groupe, que lisent tous ses comptes) ; son
 * auteur (`user_id`, « Administrateur » pour l'équipe) la retrouve dans son fil ; le texte est la bulle (`message`).
 * Pas de table à part : le back-office lit ces notifications (`fromTeam` dit qui écrit).
 */
class SubscriptionMessageReceived extends Notification implements HasNotificationThread, HasNotificationUser, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly UserSubscription $subscription,
        public readonly User $sender,
        public readonly string $text,
        public readonly bool $fromTeam,
    ) {
        $this->afterCommit();
    }

    /**
     * Dans l'onglet avant la réponse de l'API : l'auteur retrouve son message dès son retour ; e-mail et SMS en file.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? ['database', ...$notifiable->notificationChannels(NotificationSettings::MESSAGES)] : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $text = $this->text;

        return [
            // Sur la carte, le type seul, comme les autres notifications d'abonnement (décision 2026-12-04-carte-type-abonnement).
            // « Abonnement · Partenaire » (décision 2026-12-06-carte-abonnement-type).
            'title' => SubscriptionNotification::cardTitle(SubscriptionNotification::threadOf($this->subscription)),
            'body' => $text,
            'summary' => $text,
            'message' => $text,
            'subscription_id' => (int) $this->subscription->getKey(),
            'from_team' => $this->fromTeam,
            ...($this->subscription->target()?->subscriptionNotificationData() ?? []),
            // « Écrire » : le formulaire du message, pour le propriétaire (décision 2026-12-04-messages-abonnement).
            'link' => self::writeLink($this->subscription),
            'link_label' => (string) __('subscription::subscription.message.write'),
            'text_links' => [],
            'links' => [],
        ];
    }

    /** Le formulaire « Écrire » d'un abonnement, ouvert en panneau. */
    public static function writeLink(UserSubscription $subscription): string
    {
        return '/profile/'.SubscriptionMessageForm::name().'?record='.$subscription->getKey();
    }

    public function notificationThread(object $notifiable): ?string
    {
        return SubscriptionNotification::threadOf($this->subscription);
    }

    public function notificationUserId(object $notifiable): ?int
    {
        return (int) $this->sender->getKey();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject((string) __('subscription::subscription.message.subject', ['reference' => $this->subscription->reference]))
            ->greeting(__('subscription::subscription.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->text)
            ->salutation(__('subscription::subscription.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return (string) __('subscription::subscription.message.subject', ['reference' => $this->subscription->reference]).' : '.$this->text;
    }
}
