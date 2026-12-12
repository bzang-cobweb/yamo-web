<?php

namespace Modules\Offer\Services;

use App\Support\MediaUrl;
use Modules\Auth\Models\User;
use Modules\Auth\Support\PrivacySettings;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Lists\MemberOffersListing;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;

/**
 * La page publique d'un membre, vue par un autre compte (décision
 * 2026-11-19-page-membre) :
 * - sa photo, son nom, « Membre depuis » ;
 * - sa présentation ;
 * - sa ville et son nombre de séjours acceptés ;
 * - ses biens, en carrousel (décision 2026-12-07-afficher-mes-biens).
 *
 * Jamais son e-mail, son téléphone ni son adresse précise.
 */
class MemberProfile
{
    /**
     * @return array{title: string, name: string, initials: string, photo: string|null, since: null, description: string|null, facts: list<array{label: string, value: string}>, offers: array{title: string, link: string|null, items: list<array<string, mixed>>}|null}
     */
    public function show(User $member, string $locale, ?User $viewer = null): array
    {
        // « Depuis » en première ligne, le mois court et l'année (« déc. 2026 ») ; plus sous son nom (décision
        // 2026-12-07-page-membre-depuis).
        $facts = $member->created_at === null ? [] : [['label' => __('offer::member.since_label', [], $locale), 'value' => $member->created_at->copy()->locale($locale)->isoFormat('MMM YYYY')]];
        // Sa ville et son pays : ceux de sa résidence (décision 2026-12-07-pays-region-de-la-residence).
        $residence = $member->residenceAddress();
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
        $facts[] = ['label' => __('offer::member.stays', [], $locale), 'value' => (string) $this->stays($member)];
        // Ses deux notes, chacune s'il en a (décision 2026-12-07-noter-le-membre) : comme voyageur, celles des
        // propriétaires ; comme propriétaire, la moyenne des avis sur ses offres.
        $guest = GuestReview::query()->revealed()->whereIn('booking_id', Booking::query()->select('id')->where('user_id', $member->getKey()))->toBase()->selectRaw('avg(rating) as average, count(*) as total')->first();
        if ((int) ($guest->total ?? 0) > 0) {
            $facts[] = ['label' => __('offer::member.guest_rating', [], $locale), 'value' => $this->rating((float) $guest->average, (int) $guest->total, $locale)];
        }
        $host = OfferReview::query()->revealed()->whereIn('booking_id', Booking::query()->select('id')->whereIn('offer_id', Offer::query()->select('id')->where('user_id', $member->getKey())))->toBase()->selectRaw('avg(rating) as average, count(*) as total')->first();
        if ((int) ($host->total ?? 0) > 0) {
            $facts[] = ['label' => __('offer::member.host_rating', [], $locale), 'value' => $this->rating((float) $host->average, (int) $host->total, $locale)];
        }
        $facts[] = ['label' => __('offer::offer.publisher.identified', [], $locale), 'value' => __($member->isIdentified() ? 'offer::offer.publisher.yes' : 'offer::offer.publisher.no', [], $locale)];
        // Cachée s'il ne veut pas la montrer (décision 2026-12-07-afficher-ma-description).
        $description = $member->privacySettings()[PrivacySettings::SHOW_DESCRIPTION] ? trim((string) $member->description) : '';

        return [
            'title' => __('offer::member.title', [], $locale),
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
     * Le client en une ligne, pour lui répondre (décision 2026-12-10-repondre-profil-client) : sa note comme voyageur
     * s'il en a, ses séjours, « Identifié » s'il l'est, depuis quand il est membre — « 4,3 (1) comme voyageur · 6 séjours
     * · Identifié · Membre depuis nov. 2026 ».
     */
    public function summary(User $member, string $locale): string
    {
        $guest = GuestReview::query()->revealed()->whereIn('booking_id', Booking::query()->select('id')->where('user_id', $member->getKey()))->toBase()->selectRaw('avg(rating) as average, count(*) as total')->first();
        $stays = $this->stays($member);

        return implode(' · ', array_filter([
            (int) ($guest->total ?? 0) > 0 ? __('offer::member.summary_rating', ['rating' => $this->rating((float) $guest->average, (int) $guest->total, $locale)], $locale) : null,
            trans_choice('offer::member.summary_stays', $stays, ['count' => $stays], $locale),
            $member->isIdentified() ? __('offer::member.summary_identified', [], $locale) : null,
            $member->created_at === null ? null : __('offer::member.summary_since', ['date' => $member->created_at->copy()->locale($locale)->isoFormat('MMM YYYY')], $locale),
        ]));
    }

    /** « 4,8 (12) » : la moyenne au dixième, avec la virgule sauf en anglais, et le nombre de notes. */
    private function rating(float $average, int $count, string $locale): string
    {
        return number_format(round($average, 1), 1, $locale === 'en' ? '.' : ',', '').' ('.$count.')';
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
