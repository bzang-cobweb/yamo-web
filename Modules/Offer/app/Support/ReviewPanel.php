<?php

namespace Modules\Offer\Support;

use App\Support\MediaUrl;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\DisplayTime;
use Bza\Form\Support\FormAction;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Offer\Forms\GuestReviewDeleteForm;
use Modules\Offer\Forms\ReviewDeleteForm;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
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
            'photo' => MediaUrl::onRequestHost($booking->photoUrl()),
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

    /**
     * Le client à qui l'annonceur répond : sa ligne, puis ses absences s'il en a à montrer (contrat 2026-12-26-absences-visibles).
     *
     * @return array{name: string, initials: string, photo: string|null, online: bool, subtitle: string|null}|null
     */
    public static function answeredAvatar(?Booking $booking): ?array
    {
        if ($booking?->user === null) {
            return null;
        }
        $avatar = self::personAvatar($booking, $booking->user);

        return [...$avatar, 'subtitle' => implode("\n", array_filter([$avatar['subtitle'], MissedBookings::sentence($booking->user, host: false, type: $booking->type)])) ?: null];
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
        return OfferCardTitle::of($booking->listing(), app()->getLocale())[0];
    }

    /** Sous le titre : le séjour, sans le titre composé (décision 2026-12-10-avis-panneaux-sans-titre-compose). */
    public static function lines(Booking $booking): string
    {
        return self::stay($booking);
    }

    /**
     * Sous le client d'une réservation à accepter ou refuser, à gauche : les dates, puis pour un séjour « 2 voyageurs · 3 jours »,
     * sans le total (décision 2026-12-26-repondre-voyageurs-et-jours).
     */
    public static function answerLines(Booking $booking): string
    {
        $days = $booking->days();
        $summary = $days === null ? '' : implode(' · ', array_filter([
            $booking->guests === null ? null : trans_choice('offer::booking.list.guests_count', $booking->guests, ['count' => $booking->guests]),
            trans_choice('offer::booking.notify.days', $days, ['count' => $days]),
        ]));

        return implode("\n", array_filter([self::lines($booking), $summary]));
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
        $owner = $user !== null && (int) $booking->host_id === (int) $user->getAuthIdentifier();
        $review = $owner ? $booking->guestReview : $booking->offerReview;

        return (string) __('offer::'.($owner ? 'guest_review' : 'review').'.'.($review === null ? 'create_title' : 'edit_title'));
    }

    /** « Séjour du 1 déc. 2026 au 4 déc. 2026 ». */
    public static function stay(Booking $booking): string
    {
        return $booking->type->label().' '.$booking->period(app()->getLocale());
    }

    /**
     * La règle, sous l'en-tête des formulaires (pas sur un avis figé, décision 2026-12-10-avis-photo-et-regle) : jusqu'à quand il
     * se donne et se modifie, le même jour pour les deux ; l'autre a déjà donné le sien : envoyé, il ne se modifiera plus.
     */
    public static function rule(Booking $booking, bool $owner): string
    {
        $rule = $booking->givenReview(! $owner) !== null ? 'last' : 'until';

        return (string) __('offer::review.rule.'.$rule, ['date' => DisplayTime::day($booking->reviewDeadline()->toDateString(), 'll', app()->getLocale())]);
    }

    /**
     * « Supprimer », en rouge, au centre, sous son avis, vers son formulaire : le client ou l'annonceur, tant que l'autre n'a pas
     * donné le sien, délai passé ou non (décisions 2027-01-01-avis-depuis-la-reservation et 2027-01-01-annonceur-supprime-son-avis).
     *
     * @return list<FormAction>
     */
    public static function deleteAction(Booking $booking, ?Authenticatable $user): array
    {
        $owner = $user !== null && (int) $booking->host_id === (int) $user->getAuthIdentifier();
        if ($user === null || Gate::forUser($user)->denies($owner ? 'deleteGuestReview' : 'deleteReview', $booking)) {
            return [];
        }

        return [
            FormAction::link((string) __('offer::review.delete'))
                ->key('delete-review')
                ->centered()
                ->destructive()
                ->form($owner ? GuestReviewDeleteForm::name() : ReviewDeleteForm::name(), ['record' => (string) $booking->getKey()], AppScreen::SHEET),
        ];
    }

    /** Le message une fois l'avis envoyé : public, si l'autre a donné le sien ; sinon, quand il le sera. */
    public static function saved(Booking $booking, bool $owner): string
    {
        if ($booking->givenReview(! $owner) !== null) {
            return (string) __('offer::review.saved');
        }

        return (string) __('offer::review.saved_pending', ['date' => DisplayTime::day($booking->reviewDeadline()->toDateString(), 'll', app()->getLocale())]);
    }
}
