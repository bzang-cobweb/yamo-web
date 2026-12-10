<?php

namespace Modules\Offer\Lists;

use App\Support\MediaUrl;
use Bza\Form\Support\ListItem;
use Illuminate\Support\Number;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingStatusEnum;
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
    public static function make(Booking $booking, string $locale, bool $withGuest = false, bool $mine = false, bool $withStatus = true, bool $offerTitleFirst = false): ListItem
    {
        $offer = $booking->offer;
        $built = app(DomainRegistry::class)->require()->itemTitle($offer) ?? (string) $offer->getTranslation('title', $locale);
        $subtitle = implode(' · ', array_filter([
            $withGuest ? (string) $booking->user->display_name : null,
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
        // le titre composé de l'offre ; en gras, le type et les dates ; dessous, les voyageurs et le prix à l'unité figé
        // de la demande, avec l'unité de l'offre (décision 2026-12-02-reservations-prix-unitaire). Ni nuits, ni total, ni
        // détails du logement, ni note.
        // Dans « Avis », le titre de l'offre d'abord, le titre composé dessous (décision 2026-12-10-avis-titre-compose).
        [$title, $line] = $offerTitleFirst ? OfferCardTitle::of($offer, $locale) : OfferCardTitle::composedFirst($offer, $locale);
        $domain = app(DomainRegistry::class)->require();
        $unit = $domain->priceUnit($offer);
        $price = $booking->unit_price === null
            ? $domain->formattedPrice($offer, $locale)
            : Number::currency((float) $booking->unit_price, (string) ($booking->currency ?? $offer->currency), $locale).($unit === null ? '' : ' / '.$unit);

        $item = ListItem::make($booking->getKey(), $title, $line)
            ->detail(implode(' · ', array_filter([
                $booking->guests === null ? null : trans_choice('offer::booking.list.guests_count', $booking->guests, ['count' => $booking->guests], $locale),
                $price,
            ])) ?: null)
            ->image(MediaUrl::onRequestHost($offer->photoUrl('list')))
            // « Séjour du 17 déc. 2026 au 20 déc. 2026 », « Visite le 2 déc. 2026 » (décision 2026-12-02-reservations-type-et-dates).
            ->highlight($booking->type->label().' '.$booking->period($locale));
        // Son statut ; sans (« Avis à donner », tous terminés : le cœur des favoris à sa place, décision
        // 2026-12-10-avis-a-donner-coeur).
        if ($withStatus) {
            $item->tag(...$booking->statusTag());
        }
        // L'échéance d'une réservation acceptée, en pastille rouge en bas de la carte (décision
        // 2026-12-02-reservations-echeance-pastille).
        $when = self::when($booking, $locale);
        if ($when !== null) {
            $item->counter($when, '', tone: 'danger', atBottom: true);
        }

        return $item;
    }

    /**
     * Où en est une réservation acceptée, pas encore terminée : « Aujourd'hui », « Demain », « Dans 5 jours »,
     * « En cours » (décision 2026-12-02-reservations-echeance-avis) ; `null` pour les autres.
     */
    private static function when(Booking $booking, string $locale): ?string
    {
        if ($booking->status !== BookingStatusEnum::ACCEPTED || $booking->isCompleted()) {
            return null;
        }
        $start = $booking->check_in->copy()->startOfDay();
        if ($start->greaterThan(today())) {
            $days = (int) today()->diffInDays($start);

            return $days === 1
                ? __('offer::booking.list.when_tomorrow', [], $locale)
                : trans_choice('offer::booking.list.when_in', $days, ['count' => $days], $locale);
        }

        return $start->isSameDay(today())
            ? __('offer::booking.list.when_today', [], $locale)
            : __('offer::booking.list.when_ongoing', [], $locale);
    }
}
