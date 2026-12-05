<?php

namespace Modules\Subscription\Listeners;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Notification\Events\NotificationThreadSerializing;
use Modules\Notification\Support\StatusBox;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionMessageReceived;
use Modules\Subscription\Notifications\SubscriptionNotification;

/**
 * Sur la page d'une notification d'abonnement :
 * - en tête, centré et sans bordure comme celui d'une demande (décision 2026-12-04-encadre-abonnement), l'encadré de son
 *   abonnement, en note centrée sans cadre (décision 2026-12-04-encadre-note-centree) : son statut réel en pastille, seul
 *   (décision 2026-12-04-encadre-statut-seul) ;
 * - en bas, « Écrire » à l'équipe, plus « Voir » (décision 2026-12-04-messages-abonnement) ;
 * - « Info » : les lignes « Valable jusqu'au » (validé), « Abonnement », « Référence » (décision
 *   2026-12-04-info-reference-abonnement) ;
 * - « Info » garde son texte sous l'en-tête de l'offre ou du partenaire (décision 2026-12-04-info-texte-abonnement) :
 *   l'abonnement, sa référence et les instructions de paiement (Orange Money, MTN MoMo…), comme dans l'e-mail.
 */
final class AddSubscriptionToNotificationThread
{
    public function handle(NotificationThreadSerializing $event): void
    {
        if (! in_array($event->notification->getAttribute('type'), [SubscriptionNotification::class, SubscriptionMessageReceived::class], true)) {
            return;
        }
        $event->data['info_text'] = true;

        $subscription = UserSubscription::query()->find(((array) $event->notification->data)['subscription_id'] ?? 0);
        if ($subscription === null) {
            return;
        }
        // Dans « Info », sous le texte, dans cet ordre (décision 2026-12-04-info-reference-abonnement) : « Valable
        // jusqu'au » (validé) ou, en attente ou refusé, la fin d'affichage actuelle, sous le même libellé, « Abonnement » (durée et
        // prix), « Référence ».
        $locale = app()->getLocale();
        $amount = $subscription->amount > 0 ? $subscription->formattedAmount($locale) : (string) __('subscription::subscription.free', [], $locale);
        $lines = [];
        if ($subscription->status === SubscriptionStatusEnum::VALIDATED && $subscription->expires_at !== null) {
            $lines[] = ['key' => 'valid_until', 'label' => (string) __('subscription::subscription.info.valid_until'), 'value' => $subscription->expires_at->copy()->locale($locale)->isoFormat('ll')];
        } else {
            // En attente ou refusé : quand l'affichage actuel expire (décision 2026-12-04-info-reference-abonnement).
            $end = $subscription->target() instanceof Model ? $subscription->target()->getAttribute('expires_at') : null;
            if ($end instanceof Carbon) {
                $lines[] = ['key' => 'valid_until', 'label' => (string) __('subscription::subscription.info.valid_until'), 'value' => $end->copy()->locale($locale)->isoFormat('ll')];
            }
        }
        $lines[] = ['key' => 'subscription', 'label' => (string) __('subscription::subscription.label'), 'value' => trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale).' · '.$amount];
        $lines[] = ['key' => 'reference', 'label' => (string) __('subscription::subscription.fields.reference'), 'value' => $subscription->reference];
        $event->data['info_lines'] = $lines;
        // Sous le titre de la barre, le type et la durée : « Abonnement · 3 mois » (décision 2026-12-04-type-sous-le-titre).
        $months = (string) trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale);
        $event->data['type_label'] = trim(((string) ($event->data['type_label'] ?? __('subscription::subscription.label'))).' · '.$months);
        // En bas, « Écrire » à l'équipe à la place de « Voir », pour qui le gère (décision 2026-12-04-messages-abonnement).
        $reader = request()->user();
        if ($reader instanceof User && Gate::forUser($reader)->allows('message', $subscription)) {
            $event->data['link'] = SubscriptionMessageReceived::writeLink($subscription);
            $event->data['link_label'] = (string) __('subscription::subscription.message.write');
        } else {
            $event->data['link'] = null;
        }
        // Le statut en tête, comme toute notification (décision 2026-12-05-statut-notification-partout) : validé, la
        // pastille d'affichage de sa carte (« Affiché jusqu'au … ») ; en attente ou refusé, le statut de l'abonnement
        // (décision 2026-12-05-fil-abonnement-statut-carte).
        $target = $subscription->target();
        $tag = $subscription->status === SubscriptionStatusEnum::VALIDATED && $target instanceof Subscribable
            ? $target->subscriptionDisplayTag($locale)
            : ['label' => $subscription->status->label(), 'tone' => $subscription->status->tone()];
        $event->data['boxes'] = StatusBox::prepend($tag, $event->data['boxes'] ?? []);
    }
}
