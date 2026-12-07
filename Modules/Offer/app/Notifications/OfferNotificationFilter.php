<?php

namespace Modules\Offer\Notifications;

use Bza\Form\Support\ContainsSearch;
use Bza\Form\Support\Field;
use Bza\Form\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Modules\Auth\Models\User;
use Modules\Notification\Contracts\NotificationFilter;
use Modules\Notification\Support\NotificationThreads;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingStepEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Enums\RentalTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Support\BookingCache;
use Modules\Subscription\Notifications\SubscriptionNotificationFilter;

/**
 * Les filtres des notifications liées à une offre (décision
 * 2026-11-20-filtres-notifications) :
 * - un type, « Réservation » : les notifications d'une demande, une classe par action (`BookingNotification`) ;
 * - pour ce type : le statut réel de la demande (filtre « Statut » commun), le logement, le type de location ;
 * - la recherche, dans le titre du logement.
 *
 * Une notification sans offre ne passe pas le filtre « Logement ».
 */
class OfferNotificationFilter implements NotificationFilter
{
    /**
     * La clé du type « Réservation » dans le filtre « Type » : toutes les actions d'une demande ; aussi le préfixe du fil
     * d'une demande, `booking:{demande}` (décision 2026-11-26-prefixes-de-fil-des-filtres).
     */
    /** Le sujet « Offre » du filtre « Concerne », la clé de l'offre parmi les types abonnables (décision 2026-12-06-filtre-offre-ou-partenaire). */
    public const SUBJECT = 'offer';

    public const BOOKING = 'booking';

    /**
     * La clé du type « Message » : les messages à l'éditeur d'une offre (décision 2026-11-26-filtre-type-en-puces) ; aussi
     * le préfixe de leur fil, `offer_message:{offre}:{membre}` (décision 2026-11-26-prefixes-de-fil-des-filtres).
     */
    public const MESSAGE = 'offer_message';

    /**
     * La clé du type « Avis » : les invitations à donner son avis (au membre) et à noter le membre (au propriétaire), après
     * un séjour terminé (décision 2026-12-07-invitations-avis-sejour). Des cartes à elles, sans fil ni statut.
     */
    public const REVIEW = 'review';

    /** Le filtre caché « ses propres offres » (`?filter[my_offers]=1`, décision 2026-12-02-barre-mes-offres). */
    public const MY_OFFERS = 'my_offers';

    /**
     * Caché : les notifications d'une seule de ses offres, ouvertes depuis la page de l'offre ; fixe, il reste après
     * « Effacer » et « Appliquer » et ne compte pas dans le badge (décision 2026-12-05-notifications-offre-filtre-fixe).
     */
    public const FOR_OFFER = 'for_offer';

    /** Le préfixe du fil d'une demande : `booking:` (`booking:12`, décision 2026-11-26-prefixes-de-fil-des-filtres). */
    public static function bookingThreadPrefix(): string
    {
        return self::BOOKING.':';
    }

    /**
     * Le préfixe du fil d'une discussion avec l'éditeur : `offer_message:` (`offer_message:12:37`, décision
     * 2026-11-26-prefixes-de-fil-des-filtres).
     */
    public static function messageThreadPrefix(): string
    {
        return self::MESSAGE.':';
    }

    /**
     * Le filtre « Type » : « Réservation », toutes les actions d'une demande (décisions 2026-11-22-notification-par-action
     * et 2026-11-24-notifications-types-reservation-partenaire) ; le statut se choisit ensuite dans « Statut ».
     */
    public function types(): array
    {
        return [
            // Ses étapes et ses messages (décision 2026-12-04-messages-demande).
            self::BOOKING => ['label' => __('offer::booking.notify.filter_type'), 'types' => [...BookingStepEnum::notifications(), BookingMessageReceived::class], 'subject' => self::SUBJECT],
            // Les messages à l'éditeur, sans statut (décision 2026-11-26-filtre-type-en-puces).
            self::MESSAGE => ['label' => __('offer::message.notify.filter_type'), 'types' => [OfferMessageReceived::class], 'subject' => self::SUBJECT],
            // Les invitations d'avis, sans statut (décision 2026-12-07-invitations-avis-sejour).
            // Sur sa page, pas de sous-titre (décision 2026-12-07-avis-sans-sous-titre-ni-menu), le texte de la carte dans un
            // encadré (décision 2026-12-07-avis-texte-dans-le-detail), « Info » avec sa réservation (décision
            // 2026-12-07-avis-info-reservation).
            self::REVIEW => ['label' => __('offer::guest_review.filter_type'), 'types' => [BookingReviewInvitation::class, GuestReviewInvitation::class], 'subject' => self::SUBJECT, 'page_label' => null, 'page_text' => true],
        ];
    }

    /** « Offre » dans le filtre « Concerne » (décision 2026-12-06-filtre-offre-ou-partenaire). */
    public function subjects(): array
    {
        return [self::SUBJECT => (string) __('offer::offer.notify_subject')];
    }

    /**
     * La pastille d'une notification de demande : le statut **réel** de la demande,
     * lu à l'affichage (décision 2026-11-20-statut-reel) ; à défaut (demande supprimée,
     * ancienne notification sans `booking_id`), celui que nomme l'étape notifiée.
     */
    /** Les demandes de ces notifications, lues en une fois (décision 2026-11-20-cache-fil). */
    public function prepare(array $notifications): void
    {
        $ids = [];
        foreach ($notifications as $notification) {
            $id = ((array) $notification->data)['booking_id'] ?? null;
            if (BookingStepEnum::fromNotification($notification->getAttribute('type')) !== null && is_int($id)) {
                $ids[] = $id;
            }
        }

        app(BookingCache::class)->load($ids);
    }

    /**
     * Le titre d'une demande, le type de l'action (« Demande de visite reçue », « Demande de séjour acceptée »), dans la
     * langue du lecteur (décisions 2026-11-22-notification-par-action et 2026-11-26-titre-calcule) ; `null` pour une
     * autre notification.
     */
    public function title(DatabaseNotification $notification, User $reader): ?string
    {
        // Un message dans le fil d'une demande : sa carte dit la demande, comme ses étapes (décision 2026-12-04-messages-demande).
        if ($notification->getAttribute('type') === BookingMessageReceived::class) {
            return BookingNotification::title(BookingStepEnum::RECEIVED, false, $this->bookingType($notification));
        }
        $step = BookingStepEnum::fromNotification($notification->getAttribute('type'));
        if ($step === null) {
            return null;
        }

        // Sa propre action : le lecteur en est l'auteur (décision 2026-11-24-notifications-fil-de-groupe).
        return BookingNotification::title($step, app(NotificationThreads::class)->isOwn($notification, $reader), $this->bookingType($notification));
    }

    /**
     * Le type de la demande d'une notification : celui de la demande, sinon celui enregistré à l'envoi (une demande
     * supprimée) ; `null` pour une ancienne notification d'une demande supprimée (décision
     * 2026-11-26-titres-type-de-demande).
     */
    private function bookingType(DatabaseNotification $notification): ?BookingTypeEnum
    {
        $data = (array) $notification->data;
        $id = $data['booking_id'] ?? null;
        $booking = is_int($id) ? app(BookingCache::class)->find($id) : null;

        return $booking?->type ?? (is_string($data['booking_type'] ?? null) ? BookingTypeEnum::tryFrom($data['booking_type']) : null);
    }

    /**
     * Une notification de demande que le lecteur n'a pas reçue : sa propre action, rédigée pour lui à partir de la
     * demande, dans sa langue (« Vous avez accepté la demande de … », décision 2026-11-24-notifications-fil-de-groupe) ;
     * `null` si la demande n'existe plus.
     */
    public function forReader(DatabaseNotification $notification, User $reader): ?array
    {
        if ($notification->getAttribute('type') === OfferMessageReceived::class) {
            return $this->messageForReader($notification, $reader);
        }

        $step = BookingStepEnum::fromNotification($notification->getAttribute('type'));
        if ($step === null) {
            return null;
        }

        $data = (array) $notification->data;
        $id = $data['booking_id'] ?? null;
        $booking = is_int($id) ? app(BookingCache::class)->find($id) : null;
        if ($booking === null) {
            return null;
        }

        return BookingNotification::for($booking, $step, edited: (bool) ($data['edited'] ?? false))->toArray($reader);
    }

    /**
     * Son propre message, lu par son expéditeur (décision 2026-11-26-messages-editeur) : rédigé dans sa langue, et
     * « Répondre » rouvre le formulaire avec le `record` qui lui convient (l'éditeur répond au membre, le membre écrit à
     * l'éditeur). `null` si l'offre n'existe plus.
     *
     * @return array<string, mixed>|null
     */
    private function messageForReader(DatabaseNotification $notification, User $reader): ?array
    {
        $data = (array) $notification->data;
        $offerId = $data['offer_id'] ?? null;
        $memberId = $data['member_id'] ?? null;
        $offer = is_int($offerId) ? Offer::query()->withTrashed()->find($offerId) : null;
        if (! $offer instanceof Offer || ! is_int($memberId)) {
            return null;
        }

        return OfferMessageReceived::data($offer, $memberId, (string) ($data['message'] ?? ''), (int) $reader->getKey() === (int) $offer->user_id);
    }

    public function tag(DatabaseNotification $notification): ?array
    {
        // Un message : le statut réel de sa demande (décision 2026-12-04-messages-demande).
        if ($notification->getAttribute('type') === BookingMessageReceived::class) {
            $id = ((array) $notification->data)['booking_id'] ?? null;
            $booking = is_int($id) ? app(BookingCache::class)->find($id) : null;

            return $booking?->statusTag();
        }
        $step = BookingStepEnum::fromNotification($notification->getAttribute('type'));
        if ($step === null) {
            return null;
        }

        $id = ((array) $notification->data)['booking_id'] ?? null;
        $booking = is_int($id) ? app(BookingCache::class)->find($id) : null;

        // « Terminée » ou « Expirée » d'après les dates (décision 2026-11-22-statuts-terminee-expiree).
        return $booking !== null ? $booking->statusTag() : self::statusTag($step->status());
    }

    /** L'étape d'une demande dans son suivi (« Demande acceptée »), dans la langue du lecteur. */
    public function step(DatabaseNotification $notification, User $reader): ?string
    {
        // Un message (décisions 2026-11-26-messages-editeur et 2026-12-04-messages-demande) : sa bulle montre son texte, à
        // défaut « Message ».
        if (in_array($notification->getAttribute('type'), [OfferMessageReceived::class, BookingMessageReceived::class], true)) {
            return __('offer::message.notify.title');
        }

        $step = BookingStepEnum::fromNotification($notification->getAttribute('type'));

        return $step === null ? null : BookingNotification::stepLabel($step, $this->bookingType($notification));
    }

    /** La pastille d'un statut de demande : son libellé et sa couleur. Aussi dans le calendrier. */
    public static function statusTag(BookingStatusEnum $status): array
    {
        return ['label' => $status->label(), 'tone' => $status->tone()];
    }

    /**
     * Le statut réel d'une demande, dans le filtre « Statut » commun, pour les types d'une demande (décisions
     * 2026-11-20-statut-reel et 2026-11-24-notifications-types-groupes-statut).
     */
    public function statuses(): array
    {
        return collect(BookingStatusEnum::options())
            ->map(fn (string $label): array => ['label' => $label, 'parent' => self::BOOKING])
            ->all();
    }

    /**
     * « Mes offres » : ses demandes, ses messages et ses abonnements (décisions 2026-12-02-notifications-espace-proprietaire
     * et 2026-12-04-filtre-type-abonnement).
     */
    public function scope(array $filters): ?array
    {
        // « Avis » compris (décision 2026-12-07-invitations-avis-sejour).
        return self::scopesToMyOffers($filters) || self::fixedOffer($filters) !== null ? [self::BOOKING, self::MESSAGE, self::REVIEW, SubscriptionNotificationFilter::typeKey(self::SUBJECT)] : null;
    }

    /** La page d'une offre fixe le type de chacun de ses liens : réservations, messages, avis ou abonnement. */
    public function fixedType(array $filters): ?string
    {
        $type = $filters['type'] ?? null;
        if (self::fixedOffer($filters) === null || ! is_string($type)) {
            return null;
        }

        // « Avis » aussi (décision 2026-12-07-invitations-avis-sejour) : « Effacer » ne le retire pas.
        return in_array($type, [self::BOOKING, self::MESSAGE, self::REVIEW, SubscriptionNotificationFilter::typeKey(self::SUBJECT)], true) ? $type : null;
    }

    /** Le nom du lien de la page de l'offre qui l'a ouverte : « Réservations », « Messages », « Abonnement ». */
    public function pageTitle(array $filters): ?string
    {
        return match ($this->fixedType($filters)) {
            self::BOOKING => (string) __('offer::offer.space.bookings'),
            self::MESSAGE => (string) __('offer::offer.space.messages'),
            self::REVIEW => (string) __('offer::offer.space.reviews_link'),
            SubscriptionNotificationFilter::typeKey(self::SUBJECT) => (string) __('subscription::subscription.label'),
            default => null,
        };
    }

    /** « 3 réservations », « 2 messages » depuis la page de l'offre ; l'abonnement garde « notifications ». */
    public function pageCount(array $filters, int $total): ?string
    {
        return match ($this->fixedType($filters)) {
            self::BOOKING => trans_choice('offer::offer.space.bookings_count', $total, ['count' => $total]),
            self::MESSAGE => trans_choice('offer::offer.space.messages_count', $total, ['count' => $total]),
            default => null,
        };
    }

    public function fields(User $user, array $filters = []): array
    {
        // La page d'une offre : son offre est fixée, pas de « Logement » ni de type de location à choisir.
        if (self::fixedOffer($filters) !== null) {
            return [Field::hidden(self::FOR_OFFER), Field::hidden(self::MY_OFFERS)];
        }
        $mine = self::scopesToMyOffers($filters);
        $offer = Field::select('offer')
            ->label(__('offer::booking.profile.filter_offer'))
            // « Mes offres » : seulement les siennes, et pour tout ce qui les touche, messages compris (décision
            // 2026-12-02-notifications-espace-proprietaire).
            ->options($mine ? $this->myOffers($user) : $this->offers($user))
            ->searchable();

        return [
            // Pour une demande de logement : le logement, son type de location ; son statut réel est dans le filtre
            // « Statut » commun (`statuses()`).
            $mine ? $offer : $offer->visibleWhen('type', self::BOOKING),
            // En puces : un ou plusieurs types de location (décision 2026-11-26-filtres-statut-location-en-puces).
            Field::chips('rental_type')
                ->label(__('offer::booking.notify.filter_rental_type'))
                ->options(RentalTypeEnum::options())
                ->visibleWhen('type', self::BOOKING),
            // Caché : seulement ce qui touche ses propres offres (demandes reçues, messages reçus, avis), la barre du bas
            // de « Mes offres » (décision 2026-12-02-barre-mes-offres).
            Field::hidden(self::MY_OFFERS),
            Field::hidden(self::FOR_OFFER),
        ];
    }

    public function apply(Builder $query, array $filters, User $user): void
    {
        // Le statut réel de la demande (décision 2026-11-20-statut-reel) : un ou plusieurs, en puces (décision
        // 2026-11-26-filtres-statut-location-en-puces) ; les statuts d'un autre module sont ignorés ici.
        $statuses = array_values(array_filter(array_map(
            fn (mixed $value): ?BookingStatusEnum => is_string($value) ? BookingStatusEnum::tryFrom($value) : null,
            (array) ($filters['status'] ?? []),
        )));
        if ($statuses !== []) {
            $pending = in_array(BookingStatusEnum::PENDING, $statuses, true);
            $others = array_values(array_filter($statuses, fn (BookingStatusEnum $status): bool => $status !== BookingStatusEnum::PENDING));
            $ids = Booking::query()->whereKey($this->bookingIds($user))
                ->where(function (Builder $bookings) use ($pending, $others): void {
                    // « En attente » : sans les expirées (décision 2026-11-22-statuts-terminee-expiree).
                    if ($pending) {
                        $bookings->orWhere(fn (Builder $awaiting) => $awaiting->awaitingAnswer());
                    }
                    if ($others !== []) {
                        $bookings->orWhereIn('status', $others);
                    }
                })
                ->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
            $query->whereIn('data->booking_id', $ids === [] ? [0] : $ids);
        }

        // Un ou plusieurs types de location, en puces.
        $rentalTypes = array_values(array_filter(array_map(
            fn (mixed $value): ?string => is_string($value) ? RentalTypeEnum::tryFrom($value)?->value : null,
            (array) ($filters['rental_type'] ?? []),
        )));
        if ($rentalTypes !== []) {
            $ids = Offer::query()->withTrashed()->whereKey($this->offerIds($user))->whereIn('details->rental_type', $rentalTypes)->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
            $query->whereIn('data->offer_id', $ids === [] ? [0] : $ids);
        }

        $offer = $filters['offer'] ?? null;
        if (is_scalar($offer) && ctype_digit((string) $offer)) {
            $query->where('data->offer_id', (int) $offer);
        }

        $fixed = self::fixedOffer($filters);
        if ($fixed !== null) {
            $query->where('data->offer_id', $fixed);
        }

        // Ses propres offres, supprimées comprises : ce qu'il reçoit en propriétaire.
        if (self::scopesToMyOffers($filters)) {
            $mine = Offer::query()->withTrashed()->where('user_id', $user->getKey())->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
            $query->whereIn('data->offer_id', $mine === [] ? [0] : $mine);
        }
    }

    public function orSearch(Builder $query, string $term): void
    {
        $ids = Offer::query()->withTrashed()
            ->where(fn (Builder $titles) => ContainsSearch::orWhere($titles, array_map(fn (string $locale): string => "title->{$locale}", Locales::values()), $term))
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        if ($ids !== []) {
            $query->orWhereIn('data->offer_id', $ids);
        }
    }

    /**
     * Les demandes que nomment ses notifications.
     *
     * @return list<int>
     */
    private function bookingIds(User $user): array
    {
        return app(NotificationThreads::class)->visibleTo($user)->get()
            ->map(fn ($notification): int => (int) (((array) $notification->data)['booking_id'] ?? 0))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Les offres que nomment ses notifications.
     *
     * @return list<int>
     */
    private function offerIds(User $user): array
    {
        return app(NotificationThreads::class)->visibleTo($user)->get()
            ->map(fn ($notification): int => (int) (((array) $notification->data)['offer_id'] ?? 0))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** Le filtre caché « mes offres » est-il choisi ? */
    /**
     * L'offre fixée par la page de l'offre (`for_offer`), ou `null`.
     *
     * @param  array<array-key, mixed>  $filters
     */
    private static function fixedOffer(array $filters): ?int
    {
        $offer = $filters[self::FOR_OFFER] ?? null;

        return is_scalar($offer) && ctype_digit((string) $offer) ? (int) $offer : null;
    }

    private static function scopesToMyOffers(array $filters): bool
    {
        return ($filters[self::MY_OFFERS] ?? null) === '1';
    }

    /**
     * Ses propres offres que nomment ses notifications, par titre (« Mes offres »).
     *
     * @return array<string, string>
     */
    private function myOffers(User $user): array
    {
        $ids = Offer::query()->withTrashed()->whereKey($this->offerIds($user))->where('user_id', $user->getKey())->pluck('id')->all();

        return array_intersect_key($this->offers($user), array_flip(array_map('strval', $ids)));
    }

    /**
     * Les offres que nomment ses notifications, par titre.
     *
     * @return array<string, string>
     */
    private function offers(User $user): array
    {
        $ids = $this->offerIds($user);

        return Offer::query()->withTrashed()->whereKey($ids)->get()
            ->sortBy(fn (Offer $offer): string => (string) $offer->getTranslation('title', app()->getLocale()))
            ->mapWithKeys(fn (Offer $offer): array => [(string) $offer->getKey() => (string) $offer->getTranslation('title', app()->getLocale())])
            ->all();
    }
}
