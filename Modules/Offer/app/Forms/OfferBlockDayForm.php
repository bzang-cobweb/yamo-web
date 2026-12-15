<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\OfferAvailability;

/**
 * « Rendre indisponible le … » depuis un jour du calendrier d'une offre, dans un panneau à la hauteur de son contenu
 * (« faire un formulaire qui s'ouvre dans un panel avec hauteur adaptée le clic sur le bouton rendre indisponible le
 * xxxx ») : `?record={offre}.{AAAA-MM-JJ}` ; la conséquence (personne ne pourra le réserver, ou combien de demandes en
 * attente seront refusées, sans nommer leurs auteurs, décision 2026-12-02-indisponible-sans-noms), puis « Rendre
 * indisponible » en rouge, envoyé à `PUT /api/v1/offers/{offer}/blocked-dates/{date}`. Son propriétaire seul.
 */
final class OfferBlockDayForm extends Form
{
    private ?Offer $offer = null;

    private ?Carbon $day = null;

    public static function name(): string
    {
        return 'offer.calendar.block';
    }

    /** Le lien de son enregistrement : `12.2027-01-14`. */
    public static function record(Offer $offer, Carbon $day): string
    {
        return $offer->getKey().'.'.$day->toDateString();
    }

    public function forRecord(string $key): static
    {
        [$offerKey, $date] = array_pad(explode('.', $key, 2), 2, null);
        abort_unless(ctype_digit((string) $offerKey) && is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1, 404);
        $offer = Offer::query()->find((int) $offerKey) ?? abort(404);
        Gate::forUser($this->user)->authorize('update', $offer);
        $this->offer = $offer;
        $this->day = Carbon::parse($date)->startOfDay();

        return $this;
    }

    public function fields(): array
    {
        return [];
    }

    /** « Rendre indisponible » dans la barre du panneau. */
    public function navigationTitle(): string
    {
        return (string) __('offer::booking.calendar.block_submit');
    }

    /** « Rendre indisponible le jeudi 14 janvier », comme le bouton qui l'ouvre, en titre du formulaire. */
    public function title(): ?string
    {
        return $this->day === null ? null : (string) __('offer::booking.calendar.block', $this->date());
    }

    /** Ce qui suit : personne ne pourra le réserver, ou les demandes en attente ce jour-là seront refusées. */
    public function description(): ?string
    {
        if ($this->offer === null || $this->day === null) {
            return null;
        }
        $pending = app(OfferAvailability::class)->pendingOn($this->offer, $this->day)->count();

        return $pending === 0
            ? (string) __('offer::booking.calendar.block_text')
            : trans_choice('offer::booking.calendar.block_text_refuse', $pending, ['count' => $pending]);
    }

    public function fitsContent(): bool
    {
        return true;
    }

    public function submitLabel(): string
    {
        return (string) __('offer::booking.calendar.block_submit');
    }

    public function submission(): ?Submission
    {
        if ($this->offer === null || $this->day === null) {
            return null;
        }

        return Submission::toRoute('api.v1.offers.blocked-dates.save', SuccessAction::BACK, (string) __('offer::booking.calendar.blocked'), true, ['offer' => $this->offer->getKey(), 'date' => $this->day->toDateString()]);
    }

    /** @return array{date: string} */
    private function date(): array
    {
        return ['date' => $this->day?->copy()->locale(app()->getLocale())->isoFormat(__('offer::booking.calendar.day_format')) ?? ''];
    }
}
