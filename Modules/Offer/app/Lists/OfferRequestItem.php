<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\ListItem;
use Modules\Auth\Models\User;
use Modules\Notification\Support\ActorData;
use Modules\Offer\Models\Booking;

/**
 * Une carte de « Réservations reçues » (décision 2026-11-21-demandes-d-une-offre), comme une carte de « Messages » (décision
 * 2026-12-10-demandes-comme-messages) : en tête, le membre (sa photo selon sa confidentialité, sinon l'icône
 * d'utilisateur) et son nom, la date dessous ; puis le titre de l'offre, et le type et ses dates ; en bas, le statut et
 * l'échéance en pastilles (décision 2026-12-12-statut-en-pastille-hote). Sans total.
 */
final class OfferRequestItem
{
    /** `$withStatus` faux : sans la pastille du statut (« Terminée » quand la carte porte déjà « Laisser votre avis »). */
    public static function make(Booking $booking, string $locale, ?User $reader = null, bool $withStatus = true, bool $withOfferTitle = true): ListItem
    {
        $actor = $booking->user instanceof User ? ActorData::forNotification($booking->user, $reader, initials: false) : null;

        // L'offre, puis le type et ses dates, sans le statut : il est en pastille en bas (décision
        // 2026-12-12-statut-en-pastille-hote).
        // Sans lui dans le calendrier d'une offre, qui la nomme déjà (« dans page detail calendrier cards enlever le titre de
        // l'offre »).
        $offerTitle = $withOfferTitle ? (string) $booking->listing()->getTranslation('title', $locale) : null;
        // Le type et ses dates en gras, comme sur la carte de « Mes réservations » (« réservations reçues date en gras »,
        // décision 2026-12-19-cartes-recues-alignees).
        $item = ListItem::make($booking->getKey(), (string) ($actor['name'] ?? ''), $offerTitle === '' ? null : $offerTitle)
            ->avatar($actor['photo'] ?? null, '', inline: true)
            ->highlight($booking->threadSubtitle($locale));
        // En bas, le statut, de sa couleur ; en attente, sans temps restant (décision 2026-12-23-sans-delai-de-reponse).
        $status = $booking->statusTag();
        if ($withStatus) {
            $item->counter($status['label'], '', tone: $status['tone'], atBottom: true);
        }
        // Acceptée : son échéance, comme sur la carte du voyageur (décision 2026-12-12-pastille-echeance-hote-voyageur), sa
        // couleur selon sa proximité (décision 2026-12-17-echeance-couleurs).
        $when = $booking->countdown($locale);
        if ($when !== null) {
            $item->counter($when, '', tone: (string) $booking->countdownTone(), atBottom: true);
        }

        return $item;
    }
}
