<?php

namespace Modules\Subscription\Listeners;

use Modules\Notification\Events\NotificationThreadSerializing;
use Modules\Subscription\Notifications\SubscriptionNotification;

/**
 * Sur la page d'une notification d'abonnement, « Info » garde son texte sous l'en-tête de l'offre ou du partenaire
 * (décision 2026-12-04-info-texte-abonnement) : l'abonnement, sa référence et les instructions de paiement (Orange Money,
 * MTN MoMo…), comme dans l'e-mail.
 */
final class ShowSubscriptionTextInInfo
{
    public function handle(NotificationThreadSerializing $event): void
    {
        if ($event->notification->getAttribute('type') === SubscriptionNotification::class) {
            $event->data['info_text'] = true;
        }
    }
}
