<?php

namespace Modules\Offer\Services;

use App\Support\MediaUrl;
use Bza\Form\Support\ShortCount;
use Modules\Auth\Models\User;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Auth\Support\PrivacySettings;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Lists\MemberAdvertiserReviewListing;
use Modules\Offer\Lists\MemberClientReviewListing;
use Modules\Offer\Lists\MemberOffersListing;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Support\MissedBookings;

/**
 * La page publique d'un membre, vue par un autre compte (décision
 * 2026-11-19-page-membre) :
 * - sa photo, son nom, « Membre depuis » ;
 * - sa présentation ;
 * - sa ville et son nombre de séjours acceptés ;
 * - ses biens, en carrousel (décision 2026-12-07-afficher-mes-biens).
 *
 * Jamais son e-mail ni son adresse précise ; son téléphone, à l'autre partie d'une réservation acceptée seulement.
 */
class MemberProfile
{
    /** Ouvert comme client d'une réservation : sa seule note comme client. */
    public const ROLE_CLIENT = 'client';

    /** Ouvert comme annonceur d'une réservation : sa seule note comme annonceur. */
    public const ROLE_ADVERTISER = 'advertiser';

    /**
     * @return array{title: string, name: string, initials: string, photo: string|null, since: null, description: string|null, facts: list<array{label: string, value: string}>, offers: array{title: string, link: string|null, items: list<array<string, mixed>>}|null}
     */
    public function show(User $member, string $locale, ?User $viewer = null, ?Booking $booking = null): array
    {
        $role = self::roleIn($member, $booking);
        // « Depuis » en première ligne, le mois court et l'année (« déc. 2026 ») ; plus sous son nom (décision
        // 2026-12-07-page-membre-depuis).
        $facts = $member->created_at === null ? [] : [['label' => __('offer::member.since_label', [], $locale), 'value' => $member->created_at->copy()->locale($locale)->isoFormat('MMM YYYY')]];
        // Sa ville et son pays : ceux de sa résidence (décision 2026-12-07-pays-region-de-la-residence).
        // Seulement s'il le veut (« ces réglages doivent concerner le profil pas les avis », décision 2026-12-19-lieu-sur-le-profil).
        $residence = $member->privacySettings()[PrivacySettings::SHOW_LOCATION] ? $member->residenceAddress() : null;
        $city = trim((string) $residence?->city);
        $city = $city === '' ? null : $city;
        if ($city !== null) {
            $facts[] = ['label' => __('offer::member.city', [], $locale), 'value' => $city];
        }
        // Son pays, puis s'il est identifié, comme « Publié par » sur la fiche (décision 2026-12-07-page-membre-identifie-pays).
        $country = trim((string) $residence?->country?->getTranslation('name', $locale));
        if ($country !== '') {
            $facts[] = ['label' => __('offer::member.country', [], $locale), 'value' => $country];
        }
        // Son année de naissance, s'il le veut, jamais la date entière (décision 2026-12-19-annee-de-naissance-sur-le-profil).
        if ($member->privacySettings()[PrivacySettings::SHOW_BIRTH_YEAR] && $member->birth_date !== null) {
            $facts[] = ['label' => __('offer::member.birth_year', [], $locale), 'value' => (string) $member->birth_date->year];
        }
        $facts[] = ['label' => __('offer::member.stays', [], $locale), 'value' => (string) $this->stays($member)];
        // Ses deux notes, chacune s'il en a (décision 2026-12-07-noter-le-membre) : comme voyageur, celles des
        // propriétaires ; comme propriétaire, la moyenne des avis sur ses offres.
        $guest = self::guestRating($member);
        // Ouvert avec un rôle (« Client », « Annonceur » d'une réservation) : la seule note de ce rôle (« afficher seulement
        // la note du rôle », décision 2026-12-19-panneau-membre-note-du-role).
        if ((int) ($guest->total ?? 0) > 0 && $role !== self::ROLE_ADVERTISER) {
            $facts[] = ['label' => __('offer::member.guest_rating', [], $locale), 'value' => self::rating((float) $guest->average, (int) $guest->total, $locale), ...$this->reviewsLink(MemberClientReviewListing::name(), $member)];
        }
        $host = self::hostRating($member);
        if ((int) ($host->total ?? 0) > 0 && $role !== self::ROLE_CLIENT) {
            $facts[] = ['label' => __('offer::member.host_rating', [], $locale), 'value' => self::rating((float) $host->average, (int) $host->total, $locale), ...$this->reviewsLink(MemberAdvertiserReviewListing::name(), $member)];
        }
        // Ses absences, depuis une réservation entre les deux seulement (contrat 2026-12-26-absences-visibles).
        $facts = [...$facts, ...MissedBookings::facts($member, $booking, $locale)];
        $facts[] = ['label' => __('offer::offer.publisher.identified', [], $locale), 'value' => __($member->isIdentified() ? 'offer::offer.publisher.yes' : 'offer::offer.publisher.no', [], $locale)];
        $facts = [...$facts, ...$this->phone($member, $booking, $locale)];
        // Cachée s'il ne veut pas la montrer (décision 2026-12-07-afficher-ma-description).
        $description = $member->privacySettings()[PrivacySettings::SHOW_DESCRIPTION] ? trim((string) $member->description) : '';

        return [
            // Sans titre, donc sans bordure (« page de profil enlever le titre et donc la bordure », décision
            // 2026-12-19-profil-sans-titre).
            'title' => '',
            'name' => (string) $member->display_name,
            'initials' => (string) $member->initials,
            'photo' => MediaUrl::onRequestHost($member->publicAvatarUrl('detail')),
            // Plus sous son nom : en ligne « Depuis » (décision 2026-12-07-page-membre-depuis).
            'since' => null,
            'description' => $description === '' ? null : $description,
            'facts' => $facts,
            // Ses 10 biens les plus récents ; la flèche ouvre la liste entière s'il en a plus.
            'offers' => (new MemberOffersListing($viewer))->carousel($member),
        ];
    }

    /**
     * Sa note mène à ses avis de ce type, dans un panneau (« plutôt mettre un lien sur la note de chaque type », décision
     * 2026-12-19-profil-notes-vers-les-avis) ; `link` reste pour une app plus ancienne.
     *
     * @return array{link: string, list: string, filter: array<string, string>, opens_in: string}
     */
    private function reviewsLink(string $list, User $member): array
    {
        return ['link' => '/lists/'.$list, 'list' => $list, 'filter' => ['member' => (string) $member->getKey()], 'opens_in' => 'sheet'];
    }

    /**
     * Le profil d'un membre qui le cache à `$viewer` (sa « Visibilité du profil ») : le minimum, ce que montre déjà la
     * fiche de ses annonces — son nom, sa photo publique, depuis quand il est membre, s'il est identifié ; ni
     * présentation, ni ville, ni séjours, ni notes, ni biens (« même si l'annonceur a choisi de cacher son profil ouvrir
     * quand même le profil avec le minimum d'info », décision 2026-12-19-profil-minimal).
     *
     * @return array{title: string, name: string, initials: string, photo: string|null, since: null, description: null, facts: list<array{label: string, value: string}>, offers: null}
     */
    public function minimal(User $member, string $locale, ?User $viewer = null, ?Booking $booking = null): array
    {
        $facts = $member->created_at === null ? [] : [['label' => __('offer::member.since_label', [], $locale), 'value' => $member->created_at->copy()->locale($locale)->isoFormat('MMM YYYY')]];
        $facts[] = ['label' => __('offer::offer.publisher.identified', [], $locale), 'value' => __($member->isIdentified() ? 'offer::offer.publisher.yes' : 'offer::offer.publisher.no', [], $locale)];
        // Son téléphone, même caché : ouvert depuis une réservation acceptée entre eux.
        $facts = [...$facts, ...$this->phone($member, $booking, $locale)];

        return [
            // Sans titre, donc sans bordure (« page de profil enlever le titre et donc la bordure », décision
            // 2026-12-19-profil-sans-titre).
            'title' => '',
            'name' => (string) $member->display_name,
            'initials' => (string) $member->initials,
            'photo' => MediaUrl::onRequestHost($member->publicAvatarUrl('detail')),
            'since' => null,
            'description' => null,
            'facts' => $facts,
            'offers' => null,
        ];
    }

    /** Son rôle dans `$booking` : l'annonceur s'il publie son annonce, sinon le client ; sans réservation, `null`. */
    private static function roleIn(User $member, ?Booking $booking): ?string
    {
        if ($booking === null) {
            return null;
        }

        return (int) $booking->host_id === (int) $member->getKey() ? self::ROLE_ADVERTISER : self::ROLE_CLIENT;
    }

    /**
     * Son téléphone, seulement dans le panneau ouvert par « Client » ou « Annonceur » de la page de `$booking`, et
     * seulement une fois cette réservation-là acceptée (« je vois l'adresse et le téléphone alors que la réservation n'est
     * pas encore acceptée », décision 2026-12-19-telephone-de-cette-reservation) : l'annonceur, celui de son annonce,
     * sinon celui de son compte ; le client, celui de son compte. En entier, au format international ; le toucher appelle
     * ce numéro. Jamais son e-mail, jamais sur sa page ouverte ailleurs.
     *
     * @return list<array{label: string, value: string, link: string}>
     */
    private function phone(User $member, ?Booking $booking, string $locale): array
    {
        if ($booking === null || ! $booking->isAccepted()) {
            return [];
        }
        $phone = (string) ((int) $booking->user_id === (int) $member->getKey() ? $member->phone : ($booking->offer?->phone ?? $member->phone));
        if ($phone === '') {
            return [];
        }

        return [['label' => __('offer::member.phone', [], $locale), 'value' => PhoneNumbers::international($phone), 'link' => 'tel:'.$phone]];
    }

    /**
     * L'autre partie de `$booking` en une ligne, sous son nom, pour lui répondre ou pour un avis (décisions
     * 2026-12-10-repondre-profil-client et 2026-12-22-entete-a-gauche) : la note de son rôle s'il en a, « Identifié » s'il
     * l'est, depuis quand il est membre — « Note 4,3 (1) · Identifié · Membre depuis nov. 2026 » ;
     * sans note, rien. Pas le nombre de ses séjours : il est dans son panneau.
     */
    public function summary(User $member, string $locale, ?Booking $booking = null): string
    {
        $advertiser = self::roleIn($member, $booking) === self::ROLE_ADVERTISER;
        $rating = $advertiser ? self::hostRating($member) : self::guestRating($member);

        return implode(' · ', array_filter([
            // « Note 5 (1) » : ni le rôle, ni une décimale nulle (demande du 2026-12-22) ; sans note, rien (décision
            // 2026-12-26-sans-note-rien).
            (int) ($rating->total ?? 0) > 0 ? __('offer::member.summary_rating', ['rating' => preg_replace('/[.,]0(?= \()/', '', self::rating((float) $rating->average, (int) $rating->total, $locale))], $locale) : null,
            $member->isIdentified() ? __('offer::member.summary_identified', [], $locale) : null,
            self::since($member, $locale),
        ]));
    }

    /** « Membre depuis nov. 2026 » ; `null` sans date. */
    public static function since(User $member, string $locale): ?string
    {
        return $member->created_at === null ? null : (string) __('offer::member.summary_since', ['date' => $member->created_at->copy()->locale($locale)->isoFormat('MMM YYYY')], $locale);
    }

    /** Sa moyenne et le nombre de ses notes comme client : celles, lisibles, des annonceurs. */
    private static function guestRating(User $member): ?object
    {
        return GuestReview::query()->revealed()->whereIn('booking_id', Booking::query()->select('id')->where('user_id', $member->getKey()))->toBase()->selectRaw('avg(rating) as average, count(*) as total')->first();
    }

    /** Sa moyenne et le nombre de ses notes comme annonceur : les avis lisibles sur ses annonces. */
    private static function hostRating(User $member): ?object
    {
        return OfferReview::query()->revealed()->whereIn('booking_id', Booking::query()->select('id')->where('host_id', $member->getKey()))->toBase()->selectRaw('avg(rating) as average, count(*) as total')->first();
    }

    /** « 4,8 (12) » : la moyenne au dixième, avec la virgule sauf en anglais, et le nombre de notes. */
    /** « 4,8 (2) » : sa note moyenne et le nombre d'avis, le même sur sa page et en tête de ses avis. */
    public static function rating(float $average, int $count, string $locale): string
    {
        return number_format(round($average, 1), 1, $locale === 'en' ? '.' : ',', '').' ('.ShortCount::format($count, $locale).')';
    }

    /** Ses séjours acceptés ou terminés, comme voyageur. */
    private function stays(User $member): int
    {
        return Booking::query()
            ->where('user_id', $member->getKey())
            ->where('type', BookingTypeEnum::STAY)
            ->whereIn('status', BookingStatusEnum::held())
            ->count();
    }
}
