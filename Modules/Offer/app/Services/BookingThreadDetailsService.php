<?php

namespace Modules\Offer\Services;

use Illuminate\Support\Number;
use Modules\Auth\Models\User;
use Modules\Auth\Support\Masks;
use Modules\Notification\Support\StatusBox;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Forms\BookingAcceptForm;
use Modules\Offer\Forms\BookingCancelForm;
use Modules\Offer\Forms\BookingEditForm;
use Modules\Offer\Forms\BookingInviteReviewForm;
use Modules\Offer\Forms\BookingRefuseForm;
use Modules\Offer\Forms\BookingReviewGuestForm;
use Modules\Offer\Forms\OfferReviewForm;
use Modules\Offer\Http\Resources\BookingResource;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingMessageReceived;
use Modules\Offer\Notifications\BookingNotification;
use Modules\Offer\Support\BookingCache;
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
            $data['boxes'] = StatusBox::prepend($booking->statusTag(), $data['boxes'] ?? []);
        }

        // Les boutons (décision 2026-12-04-messages-demande) : tant que la demande attend une réponse, la décision en bas
        // (« Accepter » et « Refuser » pour le propriétaire, décision 2026-12-02-repondre-sur-la-demande ; « Modifier » et
        // « Annuler » pour le membre) ; ensuite, « Écrire » en bas, et le reste dans le menu ⋮ (« Annuler », « Laisser un
        // avis », « Inviter à donner un avis »). Ni « Mes réservations » ni « Traiter la demande ».
        $data['link'] = null;
        $data['link_label'] = null;
        unset($data['secondary_link'], $data['secondary_link_label']);
        $menu = [];
        $awaiting = $booking !== null && $booking->isAwaitingAnswer();

        if ($mine && $awaiting) {
            $data['link'] = '/profile/'.BookingEditForm::name().'?record='.$booking->getKey();
            $data['link_label'] = __('offer::booking.form.edit');
            if ($booking->isCancellable()) {
                $data['secondary_link'] = '/profile/'.BookingCancelForm::name().'?record='.$booking->getKey();
                $data['secondary_link_label'] = __('offer::booking.cancel.button');
            }
        } elseif ($hosting && ! $mine && $awaiting) {
            $data['link'] = '/profile/'.BookingAcceptForm::name().'?record='.$booking->getKey();
            $data['link_label'] = __('offer::booking.profile.accept');
            $data['secondary_link'] = '/profile/'.BookingRefuseForm::name().'?record='.$booking->getKey();
            $data['secondary_link_label'] = __('offer::booking.profile.refuse');
        } elseif ($booking !== null && ($mine || $hosting)) {
            $data['link'] = BookingMessageReceived::writeLink($booking);
            $data['link_label'] = __('offer::booking.message.write');
            if ($mine && $booking->isCancellable()) {
                $menu[] = ['key' => 'cancel', 'label' => (string) __('offer::booking.cancel.button'), 'link' => '/profile/'.BookingCancelForm::name().'?record='.$booking->getKey(), 'record' => null, 'empty' => null];
            }
            if ($hosting && ! $mine && $booking->canInviteReview()) {
                $menu[] = ['key' => 'invite_review', 'label' => (string) __('offer::booking.invite_review.button'), 'link' => '/profile/'.BookingInviteReviewForm::name().'?record='.$booking->getKey(), 'record' => null, 'empty' => null];
            }
            // Un séjour terminé, chez le propriétaire : en bouton, « Laisser votre avis », puis « Modifier votre avis » tant
            // qu'il est modifiable ; « Écrire » passe à côté (décision 2026-12-07-avis-proprietaire-page-demande).
            $rating = $booking->guestReview;
            if ($hosting && ! $mine && $booking->type === BookingTypeEnum::STAY && $booking->isCompleted() && ($rating === null || $rating->isEditable())) {
                $data['secondary_link'] = $data['link'];
                $data['secondary_link_label'] = $data['link_label'];
                $data['link'] = '/profile/'.BookingReviewGuestForm::name().'?record='.$booking->getKey();
                $data['link_label'] = (string) __('offer::guest_review.'.($rating === null ? 'button' : 'edit_title'));
            }
            // Son avis donné, sous la conversation, comme celui du membre (décision 2026-12-07-avis-proprietaire-page-demande).
            if ($hosting && ! $mine && $rating !== null) {
                $locale = app()->getLocale();
                $data['boxes'][] = [
                    'title' => (string) __('offer::guest_review.mine'),
                    'rating' => (float) $rating->rating,
                    'rating_text' => Number::format((float) $rating->rating, maxPrecision: 1, locale: $locale),
                    'text' => trim((string) $rating->comment) ?: null,
                    'stamp' => $rating->updated_at?->copy()->locale($locale)->isoFormat('ll'),
                ];
            }
        }

        // Terminée : son avis (décisions 2026-11-22-avis-apres-demande-terminee, 2026-12-02-avis-en-panneau-demande et
        // 2026-12-02-mon-avis-sur-la-demande).
        if ($mine && $booking->isCompleted() && $booking->offer !== null) {
            // Son avis pour ce séjour (décision 2026-12-07-avis-par-sejour).
            $review = $booking->offerReview;
            // Figé après le délai : plus de bouton, l'avis reste dans « Info » (décision 2026-12-02-avis-modifiable-14-jours).
            $editable = $review === null || $review->isEditable();
            // Dans le menu ⋮ : le fil n'attend plus de décision, « Écrire » est en bas (décision 2026-12-04-messages-demande).
            // Un séjour seulement (décision 2026-12-07-avis-sejours-seulement).
            if ($editable && $booking->type === BookingTypeEnum::STAY) {
                $menu[] = ['key' => 'review', 'label' => (string) ($review === null ? __('offer::booking.review_cta') : __('offer::review.edit_title')), 'link' => '/profile/'.OfferReviewForm::name().'?record='.$booking->getKey(), 'record' => null, 'empty' => null];
            }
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

        // En tête de « Info », la ligne « Offre » vers sa fiche (décision 2026-12-06-info-lien-offre-partout).
        if ($booking !== null && isset($data['booking']['lines']) && is_array($data['booking']['lines'])) {
            $data['booking']['lines'] = OfferInfoLine::prepend($data['booking']['lines'], $booking->offer, $reader);
        }

        // Après « Info » dans le menu ⋮.
        $data['menu'] = [...($data['menu'] ?? []), ...$menu];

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
            $role === null || $person === null ? null : $line($role, (string) $person->display_name, '/members/'.$person->getKey()),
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
