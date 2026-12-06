<?php

namespace Modules\Offer\Listeners;

use Illuminate\Support\Str;
use Modules\Notification\Events\NotificationThreadSerializing;
use Modules\Offer\Models\Offer;
use Modules\Offer\Support\OfferHeading;
use Modules\Offer\Support\OfferInfoLine;

/**
 * Sur la page d'une notification d'abonnement d'une offre (`subscription:offer:12`, décision
 * 2026-12-04-fil-abonnement-etapes), l'en-tête de l'offre, comme pour une demande ou un message : son titre (celui de la
 * page) vers sa fiche, et son titre composé. Une offre supprimée garde son en-tête ; introuvable, aucun.
 */
final class AddOfferToSubscriptionThread
{
    /** Le préfixe du fil des abonnements d'une offre (décision 2026-12-04-fil-des-abonnements). */
    public const PREFIX = 'subscription:offer:';

    public function handle(NotificationThreadSerializing $event): void
    {
        if (! str_starts_with($event->thread, self::PREFIX)) {
            return;
        }

        $id = Str::after($event->thread, self::PREFIX);
        $offer = ctype_digit($id) ? Offer::query()->withTrashed()->find((int) $id) : null;

        $heading = OfferHeading::of($offer, app()->getLocale());
        if ($heading !== null) {
            $event->data['heading'] = $heading;
        }
        // En tête de « Info », la ligne « Offre » vers sa fiche (décision 2026-12-06-info-lien-offre-partout) ; les lignes de
        // l'abonnement s'ajoutent après, quel que soit l'ordre des écouteurs.
        $lines = OfferInfoLine::prepend((array) ($event->data['info_lines'] ?? []), $offer, request()->user());
        $event->data['info_lines'] = $lines === [] ? null : $lines;
    }
}
