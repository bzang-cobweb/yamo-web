<?php

namespace Modules\Offer\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Submission;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Models\Booking;
use Modules\Offer\Notifications\BookingNotification;
use Modules\Offer\Services\MemberProfile;
use Modules\Offer\Services\OfferAvailability;
use Modules\Offer\Support\ReviewPanel;

/**
 * Accepter une demande, comme on la refuse (décision 2026-11-22-accepter-avec-message) : `?record=` est la demande.
 * Sous le titre, le membre et les dates, et l'avertissement si d'autres demandes en attente la chevauchent ; un
 * message facultatif pour le membre ; la réponse part à `POST /api/v1/bookings/{booking}/answer` (« accepter » déjà
 * choisi).
 */
class BookingAcceptForm extends Form
{
    private ?Booking $booking = null;

    public static function name(): string
    {
        return 'offer.booking.accept';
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
        return array_values(array_filter([
            Field::hidden('answer')->default(BookingAnswerForm::ACCEPT),
            // D'abord les demandes refusées en l'acceptant (décision 2026-12-08-conflits-en-cases), ou, pour une visite, les
            // autres visites du jour acceptées aussi (décision 2026-12-08-visites-a-cocher) ; puis le message, qui part à
            // toutes les demandes acceptées (décision 2026-12-08-ordre-champs-accepter).
            $this->conflictsField(),
            $this->otherVisitsField(),
            Field::textarea('acceptance_message')
                ->label(__('offer::booking.answer.acceptance_message'))
                ->maxLength(Booking::MESSAGE_MAX_LENGTH),
        ]));
    }

    /** Pas de titre à part : le client en tête, avec l'offre et les dates (décision 2026-12-10-accepter-visite-titre). */
    public function title(): string
    {
        return $this->booking === null ? __('offer::booking.profile.accept_title') : '';
    }

    /** L'action dans la barre : « Accepter la visite », « Accepter le séjour » (décision 2026-12-10-accepter-visite-titre). */
    public function navigationTitle(): ?string
    {
        // « Visite », « Séjour » : ce qu'on accepter ; l'action est sur le bouton (décision
        // 2026-12-17-accepter-refuser-titre-type-offre).
        return $this->booking === null ? __('offer::booking.profile.accept_title') : $this->booking->type->label();
    }

    /** Sous le titre de la barre, le titre de l'offre (décision 2026-12-17-accepter-refuser-titre-type-offre). */
    public function navigationSubtitle(): ?string
    {
        $title = $this->booking === null ? '' : trim(ReviewPanel::title($this->booking));

        return $title === '' ? null : $title;
    }

    /** Le client : sa photo, son nom, puis l'offre et les dates (décision 2026-12-10-accepter-visite-titre). */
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

    /**
     * Plus de note : les demandes qui seront refusées sont une liste de cases (décision
     * 2026-12-08-conflits-en-cases) ; les autres visites du jour, en note de leur case (décision
     * 2026-11-22-accepter-visites-note-case).
     */
    public function notice(): ?string
    {
        return null;
    }

    /**
     * Les demandes en attente qui chevauchent ses dates : des cases, toutes cochées ; les cochées sont refusées en
     * l'acceptant (décisions 2026-12-08-conflits-en-cases et 2026-12-08-conflits-a-cocher) ; le membre, puis le type et
     * les dates dessous.
     */
    private function conflictsField(): ?Field
    {
        $others = $this->booking === null ? collect() : app(OfferAvailability::class)->overlappingPending($this->booking);

        // L'aide en rouge : les sélectionnées seront refusées (décision 2026-12-08-aide-en-rouge).
        return $this->bookingsField('conflicts', $others, 'offer::booking.profile.accept_conflicts', 'offer::booking.profile.accept_overlaps')?->helpDanger();
    }

    /**
     * Les autres visites en attente le même jour, comme les conflits : toutes sélectionnées ; les sélectionnées sont
     * acceptées aussi (décision 2026-12-08-visites-a-cocher).
     */
    private function otherVisitsField(): ?Field
    {
        $others = $this->booking === null ? collect() : app(OfferAvailability::class)->sameDayPendingVisits($this->booking);

        // « 2 demandes de visite le même jour » (décision 2026-12-08-visites-meme-jour-note).
        return $this->bookingsField('other_visits', $others, 'offer::booking.profile.accept_visits', 'offer::booking.profile.accept_visits_help');
    }

    /**
     * Une liste de demandes à sélectionner, toutes sélectionnées : la note `$notice` (« N demandes en conflit »), l'aide
     * `$help` ; chacune,
     * le membre puis son type et ses dates.
     *
     * @param  Collection<int, Booking>  $others
     */
    private function bookingsField(string $name, Collection $others, string $notice, string $help): ?Field
    {
        if ($others->isEmpty()) {
            return null;
        }
        $others->load('user');
        $locale = app()->getLocale();

        return Field::checkboxGroup($name)
            // « 2 demandes en conflit » en libellé (décision 2026-12-08-conflits-libelle) ; dessous, en aide : « Les demandes
            // sélectionnées seront refusées / aussi acceptées. »
            ->label(trans_choice($notice, $others->count(), ['count' => $others->count()]))
            ->help(__($help))
            // Le client sur une ligne, le type et les dates dessous, comme sous le titre de l'offre (décisions 2026-12-08-conflits-en-cases et 2026-12-10-conflits-dates-comme-en-tete).
            ->options($others->mapWithKeys(fn (Booking $other): array => [(string) $other->getKey() => $other->user?->display_name."\n".$other->threadSubtitle($locale)])->all())
            // Toutes cochées ; décochée, une demande reste en attente (décision 2026-12-08-conflits-a-cocher).
            ->default($others->map(fn (Booking $other): string => (string) $other->getKey())->values()->all());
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
            __('offer::booking.profile.accepted_notice', ['request' => BookingNotification::requestLabel($this->booking?->type)]),
            parameters: ['booking' => $this->booking->getKey()],
        );
    }

    /** Le verbe et l'objet, comme la barre : « Accepter la visite » (décision 2026-12-10-boutons-verbe). */
    public function submitLabel(): string
    {
        return (string) __('offer::booking.profile.accept_panel.'.($this->booking?->type->value ?? 'stay'));
    }
}
