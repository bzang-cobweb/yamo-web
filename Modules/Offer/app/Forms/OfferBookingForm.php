<?php

namespace Modules\Offer\Forms;

use App\Models\Setting;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\OfferAvailability;
use Modules\Offer\Services\StayPricing;

/**
 * Demander une réservation ou une visite (décision 2026-11-19-contrat-reservations),
 * ouvert depuis la fiche : `?record=` est l'identifiant de l'offre. Un séjour
 * (meublé) : arrivée, départ, voyageurs, message ; une visite : la date souhaitée, message ; une meublée propose les
 * deux, au choix (décision 2026-12-06-contrat-vente). Une seule visite en attente par membre et par offre.
 * Envoyé à `POST /api/v1/offers/{offer}/bookings`.
 */
class OfferBookingForm extends Form
{
    protected ?Offer $offer = null;

    /** La demande modifiée (`BookingEditForm`), exclue des règles « déjà une demande » ; `null` : une nouvelle. */
    protected ?Booking $editing = null;

    public static function name(): string
    {
        return 'offer.booking';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    public function forRecord(string $key): static
    {
        $offer = Offer::query()->whereKey($key)->first() ?? abort(404);
        // Son propriétaire aussi l'ouvre ; l'envoi lui est refusé (décision 2026-12-06-demande-sur-sa-propre-offre).
        Gate::forUser($this->user)->authorize('openBookingForm', $offer);
        $this->offer = $offer;

        return $this;
    }

    /** Le type de la demande : celui de la demande modifiée, sinon le premier que propose l'offre. */
    protected function type(): BookingTypeEnum
    {
        return $this->editing?->type ?? $this->types()[0] ?? BookingTypeEnum::VISIT;
    }

    /**
     * Ce que l'offre laisse demander (décision 2026-12-06-contrat-vente : une visite pour toutes, un séjour en plus pour
     * une location meublée).
     *
     * @return list<BookingTypeEnum>
     */
    protected function types(): array
    {
        return $this->offer === null ? [] : app(DomainRegistry::class)->require()->bookingTypes($this->offer);
    }

    /** Une nouvelle demande sur une offre qui propose séjour et visite : le choix en tête du formulaire. */
    protected function chooses(): bool
    {
        return $this->editing === null && count($this->types()) > 1;
    }

    /** Le champ « Je demande » : un séjour ou une visite. */
    public const TYPE = 'type';

    /** La date d'une visite quand on choisit entre séjour et visite (le séjour garde `check_in`). */
    public const VISIT_DATE = 'visit_date';

    /**
     * « Aujourd'hui » chez l'offre : le jour de son pays, pas celui du serveur ni du voyageur (décision
     * 2026-11-25-fuseau-par-pays). Sans offre ni pays, celui de l'application.
     */
    private function today(): Carbon
    {
        return $this->offer?->country?->today() ?? today();
    }

    public function fields(): array
    {
        $today = $this->today();
        $latest = $today->copy()->addDays(Booking::MAX_DAYS)->toDateString();
        $dates = ['date', 'after_or_equal:'.$today->toDateString(), 'before_or_equal:'.$latest];
        $tooFar = __('offer::booking.form.too_far', ['days' => Booking::MAX_DAYS]);
        $message = Field::textarea('message')
            ->label(__('offer::booking.form.message'))
            ->placeholder(__('offer::booking.form.message_placeholder'))
            ->maxLength(Booking::MESSAGE_MAX_LENGTH);

        // Les jours déjà pris ou bloqués, grisés sur la grille (décision 2026-11-19-contrat-calendrier-offre) ; aucun si le
        // propriétaire ne montre pas ses dates occupées : une demande sur des dates prises reste refusée (décision
        // 2026-11-29-consentements).
        $unavailable = fn (BookingTypeEnum $type): array => $this->offer === null || ! $this->offer->show_taken_dates
            ? []
            : app(OfferAvailability::class)->unavailableDays($this->offer, $type, $today, $today->copy()->addDays(Booking::MAX_DAYS + 1));
        // Une seule date de visite (décision 2026-11-22-visite-une-seule-date).
        $visit = fn (string $name): Field => Field::date($name)
            ->label(__('offer::booking.form.visit_date'))
            ->dateRange($today->toDateString(), $latest)
            ->calendar($unavailable(BookingTypeEnum::VISIT))
            // Une location au mois : ce qu'il faudra payer à l'entrée (décision 2026-12-10-prix-des-reserver).
            ->help($this->moveInHelp())
            ->required()
            ->rules([...$dates, $this->onePending()]);

        // Une meublée : « Je demande » un séjour ou une visite, puis les champs du choix (décision 2026-12-06-contrat-vente).
        if ($this->chooses()) {
            return [
                Field::segmented(self::TYPE)
                    ->label(__('offer::booking.form.type'))
                    ->options(collect($this->types())->mapWithKeys(fn (BookingTypeEnum $type): array => [$type->value => __('offer::booking.form.types.'.$type->value)])->all())
                    // Absent de l'envoi (une app plus ancienne) : un séjour.
                    ->default(BookingTypeEnum::STAY->value),
                // Sans choix envoyé (une app plus ancienne) : un séjour, comme avant.
                ...array_map(fn (Field $field): Field => $field->visibleWhen(self::TYPE, [BookingTypeEnum::STAY->value, '']), $this->stayFields($unavailable(BookingTypeEnum::STAY), $dates, $latest, $tooFar)),
                $visit(self::VISIT_DATE)->visibleWhen(self::TYPE, BookingTypeEnum::VISIT->value),
                $message,
            ];
        }

        if ($this->type() === BookingTypeEnum::VISIT) {
            return [$visit('check_in'), $message];
        }

        return [...$this->stayFields($unavailable(BookingTypeEnum::STAY), $dates, $latest, $tooFar), $message];
    }

    /**
     * Un séjour : l'arrivée, le départ (le prix par jour rappelé dessous), les voyageurs.
     *
     * @param  list<string>  $unavailable
     * @param  list<string>  $dates
     * @return list<Field>
     */
    private function stayFields(array $unavailable, array $dates, string $latest, string $tooFar): array
    {
        $today = $this->today();
        // Le prix par jour, rappelé sous le départ (« 45 000 FCFA / jour »).
        $price = $this->offer === null ? null : app(DomainRegistry::class)->require()->formattedPrice($this->offer, app()->getLocale());
        // Le délai de prévenance et la durée minimum de l'offre (décision 2026-12-11-duree-minimum-et-prevenance) : la
        // première arrivée possible et le premier départ sur la grille, vérifiés à l'envoi.
        $notice = $this->noticeDays();
        $minDays = $this->minDays();
        $firstArrival = $today->copy()->addDays($notice);
        $help = array_filter([
            $price === null ? null : $this->stayPriceHelp($price),
            $minDays > 1 ? (string) __('offer::booking.form.min_days', ['days' => $minDays]) : null,
            $this->discountHelp(),
        ]);

        return [
            Field::date('check_in')
                ->label(__('offer::booking.form.check_in'))
                ->dateRange($firstArrival->toDateString(), $latest)
                ->calendar($unavailable)
                ->help($notice > 0 ? (string) trans_choice('offer::booking.form.notice_days', $notice, ['days' => $notice]) : null)
                ->required()
                // Un meublé se réserve encore à d'autres dates : seules ses propres demandes qui chevauchent
                // sont refusées (décision 2026-11-21-meuble-plusieurs-reservations).
                ->rules([...$dates, $this->noOwnOverlap(), $this->notBefore($firstArrival, $notice)]),
            Field::date('check_out')
                ->label(__('offer::booking.form.check_out'))
                ->dateRange($firstArrival->copy()->addDays($minDays)->toDateString(), $latest)
                ->calendar($unavailable, after: 'check_in')
                ->help($help === [] ? null : implode(' ', $help))
                ->required()
                ->rules(['date', 'after:check_in', $this->withinMaxDays($tooFar), $this->atLeastDays($minDays)]),
            $this->guests(__('offer::booking.form.guests')),
        ];
    }

    /**
     * Le prix d'un séjour, avant l'envoi (décision 2026-12-10-prix-des-reserver) : le prix à l'unité, la caution s'il y en
     * a une, et comment se fait le total — « 25 000 FCFA / jour · Caution : 100 000 FCFA. Total : prix × durée +
     * caution, dans le détail une fois envoyée. »
     */
    private function stayPriceHelp(string $price): string
    {
        $deposit = is_numeric($value = $this->offer?->detail('deposit')) ? (float) $value : 0.0;

        return $deposit <= 0
            ? (string) __('offer::booking.form.price_help', ['price' => $price])
            : (string) __('offer::booking.form.price_help_deposit', ['price' => $price, 'deposit' => Number::currency($deposit, (string) $this->offer?->currency, app()->getLocale())]);
    }

    /**
     * Une location au mois, sous la date de visite : ce qu'il faudra payer à l'entrée — « Loyer : 180 000 FCFA / mois ·
     * à l'entrée : 2 mois de caution et 6 mois d'avance, soit 1 440 000 FCFA. » (décision 2026-12-10-prix-des-reserver) ;
     * `null` sans caution ni avance.
     */
    private function moveInHelp(): ?string
    {
        $offer = $this->offer;
        if ($offer === null || ! is_numeric($offer->price) || (float) $offer->price <= 0) {
            return null;
        }
        $months = fn (string $key): int => is_numeric($value = $offer->detail($key)) ? (int) $value : 0;
        [$deposit, $advance] = [$months('deposit_months'), $months('advance_months')];
        if ($deposit + $advance <= 0) {
            return null;
        }
        $locale = app()->getLocale();
        $parts = array_filter([
            $deposit > 0 ? trans_choice('offer::booking.lines.deposit_months', $deposit, ['count' => $deposit]) : null,
            $advance > 0 ? trans_choice('offer::booking.lines.advance_months', $advance, ['count' => $advance]) : null,
        ]);

        return (string) __('offer::booking.form.move_in_help', [
            'rent' => (string) app(DomainRegistry::class)->require()->formattedPrice($offer, $locale),
            'parts' => implode((string) __('offer::booking.form.and'), $parts),
            // Avec des charges, comme sur la page : le total sans elles (décision 2026-11-20-total-sans-charges).
            'total' => Number::currency((float) $offer->price * ($deposit + $advance), (string) $offer->currency, $locale)
                .($months('charges') > 0 ? (string) __('offer::booking.form.without_charges') : ''),
        ]);
    }

    /**
     * Le nombre de voyageurs d'un séjour (logement meublé), obligatoire, 1 au départ.
     */
    private function guests(string $label): Field
    {
        return Field::number('guests')
            ->label($label)
            ->default('1')
            ->required()
            ->rules(['required', 'integer', 'min:1', 'max:'.Booking::MAX_GUESTS]);
    }

    /**
     * Un séjour : pas sur des dates où le membre a déjà une demande en attente ou acceptée sur
     * l'offre ; à d'autres dates, oui (décision 2026-11-21-meuble-plusieurs-reservations).
     */
    private function noOwnOverlap(): ValidationRule
    {
        $offer = $this->offer;
        $userId = $this->user?->getAuthIdentifier();
        $except = $this->editing?->getKey();

        return new class($offer, $userId, $except) implements DataAwareRule, ValidationRule
        {
            /** @var array<string, mixed> */
            private array $data = [];

            public function __construct(private readonly ?Offer $offer, private readonly int|string|null $userId, private readonly int|string|null $except) {}

            /** @param  array<string, mixed>  $data */
            public function setData(array $data): static
            {
                $this->data = $data;

                return $this;
            }

            public function validate(string $attribute, mixed $value, Closure $fail): void
            {
                $out = $this->data['check_out'] ?? null;
                if ($this->offer === null || ! is_string($value) || ! is_string($out)) {
                    return;
                }

                try {
                    [$from, $to] = [Carbon::parse($value), Carbon::parse($out)];
                } catch (\Throwable) {
                    return;
                }

                if ($to->lessThanOrEqualTo($from)) {
                    return;
                }

                if ($this->offer->bookings()
                    ->where('user_id', $this->userId)
                    ->when($this->except !== null, fn ($bookings) => $bookings->whereKeyNot($this->except))
                    ->whereIn('status', [BookingStatusEnum::PENDING, BookingStatusEnum::ACCEPTED])
                    ->overlapping($from, $to)
                    ->exists()) {
                    $fail(__('offer::booking.form.own_overlap'));
                }
            }
        };
    }

    /**
     * Une visite : pas plus d'une visite en attente sur l'offre.
     */
    private function onePending(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($this->offer !== null && $this->offer->bookings()
                ->where('user_id', $this->user?->getAuthIdentifier())
                // Ses visites seulement : un séjour en attente n'empêche pas une visite (décision 2026-12-06-vente-arbitrages-audit).
                ->where('type', BookingTypeEnum::VISIT)
                ->when($this->editing !== null, fn ($bookings) => $bookings->whereKeyNot($this->editing?->getKey()))
                // Une demande expirée ne bloque plus (décision 2026-11-22-statuts-terminee-expiree).
                ->awaitingAnswer()
                ->exists()) {
                $fail(__('offer::booking.form.pending_exists'));
            }
        };
    }

    /**
     * Un départ au plus `MAX_DAYS` jours après aujourd'hui.
     */
    /**
     * Les réductions de l'offre, sous le départ : « Réduction : 10 % dès 7 jours, 20 % dès 28 jours. » ; `null` sans
     * réduction (décision 2026-12-11-reductions-semaine-mois).
     */
    private function discountHelp(): ?string
    {
        if ($this->offer === null) {
            return null;
        }
        $parts = array_filter([
            ($week = StayPricing::discountPercent($this->offer, StayPricing::WEEK_DAYS)) > 0 ? (string) __('offer::booking.form.discount_from', ['percent' => $week, 'days' => StayPricing::WEEK_DAYS]) : null,
            ($month = StayPricing::discountPercent($this->offer, StayPricing::MONTH_DAYS)) > 0 && $month !== $week ? (string) __('offer::booking.form.discount_from', ['percent' => $month, 'days' => StayPricing::MONTH_DAYS]) : null,
        ]);

        return $parts === [] ? null : (string) __('offer::booking.form.discount', ['list' => implode(', ', $parts)]);
    }

    /** Le délai de prévenance d'un séjour, en jours : 0 sans réglage (décision 2026-12-11-duree-minimum-et-prevenance). */
    private function noticeDays(): int
    {
        return max(0, (int) ($this->offer?->detail('notice_days') ?? 0));
    }

    /** La durée minimum d'un séjour, en jours : 1 sans réglage (décision 2026-12-11-duree-minimum-et-prevenance). */
    private function minDays(): int
    {
        return max(1, (int) ($this->offer?->detail('min_days') ?? 1));
    }

    /** L'arrivée, pas avant le délai de prévenance : « Réservez au moins 2 jours à l'avance. » */
    private function notBefore(Carbon $first, int $notice): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($first, $notice): void {
            if ($notice <= 0) {
                return;
            }
            try {
                $date = Carbon::parse((string) $value)->startOfDay();
            } catch (\Throwable) {
                return;
            }
            if ($date->lessThan($first->copy()->startOfDay())) {
                $fail((string) trans_choice('offer::booking.form.notice_days', $notice, ['days' => $notice]));
            }
        };
    }

    /** Le départ, au moins la durée minimum après l'arrivée : « Séjour de 3 jours au moins. » */
    private function atLeastDays(int $minDays): ValidationRule
    {
        return new class($minDays) implements DataAwareRule, ValidationRule
        {
            /** @var array<string, mixed> */
            private array $data = [];

            public function __construct(private readonly int $minDays) {}

            /** @param  array<string, mixed>  $data */
            public function setData(array $data): static
            {
                $this->data = $data;

                return $this;
            }

            public function validate(string $attribute, mixed $value, Closure $fail): void
            {
                $in = $this->data['check_in'] ?? null;
                if ($this->minDays <= 1 || ! is_string($in) || ! is_string($value)) {
                    return;
                }
                try {
                    $days = (int) Carbon::parse($in)->startOfDay()->diffInDays(Carbon::parse($value)->startOfDay());
                } catch (\Throwable) {
                    return;
                }
                if ($days < $this->minDays) {
                    $fail((string) __('offer::booking.form.min_days', ['days' => $this->minDays]));
                }
            }
        };
    }

    private function withinMaxDays(string $message): Closure
    {
        $today = $this->today();

        return function (string $attribute, mixed $value, Closure $fail) use ($message, $today): void {
            try {
                $date = Carbon::parse((string) $value);
            } catch (\Throwable) {
                return;
            }
            if ($date->greaterThan($today->copy()->addDays(Booking::MAX_DAYS))) {
                $fail($message);
            }
        };
    }

    public function title(): ?string
    {
        return __('offer::booking.form.'.($this->chooses() ? 'any' : $this->type()->value).'_title');
    }

    /**
     * Le titre de l'annonce sous le titre du panneau (« formulaire réserver titre de l'annonce comme sous-titre du panel »,
     * décision 2026-12-19-reserver-sous-titre-annonce).
     */
    public function navigationSubtitle(): ?string
    {
        $title = trim((string) $this->offer?->getTranslation('title', app()->getLocale()));

        return $title === '' ? null : $title;
    }

    /**
     * Pas de titre de l'offre en tête du formulaire : le titre du panneau suffit (décision 2026-12-06-demande-sans-titre,
     * remplace 2026-11-21-titre-offre-reservation).
     */
    public function subtitle(): ?string
    {
        return null;
    }

    /**
     * La consigne de paiement, en note sous le titre : ne rien verser avant d'être sur place, et aucun paiement entre
     * membres n'engage l'app (contrat 2026-12-22-suspension-et-reservations).
     */
    public function notice(): ?string
    {
        return $this->offer === null ? null : (string) __('offer::booking.payment.form', ['app' => (string) config('app.name')]);
    }

    /**
     * La règle d'annulation, en note grise sous l'en-tête, à l'envoi comme à la modification (décision
     * 2026-12-10-reservation-regle-annulation) : jusqu'au délai de l'offre (sa règle d'annulation, sinon celui du
     * back-office : décision 2026-12-11-regle-d-annulation-par-offre) avant le jour de l'arrivée ou de la visite
     * (`Booking::isTooLateToCancel`).
     */
    public function description(): ?string
    {
        $hours = $this->offer?->cancelNoticeHours() ?? Setting::cancelNoticeHours();
        $start = (string) __('offer::booking.form.cancel_rule_start.'.($this->chooses() ? 'any' : $this->type()->value));
        [$unit, $count] = Booking::noticeWording($hours);

        return $hours === 0
            ? (string) __('offer::booking.form.cancel_rule_eve', ['start' => $start])
            : (string) trans_choice('offer::booking.form.cancel_rule'.$unit, $count, ['hours' => $count, 'start' => $start]);
    }

    /**
     * Sans offre (`?record=` absent), aucun envoi.
     */
    public function submission(): ?Submission
    {
        return $this->offer === null ? null : Submission::toRoute(
            'api.v1.offers.bookings.store',
            SuccessAction::BACK,
            __('offer::booking.form.sent_'.($this->chooses() ? 'any' : $this->type()->value)),
            parameters: ['offer' => $this->offer->getKey()],
        );
    }

    public function submitLabel(): string
    {
        return __('offer::booking.form.submit_'.($this->chooses() ? 'any' : $this->type()->value));
    }

    /**
     * Le panneau à la hauteur de ses champs (décision 2026-12-06-demande-hauteur-adaptee) ; séjour ou visite au choix (une
     * meublée) : à sa hauteur maximale, ses champs changeant avec le choix (décision 2026-12-06-demande-meublee-hauteur-max).
     */
    public function fitsContent(): bool
    {
        return ! $this->chooses();
    }
}
