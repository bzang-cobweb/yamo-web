<?php

namespace Modules\Offer\Services;

use App\Support\MediaUrl;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\AppScreen;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Modules\Auth\Models\User;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Forms\BookingCancelForm;
use Modules\Offer\Forms\BookingContestForm;
use Modules\Offer\Forms\BookingNoStayForm;
use Modules\Offer\Forms\OfferBlockDayForm;
use Modules\Offer\Lists\ReceivedBookingListing;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Support\BookingSpaceMenu;

/**
 * Le calendrier d'une offre, vu par son propriétaire (décision
 * 2026-11-19-contrat-calendrier-offre), décrit pour l'app : un mois en grille
 * (l'état de chaque jour, un point pour les visites) et le panneau d'un jour (ses
 * demandes, en cartes comme dans « Demandes reçues », et « Bloquer » ou
 * « Débloquer »). L'app ne connaît ni les demandes ni les offres.
 *
 * Un séjour occupe ses nuits, de l'arrivée à la veille du départ ; une visite, son jour.
 */
class OfferCalendar
{
    /** Les mois qu'on peut revoir avant le mois courant. */
    public const PAST_MONTHS = 12;

    /**
     * @return array{title: string, title_align: string, subtitle: string|null, heading: null, composed_title: null, address: null, indication: null, month: string, label: string, previous: string|null, next: string|null, weekdays: list<string>, offset: int, days: list<array{date: string, day: int, state: string, dot: string|null}>, legend: list<array{kind: string, tone: string, label: string}>}
     */
    public function month(Offer $offer, ?Carbon $month, string $locale): array
    {
        $today = $offer->localToday();
        $from = ($month ?? $today)->copy()->startOfMonth();
        $to = $from->copy()->addMonth();
        $current = $today->copy()->startOfMonth();
        $states = $this->states($offer, $from, $to);
        $days = $this->grid($today, $from, $to, fn (string $date): string => $states[$date]);

        $last = $today->copy()->addDays(Booking::MAX_DAYS)->startOfMonth();

        return [
            // Titre de la barre du haut : « Calendrier », à gauche ; dessous, petit et gris, le titre de l'offre (« page
            // detail calendrier d'une offre mettre calendrier comme titre et titre de l'offre comme sous-titre »).
            'title' => (string) __('offer::booking.calendar.title', [], $locale),
            'title_align' => 'left',
            'subtitle' => $this->offerTitle($offer, $locale),
            /** Plus de titre dans le contenu : il est dans la barre du haut. */
            'heading' => null,
            /** Ni titre composé, ni adresse, ni indications : la grille sous la barre du haut (décision 2026-12-02-calendrier-offre-titre). */
            'composed_title' => null,
            'address' => null,
            'indication' => null,
            'month' => (string) $from->format('Y-m'),
            'label' => ucfirst($from->copy()->locale($locale)->isoFormat('MMMM YYYY')),
            'previous' => $from->greaterThan($current->copy()->subMonths(self::PAST_MONTHS)) ? (string) $from->copy()->subMonth()->format('Y-m') : null,
            'next' => $from->lessThan($last) ? (string) $to->format('Y-m') : null,
            'weekdays' => $this->weekdays($locale),
            'offset' => $from->dayOfWeekIso - 1,
            'days' => $days,
            'legend' => $this->legend($locale),
        ];
    }

    /**
     * Le calendrier de toutes ses offres du pays courant, l'onglet « Calendrier » de « Mes offres » (décision
     * 2026-12-02-calendrier-mes-offres) : un mois, chaque jour coloré par les demandes de toutes ses offres. Un
     * chevauchement se juge offre par offre ; « Bloqué » seulement si toutes ses offres le sont ce jour-là. On ne bloque
     * pas ici : un jour se bloque dans le calendrier de son offre.
     *
     * @return array{title: string, heading: null, composed_title: null, address: null, indication: null, month: string, label: string, previous: string|null, next: string|null, weekdays: list<string>, offset: int, days: list<array{date: string, day: int, state: string, dot: string|null}>, legend: list<array{kind: string, tone: string, label: string}>}
     */
    public function overview(Authenticatable $owner, ?Carbon $month, string $locale): array
    {
        $offers = $this->offersOf($owner);
        // Ses offres du pays courant : son jour.
        $today = CurrentCountry::require()->today();
        $from = ($month ?? $today)->copy()->startOfMonth();
        $to = $from->copy()->addMonth();
        $current = $today->copy()->startOfMonth();
        $perOffer = $offers->map(fn (Offer $offer): array => $this->states($offer, $from, $to))->all();
        // Les jours où, sur l'une de ses offres, une demande attend une réponse, une réservation est acceptée, le jour
        // est bloqué.
        $awaiting = [];
        $accepted = [];
        $blocked = [];
        foreach ($offers as $offer) {
            foreach ($this->bookings($offer, $from, $to) as $booking) {
                $held = in_array($booking->status, BookingStatusEnum::held(), true);
                if (! $held && ! $booking->isAwaitingAnswer()) {
                    continue;
                }
                for ($day = $from->copy(); $day->lessThan($to); $day->addDay()) {
                    if ($booking->type === BookingTypeEnum::VISIT ? $this->visitsOn($booking, $day) : $this->coversNight($booking, $day)) {
                        $held ? $accepted[$day->toDateString()] = true : $awaiting[$day->toDateString()] = true;
                    }
                }
            }
            foreach ($this->blocked($offer, $from, $to) as $date) {
                $blocked[$date] = true;
            }
        }
        // Des cases neutres et, sous chaque jour, un point par état présent sur l'une de ses offres (décision
        // 2026-12-02-calendrier-quatre-points) : rouge, un chevauchement ; orange, une demande en attente ; vert, une
        // demande acceptée ; gris, un jour bloqué. Le détail est dans les lignes des offres.
        $days = array_map(function (array $cell) use ($perOffer, $awaiting, $accepted, $blocked): array {
            if ($cell['state'] === 'past') {
                return $cell;
            }
            $states = array_column($perOffer, $cell['date']);
            $dots = array_values(array_filter([
                in_array('conflict', $states, true) ? 'danger' : null,
                isset($awaiting[$cell['date']]) ? 'warning' : null,
                isset($accepted[$cell['date']]) ? 'success' : null,
                isset($blocked[$cell['date']]) ? 'blocked' : null,
            ]));

            /** `dots` : tous les points du jour ; `dot` : le premier, pour une app qui n'en dessine qu'un. */
            return [...$cell, 'state' => 'free', 'dot' => $dots[0] ?? null, 'dots' => $dots];
        }, $this->grid($today, $from, $to, fn (string $date): string => 'free'));
        $last = $today->copy()->addDays(Booking::MAX_DAYS)->startOfMonth();

        return [
            'title' => __('offer::booking.calendar.title', [], $locale),
            /** Pas de titre : la grille d'abord (décision 2026-12-02-calendrier-sans-titre). */
            'heading' => null,
            'composed_title' => null,
            'address' => null,
            'indication' => null,
            'month' => (string) $from->format('Y-m'),
            'label' => ucfirst($from->copy()->locale($locale)->isoFormat('MMMM YYYY')),
            'previous' => $from->greaterThan($current->copy()->subMonths(self::PAST_MONTHS)) ? (string) $from->copy()->subMonth()->format('Y-m') : null,
            'next' => $from->lessThan($last) ? (string) $to->format('Y-m') : null,
            'weekdays' => $this->weekdays($locale),
            'offset' => $from->dayOfWeekIso - 1,
            'days' => $days,
            // Quatre points, dans l'ordre où ils se suivent sous un jour.
            'legend' => [
                ['kind' => 'dot', 'tone' => 'danger', 'label' => __('offer::booking.calendar.legend.conflict', [], $locale)],
                ['kind' => 'dot', 'tone' => 'warning', 'label' => __('offer::booking.calendar.legend.pending', [], $locale)],
                ['kind' => 'dot', 'tone' => 'success', 'label' => __('offer::booking.calendar.legend.accepted', [], $locale)],
                ['kind' => 'dot', 'tone' => 'blocked', 'label' => __('offer::booking.calendar.legend.blocked', [], $locale)],
            ],
        ];
    }

    /**
     * Le panneau d'un jour de toutes ses offres : les demandes du jour, en cartes avec le titre de leur offre ; Accepter
     * et Refuser tant qu'elles attendent ; ni « Bloquer » ni « Débloquer ».
     *
     * @return array{title: string, items: list<array<string, mixed>>, offers: list<array{id: string, title: string, subtitle: string|null, image: string|null, link: string, tags: list<array{label: string, tone: string}>}>, empty: string, action: null, note: null}
     */
    public function overviewDay(Authenticatable $owner, Carbon $day, string $locale): array
    {
        $listing = new ReceivedBookingListing($owner);
        $next = $day->copy()->addDay();
        $rows = [];
        $all = new Collection;
        foreach ($this->offersOf($owner) as $offer) {
            $bookings = $this->bookings($offer, $day, $next)
                ->filter(fn (Booking $booking): bool => $booking->type === BookingTypeEnum::VISIT ? $this->visitsOn($booking, $day) : $this->coversNight($booking, $day))
                ->values();
            $awaiting = $bookings->filter(fn (Booking $booking): bool => $booking->isAwaitingAnswer())->count();
            $accepted = $bookings->filter(fn (Booking $booking): bool => in_array($booking->status, BookingStatusEnum::held(), true))->count();
            $state = $this->states($offer, $day, $next)[$day->toDateString()];
            if ($awaiting === 0 && $accepted === 0 && $state !== 'blocked') {
                continue;
            }
            $all = $all->merge($bookings);
            // Ses pastilles du jour : en attente, acceptées, bloqué ; plus « En conflit », le chevauchement la classe seulement
            // en tête (décision 2026-12-12-calendrier-sans-pastille-conflit).
            $tags = array_values(array_filter([
                $awaiting > 0 ? ['label' => trans_choice('offer::booking.calendar.offer_tags.pending', $awaiting, ['count' => $awaiting], $locale), 'tone' => BookingStatusEnum::PENDING->tone()] : null,
                $accepted > 0 ? ['label' => trans_choice('offer::booking.calendar.offer_tags.accepted', $accepted, ['count' => $accepted], $locale), 'tone' => 'success'] : null,
                $state === 'blocked' || $offer->blockedDates()->whereDate('date', $day->toDateString())->exists() ? ['label' => __('offer::booking.calendar.legend.blocked', [], $locale), 'tone' => 'blocked'] : null,
            ]));
            $rows[] = [
                'id' => (string) $offer->getKey(),
                'title' => $this->offerTitle($offer, $locale),
                // L'adresse seule, sans le titre composé (« mes offres page calendrier cards ajouter l'adresse », puis
                // « enlever le titre composé ») ; sans adresse, rien.
                'subtitle' => $offer->addressLine(),
                'image' => MediaUrl::onRequestHost($offer->photoUrl('list')),
                // Son calendrier, sur ce jour : on y répond et on y bloque.
                'link' => '/offers/'.$offer->getKey().'/calendar?day='.$day->toDateString(),
                // Un écran de l'app : en page (contrat 2026-12-19-ouverture-servie-partout).
                'opens_in' => AppScreen::PAGE,
                'tags' => $tags,
                'rank' => $state === 'conflict' ? 0 : ($awaiting > 0 ? 1 : 2),
            ];
        }
        // D'abord les chevauchements, puis les demandes en attente, puis le reste ; chacun par titre.
        usort($rows, fn (array $a, array $b): int => [$a['rank'], $a['title']] <=> [$b['rank'], $b['title']]);

        return [
            'title' => ucfirst($day->copy()->locale($locale)->isoFormat('dddd LL')),
            /** Toutes les demandes à plat, avec le titre de l'offre : pour une app qui ne connaît pas `offers`. */
            'items' => $this->cards($listing, $all->sortBy('check_in')->values(), $locale),
            /**
             * Une ligne par offre concernée ce jour-là, à la place des demandes (décision 2026-12-02-calendrier-offres-du-jour) :
             * sa photo, son titre, ses pastilles ; elle ouvre son calendrier sur ce jour.
             */
            'offers' => array_map(fn (array $row): array => array_diff_key($row, ['rank' => true]), $rows),
            'empty' => __('offer::booking.calendar.empty_day', [], $locale),
            'action' => null,
            'note' => null,
        ];
    }

    /**
     * Ses offres du pays courant, comme dans « Mes offres » (décision 2026-11-18-espace-pays).
     *
     * @return Collection<int, Offer>
     */
    private function offersOf(Authenticatable $owner): Collection
    {
        return Offer::query()
            ->where('user_id', $owner->getAuthIdentifier())
            ->where('country_id', CurrentCountry::require()->getKey())
            ->get();
    }

    /**
     * Le panneau d'un jour : ses demandes en attente ou acceptées, en cartes avec
     * Accepter / Refuser ; « Bloquer ce jour » (libre, à venir, sans séjour accepté)
     * ou « Débloquer ».
     *
     * @return array{title: string, items: list<array<string, mixed>>, empty: string, action: array{label: string, style: string, confirm: string|null, submission: array<string, mixed>}|null, note: string|null}
     */
    public function day(Offer $offer, Carbon $day, Authenticatable $owner, string $locale): array
    {
        // Ses cartes sans le titre de l'offre : le calendrier est le sien (« dans page detail calendrier cards enlever le
        // titre de l'offre ») ; celui de toutes les offres le garde.
        $listing = (new ReceivedBookingListing($owner))->withoutOfferTitle();
        $bookings = $this->bookings($offer, $day, $day->copy()->addDay())
            ->filter(fn (Booking $booking): bool => $booking->type === BookingTypeEnum::VISIT ? $this->visitsOn($booking, $day) : $this->coversNight($booking, $day));
        $isBlocked = $offer->blockedDates()->whereDate('date', $day->toDateString())->exists();
        $hasAccepted = $bookings->contains(fn (Booking $booking): bool => $booking->type === BookingTypeEnum::STAY && in_array($booking->status, BookingStatusEnum::held(), true));
        $parameters = ['offer' => $offer->getKey(), 'date' => $day->toDateString()];
        // Le jour en toutes lettres dans le bouton et sa confirmation (décision 2026-12-02-calendrier-sans-erreur).
        $date = ['date' => $day->copy()->locale($locale)->isoFormat(__('offer::booking.calendar.day_format', [], $locale))];

        $action = null;
        $note = null;
        if (! $day->lessThan($offer->localToday())) {
            if ($isBlocked) {
                $action = $this->action(__('offer::booking.calendar.unblock', $date, $locale), 'default', null, Submission::toRoute('api.v1.offers.blocked-dates.destroy', SuccessAction::BACK, __('offer::booking.calendar.unblocked', [], $locale), parameters: $parameters));
            } elseif ($hasAccepted) {
                $note = __('offer::booking.calendar.block_accepted', [], $locale);
            } else {
                // Son formulaire, dans un panneau à la hauteur de son contenu : ce qui suit (combien de demandes en attente
                // seront refusées, sans nommer leurs auteurs, décision 2026-12-02-indisponible-sans-noms), puis « Rendre
                // indisponible » (« faire un formulaire qui s'ouvre dans un panel avec hauteur adaptée »).
                $action = [
                    'label' => __('offer::booking.calendar.block', $date, $locale),
                    'style' => 'destructive',
                    'confirm' => null,
                    'submission' => null,
                    'form' => ['form' => OfferBlockDayForm::name(), 'record' => OfferBlockDayForm::record($offer, $day)],
                    'opens_in' => 'sheet',
                ];
            }
        }

        $cards = $this->cards($listing, $bookings, $locale);

        return [
            'title' => ucfirst($day->copy()->locale($locale)->isoFormat('dddd LL')).($isBlocked ? ' · '.__('offer::booking.calendar.legend.blocked', [], $locale) : ''),
            /** Les demandes en cartes : pour une app qui ne connaît pas `entries`. */
            'items' => $cards,
            // Plus de lignes d'agenda (`entries`) : l'app montre les cartes, qui portent leurs boutons (décision
            // 2026-12-07-calendrier-boutons-sur-les-cartes).
            'empty' => __('offer::booking.calendar.empty_day', [], $locale),
            'action' => $action,
            'note' => $note,
        ];
    }

    /**
     * La grille d'un mois : chaque jour, son état (`past` avant aujourd'hui, sinon `$state`).
     *
     * @param  callable(string): string  $state
     * @return list<array{date: string, day: int, state: string, dot: string|null}>
     */
    /**
     * Le jour sur lequel ouvrir le calendrier d'une offre (décision 2026-12-03-calendrier-prochain-jour-a-traiter) :
     * le premier jour d'une demande en attente, à partir d'aujourd'hui (il faut l'accepter ou la refuser) ; `null` sans
     * demande en attente (le calendrier s'ouvre alors sur aujourd'hui). Les acceptées n'attendent rien ; les annulées,
     * refusées et expirées ne sont pas dans le calendrier.
     */
    public function nextDayToHandle(Offer $offer): ?string
    {
        $first = $offer->bookings()->awaitingAnswer()->orderBy('check_in')->first();

        return $first?->check_in->max($offer->localToday())->toDateString();
    }

    private function grid(Carbon $today, Carbon $from, Carbon $to, callable $state): array
    {
        $days = [];
        for ($day = $from->copy(); $day->lessThan($to); $day->addDay()) {
            $date = $day->toDateString();
            $days[] = [
                'date' => $date,
                'day' => (int) $day->day,
                /** `past`, `conflict`, `accepted`, `blocked`, `pending` ou `free` ; pour un séjour ses nuits, pour une visite son jour. */
                'state' => $day->lessThan($today) ? 'past' : $state($date),
                /** Plus de point : une visite colore son jour (gardé pour les anciennes versions de l'app). */
                'dot' => null,
            ];
        }

        return $days;
    }

    /**
     * L'état de chaque jour de `[$from, $to[` pour une offre : `conflict`, `accepted`, `blocked`, `pending` ou `free`.
     *
     * @return array<string, string>
     */
    private function states(Offer $offer, Carbon $from, Carbon $to): array
    {
        $bookings = $this->bookings($offer, $from, $to);
        $blocked = $this->blocked($offer, $from, $to);

        $states = [];
        for ($day = $from->copy(); $day->lessThan($to); $day->addDay()) {
            $date = $day->toDateString();
            $stays = $bookings->filter(fn (Booking $booking): bool => $booking->type === BookingTypeEnum::STAY && $this->coversNight($booking, $day));
            $visits = $bookings->filter(fn (Booking $booking): bool => $booking->type === BookingTypeEnum::VISIT && $this->visitsOn($booking, $day));
            $isBlocked = in_array($date, $blocked, true);
            // Une visite colore son jour comme un séjour ses nuits (décision 2026-11-20-calendrier-visites).
            // Acceptée ou terminée : la nuit est prise (décision 2026-11-22-statut-termine-enregistre).
            $stayAccepted = $stays->contains(fn (Booking $booking): bool => in_array($booking->status, BookingStatusEnum::held(), true));
            // En attente : sans les expirées (décision 2026-11-22-statuts-terminee-expiree).
            $stayPendingCount = $stays->filter(fn (Booking $booking): bool => $booking->isAwaitingAnswer())->count();
            $stayPending = $stayPendingCount > 0;
            $visitPendingCount = $visits->filter(fn (Booking $booking): bool => $booking->isAwaitingAnswer())->count();
            $visitPending = $visitPendingCount > 0;
            $accepted = $stayAccepted || $visits->contains(fn (Booking $booking): bool => in_array($booking->status, BookingStatusEnum::held(), true));
            $pending = $stayPending || $visitPending;
            // Chevauchement : un séjour en attente sur une nuit prise ou bloquée, ou deux séjours en attente sur la même nuit
            // (décision 2026-11-22-calendrier-chevauchement-en-attente) ; une visite en attente sur un jour bloqué. Plusieurs
            // visites le même jour s'acceptent toutes : plus un chevauchement (décision 2026-12-06-contrat-vente).
            $conflict = ($stayPending && ($stayAccepted || $isBlocked || $stayPendingCount > 1)) || ($visitPending && $isBlocked);

            $states[$date] = match (true) {
                $conflict => 'conflict',
                $accepted => 'accepted',
                $isBlocked => 'blocked',
                $pending => 'pending',
                default => 'free',
            };
        }

        return $states;
    }

    /**
     * Les demandes en cartes de « Demandes reçues », les mêmes que dans la liste (décision
     * 2026-11-22-calendrier-carte-demandes-recues) : le nom du membre (sans lien), le statut, le type de demande
     * et les dates, la date de la réservation (sans le message ni la pastille des non lues) ; la carte ouvre la page de
     * la demande. Avec « Accepter » et « Refuser » tant qu'elle attend, puis afficher ou masquer l'adresse.
     *
     * @param  Collection<int, Booking>  $bookings
     * @return list<array<string, mixed>>
     */
    private function cards(ReceivedBookingListing $listing, Collection $bookings, string $locale): array
    {
        $current = app()->getLocale();
        app()->setLocale($locale);

        // Relues par la requête de la liste : sa notification du fil, son dernier message, ses non lues.
        $rows = $listing->query()->whereKey($bookings->modelKeys())->get()->keyBy(fn (Booking $booking): int => (int) $booking->getKey());
        $cards = [];
        foreach ($bookings as $booking) {
            $row = $rows->get((int) $booking->getKey()) ?? $booking;
            // Sans la pastille des non lues, ni le message, ni le lien du membre (décisions 2026-11-22-calendrier-sans-non-lues,
            // 2026-11-22-calendrier-sans-message et 2026-11-22-calendrier-membre-sans-lien).
            // Comme dans la liste, en carte de « Messages » : le statut et l'offre dans la ligne sous le membre (décision
            // 2026-12-10-demandes-comme-messages). Sous le nom du membre, la date de la réservation, comme partout, plutôt que
            // celle de sa dernière notification (décision 2026-12-11-calendrier-date-de-la-reservation).
            $item = $listing->item($row)->unreadCount(0)->quote(null)->date($booking->created_at?->toIso8601String());
            // La carte n'ouvre plus rien : elle porte les boutons de la demande (décisions
            // 2026-12-07-calendrier-boutons-sur-les-cartes et 2026-12-08-calendrier-cartes-sans-lien).
            $item->link(null);
            $reader = request()->user();
            if ($reader instanceof User) {
                $buttons = array_values(array_filter(app(BookingSpaceMenu::class)->buttons($booking, $reader), fn (array $button): bool => ! BookingSpaceMenu::isReviewForm($button['form']) && ! in_array($button['form'], [BookingCancelForm::name(), BookingNoStayForm::name(), BookingContestForm::name()], true)));
                // Annuler une réservation acceptée, ou dire que le séjour n'a pas eu lieu : depuis sa page, pas d'ici ; la carte garde ses pastilles (contrat
                // 2026-12-25-annulation-tardive).
                // Accepter ou refuser sur la carte : pas de pastilles, le bouton dit ce qu'il reste à faire (décision
                // 2026-12-12-calendrier-pastilles-sans-boutons).
                if ($buttons !== []) {
                    $item->clearCounters();
                }
                foreach ($buttons as $button) {
                    // « Laisser un avis » : déjà posé par la carte de la liste, retiré plus haut.
                    // Dans un panneau à sa hauteur (décision 2026-12-07-calendrier-boutons-en-panneau).
                    $item->action($button['label'], ($button['destructive'] ?? false) ? 'destructive' : 'primary', form: $button['form'], record: $button['record'], opensIn: 'sheet');
                }
            }
            $cards[] = $item->toArray();
        }
        app()->setLocale($current);

        return $cards;
    }

    /**
     * Les demandes en attente ou acceptées qui touchent `[$from, $to[`.
     *
     * @return Collection<int, Booking>
     */
    private function bookings(Offer $offer, Carbon $from, Carbon $to): Collection
    {
        return $offer->bookings()
            ->whereIn('status', [BookingStatusEnum::PENDING, BookingStatusEnum::EXPIRED, ...BookingStatusEnum::held()])
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $stays) => $stays->overlapping($from, $to))
                ->orWhere(fn (Builder $visits) => $visits->where('type', BookingTypeEnum::VISIT)
                    ->where(fn (Builder $dates) => $dates
                        ->where(fn (Builder $first) => $first->whereDate('check_in', '>=', $from->toDateString())->whereDate('check_in', '<', $to->toDateString()))
                        ->orWhere(fn (Builder $second) => $second->whereDate('check_out', '>=', $from->toDateString())->whereDate('check_out', '<', $to->toDateString())))))
            ->with(['user', 'offer'])
            ->orderBy('check_in')
            ->get();
    }

    /**
     * @return list<string>
     */
    private function blocked(Offer $offer, Carbon $from, Carbon $to): array
    {
        return $offer->blockedDates()
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<', $to->toDateString())
            ->pluck('date')
            ->map(fn (Carbon $date): string => $date->toDateString())
            ->values()
            ->all();
    }

    /** Une visite tombe ce jour-là : sa date, ou la seconde date proposée. */
    private function visitsOn(Booking $booking, Carbon $day): bool
    {
        // Une seule date de visite (décision 2026-11-22-visite-une-seule-date).
        return $booking->check_in->isSameDay($day);
    }

    private function coversNight(Booking $booking, Carbon $day): bool
    {
        return $booking->type === BookingTypeEnum::STAY && $booking->check_out !== null && ! $booking->check_in->greaterThan($day) && $booking->check_out->greaterThan($day);
    }

    /**
     * Lundi à dimanche, abrégés dans la langue (« lu », « ma »…).
     *
     * @return list<string>
     */
    private function weekdays(string $locale): array
    {
        $monday = now()->startOfWeek(Carbon::MONDAY);

        return array_map(fn (int $offset): string => ucfirst($monday->copy()->addDays($offset)->locale($locale)->isoFormat('dd')), range(0, 6));
    }

    /**
     * Les couleurs de la grille d'une offre, avec les mots des statuts des demandes (décision 2026-12-02-legende-statuts).
     *
     * @return list<array{kind: string, tone: string, label: string}>
     */
    private function legend(string $locale): array
    {
        $label = fn (string $key): string => __('offer::booking.calendar.legend.'.$key, [], $locale);

        return array_map(fn (string $tone): array => ['kind' => 'day', 'tone' => $tone, 'label' => $label($tone)], ['accepted', 'pending', 'conflict', 'blocked']);
    }

    /** Le titre saisi par le propriétaire, dans la langue (sa langue de saisie à défaut). */
    private function offerTitle(Offer $offer, string $locale): string
    {
        return (string) $offer->getTranslation('title', $locale);
    }

    /**
     * @return array{label: string, style: string, confirm: string|null, submission: array<string, mixed>}
     */
    private function action(string $label, string $style, ?string $confirm, Submission $submission): array
    {
        return ['label' => $label, 'style' => $style, 'confirm' => $confirm, 'submission' => $submission->toArray()];
    }
}
