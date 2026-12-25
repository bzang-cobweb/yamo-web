<?php

namespace Modules\Offer\Forms;

use App\Models\Setting;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Notifications\BookingNotification;

/**
 * Annuler depuis la page de la réservation, le client ou l'annonceur (contrat 2026-12-25-annulation-tardive ; décision 2026-11-21-annuler-depuis-le-detail) : les champs
 * de « Modifier la demande », remplis et en lecture seule, sauf le message, vide, joint à
 * l'annulation. Bouton « Confirmer ». Envoyé à `POST /api/v1/bookings/{booking}/cancel`.
 */
class BookingCancelForm extends BookingEditForm
{
    /** Le droit demandé sur la réservation (`BookingPolicy`). */
    protected const ABILITY = 'cancel';

    public static function name(): string
    {
        return 'offer.booking.cancel';
    }

    public function forRecord(string $key): static
    {
        $booking = Booking::query()->with(['offer', 'host'])->whereKey($key)->first() ?? abort(404);
        Gate::forUser($this->user)->authorize(static::ABILITY, $booking);
        $this->editing = $booking;
        $this->offer = $booking->offer;

        return $this;
    }

    /**
     * Le message seul, obligatoire, pour l'autre membre (décision 2026-11-26-annulation-message-obligatoire) ; plus les
     * dates ni les personnes, dites dans le sous-titre (décision 2026-12-08-annuler-proprietaire-titre).
     *
     * @return list<Field>
     */
    public function fields(): array
    {
        return array_values(array_map(
            fn (Field $field): Field => $field->default(null)->label(__('offer::booking.cancel.message'))->placeholder($this->messagePlaceholder())->required(),
            array_filter(parent::fields(), fn (Field $field): bool => $field->name === 'message'),
        ));
    }

    /**
     * Le propriétaire, dans la barre du panneau (décision 2026-12-08-annuler-proprietaire-titre) ; à défaut,
     * « Annuler la demande de séjour ».
     */
    /** L'action dans la barre : « Annuler la visite », « Annuler le séjour » (décision 2026-12-10-annuler-visite-titre). */
    public function navigationTitle(): ?string
    {
        // « Visite », « Séjour » : ce qu'on annule ; l'action est sur le bouton (décision
        // 2026-12-17-accepter-refuser-titre-type-offre).
        return $this->editing?->type->label();
    }

    /** Sous le titre de la barre, le titre de l'offre (décision 2026-12-17-accepter-refuser-titre-type-offre). */
    public function navigationSubtitle(): ?string
    {
        $title = $this->offer === null ? '' : trim(OfferCardTitle::of($this->offer, app()->getLocale())[0]);

        return $title === '' ? null : $title;
    }

    /**
     * Pas de titre : le titre de l'offre est sous celui de la barre (décision 2026-12-17-accepter-refuser-titre-type-offre) ;
     * sans demande, « Annuler la demande de séjour ».
     */
    public function title(): ?string
    {
        return $this->editing === null ? __('offer::booking.cancel.label', ['request' => BookingNotification::requestLabel(null)]) : null;
    }

    /** Le type et les dates, sous le titre, comme partout (« Visite le … », décision 2026-12-10-repondre-voyageurs-total). */
    /** Le type et les dates en sous-titre, « Visite le … » (« pour annuler la visite les dates en sous-titre »). */
    public function subtitle(): ?string
    {
        return $this->editing?->threadSubtitle(app()->getLocale());
    }

    protected function messagePlaceholder(): string
    {
        return (string) __('offer::booking.cancel.message_placeholder');
    }

    protected function byHost(): bool
    {
        return $this->editing !== null && (int) $this->editing->user_id !== (int) $this->user?->getAuthIdentifier();
    }

    /** « Ne versez rien avant d'être sur place » s'adresse au client, pas à l'annonceur qui annule. */
    public function notice(): ?string
    {
        return $this->byHost() ? null : parent::notice();
    }

    /**
     * Pas la règle d'annulation : on est en train d'annuler (décision 2026-12-10-reservation-regle-annulation) ; mais ce que l'annonceur
     * doit savoir, et aux deux que c'est tardif (contrat 2026-12-25-annulation-tardive).
     */
    public function description(): ?string
    {
        if ($this->editing === null) {
            return null;
        }
        $reader = $this->byHost() ? 'host' : 'guest';
        $lines = $this->byHost() ? [(string) __('offer::booking.cancel.host_note')] : [];
        if ($this->editing->isLateToCancel()) {
            [$unit, $count] = Booking::noticeWording(Setting::cancelNoticeHours());
            $lines[] = (string) trans_choice('offer::booking.cancel.late'.$unit, $count, ['count' => $count, 'start' => (string) __('offer::booking.form.cancel_rule_start.'.$this->editing->type->value)])
                .' '.__('offer::booking.cancel.late_'.$reader);
        }

        return $lines === [] ? null : implode("\n\n", $lines);
    }

    /** Le texte à gauche (décision 2026-12-17-annuler-modifier-a-gauche). */
    public function titleAlign(): string
    {
        return 'start';
    }

    /** Le verbe et l'objet, comme la barre : « Annuler la visite » (décision 2026-12-10-boutons-verbe). */
    public function submitLabel(): string
    {
        return (string) __('offer::booking.cancel.panel.'.($this->editing?->type->value ?? 'stay'));
    }

    /** Dans un panneau, à la hauteur du formulaire (décision 2026-12-01-panneau-hauteur-servie). */
    public function fitsContent(): bool
    {
        return true;
    }

    public function submission(): ?Submission
    {
        return $this->editing === null ? null : Submission::toRoute(
            'api.v1.bookings.cancel',
            SuccessAction::BACK,
            __('offer::booking.cancel.done', ['request' => BookingNotification::requestLabel($this->editing->type)]),
            destructive: true,
            parameters: ['booking' => $this->editing->getKey()],
        );
    }
}
