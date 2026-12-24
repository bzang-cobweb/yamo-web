<?php

namespace Modules\Offer\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Domains\RentalDomain;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Enums\RentalTypeEnum;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;

/**
 * Une demande, en léger, telle que la page d'une notification de son fil la reçoit
 * (décision 2026-11-20-notification-generique) : son type, son statut, ses dates, son
 * offre (titre, type de location), et ses lignes à afficher, libellé et valeur, dans la
 * langue de la requête (décision 2026-11-20-lignes-demande).
 *
 * @property Booking $resource
 */
class BookingResource extends JsonResource
{
    /**
     * @return array{id: string, offer_id: string|null, type: string, status: string, check_in: string, check_out: string|null, guests: int|null, offer: array{title: string|null, rental_type: string|null, property_type: string|null}, composed_title: string|null, lines: list<array{key: string, label: string, value: string}>}
     */
    public function toArray(Request $request): array
    {
        $booking = $this->resource;

        return [
            'id' => (string) $booking->getKey(),
            'offer_id' => $booking->offer_id === null ? null : (string) $booking->offer_id,
            /** `stay` (séjour) ou `visit` (visite). */
            'type' => $booking->type->value,
            /** `pending`, `accepted`, `refused`, `cancelled`. */
            'status' => $booking->status->value,
            'check_in' => $booking->check_in->toDateString(),
            /** Le départ d'un séjour, la seconde date proposée d'une visite, ou `null`. */
            'check_out' => $booking->check_out?->toDateString(),
            'guests' => $booking->guests,
            /** L'offre : son titre saisi, son type de location et son type de logement, rédigés (`null` s'ils manquent). */
            'offer' => $this->offer($booking->listing()),
            /**
             * Le titre composé avec la ville (« Location meublée · Studio · Douala »), sous le nom du logement (décision
             * 2026-11-23-detail-titre-compose-avec-ville), par la règle commune des titres d'offre (`OfferCardTitle`,
             * décision 2026-11-24-titre-compose-regle-commune) ; `null` : aucun, ou il répète le titre.
             */
            'composed_title' => OfferCardTitle::of($booking->listing(), app()->getLocale())[1],
            /**
             * Les lignes à afficher, dans l'ordre, libellé et valeur rédigés : personnes,
             * arrivée, départ (ou visite, seconde date), durée, prix, total. Une
             * ligne sans valeur n'est pas servie.
             */
            'lines' => $this->lines($booking),
        ];
    }

    /**
     * @return list<array{key: string, label: string, value: string}>
     */
    private function lines(Booking $booking): array
    {
        $locale = app()->getLocale();
        $days = $booking->days();
        $line = fn (string $key, mixed $value): ?array => $value === null || $value === '' ? null : ['key' => $key, 'label' => __('offer::booking.lines.'.$key), 'value' => (string) $value];

        $offer = $booking->listing();
        $lines = [
            // D'abord l'arrivée et le départ (ou la
            // visite), puis l'adresse (décision 2026-11-22-detail-lignes-titre-dates-adresse).
            ...array_map(fn (array $date): array => ['key' => $date['key'], 'label' => $date['label'], 'value' => $date['value']], $booking->dateLines($locale)),
            // La date de disponibilité du logement, si renseignée, avant l'adresse (décisions 2026-11-20-disponibilite-demande,
            // 2026-11-20-disponibilite-sans-meuble et 2026-11-22-detail-disponible-avant-adresse).
            $this->availableFrom($booking, $locale),
            // L'adresse du logement (décisions 2026-11-21-detail-reservation-adresse et 2026-11-21-afficher-adresse) ;
            // retirée pour le demandeur si le propriétaire la masque.
            $line('address', $offer->fullAddress()),
            // La durée, puis les personnes (décision 2026-12-08-duree-avant-personnes).
            $line('days', $days === null ? null : trans_choice('offer::booking.notify.days', $days, ['count' => $days])),
            $line('guests', $booking->guests),
            // Une visite : charges, loyer (décision 2026-11-20-loyer-apres-charges), caution et avance,
            // puis le total ; un séjour : prix, caution, puis le total, toujours, même à 0
            // (décision 2026-11-20-caution-dans-le-total).
            // Une visite d'une vente : le prix de vente ; d'une meublée : le prix par jour (décision 2026-12-06-contrat-vente).
            ...match (true) {
                $booking->type !== BookingTypeEnum::VISIT => [$this->price($booking, $locale), ...$this->stay($booking, $locale)],
                app(DomainRegistry::class)->require()->isSale($offer) || app(DomainRegistry::class)->require()->bookingTypes($offer) !== [BookingTypeEnum::VISIT] => [$this->offerPrice($offer, $locale)],
                default => $this->monthly($booking, $locale),
            },
        ];

        return array_values(array_filter($lines));
    }

    /**
     * Le prix de l'offre tel que sa fiche le montre (« Prix de vente » et « 45 000 000 FCFA · Négociable », « Prix par
     * jour ») : la visite d'une vente ou d'une meublée ; `null` sans prix.
     *
     * @return array{key: string, label: string, value: string}|null
     */
    private function offerPrice(Offer $offer, string $locale): ?array
    {
        if ($offer->price === null) {
            return null;
        }
        $domain = app(DomainRegistry::class)->require();
        $unit = $domain->priceUnit($offer);
        if ($unit !== null) {
            return ['key' => 'price', 'label' => (string) __('offer::booking.lines.price_per', ['unit' => $unit]), 'value' => Number::currency((float) $offer->price, (string) $offer->currency, $locale)];
        }

        return ['key' => 'price', 'label' => $domain->priceLabelFor($offer), 'value' => (string) $domain->formattedPrice($offer, $locale)];
    }

    /**
     * « Disponible dès le » : la date de disponibilité du logement (« 1 déc. 2026 ») ; `null` sans date.
     *
     * @return array{key: string, label: string, value: string}|null
     */
    private function availableFrom(Booking $booking, string $locale): ?array
    {
        // Une visite seulement : un meublé n'a pas de date de disponibilité (décision 2026-11-20-disponibilite-sans-meuble).
        $date = $booking->offer?->detail('available_from');
        if ($booking->type !== BookingTypeEnum::VISIT || ! is_string($date) || $date === '') {
            return null;
        }

        return ['key' => 'available_from', 'label' => __('offer::rental.available_from'), 'value' => Carbon::parse($date)->locale($locale)->isoFormat('ll')];
    }

    /**
     * Le prix du logement : l'unité dans le libellé (« Prix par jour » ; « Loyer mensuel » pour une visite),
     * le montant seul en valeur (« 20 000 FCFA ») ; `null` sans prix.
     *
     * @return array{key: string, label: string, value: string}|null
     */
    private function price(Booking $booking, string $locale): ?array
    {
        $offer = $booking->listing();
        if ($offer->price === null) {
            return null;
        }

        $unit = app(DomainRegistry::class)->require()->priceUnit($offer);

        return [
            'key' => 'price',
            // Une visite (non meublé) : « Loyer mensuel » (décision 2026-11-20-libelles-mensuels).
            'label' => match (true) {
                $booking->type === BookingTypeEnum::VISIT => __('offer::booking.lines.rent'),
                $unit === null => __('offer::booking.lines.price'),
                default => __('offer::booking.lines.price_per', ['unit' => $unit]),
            },
            'value' => Number::currency((float) $offer->price, (string) $offer->currency, $locale),
        ];
    }

    /**
     * Une visite (non meublé) : les charges du mois, le loyer, la caution et l'avance de loyer —
     * charges, caution et avance seulement si renseignées et non nulles (décision
     * 2026-11-20-lignes-vides-masquees) — le nombre de mois dans le libellé (« 2 mois de caution ») et leur montant, le
     * loyer fois ces mois, en valeur ; puis le total, leur somme (décision 2026-11-20-caution-en-montant).
     *
     * @return list<array{key: string, label: string, value: string}>
     */
    private function monthly(Booking $booking, string $locale): array
    {
        $offer = $booking->listing();
        if ($offer->price === null) {
            return [];
        }

        $number = fn (string $key): float => is_numeric($value = $offer->detail($key)) ? (float) $value : 0.0;
        $money = fn (float $amount): string => Number::currency($amount, (string) $offer->currency, $locale);
        $rent = (float) $offer->price;
        $months = fn (string $key, float $count): ?array => $count <= 0 ? null : [
            'key' => $key,
            'label' => trans_choice('offer::booking.lines.'.$key.'_months', (int) $count, ['count' => (int) $count]),
            'value' => $money($rent * $count),
        ];
        $charges = $number('charges');
        [$deposit, $advance] = [$number('deposit_months'), $number('advance_months')];

        return array_values(array_filter([
            // « Charges mensuelles » (décision 2026-11-20-loyer-mensuel).
            $charges <= 0 ? null : ['key' => 'charges', 'label' => __('offer::booking.lines.charges'), 'value' => $money($charges)],
            // Avec des charges : « Loyer mensuel (sans charges) » (décision 2026-11-20-loyer-sans-charges-avec-charges).
            $charges > 0 ? [...$this->price($booking, $locale), 'label' => __('offer::booking.lines.rent_net')] : $this->price($booking, $locale),
            $months('deposit', $deposit),
            $months('advance', $advance),
            // Avec des charges, le total le dit : « Total (sans charges) » (décision 2026-11-20-total-sans-charges).
            // Le total, seulement s'il dépasse 0 (décision 2026-11-20-total-positif).
            $rent * ($deposit + $advance) <= 0 ? null : ['key' => 'total', 'label' => __($charges > 0 ? 'offer::booking.lines.total_without_charges' : 'offer::booking.lines.total'), 'value' => $money($rent * ($deposit + $advance))],
        ]));
    }

    /**
     * Un séjour (meublé) : la caution, un montant, toujours, 0 sans montant (décision
     * 2026-11-20-caution-meuble-toujours), puis le total, le total
     * figé de la demande plus la caution (décision 2026-11-20-caution-dans-le-total).
     *
     * @return list<array{key: string, label: string, value: string}>
     */
    private function stay(Booking $booking, string $locale): array
    {
        $offer = $booking->listing();
        $deposit = is_numeric($value = $offer->detail('deposit')) ? (float) $value : 0.0;
        // Sans prix figé, pas de devise figée non plus : celle du pays de l'annonce, sinon la caution s'écrit en dollars.
        $currency = (string) ($booking->currency ?? $offer->currency);
        $money = fn (float $amount): string => Number::currency($amount, $currency, $locale);

        return [
            // La réduction à la semaine ou au mois, figée à l'envoi (décision 2026-12-11-reductions-semaine-mois).
            ...((float) $booking->discount > 0 ? [['key' => 'discount', 'label' => __('offer::booking.lines.discount'), 'value' => '−'.$money((float) $booking->discount)]] : []),
            // Toujours, 0 sans montant (décision 2026-11-20-caution-meuble-toujours).
            ['key' => 'deposit', 'label' => __('offer::booking.lines.deposit'), 'value' => $money($deposit)],
            // Le total, seulement s'il dépasse 0 (décision 2026-11-20-total-positif).
            ...($booking->total === null || (float) $booking->total + $deposit <= 0 ? [] : [['key' => 'total', 'label' => __('offer::booking.lines.total'), 'value' => $money((float) $booking->total + $deposit)]]),
        ];
    }

    /**
     * @return array{title: string|null, rental_type: string|null}
     */
    private function offer(?Offer $offer): array
    {
        return [
            // Le titre saisi par le propriétaire, dans la langue de la requête.
            'title' => $offer === null ? null : (string) $offer->getTranslation('title', app()->getLocale()),
            // Le type de location, rédigé (« Location meublée »), ou `null`.
            'rental_type' => $offer === null ? null : RentalTypeEnum::of($offer)?->label(),
            // Le type de logement, rédigé (« Appartement »), ou `null` : à côté du type de location
            // (décision 2026-11-21-detail-reservation-type-logement).
            'property_type' => $this->propertyType($offer),
        ];
    }

    private function propertyType(?Offer $offer): ?string
    {
        $type = $offer?->detail('property_type');

        return is_string($type) && in_array($type, RentalDomain::PROPERTY_TYPES, true) ? __('offer::rental.property_types.'.$type) : null;
    }
}
