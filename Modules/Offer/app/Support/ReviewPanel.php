<?php

namespace Modules\Offer\Support;

use App\Models\Setting;
use App\Support\MediaUrl;
use Bza\Form\Support\DisplayTime;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Models\User;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Services\MemberProfile;

/**
 * L'en-tête et la règle des panneaux de son avis (« Donner / Laisser / Modifier votre avis », « Votre avis »), où qu'ils
 * s'ouvrent : la photo de l'offre, ronde, le titre et le séjour dessous ; une ligne qui dit jusqu'à quand il se modifie
 * (décision 2026-12-10-avis-photo-et-regle, comme les plateformes de location).
 */
final class ReviewPanel
{
    /**
     * La photo de l'offre, seule, en tête ; son titre et le séjour sont le titre et le sous-titre du formulaire (décision
     * 2026-12-10-avis-photo-et-regle).
     *
     * @return array{name: string, initials: string, photo: string|null, online: bool, shape: string}
     */
    public static function avatar(Booking $booking): array
    {
        return [
            'name' => '',
            'initials' => '',
            'photo' => $booking->offer === null ? null : MediaUrl::onRequestHost($booking->offer->photoUrl('list')),
            'online' => false,
            // En rectangle aux coins arrondis, pas en rond (demande de l'humain du 2026-12-10).
            'shape' => 'rounded',
        ];
    }

    /**
     * Une personne en tête, centrée : sa photo ronde (selon sa confidentialité), son nom et sa ligne (sa note, s'il est
     * identifié, depuis quand) ; le séjour est le sous-titre du formulaire, à gauche (décision
     * 2026-12-22-entete-a-gauche). Le client à qui l'on répond, l'auteur de l'avis de l'autre partie, ou le voyageur que
     * l'hôte note ou invite (décision 2026-12-10-avis-hote-voyageur). Le titre de l'offre est
     * sous la barre (`navigationSubtitle`, décision 2026-12-18-avis-titre-annonce-sous-la-barre).
     *
     * @return array{name: string, initials: string, photo: string|null, online: bool, subtitle: string|null}
     */
    public static function personAvatar(Booking $booking, User $person): array
    {
        return [
            'name' => (string) $person->display_name,
            'initials' => '',
            'photo' => MediaUrl::onRequestHost($person->publicAvatarUrl('list')),
            'online' => (bool) $person->is_online,
            'subtitle' => app(MemberProfile::class)->summary($person, app()->getLocale(), $booking) ?: null,
        ];
    }

    /** Sous le titre de la barre, le titre de l'offre (décision 2026-12-18-avis-titre-annonce-sous-la-barre). */
    public static function navigationSubtitle(?Booking $booking): ?string
    {
        $title = $booking === null ? '' : trim(self::title($booking));

        return $title === '' ? null : $title;
    }

    /** Le titre saisi de l'offre, en titre (décision 2026-12-10-avis-titre-compose). */
    public static function title(Booking $booking): string
    {
        return $booking->offer === null ? '' : OfferCardTitle::of($booking->offer, app()->getLocale())[0];
    }

    /** Sous le titre : le séjour, sans le titre composé (décision 2026-12-10-avis-panneaux-sans-titre-compose). */
    public static function lines(Booking $booking): string
    {
        return self::stay($booking);
    }

    /** Sous le client d'une demande à accepter ou refuser, à gauche : les dates, puis les voyageurs et le total (décision 2026-12-10-repondre-voyageurs-total). */
    public static function answerLines(Booking $booking): string
    {
        return implode("\n", array_filter([self::lines($booking), $booking->answerSummary(app()->getLocale())]));
    }

    /**
     * Le titre du panneau : l'action, « Donner votre avis » (« Laisser votre avis » pour l'hôte), « Modifier votre avis »,
     * ou « Votre avis » en lecture (décision 2026-12-10-avis-photo-et-regle) ; le même depuis « Avis » et depuis la page.
     */
    public static function panelTitle(Booking $booking, ?Authenticatable $user, bool $readOnly = false): string
    {
        if ($readOnly) {
            return (string) __('offer::review.show.mine');
        }
        $owner = $user !== null && (int) $booking->offer?->user_id === (int) $user->getAuthIdentifier();
        $review = $owner ? $booking->guestReview : $booking->offerReview;

        return (string) __('offer::'.($owner ? 'guest_review' : 'review').'.'.($review === null ? 'create_title' : 'edit_title'));
    }

    /** « Séjour du 1 déc. 2026 au 4 déc. 2026 ». */
    public static function stay(Booking $booking): string
    {
        return $booking->type->label().' '.$booking->period(app()->getLocale());
    }

    /**
     * La règle, sous l'en-tête des formulaires (pas sur un avis figé, décision 2026-12-10-avis-photo-et-regle) : le membre,
     * jusqu'à quand il se modifie (le délai du back-office, ou l'avis du propriétaire qui fige les deux) ; le
     * propriétaire, qu'il ne se modifiera plus (le sien fige les deux).
     */
    public static function rule(OfferReview|GuestReview|null $review, bool $owner): string
    {
        if ($owner) {
            return (string) __('offer::review.rule.owner');
        }
        if ($review === null) {
            return trans_choice('offer::review.rule.create', $days = Setting::reviewEditDays(), ['count' => $days]);
        }

        return (string) __('offer::review.rule.until', [
            'date' => DisplayTime::date($review->created_at->copy()->addDays(Setting::reviewEditDays()), 'll', app()->getLocale()),
        ]);
    }
}
