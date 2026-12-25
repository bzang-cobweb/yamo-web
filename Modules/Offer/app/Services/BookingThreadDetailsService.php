<?php

namespace Modules\Offer\Services;

use Illuminate\Support\Number;
use Modules\Auth\Models\User;
use Modules\Auth\Support\Masks;
use Modules\Notification\Support\StatusBox;
use Modules\Offer\Forms\BookingMessageForm;
use Modules\Offer\Http\Resources\BookingResource;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingNotification;
use Modules\Offer\Support\BookingCache;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\OfferHeading;
use Modules\Offer\Support\OfferInfoLine;

/**
 * Sur la page d'une notification du fil d'une demande (`booking:12`), la demande en
 * léger, sous `booking` (décision 2026-11-20-notification-generique). Une demande
 * supprimée : `booking` vaut `null`. Pour le membre qui l'a faite, tant qu'elle est en
 * attente, le bouton du bas ouvre « Modifier la demande » au lieu de « Mes réservations »
 * (décision 2026-11-21-detail-reservation-modifier) ; tant qu'il peut l'annuler, un second bouton,
 * « Annuler », ouvre son formulaire d'annulation (décision 2026-11-21-annuler-depuis-le-detail).
 */
class BookingThreadDetailsService
{
    public function __construct(
        private readonly BookingCache $cache,
    ) {}

    /**
     * La page de la notification, complétée de la demande `$bookingId` telle que `$reader` la voit.
     *
     * @param  int|null  $bookingId  la demande du fil (`null` : identifiant illisible, comme une demande supprimée)
     * @param  array<string, mixed>  $data  la page de la notification
     * @return array<string, mixed> la page, avec `booking`, et selon le lecteur le titre, les lignes et les boutons
     */
    public function forThread(?int $bookingId, array $data, ?User $reader): array
    {
        $readerId = (string) $reader?->getKey();
        $booking = $bookingId === null ? null : $this->cache->find($bookingId);

        $data['booking'] = $booking === null ? null : (new BookingResource($booking))->resolve(request());
        // Le titre du panneau de « Voir plus » : toutes les lignes de la demande (décision 2026-11-26-lignes-en-panneau).
        if ($booking !== null) {
            $data['lines_title'] = (string) __('offer::booking.detail.lines_title', ['request' => BookingNotification::requestLabel($booking->type)]);
        }

        $mine = $booking !== null && (string) $booking->user_id === $readerId;

        // Le titre de la barre du haut : « Ma réservation » pour le membre, « Demande reçue » pour le propriétaire
        // (décision 2026-11-22-detail-titre-compose-et-dates) ; le titre composé est la première ligne de la demande
        // (décision 2026-11-22-detail-lignes-titre-dates-adresse).
        if ($booking !== null) {
            $owner = (string) $booking->host_id === $readerId;
            $data['title'] = $mine ? __('offer::booking.detail.mine') : ($owner ? __('offer::booking.detail.received', ['request' => BookingNotification::requestLabel($booking->type)]) : __('offer::booking.detail_title.'.$booking->type->value));
        }

        // Sous le titre de la barre : « Demande · Séjour », « Demande · Visite » (décisions 2026-12-04-type-sous-le-titre et
        // 2026-12-08-notification-demande-sans-menu).
        if ($booking !== null) {
            // Le type et ses dates, sans « Demande · » pour tenir sur la ligne (« Séjour du 1 déc. 2026 au 4 déc. 2026 »,
            // décision 2026-12-10-fil-demande-dates).
            $data['type_label'] = $booking->threadSubtitle(app()->getLocale());
        }

        // L'en-tête de la page : le nom du logement, en lien vers sa fiche, et son titre composé (« Location meublée ·
        // Studio · Douala »), comme pour une discussion avec l'éditeur (`OfferHeading`) ; la demande n'apporte que ses lignes.
        $heading = OfferHeading::of($booking?->listing(), app()->getLocale(), OfferInfoLine::link($booking?->offer, $reader));
        if ($heading !== null) {
            $data['heading'] = $heading;
        }

        // L'adresse masquée par le propriétaire : pas de ligne « Adresse » pour le demandeur, pas même la ville
        // (décisions 2026-11-21-afficher-adresse et 2026-11-24-adresse-masquee-sans-ville).
        // « Après une demande acceptée » : masquée aussi tant qu'elle ne l'est pas (décision 2026-11-29-consentements).
        $addressHidden = ! $booking?->show_address
            // L'annonce effacée, son réglage n'est plus connu : comme « après une demande acceptée ».
            || (($booking->offer === null || $booking->offer->address_visibility === Offer::ADDRESS_ACCEPTED) && ! $booking->isAccepted());
        if ($mine && $addressHidden && is_array($data['booking'])) {
            $data['booking']['lines'] = array_values(array_filter(
                $data['booking']['lines'],
                fn (array $line): bool => ($line['key'] ?? null) !== 'address',
            ));
        }

        // L'autre partie, juste après l'adresse, toujours (décisions 2026-11-21-afficher-adresse,
        // 2026-11-21-contact-toujours et 2026-11-21-detail-reservation-contact-ordre) : pour le membre qui l'a faite,
        // le téléphone et l'e-mail de l'offre, sinon ceux de l'hôte (décision 2026-11-21-contact-offre) ; pour
        // l'hôte, le nom du membre vers sa page, son téléphone et son e-mail.
        $host = $booking?->host;
        $hosting = $host !== null && (string) $host->getKey() === $readerId;
        if ($booking !== null && is_array($data['booking']) && ($mine || $hosting)) {
            $offer = $booking->offer;
            // Le téléphone et l'e-mail seulement une fois la demande acceptée ; avant, une ligne le dit (décision
            // 2026-11-29-consentements). Le nom du membre, vers sa page, reste.
            $revealed = $booking->isAccepted();
            // Son compte supprimé et le séjour fini : plus de téléphone (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
            $callable = $revealed && (($mine ? $host : $booking->user)?->trashed() !== true || $booking->isOngoingStay());
            $contact = $mine
                // Le téléphone seul, plus l'e-mail (« supprimer l'email de l'annonce », décision 2026-12-19-telephone-sans-email).
                ? $this->contactLines(null, null, null, $callable ? ($offer?->phone ?? $host?->phone) : null, null)
                : $this->contactLines('member', $booking->user, self::memberLink($booking), $callable ? $booking->user?->phone : null, null);
            if (! $revealed) {
                $contact[] = ['key' => 'contact', 'label' => __('offer::booking.lines.contact'), 'value' => __('offer::booking.contact_after_acceptance')];
            }
            $data['booking']['lines'] = $this->afterAddress($data['booking']['lines'], $contact);
            // Acceptée : l'adresse ouvre l'itinéraire (décision 2026-12-02-whatsapp-itineraire).
            if ($revealed) {
                $data['booking']['lines'] = array_map(fn (array $line): array => ($line['key'] ?? null) === 'address' && ! isset($line['link'])
                    ? [...$line, 'link' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode((string) $line['value'])]
                    : $line, $data['booking']['lines']);
            }
        }

        // En tête de page, l'essentiel sans ouvrir « Info » (décision 2026-12-02-recapitulatif-demande) : le statut, le type
        // et les dates, puis les voyageurs et le prix à l'unité ; pour les deux parties.
        // Le statut seul (décision 2026-12-04-encadre-statut-seul) : les dates, les voyageurs et le prix sont dans « Info ».
        if ($booking !== null && ($mine || $hosting)) {
            // Annulée tardivement, ou par l'annonceur : la pastille le dit, l'app n'affichant pas le nom des étapes (contrat
            // 2026-12-25-annulation-tardive).
            $tag = $booking->statusTag();
            $data['boxes'] = StatusBox::prepend([...$tag, 'label' => $booking->cancellationNote() ?? $tag['label']], $data['boxes'] ?? []);
        }

        // Les boutons : « Écrire » seulement (décision 2026-12-07-page-demande).
        $data['link'] = null;
        $data['link_label'] = null;
        unset($data['secondary_link'], $data['secondary_link_label']);
        $menu = [];

        // La discussion ne garde que « Écrire » : les décisions se prennent sur la page de la demande, ouverte par
        // « Voir la demande » du menu ⋮ (décision 2026-12-07-page-demande).
        // Terminée : plus d'« Écrire » (décision 2026-12-08-notification-terminee-sans-ecrire).
        if ($booking !== null && ($mine || $hosting) && ! $booking->isCompleted()) {
            $data['link'] = BookingMessageForm::link($booking);
            $data['link_label'] = __('offer::booking.message.write');
            $menu[] = ['key' => 'booking', 'label' => (string) __('offer::booking.space.open'), 'link' => BookingSpaceMenu::link($booking), 'record' => null, 'empty' => null];
        }
        // Plus d'encadré « Votre avis » dans le fil, ni chez le propriétaire ni chez le membre : les avis sont sur la page de
        // la demande (décision 2026-12-08-fil-sans-avis).

        // Terminée : son avis (décisions 2026-11-22-avis-apres-demande-terminee, 2026-12-02-avis-en-panneau-demande et
        // 2026-12-02-mon-avis-sur-la-demande).
        if ($mine && $booking->isCompleted()) {
            // Son avis pour ce séjour (décision 2026-12-07-avis-par-sejour).
            $review = $booking->offerReview;
            // « Laisser un avis » est sur la page de la demande (décision 2026-12-07-page-demande).
            if ($review !== null && isset($data['booking']['lines']) && is_array($data['booking']['lines'])) {
                $rating = Number::format((float) $review->rating, maxPrecision: 1, locale: app()->getLocale());
                $data['booking']['lines'][] = [
                    'key' => 'review',
                    'label' => __('offer::booking.lines.review'),
                    // La note seule ; le commentaire est dans l'encadré (décision 2026-12-02-info-avis-note-seule).
                    'value' => $rating.' ★',
                ];
            }
        }

        // En tête de « Info », la ligne « Offre » vers sa fiche (décision 2026-12-06-info-lien-offre-partout).
        if ($booking !== null && isset($data['booking']['lines']) && is_array($data['booking']['lines'])) {
            $data['booking']['lines'] = OfferInfoLine::prepend($data['booking']['lines'], $booking->offer, $reader);
        }

        // Pas de menu ⋮ sur la page d'une notification de demande (décision 2026-12-08-notification-demande-sans-menu).
        $data['menu'] = $booking !== null ? [] : [...($data['menu'] ?? []), ...$menu];

        return $data;
    }

    /**
     * La page du client ; suspendu ou supprimé, `null`, sauf pendant un séjour : son panneau, avec cette réservation qui l'ouvre
     * (décision 2026-12-22-membre-suspendu-sans-lien-profil).
     */
    private static function memberLink(Booking $booking): ?string
    {
        $guest = $booking->user;
        if ($guest === null || ! $booking->opensMember($guest)) {
            return null;
        }

        return '/members/'.$guest->getKey().(! $guest->hasPage() ? '?booking='.$booking->getKey() : '');
    }

    /**
     * Le nom (avec le lien de sa page, si `$role` est donné), le téléphone et l'e-mail ; une ligne sans valeur
     * est omise. Le téléphone et l'e-mail sont affichés masqués, leur lien (`tel:`, `mailto:`) garde la vraie valeur
     * pour appeler ou écrire (décision 2026-11-27-email-telephone-masques).
     *
     * @return list<array{key: string, label: string, value: string, link?: string}>
     */
    private function contactLines(?string $role, ?User $person, ?string $link, ?string $phone, ?string $email): array
    {
        $line = fn (string $key, ?string $value, ?string $link = null): ?array => $value === null || $value === ''
            ? null
            : ['key' => $key, 'label' => __('offer::booking.lines.'.$key), 'value' => $value, ...($link === null ? [] : ['link' => $link])];

        return array_values(array_filter([
            $role === null || $person === null ? null : $line($role, (string) $person->display_name, $link),
            $phone === null || $phone === '' ? null : $line('phone', Masks::phone($phone), 'tel:'.$phone),
            // Écrire sur WhatsApp au même numéro (décision 2026-12-02-whatsapp-itineraire).
            $phone === null || $phone === '' || preg_replace('/\D/', '', $phone) === '' ? null : $line('whatsapp', __('offer::booking.lines.whatsapp_write'), 'https://wa.me/'.preg_replace('/\D/', '', $phone)),
            $email === null || $email === '' ? null : $line('email', Masks::email($email), 'mailto:'.$email),
        ]));
    }

    /**
     * Place `$contact` juste après l'adresse ; sans adresse, en tête.
     *
     * @param  list<array<string, mixed>>  $lines
     * @param  list<array<string, mixed>>  $contact
     * @return list<array<string, mixed>>
     */
    private function afterAddress(array $lines, array $contact): array
    {
        // Après l'adresse ; sans adresse, après les dates (décision
        // 2026-11-22-detail-lignes-titre-dates-adresse).
        $at = 0;
        foreach ($lines as $index => $line) {
            if (in_array($line['key'] ?? null, ['arrival', 'departure', 'visit', 'address'], true)) {
                $at = $index + 1;
            }
        }

        return [...array_slice($lines, 0, $at), ...$contact, ...array_slice($lines, $at)];
    }
}
