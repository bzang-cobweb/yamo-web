<?php

namespace Modules\Subscription\Notifications;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Notification\Contracts\HasNotificationThread;
use Modules\Notification\Contracts\HasNotificationUser;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Un abonnement notifié aux propriétaires de ce qui s'abonne (décision 2026-12-03-abonnements) : à payer (le montant,
 * la référence et les instructions de paiement), validé (la nouvelle fin d'affichage) ou refusé (le motif). Dans
 * l'onglet « Notifications », et par e-mail et SMS selon les canaux du destinataire, dans sa langue ; elle ouvre l'écran
 * où il se gère (« Mes offres », « Mes partenaires »). Celles d'une offre font un fil, `subscription:offer:3`, celles
 * d'un partenaire un autre, `subscription:partner:5` (décision 2026-12-04-fil-des-abonnements) : une carte, son suivi.
 */
class SubscriptionNotification extends Notification implements HasNotificationThread, HasNotificationUser, ShouldQueue
{
    use Queueable;

    public const REQUESTED = 'requested';

    public const VALIDATED = 'validated';

    public const REFUSED = 'refused';

    /** Une demande : la fin d'affichage au moment de la demander (« 2026-12-04 »), lue à la création, pas à l'envoi. */
    public readonly ?string $expiresOn;

    public function __construct(public readonly UserSubscription $subscription, public readonly string $event)
    {
        $this->afterCommit();
        $this->expiresOn = $event === self::REQUESTED ? $this->expiresAt() : null;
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
     * @return array{title: string, body: string, subscription_id: int, subscription_status: string, expires_on?: string, offer_id?: int, partner_id?: int, link: string|null, link_label: string, text_links: list<array{text: string, link: string}>, links: list<array{label: string, link: string}>}
     */
    public function toArray(object $notifiable): array
    {
        return [
            // Sur la carte, le type seul ; la pastille dit le statut, le fil l'étape (décision 2026-12-04-carte-type-abonnement).
            'title' => (string) __('subscription::subscription.label'),
            'step' => $this->event,
            'body' => $this->body(),
            'subscription_id' => (int) $this->subscription->getKey(),
            'subscription_status' => $this->subscription->status->value,
            // Une demande : la fin d'affichage au moment de la demander, pour son étape du fil (décision
            // 2026-12-04-fil-abonnement-etapes) ; sans fin, rien.
            ...($this->expiresOn !== null ? ['expires_on' => $this->expiresOn] : []),
            // `offer_id` d'une offre : avec ses autres notifications dans « Mes offres » (décision 2026-12-04-abonnements-dans-mes-offres).
            ...($this->subscription->target()?->subscriptionNotificationData() ?? []),
            'link' => $this->subscription->target()?->subscriptionLink(),
            'link_label' => (string) __('subscription::subscription.notify.open'),
            'text_links' => [],
            'links' => [],
        ];
    }

    /** La fin d'affichage actuelle de ce qui s'abonne (« 2026-12-04 »), ou `null`. */
    private function expiresAt(): ?string
    {
        $target = $this->subscription->target();
        $end = $target instanceof Model ? $target->getAttribute('expires_at') : null;

        return $end instanceof \DateTimeInterface ? $end->format('Y-m-d') : null;
    }

    /**
     * Qui agit : celui qui demande l'abonnement, sur l'étape de la demande (décision 2026-12-04-fil-abonnement-etapes) ;
     * la validation et le refus, le compte du back-office qui l'a traité (décision 2026-12-04-acteur-administrateur).
     */
    public function notificationUserId(object $notifiable): ?int
    {
        if ($this->event === self::REQUESTED) {
            return $this->subscription->user_id !== null ? (int) $this->subscription->user_id : null;
        }

        // Validé ou refusé : le compte du back-office qui l'a traité, montré « Administrateur » (décision
        // 2026-12-04-acteur-administrateur).
        return $this->subscription->processed_by !== null ? (int) $this->subscription->processed_by : null;
    }

    /**
     * Le fil de ce qui s'abonne : `subscription:offer:3`, `subscription:partner:5` (décision
     * 2026-12-04-fil-abonnement-partenaire-a-part) ; un fil de groupe, lu par tous ceux qui le gèrent
     * (`SubscriptionThreads`) ; sa cible disparue : aucun.
     */
    public function notificationThread(object $notifiable): ?string
    {
        return self::threadOf($this->subscription);
    }

    /** Le fil des abonnements d'une offre ou d'un partenaire, `subscription:{type}:{id}` ; un type inconnu : `null`. */
    public static function threadOf(UserSubscription $subscription): ?string
    {
        $target = $subscription->target();
        $type = $target instanceof Model ? app(SubscribableTypes::class)->typeOf($target) : null;

        return $type === null ? null : 'subscription:'.$type.':'.$target->getKey();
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

    /** Selon l'étape : « Demande d'abonnement », « Abonnement validé », « Abonnement refusé » (décision 2026-12-04-notification-abonnement). */
    private function title(): string
    {
        return (string) __('subscription::subscription.notify.'.$this->event.'.title');
    }

    /**
     * En tête, l'abonnement : « Abonnement : 6 mois · 25 000 FCFA » ; puis, à payer : « Pour prolonger « … » de 3 mois, payez 15 000 FCFA avec la référence STAY-4821. » et les instructions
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
        // L'abonnement en tête, sa durée et son prix (décision 2026-12-04-notification-abonnement).
        $plan = (string) __('subscription::subscription.notify.plan', [
            'duration' => $replace['duration'],
            'amount' => $subscription->amount > 0 ? $replace['amount'] : (string) __('subscription::subscription.free', [], $locale),
        ], $locale);
        $body = $plan."\n\n".__('subscription::subscription.notify.'.$this->event.'.body', $replace);
        if ($this->event !== self::REQUESTED) {
            return $body;
        }
        // Celles du pays de l'offre ou du partenaire, sinon celles par défaut (décision 2026-12-04-instructions-par-pays).
        $target = $subscription->target();
        $countryId = $target instanceof Model && $target->getAttribute('country_id') !== null ? (int) $target->getAttribute('country_id') : null;
        $instructions = Setting::paymentInstructions($locale, $countryId);

        return $instructions === null ? $body : $body."\n\n".$instructions;
    }
}
