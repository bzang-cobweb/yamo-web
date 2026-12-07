<?php

namespace Modules\Offer\Forms;

use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Booking;

/**
 * La page réduite d'une demande dont le fil a été supprimé (décision 2026-12-07-fil-demande-supprime-apres-cloture) :
 * `?record=` est la demande, ouverte par sa carte de « Mes réservations » ou « Réservations reçues ». À lire seulement :
 * le logement, le membre (pour le propriétaire), les dates, les personnes, le total et le statut ; ni suivi ni
 * conversation, ni envoi. Seuls le membre et le propriétaire l'ouvrent (404 sinon).
 */
class BookingSummaryForm extends Form
{
    private ?Booking $booking = null;

    public static function name(): string
    {
        return 'offer.booking.summary';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function forRecord(string $key): static
    {
        $booking = Booking::query()->with(['offer', 'user'])->whereKey($key)->first() ?? abort(404);
        Gate::forUser($this->user)->authorize('message', $booking);
        $this->booking = $booking;

        return $this;
    }

    public function fields(): array
    {
        $booking = $this->booking;
        if ($booking === null) {
            return [];
        }
        $locale = app()->getLocale();
        $owner = (int) $booking->offer?->user_id === (int) $this->user?->getAuthIdentifier();
        $line = fn (string $name, string $label, ?string $value): ?Field => $value === null || $value === '' ? null : Field::text($name)->label($label)->default($value)->readonly();

        return array_values(array_filter([
            $line('offer', __('offer::booking.summary.offer'), (string) $booking->offer?->getTranslation('title', $locale)),
            // Le membre, pour le propriétaire seulement : son nom affiché (décision 2026-12-07-nom-affiche-membre).
            $owner ? $line('guest', __('offer::booking.answer.guest'), (string) $booking->user?->display_name) : null,
            $line('dates', __('offer::booking.answer.dates'), $booking->period($locale)),
            $booking->guests === null ? null : $line('guests', __('offer::booking.summary.guests'), (string) $booking->guests),
            $line('total', __('offer::booking.summary.total'), $booking->formattedTotal($locale)),
            $line('status', __('offer::booking.summary.status'), $booking->statusTag()['label']),
        ]));
    }

    /** « Demande de séjour », « Demande de visite ». */
    public function title(): string
    {
        return __('offer::booking.notify.card_title.'.($this->booking?->type->value ?? 'any'));
    }

    /** L'historique n'est plus là : une phrase le dit. */
    public function subtitle(): ?string
    {
        return __('offer::booking.summary.subtitle');
    }

    public function fitsContent(): bool
    {
        return true;
    }

    /** À lire seulement : aucun envoi. */
    public function submission(): ?Submission
    {
        return null;
    }

    /** Pas de bouton : rien à envoyer. */
    public function hidesSubmit(): bool
    {
        return true;
    }

    /** Jamais montré : aucun envoi. */
    public function submitLabel(): string
    {
        return '';
    }
}
