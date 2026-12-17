<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Booking;
use Modules\Offer\Notifications\BookingNotification;
use Modules\Offer\Services\MemberProfile;
use Modules\Offer\Support\ReviewPanel;

/**
 * Refuser une demande, depuis sa carte (décision
 * 2026-11-19-contrat-reservations-logements-profil) : `?record=` est la demande. Un
 * message facultatif pour le membre ; la réponse part à
 * `POST /api/v1/bookings/{booking}/answer` (« refuser » déjà choisi).
 */
class BookingRefuseForm extends Form
{
    private ?Booking $booking = null;

    public static function name(): string
    {
        return 'offer.booking.refuse';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function forRecord(string $key): static
    {
        $booking = Booking::query()->with(['offer', 'user'])->whereKey($key)->first() ?? abort(404);
        Gate::forUser($this->user)->authorize('answer', $booking);
        $this->booking = $booking;

        return $this;
    }

    public function fields(): array
    {
        return [
            Field::hidden('answer')->default(BookingAnswerForm::REFUSE),
            Field::textarea('refusal_message')
                ->label(__('offer::booking.answer.refusal_message'))
                // Obligatoire (décision 2026-12-10-refuser-visite-titre).
                ->required()
                ->maxLength(Booking::MESSAGE_MAX_LENGTH),
        ];
    }

    /** Pas de titre à part : le client en tête, avec l'offre et les dates (décision 2026-12-10-refuser-visite-titre). */
    public function title(): string
    {
        return $this->booking === null ? __('offer::booking.profile.refuse_title') : '';
    }

    /** L'action dans la barre : « Refuser la visite », « Refuser le séjour » (décision 2026-12-10-refuser-visite-titre). */
    public function navigationTitle(): ?string
    {
        // « Visite », « Séjour » : ce qu'on refuser ; l'action est sur le bouton (décision
        // 2026-12-17-accepter-refuser-titre-type-offre).
        return $this->booking === null ? __('offer::booking.profile.refuse_title') : $this->booking->type->label();
    }

    /** Sous le titre de la barre, le titre de l'offre (décision 2026-12-17-accepter-refuser-titre-type-offre). */
    public function navigationSubtitle(): ?string
    {
        $title = $this->booking === null ? '' : trim(ReviewPanel::title($this->booking));

        return $title === '' ? null : $title;
    }

    /** Le client : sa photo, son nom, puis l'offre et les dates (décision 2026-12-10-refuser-visite-titre). */
    public function avatar(): ?array
    {
        if ($this->booking?->user === null) {
            return null;
        }
        $avatar = ReviewPanel::personAvatar($this->booking, $this->booking->user);
        // Puis les voyageurs et le total (décision 2026-12-10-repondre-voyageurs-total), et le client en une ligne : sa
        // note, ses séjours, s'il est identifié, depuis quand (décision 2026-12-10-repondre-profil-client).
        $locale = app()->getLocale();
        // Le titre de l'offre est sous le titre de la barre : ici, le séjour seul.
        $lines = array_filter([ReviewPanel::lines($this->booking), $this->booking->answerSummary($locale), app(MemberProfile::class)->summary($this->booking->user, $locale)]);

        return [...$avatar, 'subtitle' => implode("\n", $lines)];
    }

    public function subtitle(): ?string
    {
        return null;
    }

    /** Le titre, le sous-titre et la description centrés (décision 2026-11-22-formulaire-logement-en-sous-titre). */
    public function titleAlign(): string
    {
        return 'center';
    }

    /** Dans un panneau, à la hauteur du formulaire (décision 2026-12-01-panneau-hauteur-servie). */
    public function fitsContent(): bool
    {
        return true;
    }

    public function submission(): ?Submission
    {
        return $this->booking === null ? null : Submission::toRoute(
            'api.v1.bookings.answer',
            SuccessAction::BACK,
            __('offer::booking.answer.refused', ['request' => BookingNotification::requestLabel($this->booking?->type)]),
            // Le bouton rouge, comme « Annuler » (décision 2026-12-10-refuser-visite-titre).
            destructive: true,
            parameters: ['booking' => $this->booking->getKey()],
        );
    }

    /** Le verbe et l'objet, comme la barre : « Refuser la visite » (décision 2026-12-10-boutons-verbe). */
    public function submitLabel(): string
    {
        return (string) __('offer::booking.profile.refuse_panel.'.($this->booking?->type->value ?? 'stay'));
    }
}
