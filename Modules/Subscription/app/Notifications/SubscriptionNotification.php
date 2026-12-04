<?php

namespace Modules\Subscription\Notifications;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Subscription\Models\UserSubscription;

/**
 * Un abonnement notifié aux propriétaires de ce qui s'abonne (décision 2026-12-03-abonnements) : à payer (le montant,
 * la référence et les instructions de paiement), validé (la nouvelle fin d'affichage) ou refusé (le motif). Dans
 * l'onglet « Notifications », et par e-mail et SMS selon les canaux du destinataire, dans sa langue ; elle ouvre l'écran
 * où il se gère (« Mes offres », « Mes partenaires »).
 */
class SubscriptionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const REQUESTED = 'requested';

    public const VALIDATED = 'validated';

    public const REFUSED = 'refused';

    public function __construct(public readonly UserSubscription $subscription, public readonly string $event)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if (! $notifiable instanceof User) {
            return [];
        }

        return ['database', ...$notifiable->notificationChannels()];
    }

    /**
     * @return array{title: string, body: string, subscription_id: int, subscription_status: string, link: string|null, link_label: string, text_links: list<array{text: string, link: string}>, links: list<array{label: string, link: string}>}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->body(),
            'subscription_id' => (int) $this->subscription->getKey(),
            'subscription_status' => $this->subscription->status->value,
            'link' => $this->subscription->target()?->subscriptionLink(),
            'link_label' => (string) __('subscription::subscription.notify.open'),
            'text_links' => [],
            'links' => [],
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->greeting(__('subscription::subscription.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->body())
            ->salutation(__('subscription::subscription.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return $this->body();
    }

    private function title(): string
    {
        return (string) __('subscription::subscription.notify.'.$this->event.'.title');
    }

    /**
     * À payer : « Pour prolonger « … » de 3 mois, payez 15 000 FCFA avec la référence STAY-4821. » et les instructions
     * de paiement ; validé : « … est affiché jusqu'au 2 mars 2027. » ; refusé : le motif.
     */
    private function body(): string
    {
        $locale = app()->getLocale();
        $subscription = $this->subscription;
        $title = $subscription->target()?->subscriptionTitle($locale) ?? '';
        $replace = [
            'title' => $title,
            'duration' => trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale),
            'amount' => $subscription->formattedAmount($locale),
            'reference' => $subscription->reference,
            'date' => $subscription->expires_at?->copy()->locale($locale)->isoFormat('LL') ?? '',
            'reason' => (string) $subscription->refusal_reason,
        ];
        $body = (string) __('subscription::subscription.notify.'.$this->event.'.body', $replace);
        if ($this->event !== self::REQUESTED) {
            return $body;
        }
        $instructions = Setting::paymentInstructions($locale);

        return $instructions === null ? $body : $body."\n\n".$instructions;
    }
}
