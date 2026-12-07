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
                ->maxLength(Booking::MESSAGE_MAX_LENGTH),
        ];
    }

    /** Le titre saisi du logement, en gras en tête du contenu (décision 2026-11-22-formulaire-logement-en-titre). */
    public function title(): string
    {
        // « Demande de séjour » ou « Demande de visite » ; les dates dessous (décision 2026-12-07-panneau-membre-titre-type).
        return $this->booking === null ? __('offer::booking.profile.refuse_title') : __('offer::booking.notify.card_title.'.$this->booking->type->value);
    }

    /** « Refuser la demande », dans la barre du haut (décision 2026-11-22-formulaire-titre-navigation). */
    public function navigationTitle(): ?string
    {
        // Le membre, dans la barre du panneau (décision 2026-12-07-panneau-membre-titre-type).
        $name = (string) $this->booking?->user?->display_name;

        return $name !== '' ? $name : __('offer::booking.profile.refuse_title');
    }

    /** « Marie Curie · du 3 déc. 2026 au 6 déc. 2026 », en sous-titre (décision 2026-11-22-formulaire-logement-en-titre). */
    public function subtitle(): ?string
    {
        return $this->booking?->period(app()->getLocale());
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
            parameters: ['booking' => $this->booking->getKey()],
        );
    }

    public function submitLabel(): string
    {
        return __('offer::booking.profile.refuse_submit');
    }
}
