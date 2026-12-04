<?php

namespace Modules\Offer\Services;

use Illuminate\Support\Number;
use Modules\Auth\Models\User;
use Modules\Auth\Support\Masks;
use Modules\Offer\Forms\BookingAcceptForm;
use Modules\Offer\Forms\BookingCancelForm;
use Modules\Offer\Forms\BookingEditForm;
use Modules\Offer\Forms\BookingInviteReviewForm;
use Modules\Offer\Forms\BookingRefuseForm;
use Modules\Offer\Forms\OfferReviewForm;
use Modules\Offer\Http\Resources\BookingResource;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingNotification;
use Modules\Offer\Support\BookingCache;
use Modules\Offer\Support\OfferHeading;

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
            $owner = (string) $booking->offer?->user_id === $readerId;
            $data['title'] = $mine ? __('offer::booking.detail.mine') : ($owner ? __('offer::booking.detail.received', ['request' => BookingNotification::requestLabel($booking->type)]) : __('offer::booking.detail_title.'.$booking->type->value));
        }

        // Sous le titre de la barre, le type du fil et celui de la demande : « Réservation · Séjour », « Réservation ·
        // Visite » (décision 2026-12-04-type-sous-le-titre).
        if ($booking !== null) {
            $data['type_label'] = trim(((string) ($data['type_label'] ?? '')).' · '.$booking->type->label(), ' ·');
        }

        // L'en-tête de la page : le nom du logement, en lien vers sa fiche, et son titre composé (« Location meublée ·
        // Studio · Douala »), comme pour une discussion avec l'éditeur (`OfferHeading`) ; la demande n'apporte que ses lignes.
        $heading = OfferHeading::of($booking?->offer, app()->getLocale());
        if ($heading !== null) {
            $data['heading'] = $heading;
        }

        // L'adresse masquée par le propriétaire : pas de ligne « Adresse » pour le demandeur, pas même la ville
        // (décisions 2026-11-21-afficher-adresse et 2026-11-24-adresse-masquee-sans-ville).
        // « Après une demande acceptée » : masquée aussi tant qu'elle ne l'est pas (décision 2026-11-29-consentements).
        $addressHidden = ! $booking?->show_address
            || ($booking->offer?->address_visibility === Offer::ADDRESS_ACCEPTED && ! $booking->isAccepted());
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
        $host = $booking?->offer?->user;
        $hosting = $host !== null && (string) $host->getKey() === $readerId;
        if ($booking !== null && is_array($data['booking']) && ($mine || $hosting)) {
            $offer = $booking->offer;
            // Le téléphone et l'e-mail seulement une fois la demande acceptée ; avant, une ligne le dit (décision
            // 2026-11-29-consentements). Le nom du membre, vers sa page, reste.
            $revealed = $booking->isAccepted();
            $contact = $mine
                ? $this->contactLines(null, null, $revealed ? ($offer?->phone ?? $host?->phone) : null, $revealed ? ($offer?->email ?? $host?->email) : null)
                : $this->contactLines('member', $booking->user, $revealed ? $booking->user?->phone : null, $revealed ? $booking->user?->email : null);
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
            $data['boxes'] = [[
                'position' => 'top',
                'title' => '',
                'tag' => $booking->statusTag(),
                'text' => null,
                // Une note centrée, sans cadre ni fond, comme un message système (décision 2026-12-04-encadre-note-centree).
                'centered' => true,
                'bordered' => false,
                // Collé à la barre du haut, d'un bord à l'autre (décision 2026-12-04-encadre-statut-seul).
                'attached' => true,
                // À la taille de son contenu, sans marge intérieure (décision 2026-12-04-encadre-statut-seul).
                'fit' => true,
                // Sur le fond des bulles (décision 2026-12-04-encadre-statut-seul).
                'filled' => true,
            ], ...($data['boxes'] ?? [])];
        }

        if ($mine && $booking->isCancellable()) {
            $data['secondary_link'] = '/profile/'.BookingCancelForm::name().'?record='.$booking->getKey();
            $data['secondary_link_label'] = __('offer::booking.cancel.button');
        }

        // Le membre qui a fait la demande : pas de bouton « Mes réservations » sur la page de la demande (décision
        // 2026-12-01-detail-demande-sans-mes-reservations) ; seulement « Laisser un avis » ou « Modifier », plus bas.
        if ($mine) {
            $data['link'] = null;
            $data['link_label'] = null;
        }

        // Terminée : « Laisser un avis » ouvre le formulaire d'avis du logement (décision
        // 2026-11-22-avis-apres-demande-terminee), dans un panneau à sa hauteur (décision 2026-12-02-avis-en-panneau-demande) ;
        // l'avis donné, « Modifier mon avis » ouvre le même formulaire, prérempli, et l'avis est dans « Info » (décision
        // 2026-12-02-mon-avis-sur-la-demande).
        if ($mine && $booking->isCompleted() && $booking->offer !== null) {
            $review = $booking->offer->reviews()->where('user_id', $booking->user_id)->first();
            // Figé après le délai : plus de bouton, l'avis reste dans « Info » (décision 2026-12-02-avis-modifiable-14-jours).
            $editable = $review === null || $review->isEditable();
            $data['link'] = $editable ? '/profile/'.OfferReviewForm::name().'?record='.$booking->offer_id : null;
            $data['link_label'] = ! $editable ? null : ($review === null ? __('offer::booking.review_cta') : __('offer::review.edit_title'));
            // Sous la conversation, son avis dans un encadré : titre, étoiles et note, commentaire, date (décision
            // 2026-12-02-avis-encadre-demande).
            if ($review !== null) {
                $locale = app()->getLocale();
                $data['boxes'][] = [
                    'title' => __('offer::booking.lines.review'),
                    'rating' => (float) $review->rating,
                    'rating_text' => Number::format((float) $review->rating, maxPrecision: 1, locale: $locale),
                    'text' => trim((string) $review->comment) ?: null,
                    'stamp' => $review->updated_at?->copy()->locale($locale)->isoFormat('ll'),
                ];
            }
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

        // Le propriétaire répond ici, et seulement ici (décision 2026-12-02-repondre-sur-la-demande) : « Accepter » et
        // « Refuser » ouvrent leur formulaire, tant que la demande attend une réponse ; plus de « Traiter la demande »
        // vers le calendrier. Sinon, pas de bouton.
        if ($hosting && ! $mine) {
            $data['link'] = null;
            $data['link_label'] = null;
            if ($booking->isAwaitingAnswer()) {
                $data['link'] = '/profile/'.BookingAcceptForm::name().'?record='.$booking->getKey();
                $data['link_label'] = __('offer::booking.profile.accept');
                $data['secondary_link'] = '/profile/'.BookingRefuseForm::name().'?record='.$booking->getKey();
                $data['secondary_link_label'] = __('offer::booking.profile.refuse');
            }
        }

        // Terminée, sans avis du membre : « Inviter à donner un avis », à la même place (décision
        // 2026-11-22-inviter-avis-depuis-la-demande).
        if ($hosting && ! $mine && $booking->canInviteReview()) {
            $data['link'] = '/profile/'.BookingInviteReviewForm::name().'?record='.$booking->getKey();
            $data['link_label'] = __('offer::booking.invite_review.button');
        }

        if ($mine && $booking->isAwaitingAnswer()) {
            $data['link'] = '/profile/'.BookingEditForm::name().'?record='.$booking->getKey();
            $data['link_label'] = __('offer::booking.form.edit');
        }

        // Sans bouton principal (plus de « Mes réservations »), « Annuler » le devient : la barre du bas n'existe
        // qu'avec un bouton principal (décision 2026-12-01-detail-demande-sans-mes-reservations).
        if ($mine && $data['link'] === null && isset($data['secondary_link'])) {
            $data['link'] = $data['secondary_link'];
            $data['link_label'] = $data['secondary_link_label'];
            unset($data['secondary_link'], $data['secondary_link_label']);
        }

        return $data;
    }

    /**
     * Le nom (avec le lien de sa page, si `$role` est donné), le téléphone et l'e-mail ; une ligne sans valeur
     * est omise. Le téléphone et l'e-mail sont affichés masqués, leur lien (`tel:`, `mailto:`) garde la vraie valeur
     * pour appeler ou écrire (décision 2026-11-27-email-telephone-masques).
     *
     * @return list<array{key: string, label: string, value: string, link?: string}>
     */
    private function contactLines(?string $role, ?User $person, ?string $phone, ?string $email): array
    {
        $line = fn (string $key, ?string $value, ?string $link = null): ?array => $value === null || $value === ''
            ? null
            : ['key' => $key, 'label' => __('offer::booking.lines.'.$key), 'value' => $value, ...($link === null ? [] : ['link' => $link])];

        return array_values(array_filter([
            $role === null || $person === null ? null : $line($role, (string) $person->full_name, '/members/'.$person->getKey()),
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
