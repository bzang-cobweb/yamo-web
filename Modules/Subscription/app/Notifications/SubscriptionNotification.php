<?php

namespace Modules\Subscription\Notifications;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;
use Modules\Auth\Models\User;
use Modules\Notification\Concerns\RetriesDelivery;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Un abonnement notifié aux propriétaires de ce qui s'abonne (décision 2026-12-03-abonnements) : à payer (le montant,
 * la référence et les instructions de paiement), validé (la nouvelle fin d'affichage) ou refusé (le motif). Dans
 * sa conversation (l'étape), et par e-mail et SMS selon les canaux du destinataire, dans sa langue ; elle ouvre l'écran
 * où il se gère (« Mes offres », « Mes partenaires »). Celles d'une offre font un fil, `subscription:offer:3`, celles
 * d'un partenaire un autre, `subscription:partner:5` (décision 2026-12-04-fil-des-abonnements) : une carte, son suivi.
 */
class SubscriptionNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    public const REQUESTED = 'requested';

    public const VALIDATED = 'validated';

    public const REFUSED = 'refused';

    /** Une prolongation impayée annulée par un membre : aux autres et à l'équipe. */
    public const CANCELLED = 'cancelled';

    /**
     * `$deleted` : l'annonce ou le partenaire supprimé, que son pack ne retrouve plus quand la file envoie (relu même en
     * corbeille).
     */
    public function __construct(public readonly UserSubscription $subscription, public readonly string $event, public readonly bool $forTeam = false, public readonly ?Model $deleted = null)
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

        return $notifiable->notificationChannels();
    }

    /**
     * Le titre d'une carte du fil `$thread` (`subscription:partner:5`) : « Abonnement · Partenaire », « Abonnement ·
     * Offre » (décision 2026-12-06-carte-abonnement-type) ; un fil inconnu : « Abonnement ».
     */
    public static function cardTitle(?string $thread, ?string $locale = null): string
    {
        $label = (string) __('subscription::subscription.label', [], $locale);
        if ($thread === null || ! str_starts_with($thread, 'subscription:')) {
            return $label;
        }
        $type = explode(':', substr($thread, strlen('subscription:')), 2)[0];
        $key = 'subscription::subscription.types.'.$type;

        return $type !== '' && Lang::has($key) ? $label.' · '.__($key, [], $locale) : $label;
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
        $target = $subscription->target();
        // Un abonnement de mise en avant : le titre de son annonce (décision 2026-12-18-mise-en-avant-terme-abonnement).
        $promoted = $target instanceof SubscriptionPack ? $target->promotedTarget() : null;
        $named = $this->deleted instanceof Subscribable ? $this->deleted : ($promoted ?? $target);
        $title = $named?->subscriptionTitle($locale) ?? '';
        $replace = [
            'title' => $title,
            'duration' => trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale),
            'amount' => $subscription->formattedAmount($locale),
            'reference' => $subscription->reference,
            'date' => $subscription->expires_at?->copy()->locale($locale)->isoFormat('LL') ?? '',
            'reason' => (string) $subscription->refusal_reason,
        ];
        // Une demande, à l'équipe : le paiement à recevoir, et de qui (décision 2026-12-23-tout-lecteur-du-fil-averti).
        if ($this->forTeam && $this->event === self::REQUESTED) {
            return (string) __('subscription::subscription.notify.requested.body_team', [...$replace, 'name' => (string) $subscription->user?->full_name], $locale);
        }
        // L'abonnement en tête, sa durée et son prix (décision 2026-12-04-notification-abonnement).
        $plan = (string) __('subscription::subscription.notify.plan', [
            'duration' => $replace['duration'],
            'amount' => $subscription->amount > 0 ? $replace['amount'] : (string) __('subscription::subscription.free', [], $locale),
        ], $locale);
        // Un pack : ses mots (« Pour activer « Pack 5 offres » … », contrat 2026-12-14-acheter-un-pack).
        $key = 'subscription::subscription.notify.'.$this->event.'.body';
        $key = match (true) {
            // Validé pendant la suspension du compte : le paiement seul, sans date de fin ni un mot du pack (contrat 2026-12-22-suspension-et-packs).
            $target instanceof SubscriptionPack && Lang::has($key.'_paused') && $target->isPaused() => $key.'_paused',
            // Une mise en avant : ses mots, « abonnement » et non « pack ».
            $promoted !== null && Lang::has($key.'_promotion') => $key.'_promotion',
            $target instanceof SubscriptionPack && Lang::has($key.'_pack') => $key.'_pack',
            default => $key,
        };
        $body = $plan."\n\n".__($key, $replace);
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
