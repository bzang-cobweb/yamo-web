<?php

namespace Modules\Offer\Support;

use App\Models\Setting;
use App\Support\MediaUrl;
use Bza\Form\Support\DisplayTime;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;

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

    /** Le titre de l'offre, en titre du formulaire. */
    public static function title(Booking $booking): string
    {
        return (string) $booking->offer?->getTranslation('title', app()->getLocale());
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
