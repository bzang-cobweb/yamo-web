<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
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
        $booking = Booking::query()->with('offer.user')->whereKey($key)->first() ?? abort(404);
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
     * « Modifier la demande de séjour » ou « de visite », en titre du formulaire, centré (décision
     * 2026-12-08-modifier-proprietaire-titre).
     */
    public function title(): ?string
    {
        return __('offer::booking.form.edit_title', ['request' => BookingNotification::requestLabel($this->editing?->type)]);
    }

    /** Le propriétaire de l'offre, dans la barre du panneau ; à défaut, le titre du formulaire. */
    public function navigationTitle(): ?string
    {
        $name = (string) $this->offer?->user?->display_name;

        return $name !== '' ? $name : $this->title();
    }

    /** Le titre centré. */
    public function titleAlign(): string
    {
        return 'center';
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
