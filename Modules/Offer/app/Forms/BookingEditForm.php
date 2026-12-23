<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Notifications\BookingNotification;

/**
 * Modifier sa demande tant qu'elle est en attente (décision 2026-11-21-modifier-reservation) :
 * les champs de la demande (`OfferBookingForm`), déjà remplis, `?record=` étant l'identifiant de
 * la demande. Envoyé à `PUT /api/v1/bookings/{booking}`.
 */
class BookingEditForm extends OfferBookingForm
{
    public static function name(): string
    {
        return 'offer.booking.edit';
    }

    public function forRecord(string $key): static
    {
        $booking = Booking::query()->with(['offer', 'host'])->whereKey($key)->first() ?? abort(404);
        Gate::forUser($this->user)->authorize('edit', $booking);
        $this->editing = $booking;
        $this->offer = $booking->offer;

        return $this;
    }

    /**
     * Les champs de la demande, remplis de ses valeurs.
     */
    public function fields(): array
    {
        $booking = $this->editing;
        if ($booking === null) {
            return parent::fields();
        }

        $values = [
            'check_in' => $booking->check_in->toDateString(),
            'check_out' => $booking->check_out?->toDateString(),
            'guests' => $booking->guests === null ? null : (string) $booking->guests,
            'message' => $booking->message,
        ];

        return array_map(fn (Field $field): Field => array_key_exists($field->name, $values) ? $field->default($values[$field->name]) : $field, parent::fields());
    }

    /**
     * Le titre de l'offre, en titre du formulaire, centré (décision 2026-12-10-modifier-reservation-titre).
     */
    public function title(): ?string
    {
        // Le titre de l'offre est sous celui de la barre : pas de titre (décision 2026-12-17-accepter-refuser-titre-type-offre).
        return $this->offer === null
            ? __('offer::booking.form.edit_title', ['request' => BookingNotification::requestLabel($this->editing?->type)])
            : null;
    }

    /** « Visite », « Séjour » : ce qu'on modifie (décision 2026-12-17-accepter-refuser-titre-type-offre). */
    public function navigationTitle(): ?string
    {
        return $this->editing?->type->label();
    }

    /** Sous le titre de la barre, le titre de l'offre (décision 2026-12-17-accepter-refuser-titre-type-offre). */
    public function navigationSubtitle(): ?string
    {
        $title = $this->offer === null ? '' : trim(OfferCardTitle::of($this->offer, app()->getLocale())[0]);

        return $title === '' ? null : $title;
    }

    /** Le texte à gauche (décision 2026-12-17-annuler-modifier-a-gauche). */
    public function titleAlign(): string
    {
        return 'start';
    }

    public function subtitle(): ?string
    {
        return null;
    }

    /** « Enregistrer », pas « Envoyer la demande » (décision 2026-11-21-modifier-reservation). */
    public function submitLabel(): string
    {
        return __('offer::booking.form.save');
    }

    /** Dans un panneau, à la hauteur du formulaire (décision 2026-12-01-panneau-hauteur-servie). */
    public function fitsContent(): bool
    {
        return true;
    }

    public function submission(): ?Submission
    {
        return $this->editing === null ? null : Submission::toRoute(
            'api.v1.bookings.update',
            SuccessAction::BACK,
            __('offer::booking.form.updated', ['request' => BookingNotification::requestLabel($this->editing->type)]),
            parameters: ['booking' => $this->editing->getKey()],
        );
    }
}
