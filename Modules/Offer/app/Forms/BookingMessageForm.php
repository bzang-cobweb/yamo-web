<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Booking;

/**
 * « Écrire » dans le fil d'une demande (décision 2026-12-04-messages-demande) : un message, dans un panneau, à l'autre
 * partie (le membre à l'auteur de l'offre, ou l'inverse) ; `record` : la demande. Titré du prénom du destinataire.
 */
class BookingMessageForm extends Form
{
    /** « Écrire » dans une demande, ouvert en panneau. */
    public static function link(Booking $booking): string
    {
        return AppScreen::form(self::name(), $booking->getKey());
    }

    public const MAX_LENGTH = 1000;

    private ?Booking $booking = null;

    public static function name(): string
    {
        return 'offer.booking.message';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function forRecord(string $key): static
    {
        abort_unless(ctype_digit($key), 404);
        $booking = Booking::query()->find((int) $key) ?? abort(404);
        Gate::forUser($this->user)->authorize('message', $booking);
        $this->booking = $booking;

        return $this;
    }

    public function fields(): array
    {
        return [
            Field::textarea('message')
                ->label(__('offer::booking.message.field'))
                ->hideLabel()
                ->placeholder(__('offer::booking.message.placeholder'))
                ->required()
                ->maxLength(self::MAX_LENGTH),
        ];
    }

    /** Le nom affiché de celui à qui l'on écrit (décision 2026-12-07-nom-affiche-membre) ; à défaut, « Écrire ». */
    public function title(): string
    {
        $booking = $this->booking;
        $recipient = $booking === null ? null : ((int) $booking->user_id === (int) $this->user?->getAuthIdentifier() ? $booking->offer?->user : $booking->user);
        $name = (string) $recipient?->display_name;

        return $name !== '' ? $name : (string) __('offer::booking.message.write');
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submission(): ?Submission
    {
        return $this->booking === null ? null : Submission::toRoute(
            'api.v1.bookings.messages.store',
            SuccessAction::BACK,
            __('offer::booking.message.sent'),
            parameters: ['booking' => $this->booking->getKey()],
        );
    }

    public function submitLabel(): string
    {
        return __('offer::booking.message.submit');
    }
}
