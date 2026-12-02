<?php

namespace Modules\Offer\Lists;

use App\Support\MediaUrl;
use Bza\Form\Support\ListItem;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;

/**
 * Une demande dans une liste (« Mes réservations », « Réservations reçues ») : la
 * photo et le titre de l'offre ; en dessous, le membre (pour le propriétaire), les
 * dates et les voyageurs ; le statut en pastille de couleur ; en gras, le total.
 */
final class BookingItem
{
    /**
     * `$mine` : la carte de « Mes réservations » — le titre saisi de l'offre en titre ; en
     * dessous, le titre de carte du domaine (« Location meublée · Studio · Douala »), puis le type de demande
     * et les dates, sans le nombre de personnes ; en gras, le prix et son unité (décisions 2026-11-21-reservations-vrai-titre,
     * 2026-11-21-reservations-type-de-location-titre, 2026-11-21-reservations-sans-nombre-personnes
     * et 2026-11-21-reservations-titres-inverses-sans-prix et 2026-11-21-reservations-prix-comme-accueil).
     */
    public static function make(Booking $booking, string $locale, bool $withGuest = false, bool $mine = false): ListItem
    {
        $offer = $booking->offer;
        $built = app(DomainRegistry::class)->require()->itemTitle($offer) ?? (string) $offer->getTranslation('title', $locale);
        $subtitle = implode(' · ', array_filter([
            $withGuest ? (string) $booking->user->full_name : null,
            $booking->type->label(),
            $booking->period($locale),
            $mine || $booking->guests === null ? null : __('offer::booking.list.guests', ['count' => $booking->guests], $locale),
        ]));

        if (! $mine) {
            return ListItem::make($booking->getKey(), $built, $subtitle)
                ->image(MediaUrl::onRequestHost($offer->photoUrl('list')))
                // Le statut en pastille de couleur ; en gras, le total.
                ->tag(...$booking->statusTag())
                ->highlight($booking->formattedTotal($locale));
        }

        // Une réservation, pas une offre à choisir (décision 2026-12-02-reservations-carte-recentree) : le titre saisi et
        // le titre composé de l'offre ; en gras, les dates ; dessous, le type, la durée d'un séjour, les voyageurs et le
        // total figé. Ni prix à l'unité, ni détails du logement, ni note.
        [$title, $line] = OfferCardTitle::composedFirst($offer, $locale);
        $nights = $booking->check_out === null ? 0 : (int) $booking->check_in->copy()->startOfDay()->diffInDays($booking->check_out->copy()->startOfDay());

        return ListItem::make($booking->getKey(), $title, $line)
            ->detail(implode(' · ', array_filter([
                $booking->type->label(),
                $booking->type === BookingTypeEnum::STAY && $nights > 0 ? trans_choice('offer::booking.list.nights', $nights, ['count' => $nights], $locale) : null,
                $booking->guests === null ? null : trans_choice('offer::booking.list.guests_count', $booking->guests, ['count' => $booking->guests], $locale),
                $booking->formattedTotal($locale),
            ])) ?: null)
            ->image(MediaUrl::onRequestHost($offer->photoUrl('list')))
            ->tag(...$booking->statusTag())
            ->highlight(ucfirst($booking->period($locale)));
    }
}
