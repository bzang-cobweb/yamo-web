<?php

namespace Modules\Offer\Lists;

use Bza\Form\Support\ListItem;
use Modules\Auth\Models\User;
use Modules\Notification\Support\ActorData;
use Modules\Offer\Models\Booking;

/**
 * Une carte de « Demandes reçues » (décision 2026-11-21-demandes-d-une-offre), comme une carte de « Messages » (décision
 * 2026-12-10-demandes-comme-messages) : en tête, le membre (sa photo selon sa confidentialité, sinon l'icône
 * d'utilisateur) et son nom, la date dessous ; puis le titre de l'offre, et le type et ses dates comme le sous-titre de son
 * fil (`Booking::conversationCard`, décision 2026-12-10-demande-carte-comme-fil). Sans statut ni total.
 */
final class OfferRequestItem
{
    public static function make(Booking $booking, string $locale, ?User $reader = null): ListItem
    {
        $actor = $booking->user instanceof User ? ActorData::forNotification($booking->user, $reader, initials: false) : null;
        $card = $reader === null ? null : $booking->conversationCard('', $reader);

        // La carte de « Messages » : l'offre, puis le type et ses dates (décision 2026-12-10-demande-carte-comme-fil).
        $item = ListItem::make($booking->getKey(), (string) ($actor['name'] ?? ''), $card['context'] ?? null)
            ->avatar($actor['photo'] ?? null, '', inline: true);
        // En attente : le temps qui reste pour répondre, en pastille orange en bas (décision 2026-12-10-delai-de-reponse).
        $left = $booking->answerTimeLeft($locale);
        if ($left !== null) {
            $item->counter((string) __('offer::booking.answer_due.owner', ['left' => $left], $locale), '', tone: 'warning', atBottom: true);
        }
        // Acceptée : son échéance, en pastille rouge en bas, comme sur la carte du voyageur (décision
        // 2026-12-12-pastille-echeance-hote-voyageur).
        $when = $booking->countdown($locale);
        if ($when !== null) {
            $item->counter($when, '', tone: 'danger', atBottom: true);
        }

        return $item;
    }
}
