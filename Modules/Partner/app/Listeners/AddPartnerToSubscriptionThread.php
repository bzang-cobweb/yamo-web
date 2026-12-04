<?php

namespace Modules\Partner\Listeners;

use Illuminate\Support\Str;
use Modules\Notification\Events\NotificationThreadSerializing;
use Modules\Partner\Models\Partner;

/**
 * Sur la page d'une notification d'abonnement d'un partenaire (`subscription:partner:5`, décision
 * 2026-12-04-entete-abonnement-partenaire), l'en-tête du partenaire, comme dans son fil : son nom (le titre de la page)
 * vers sa page ; un partenaire introuvable ou sans nom, aucun.
 */
final class AddPartnerToSubscriptionThread
{
    /** Le préfixe du fil d'abonnement d'un partenaire (décision 2026-12-04-fil-abonnement-partenaire-a-part). */
    public const PREFIX = 'subscription:partner:';

    public function handle(NotificationThreadSerializing $event): void
    {
        if (! str_starts_with($event->thread, self::PREFIX)) {
            return;
        }

        $id = Str::after($event->thread, self::PREFIX);
        $partner = ctype_digit($id) ? Partner::query()->find((int) $id) : null;
        $name = $partner instanceof Partner ? (string) $partner->getTranslation('name', app()->getLocale()) : '';
        if ($name === '') {
            return;
        }

        $event->data['heading'] = ['title' => $name, 'subtitle' => null, 'link' => '/partners/'.$partner->getKey()];
    }
}
