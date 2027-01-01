<?php

namespace Modules\Offer\Models;

use App\Models\Concerns\HasLocalDay;
use App\Models\Setting;
use App\Support\Reference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Number;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;
use Modules\Conversation\Concerns\HasConversation;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Notification\Support\ActorData;
use Modules\Offer\Database\Factories\BookingFactory;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingStepEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Enums\NoStayDecisionEnum;
use Modules\Offer\Notifications\BookingNotification;
use Modules\Offer\Services\BookingService;

/**
 * Une demande d'un membre sur une offre (décision 2026-11-19-contrat-reservations) :
 * un séjour (arrivée, départ, voyageurs) ou une visite (date souhaitée), avec un
 * message ; le propriétaire l'accepte ou la refuse, le membre peut l'annuler.
 *
 * @property int|null $offer_id `null` : l'annonce a été effacée ; la réservation garde sa copie
 * @property int $user_id
 * @property BookingTypeEnum $type
 * @property Carbon $check_in
 * @property Carbon|null $check_out départ d'un séjour ; seconde date proposée d'une visite (facultative)
 * @property int|null $guests
 * @property string|null $message
 * @property string|null $unit_price
 * @property string|null $discount
 * @property string|null $total
 * @property string|null $currency
 * @property BookingStatusEnum $status
 * @property string|null $refusal_message
 * @property string|null $acceptance_message le message facultatif d'une acceptation (décision 2026-11-22-accepter-avec-message)
 * @property string|null $cancel_message
 * @property bool $show_address l'adresse du logement visible du demandeur (décision 2026-11-21-afficher-adresse)
 * @property Carbon|null $answered_at
 * @property Carbon|null $cancelled_at
 * @property BookingCancellationEnum|null $cancellation_reason qui a annulé et pourquoi ; vide avant le 25 décembre 2026
 * @property bool $cancelled_late annulée par l'annonceur à moins du délai du back-office, dit au moment d'annuler
 * @property Carbon|null $review_invited_at l'invitation à donner son avis, une fois terminée (décision 2026-11-22-invitation-avis)
 * @property Carbon|null $review_reminded_at le rappel au client avant la date limite des avis
 * @property Carbon|null $guest_review_reminded_at le même, à l'annonceur
 * @property Carbon|null $guest_review_invited_at l'invitation du propriétaire à noter le membre (décision 2026-12-07-invitations-avis-sejour)
 *                                                Sa copie de l'annonce (contrat 2026-12-23-supprimer-ou-archiver-une-annonce), lue par `listing()` :
 * @property int|null $host_id l'annonceur
 * @property int|null $country_id
 * @property int|null $address_id l'adresse partagée
 * @property string|null $offer_title par langue, en JSON
 * @property string|null $offer_locale sa langue d'origine
 * @property string|null $offer_price
 * @property array<string, mixed>|null $details les attributs du domaine, sous le même nom que sur l'annonce : les filtres du
 *                                              domaine (`Domain::applyFilters()`) valent pour les deux tables
 * @property-read Offer|null $offer
 * @property-read User|null $host
 * @property-read Country|null $country
 * @property-read Address|null $address
 * @property-read User $user
 */
#[Fillable(['reference', 'offer_id', 'user_id', 'type', 'check_in', 'check_out', 'guests', 'message', 'unit_price', 'total', 'discount', 'currency', 'status', 'refusal_message', 'acceptance_message', 'cancel_message', 'show_address', 'answered_at', 'cancelled_at', 'cancellation_reason', 'cancelled_late', 'review_invited_at', 'guest_review_invited_at', 'review_reminded_at', 'guest_review_reminded_at', 'reminded_at'])]
#[UseFactory(BookingFactory::class)]
class Booking extends Model implements Conversable
{
    /** L'adresse affichée par défaut, comme la colonne (décision 2026-11-21-afficher-adresse). */
    protected $attributes = ['show_address' => true];

    /** @use HasFactory<BookingFactory> */
    use HasConversation;

    use HasFactory;
    use HasLocalDay;

    public const MAX_DAYS = 365;

    public const MAX_GUESTS = 20;

    public const MESSAGE_MAX_LENGTH = 1000;

    /**
     * Pour une liste de demandes : sa conversation vue par `$userId` (chantier 2026-12-08-conversations) — son uuid
     * (`conversation_uuid`), ses non lues (`conversation_unread`), sa dernière activité (`conversation_at`), son dernier
     * message ou mot d'étape (`conversation_text`).
     *
     * @param  Builder<self>  $query
     */
    public static function withConversationOf(Builder $query, int|string|null $userId): void
    {
        $conversation = fn (string $column) => Conversation::query()->select($column)
            ->where('topic', Conversation::TOPIC_BOOKING)
            ->where('subject_type', Conversation::typeOf(self::class))
            ->whereColumn('subject_id', 'bookings.id')
            ->limit(1);
        $query->addSelect([
            'conversation_uuid' => $conversation('uuid'),
            'conversation_at' => $conversation('last_message_at'),
            'conversation_unread' => Conversation::query()
                ->join('conversation_participants as reader', 'reader.conversation_id', '=', 'conversations.id')
                ->select('reader.unread_count')
                ->where('reader.user_id', (int) $userId)
                ->where('conversations.topic', Conversation::TOPIC_BOOKING)
                ->where('conversations.subject_type', Conversation::typeOf(self::class))
                ->whereColumn('conversations.subject_id', 'bookings.id')
                ->limit(1),
            'conversation_text' => ConversationMessage::query()
                ->join('conversations', 'conversations.id', '=', 'conversation_messages.conversation_id')
                ->select('conversation_messages.body')
                ->where('conversations.topic', Conversation::TOPIC_BOOKING)
                ->where('conversations.subject_type', Conversation::typeOf(self::class))
                ->whereColumn('conversations.subject_id', 'bookings.id')
                ->whereNotNull('conversation_messages.body')
                ->where('conversation_messages.body', '!=', '')
                ->orderByDesc('conversation_messages.created_at')
                ->orderByDesc('conversation_messages.id')
                ->limit(1),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BookingTypeEnum::class,
            'status' => BookingStatusEnum::class,
            'check_in' => 'date',
            'check_out' => 'date',
            'guests' => 'integer',
            'unit_price' => 'decimal:2',
            'total' => 'decimal:2',
            'discount' => 'decimal:2',
            'answered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'cancellation_reason' => BookingCancellationEnum::class,
            'cancelled_late' => 'boolean',
            'contested_at' => 'datetime',
            'no_stay_decision' => NoStayDecisionEnum::class,
            'no_stay_decided_at' => 'datetime',
            'review_invited_at' => 'datetime',
            'guest_review_invited_at' => 'datetime',
            'review_reminded_at' => 'datetime',
            'guest_review_reminded_at' => 'datetime',
            'answer_reminded_at' => 'datetime',
            'show_address' => 'boolean',
            'offer_price' => 'decimal:2',
            'details' => 'array',
        ];
    }

    /**
     * L'avis du membre sur le logement pour ce séjour (décision 2026-12-07-avis-par-sejour).
     *
     * @return HasOne<OfferReview, $this>
     */
    public function offerReview(): HasOne
    {
        return $this->hasOne(OfferReview::class);
    }

    /**
     * La note que le propriétaire a donnée au membre, une fois la demande terminée (décision 2026-12-07-noter-le-membre).
     *
     * @return HasOne<GuestReview, $this>
     */
    public function guestReview(): HasOne
    {
        return $this->hasOne(GuestReview::class);
    }

    /**
     * L'avis du client, même retiré par l'équipe : a-t-il déjà donné le sien (contrat 2026-12-25-moderation-et-delai-des-avis) ?
     *
     * @return HasOne<OfferReview, $this>
     */
    public function givenOfferReview(): HasOne
    {
        return $this->hasOne(OfferReview::class)->withRemoved();
    }

    /**
     * L'avis de l'annonceur, même retiré par l'équipe.
     *
     * @return HasOne<GuestReview, $this>
     */
    public function givenGuestReview(): HasOne
    {
        return $this->hasOne(GuestReview::class)->withRemoved();
    }

    /** Son avis (`$owner` : celui de l'annonceur), même retiré ; `null` s'il ne l'a jamais donné. */
    public function givenReview(bool $owner): OfferReview|GuestReview|null
    {
        return $owner ? $this->givenGuestReview : $this->givenOfferReview;
    }

    /**
     * Le dernier jour pour donner ou modifier un avis sur ce séjour : le même pour les deux, compté depuis sa fin ; rétabli après sa
     * fin par l'équipe, depuis sa décision (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu). En SQL : `scopeReviewsFromSince()`.
     */
    public function reviewDeadline(): Carbon
    {
        $from = $this->lastDay()->copy()->startOfDay();
        $restored = $this->no_stay_decision === NoStayDecisionEnum::RESTORED && $this->no_stay_decided_at !== null ? $this->localDayOf($this->no_stay_decided_at) : null;

        return ($restored !== null && $restored->greaterThan($from) ? $restored : $from)->addDays(Setting::reviewDays());
    }

    /** La date limite des avis n'est pas passée ; elle compte encore. */
    public function reviewsOpen(): bool
    {
        return $this->reviewDeadline()->greaterThanOrEqualTo($this->localToday());
    }

    /**
     * Un avis peut-il encore être donné ou modifié (`$owner` : par l'annonceur, sinon par le client) ? Un séjour terminé, avant sa
     * date limite, tant que les deux n'ont pas été donnés ; un avis retiré par l'équipe ne se redonne pas. La seule règle, pour
     * l'app, l'API et les invitations ; les droits de la personne sont dans `BookingPolicy`.
     */
    public function canWriteReview(bool $owner): bool
    {
        if ($this->type !== BookingTypeEnum::STAY || ! $this->isCompleted() || ! $this->reviewsOpen()) {
            return false;
        }
        $mine = $this->givenReview($owner);
        if ($mine === null) {
            return true;
        }

        return ! $mine->isRemoved() && $this->givenReview(! $owner) === null;
    }

    /** Pourquoi `canWriteReview` dit non, pour un séjour terminé. */
    public function reviewClosedMessage(bool $owner): string
    {
        return (string) __(match (true) {
            $this->givenReview($owner)?->isRemoved() === true => 'offer::review.removed',
            $this->givenReview($owner) !== null && $this->givenReview(! $owner) !== null => 'offer::review.locked',
            default => 'offer::review.edit_expired',
        });
    }

    /**
     * Les séjours dont la date limite des avis est passée.
     *
     * @param  Builder<self>  $query
     */
    public function scopeReviewsOver(Builder $query): void
    {
        $query->whereNot(fn (Builder $open) => $open->reviewsFromSince(Setting::reviewDays()));
    }

    /**
     * Ceux dont le délai des avis est parti il y a `$days` jours au plus : depuis leur dernier jour, ou la décision qui les a rétablis
     * après lui, chacun dans le jour de son pays. En SQL, comme `reviewDeadline()`.
     *
     * @param  Builder<self>  $query
     */
    public function scopeReviewsFromSince(Builder $query, int $days): void
    {
        $back = fn (Carbon $today): Carbon => $today->subDays($days);
        $query->where(fn (Builder $since) => $since->whereRaw(self::LAST_DAY.' >= '.self::localTodaySql($back))
            ->orWhereRaw("(coalesce(no_stay_decision, '') = 'restored' and coalesce(no_stay_decided_at, '1970-01-01 00:00:00') >= ".self::localMidnightSql($back).')'));
    }

    /**
     * L'offre, même retirée depuis ; `null` une fois effacée. Pour ce qui sert jusqu'à la fin du séjour (calendrier,
     * téléphone, instructions d'arrivée) et pour ses photos ; le reste se lit dans la copie, `listing()`.
     *
     * @return BelongsTo<Offer, $this>
     */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class)->withTrashed();
    }

    /**
     * L'annonceur, supprimé compris, comme sur l'annonce.
     *
     * @return BelongsTo<User, $this>
     */
    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id')->withTrashed();
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return BelongsTo<Address, $this> */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /**
     * L'annonce telle que la réservation l'a gardée : une `Offer` hors de la base, pour que les règles de titre, de prix et
     * d'adresse servent telles quelles. Ni photos, ni téléphone, ni statut : ceux-là sont sur `offer`.
     */
    public function listing(): Offer
    {
        $listing = new Offer;
        $listing->setRawAttributes([
            'id' => $this->offer_id,
            'user_id' => $this->host_id,
            'country_id' => $this->country_id,
            'locale' => $this->offer_locale,
            'title' => $this->offer_title,
            'price' => $this->offer_price,
            'details' => $this->getAttributes()['details'] ?? null,
        ]);

        return $listing->setRelation('user', $this->host)->setRelation('country', $this->country)->setRelation('address', $this->address);
    }

    /** Le titre gardé, seul : sans lire l'annonceur, le pays ni l'adresse, pour les listes. */
    public function offerTitle(string $locale): string
    {
        return (string) (new Offer)->setRawAttributes(['locale' => $this->offer_locale, 'title' => $this->offer_title])->getTranslation('title', $locale);
    }

    /**
     * La photo de l'annonce, à la taille des listes ; l'image par défaut si elle n'en a pas ou n'existe plus (contrat
     * 2026-12-23-supprimer-ou-archiver-une-annonce).
     */
    public function photoUrl(): string
    {
        return $this->offer?->photoUrl('list') ?? asset('images/annonce-sans-photo.png');
    }

    /** L'annonceur de cette réservation est `$user`. */
    public function isHostedBy(?User $user): bool
    {
        return $user !== null && $this->host_id !== null && (int) $this->host_id === (int) $user->getKey();
    }

    /** Copie l'annonce à la demande : tout, sauf ce qui ne sert que jusqu'à la fin du séjour. */
    private function copyOffer(Offer $offer): void
    {
        $this->fillFromOffer($offer);
        $this->host_id = $offer->user_id;
        $this->country_id = $offer->country_id;
        // Un séjour : le prix figé à l'envoi ; une visite n'en a pas : celui de l'annonce ce jour-là.
        $this->offer_price = ($this->type === BookingTypeEnum::STAY ? $this->unit_price : null) ?? $offer->price;
    }

    /**
     * L'annonce a changé et la réservation est encore ouverte : elle la suit (titre, type, adresse, horaires), sauf les
     * montants, la règle d'annulation et le maximum de voyageurs, qui restent ceux de la demande.
     */
    public function followOffer(Offer $offer): void
    {
        $agreed = Arr::only($this->details ?? [], self::agreedDetails());
        $this->fillFromOffer($offer);
        $this->details = [...Arr::except($this->details ?? [], self::agreedDetails()), ...$agreed];
        $this->saveQuietly();
    }

    private function fillFromOffer(Offer $offer): void
    {
        $this->address_id = $offer->offerAddress()->value('address_id');
        $this->offer_title = $offer->getAttributes()['title'] ?? null;
        $this->offer_locale = $offer->locale;
        $this->details = Arr::except($offer->details ?? [], app(DomainRegistry::class)->active()?->accessAttributes() ?? []);
        $this->unsetRelation('address');
    }

    /** @return list<string> */
    private static function agreedDetails(): array
    {
        return app(DomainRegistry::class)->active()?->agreedAttributes() ?? [];
    }

    /**
     * À la création : sa copie de l'annonce, et sa référence, « STAY-CMBK-7K3F9Q », le pays de l'offre (décision
     * 2026-12-12-references).
     */
    protected static function booted(): void
    {
        static::creating(function (self $booking): void {
            $offer = Offer::query()->withTrashed()->with('country')->find($booking->offer_id);
            if ($offer !== null) {
                $booking->copyOffer($offer);
            }
            if (($booking->reference ?? '') !== '') {
                return;
            }
            $booking->reference = Reference::make($offer?->country?->code, Reference::BOOKING, fn (string $reference): bool => self::query()->where('reference', $reference)->exists());
        });
    }

    /**
     * Le membre qui demande.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        // Supprimé compris : son nom d'utilisateur reste (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** Les regroupements de statuts des filtres : à venir, en attente, passées. */
    public const STATUS_GROUPS = ['upcoming', 'pending', 'past'];

    /**
     * Les périodes d'une demande, d'après ses dates seulement, quel que soit son statut (décisions
     * 2026-11-21-reservations-periode-dates, 2026-12-10-periodes-par-date et 2026-12-10-periode-aujourd-hui) : aujourd'hui
     * (elle couvre ce jour, de l'arrivée au départ compris), à venir (elle commence après), passée (elle est finie).
     */
    public const PERIODS = ['today', 'upcoming', 'past'];

    /**
     * Restreint à une période, d'après les dates seulement, quel que soit le statut (décision
     * 2026-11-21-reservations-periode-dates) : `today` (elle couvre aujourd'hui, le jour de l'arrivée et celui du départ
     * compris), `upcoming` (elle commence après aujourd'hui), `past` (finie) (décision 2026-12-10-periode-aujourd-hui).
     * Un séjour va de l'arrivée au départ ; une visite, de la première à la dernière de ses dates proposées.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInPeriod(Builder $query, string $period): void
    {
        $today = self::localTodaySql();
        // `date()` : une date enregistrée avec son heure (« 2026-11-21 00:00:00 ») se compare au jour.
        $start = 'date(case when check_out is not null and check_out < check_in then check_out else check_in end)';
        $end = 'date(case when check_out is not null and check_out > check_in then check_out else check_in end)';

        match ($period) {
            'today' => $query->whereRaw("{$start} <= {$today}")->whereRaw("{$end} >= {$today}"),
            'upcoming' => $query->whereRaw("{$start} > {$today}"),
            'past' => $query->whereRaw("{$end} < {$today}"),
            default => null,
        };
    }

    /**
     * En cours : acceptées, et leurs dates couvrent aujourd'hui (une arrivée, un départ, un séjour en cours, une visite du
     * jour) (décision 2026-12-12-en-attente-en-cours).
     *
     * @param  Builder<self>  $query
     */
    public function scopeOngoing(Builder $query): void
    {
        $query->where('status', BookingStatusEnum::ACCEPTED)->inPeriod('today');
    }

    /**
     * Restreint à un regroupement de statuts (décision
     * 2026-11-19-contrat-reservations-logements-profil) : `upcoming` (acceptées, pas
     * terminées), `pending` (en attente), `past` (refusées, annulées, ou terminées).
     *
     * @param  Builder<self>  $query
     */
    public function scopeInStatusGroup(Builder $query, string $group): void
    {
        $end = 'date(coalesce(check_out, check_in))';

        match ($group) {
            'upcoming' => $query->where('status', BookingStatusEnum::ACCEPTED)->whereRaw($end.' >= '.self::localTodaySql()),
            // En attente et pas expirée ; une expirée est passée (décision 2026-11-22-statuts-terminee-expiree).
            'pending' => $query->awaitingAnswer(),
            'past' => $query->where(fn (Builder $past) => $past
                ->whereIn('status', [BookingStatusEnum::REFUSED, BookingStatusEnum::CANCELLED])
                ->orWhere(fn (Builder $done) => $done->completed())
                ->orWhere(fn (Builder $expired) => $expired->expired())),
            default => null,
        };
    }

    /**
     * Le jour à partir duquel une demande en attente expire, en SQL : l'arrivée d'un séjour ; la dernière date
     * proposée d'une visite (décision 2026-11-22-statuts-terminee-expiree).
     */
    public const EXPIRES_AFTER = "date(case when type = 'visit' and check_out is not null and check_out > check_in then check_out else check_in end)";

    /** Son dernier jour en SQL, comme `lastDay()` : le départ d'un séjour, la dernière date proposée d'une visite. */
    public const LAST_DAY = 'date(case when check_out is not null and check_out > check_in then check_out else check_in end)';

    /**
     * Les demandes en attente dont la date est passée : plus de réponse possible (décision
     * 2026-11-22-statuts-terminee-expiree).
     *
     * @param  Builder<self>  $query
     */
    public function scopeExpired(Builder $query): void
    {
        // Enregistrée expirée par `booking:expire`, ou en attente et passée en attendant sa prochaine exécution
        // (décision 2026-11-22-statut-expire-enregistre).
        $query->where(fn (Builder $expired) => $expired->where('status', BookingStatusEnum::EXPIRED)
            ->orWhere(fn (Builder $past) => $past->where('status', BookingStatusEnum::PENDING)->whereRaw(self::EXPIRES_AFTER.' < '.self::localTodaySql())));
    }

    /**
     * Les demandes terminées : acceptées, et leur dernier jour est passé (décisions 2026-11-22-statuts-terminee-expiree
     * et 2026-11-22-avis-apres-demande-terminee).
     *
     * @param  Builder<self>  $query
     */
    public function scopeCompleted(Builder $query): void
    {
        // Enregistrée terminée par `booking:complete`, ou acceptée et passée en attendant sa prochaine exécution.
        $query->where(fn (Builder $done) => $done->where('status', BookingStatusEnum::COMPLETED)
            ->orWhere(fn (Builder $past) => $past->where('status', BookingStatusEnum::ACCEPTED)
                ->whereRaw(self::LAST_DAY.' < '.self::localTodaySql())));
    }

    /**
     * Les demandes encore en cours : en attente d'une réponse, ou acceptées et pas terminées. Leur copie suit l'annonce.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->where(fn (Builder $open) => $open
            ->where(fn (Builder $pending) => $pending->awaitingAnswer())
            ->orWhere(fn (Builder $accepted) => $accepted->acceptedNotOver()));
    }

    /**
     * Les réservations acceptées et pas terminées : elles seules empêchent de supprimer, d'archiver ou de remettre en
     * brouillon leur annonce (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
     *
     * @param  Builder<self>  $query
     */
    public function scopeAcceptedNotOver(Builder $query): void
    {
        $query->where('status', BookingStatusEnum::ACCEPTED)
            ->whereRaw(self::LAST_DAY.' >= '.self::localTodaySql());
    }

    /**
     * Les demandes en attente d'une réponse : en attente et pas expirées.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAwaitingAnswer(Builder $query): void
    {
        // Seule sa date la fait expirer (décision 2026-12-19-expiration-a-la-date-seule).
        $query->where('status', BookingStatusEnum::PENDING)->whereRaw(self::EXPIRES_AFTER.' >= '.self::localTodaySql());
    }

    /**
     * Les séjours qui occupent au moins une nuit de `[$from, $to[` : arrivée avant
     * `$to` et départ après `$from` (le jour du départ est libre pour une arrivée).
     *
     * @param  Builder<self>  $query
     */
    public function scopeOverlapping(Builder $query, Carbon $from, Carbon $to): void
    {
        $query->where('type', BookingTypeEnum::STAY)
            ->whereDate('check_in', '<', $to->toDateString())
            ->whereDate('check_out', '>', $from->toDateString());
    }

    /**
     * Le nombre de jours d'un séjour (départ moins arrivée) ; `null` pour une visite.
     */
    public function days(): ?int
    {
        // Une visite n'a pas de durée : son `check_out` est une seconde date proposée.
        return $this->type !== BookingTypeEnum::STAY || $this->check_out === null ? null : (int) $this->check_in->diffInDays($this->check_out);
    }

    /**
     * Le client peut l'annuler : en attente (pas expirée), ou acceptée et dans le délai de l'annonce, au plus tard la veille
     * (décision 2026-12-25-regle-d-annulation-en-jours).
     */
    public function isCancellable(): bool
    {
        if ($this->isAwaitingAnswer()) {
            return true;
        }

        return $this->isAcceptedNotStarted() && $this->isWithinCancelPeriod();
    }

    /** Le délai d'annulation n'est pas passé, quel que soit le statut : acceptée aujourd'hui, le client pourrait encore l'annuler. */
    public function isWithinCancelPeriod(): bool
    {
        return $this->localToday()->addDays($this->cancelDays())->lessThanOrEqualTo($this->check_in->copy()->startOfDay());
    }

    /** Jusqu'à combien de jours avant l'arrivée le client annule : la règle de l'annonce à la demande ; une visite, jusqu'à la veille. */
    public function cancelDays(): int
    {
        return $this->type === BookingTypeEnum::STAY ? Offer::cancelDaysOf($this->details) : Offer::CANCEL_DAYS_DEFAULT;
    }

    /** Acceptée, jusqu'à la veille de l'arrivée ou de la visite : l'annonceur peut l'annuler ; en attente, il la refuse. */
    public function isAcceptedNotStarted(): bool
    {
        return $this->status === BookingStatusEnum::ACCEPTED && $this->check_in->copy()->startOfDay()->isAfter($this->localToday());
    }

    /** Combien de jours après l'arrivée on peut encore dire que le séjour n'a pas eu lieu (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu). */
    public const NO_STAY_DAYS = 2;

    /**
     * L'un des deux peut dire que ce séjour n'a pas eu lieu : accepté, du jour de l'arrivée à deux jours après, au plus tard le jour
     * du départ. Une visite, de son jour à deux jours après, même déjà terminée : elle l'est dès le lendemain (décision
     * 2026-12-26-visite-qui-n-a-pas-eu-lieu). Rétabli par l'équipe, c'est fini : sa décision est définitive.
     */
    public function isNoStayDeclarable(): bool
    {
        if ($this->no_stay_decision !== null) {
            return false;
        }
        $arrival = $this->check_in->copy()->startOfDay();
        if ($this->type === BookingTypeEnum::VISIT) {
            return $this->isAccepted() && $this->localToday()->betweenIncluded($arrival, $this->lastDay()->copy()->startOfDay()->addDays(self::NO_STAY_DAYS));
        }
        if ($this->status !== BookingStatusEnum::ACCEPTED) {
            return false;
        }

        return $this->localToday()->betweenIncluded($arrival, $arrival->copy()->addDays(self::NO_STAY_DAYS)->min($this->lastDay()->copy()->startOfDay()));
    }

    /** Annulée parce que le séjour n'a pas eu lieu ; rétablie par l'équipe, elle ne l'est plus. */
    public function isNoStay(): bool
    {
        return $this->status === BookingStatusEnum::CANCELLED && $this->cancellation_reason?->isNoStay() === true;
    }

    /** `$member`, l'autre que celui qui l'a dit, peut contester : une fois, jusqu'à la date limite des avis de ce séjour. */
    public function canContestNoStay(User $member): bool
    {
        if (! $this->isNoStay() || $this->contested_at !== null || ! $this->reviewsOpen()) {
            return false;
        }

        return (int) $member->getKey() === (int) ($this->cancellation_reason->byHost() ? $this->user_id : $this->host_id);
    }

    /** Contestée, l'équipe n'a pas encore décidé. */
    public function awaitsNoStayDecision(): bool
    {
        return $this->isNoStay() && $this->contested_at !== null && $this->no_stay_decision === null;
    }

    /**
     * Les réservations contestées dont l'équipe n'a pas encore décidé.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAwaitingNoStayDecision(Builder $query): void
    {
        $query->where('status', BookingStatusEnum::CANCELLED)->whereNotNull('contested_at')->whereNull('no_stay_decision');
    }

    /**
     * Les absences établies, déclarées par l'annonceur (`$byHost`) ou par le client : confirmées par l'équipe, ou jamais contestées
     * une fois passé le délai pour le faire, celui de `canContestNoStay` (contrat 2026-12-26-absences-visibles).
     *
     * @param  Builder<self>  $query
     */
    public function scopeEstablishedNoStay(Builder $query, bool $byHost): void
    {
        $query->where('status', BookingStatusEnum::CANCELLED)
            ->where('cancellation_reason', $byHost ? BookingCancellationEnum::GUEST_ABSENT : BookingCancellationEnum::NO_ACCESS)
            ->where(fn (Builder $established) => $established
                ->where('no_stay_decision', NoStayDecisionEnum::CONFIRMED)
                ->orWhere(fn (Builder $uncontested) => $uncontested->whereNull('contested_at')->reviewsOver()));
    }

    /**
     * Qui a décidé, dans l'équipe.
     *
     * @return BelongsTo<User, $this>
     */
    public function noStayDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'no_stay_decided_by')->withTrashed();
    }

    /** La clé d'un texte sur un séjour qui n'a pas eu lieu : celui d'une visite quand il diffère (ni nuits, ni avis). */
    public function noStayKey(string $key): string
    {
        return $this->type === BookingTypeEnum::VISIT && Lang::has('offer::booking.no_visit.'.$key) ? 'no_visit.'.$key : 'no_stay.'.$key;
    }

    /** @param  array<string, string>  $replace */
    public function noStayText(string $key, array $replace = []): string
    {
        return (string) __('offer::booking.'.$this->noStayKey($key), ['app' => (string) config('app.name'), ...$replace]);
    }

    /**
     * Ce que lit `$reader` d'un séjour ou d'une visite qui n'a pas eu lieu : ce que l'autre, ou lui, a dit, puis où en est la contestation ;
     * sur la page et en note de « Contester » (décision 2026-12-26-absence-en-texte-rouge).
     */
    public function noStayNotice(User $reader): ?string
    {
        if (! $this->isNoStay()) {
            return null;
        }
        $state = match (true) {
            $this->awaitsNoStayDecision() => 'contested',
            $this->no_stay_decision !== null => 'confirmed',
            $this->canContestNoStay($reader) => 'contestable',
            default => null,
        };
        $told = $this->cancellation_reason->byHost() === ((int) $reader->getKey() === (int) $this->host_id) ? 'mine' : 'other';

        return implode("\n", array_filter([
            $this->noStayText("told.{$told}.{$this->cancellation_reason->value}").'.',
            $state === null ? null : $this->noStayText('states.'.$state, ['date' => $this->reviewDeadline()->locale(app()->getLocale())->isoFormat('ll')]),
        ]));
    }

    /** Les étapes de son fil sur un séjour qui n'a pas eu lieu : leur texte est leur nom, puis le message. */
    public const NO_STAY_STEPS = ['guest_absent', 'no_access', BookingService::CONTESTED, 'no_stay_confirmed', 'no_stay_restored'];

    /**
     * Acceptée, à moins du délai du back-office (48 heures par défaut) avant le début du jour d'arrivée ou de visite dans le pays : son annulation
     * par l'annonceur est tardive. Elle n'est pas empêchée, le client le lit (contrat 2026-12-25-annulation-tardive). Jamais celle du
     * client : il respecte le délai de l'annonce, sinon il n'annule pas (décision 2027-01-01-tardive-pour-l-annonceur-seulement).
     */
    public function isLateToCancel(): bool
    {
        return $this->status === BookingStatusEnum::ACCEPTED
            && now()->greaterThan($this->localMidnight($this->check_in)->subHours(Setting::cancelNoticeHours()));
    }

    /**
     * Le délai d'annulation dit en heures jusqu'à 48, en jours au-delà quand il en fait un compte rond : « 5 jours ».
     *
     * @return array{0: string, 1: int} le suffixe de la clé de texte (`''` ou `_days`) et le nombre
     */
    public static function noticeWording(int $hours): array
    {
        return $hours > 48 && $hours % 24 === 0 ? ['_days', intdiv($hours, 24)] : ['', $hours];
    }

    /**
     * Acceptée, ou terminée : les deux parties voient alors leurs coordonnées, et l'adresse réservée « après une demande
     * acceptée » (décision 2026-11-29-consentements).
     */
    public function isAccepted(): bool
    {
        return in_array($this->status, [BookingStatusEnum::ACCEPTED, BookingStatusEnum::COMPLETED], true);
    }

    /**
     * Le propriétaire peut y répondre, le membre la modifier : en attente et pas expirée.
     */
    public function isAwaitingAnswer(): bool
    {
        return $this->status === BookingStatusEnum::PENDING && ! $this->isExpired();
    }

    /**
     * Le dernier jour de la demande : le départ d'un séjour, la dernière date proposée d'une visite.
     */
    public function lastDay(): Carbon
    {
        return $this->check_out !== null && $this->check_out->greaterThan($this->check_in) ? $this->check_out : $this->check_in;
    }

    /**
     * En attente, et sa date est passée : l'arrivée d'un séjour, la dernière date proposée d'une visite
     * (décision 2026-11-22-statuts-terminee-expiree).
     */
    public function isExpired(): bool
    {
        $day = $this->type === BookingTypeEnum::VISIT ? $this->lastDay() : $this->check_in;

        // Sa date seule, plus son échéance de réponse (décision 2026-12-19-expiration-a-la-date-seule).
        return $this->status === BookingStatusEnum::EXPIRED
            || ($this->status === BookingStatusEnum::PENDING && $day->copy()->startOfDay()->lessThan($this->localToday()));
    }

    /** Le message d'une réservation expirée : sa date est passée. */
    public function expiredMessageKey(): string
    {
        return 'offer::booking.expired';
    }

    /**
     * Acceptée, et son dernier jour est passé (décision 2026-11-22-statuts-terminee-expiree).
     */
    public function isCompleted(): bool
    {
        return $this->status === BookingStatusEnum::COMPLETED
            || ($this->status === BookingStatusEnum::ACCEPTED && $this->lastDay()->copy()->startOfDay()->lessThan($this->localToday()));
    }

    /**
     * Le propriétaire peut inviter le membre à donner son avis : la demande est terminée et le membre n'a pas d'avis sur
     * le logement (décision 2026-11-22-inviter-avis-depuis-la-demande).
     */
    public function canInviteReview(): bool
    {
        // Sans son avis, même retiré par l'équipe, et avant la date limite.
        return $this->givenOfferReview === null && $this->canWriteReview(owner: false);
    }

    /**
     * Le statut affiché : « Terminée » ou « Expirée » d'après les dates, sinon le statut enregistré ; pas
     * enregistré (décision 2026-11-22-statuts-terminee-expiree).
     *
     * @return array{label: string, tone: string}
     */
    public function statusTag(): array
    {
        $shown = match (true) {
            $this->status === BookingStatusEnum::ACCEPTED && $this->isCompleted() => 'completed',
            $this->status === BookingStatusEnum::PENDING && $this->isExpired() => 'expired',
            default => null,
        };

        return $shown === null
            ? ['label' => $this->status->label(), 'tone' => $this->status->tone()]
            : ['label' => __('offer::booking.statuses.'.$shown), 'tone' => 'neutral'];
    }

    /**
     * Les dates de la demande, une par ligne, libellé et valeur, dans la langue `$locale`
     * (décision 2026-11-20-heures-arrivee-depart) :
     * - un séjour : « Arrivée » — « 5 déc. 2026 à partir de 14:00 », puis « Départ » —
     *   « 7 déc. 2026 au plus tard à 11:00 » ; sans heure renseignée, la date seule ;
     * - une visite : « Visite » — « 28 nov. 2026 », et « Seconde date » — « 30 nov. 2026 »
     *   s'il y en a une.
     *
     * @return list<array{key: string, label: string, value: string}>
     */
    public function dateLines(string $locale): array
    {
        $in = $this->check_in->copy()->locale($locale)->isoFormat('ll');
        $out = $this->check_out?->copy()->locale($locale)->isoFormat('ll');
        $line = fn (string $key, string $value): array => ['key' => $key, 'label' => __('offer::booking.dates.'.$key, [], $locale), 'value' => $value];

        if ($this->type === BookingTypeEnum::VISIT) {
            // Une seule date (décision 2026-11-22-visite-une-seule-date).
            return [$line('visit', $in)];
        }

        $from = $this->details['check_in_from'] ?? null;
        $until = $this->details['check_out_until'] ?? null;
        $lines = [$line('arrival', is_string($from) && $from !== '' ? __('offer::booking.dates.from', ['date' => $in, 'time' => $from], $locale) : $in)];
        if ($out !== null) {
            $lines[] = $line('departure', is_string($until) && $until !== '' ? __('offer::booking.dates.until', ['date' => $out, 'time' => $until], $locale) : $out);
        }

        return $lines;
    }

    /**
     * « du 3 déc. 2026 au 6 déc. 2026 », « le 3 déc. 2026 » (visite), dans la langue `$locale` : le mois en lettres,
     * jamais en chiffres, pour éviter de confondre jour et mois (décision 2026-11-22-dates-sans-chiffres).
     */
    public function period(string $locale): string
    {
        $in = $this->check_in->copy()->locale($locale)->isoFormat('ll');

        $out = $this->check_out?->copy()->locale($locale)->isoFormat('ll');

        // Une visite : sa seule date (décision 2026-11-22-visite-une-seule-date).
        return $this->type === BookingTypeEnum::VISIT || $out === null
            ? __('offer::booking.period.visit', ['date' => $in], $locale)
            : __('offer::booking.period.stay', ['from' => $in, 'to' => $out], $locale);
    }

    /**
     * Le total figé (« 135 000 FCFA »), ou `null`.
     */
    public function formattedTotal(string $locale): ?string
    {
        return $this->total === null ? null : Number::currency((float) $this->total, (string) $this->currency, $locale);
    }

    /**
     * Où en est une réservation acceptée, pas encore terminée, la même pour le voyageur et l'hôte (décision
     * 2026-12-12-pastille-echeance-hote-voyageur) : un séjour, « Arrivée demain », « Arrivée dans 5 jours », « Arrivée
     * aujourd'hui », « En cours », « Départ aujourd'hui » ; une visite, « Visite demain », « Visite dans 5 jours », « Visite
     * aujourd'hui » ; `null` pour les autres. En pastille sur sa carte et en tête de sa page (décisions
     * 2026-12-02-reservations-echeance-avis et 2026-12-10-compte-a-rebours).
     */
    public function countdown(string $locale): ?string
    {
        if ($this->status !== BookingStatusEnum::ACCEPTED || $this->isCompleted()) {
            return null;
        }
        $kind = $this->type === BookingTypeEnum::VISIT ? 'visit' : 'arrival';
        $start = $this->check_in->copy()->startOfDay();
        if ($start->greaterThan($this->localToday())) {
            $days = (int) $this->localToday()->diffInDays($start);

            return $days === 1
                ? (string) __('offer::booking.list.when.'.$kind.'_tomorrow', [], $locale)
                : trans_choice('offer::booking.list.when.'.$kind.'_in', $days, ['count' => $days], $locale);
        }
        if ($start->isSameDay($this->localToday())) {
            return (string) __('offer::booking.list.when.'.$kind.'_today', [], $locale);
        }

        return $this->lastDay()->isSameDay($this->localToday())
            ? (string) __('offer::booking.list.when.departure_today', [], $locale)
            : (string) __('offer::booking.list.when.ongoing', [], $locale);
    }

    /**
     * La couleur de son échéance (`countdown()`, décision 2026-12-17-echeance-couleurs) : plus le rouge, réservé aux
     * problèmes ; dans plusieurs jours, gris ; demain ou aujourd'hui (arrivée, visite, départ), orange : à préparer ; en
     * cours, vert. `null` sans échéance.
     */
    public function countdownTone(): ?string
    {
        if ($this->status !== BookingStatusEnum::ACCEPTED || $this->isCompleted()) {
            return null;
        }
        $start = $this->check_in->copy()->startOfDay();
        if ($start->greaterThan($this->localToday())) {
            return (int) $this->localToday()->diffInDays($start) === 1 ? 'warning' : 'neutral';
        }
        if ($start->isSameDay($this->localToday()) || $this->lastDay()->isSameDay($this->localToday())) {
            return 'warning';
        }

        return 'success';
    }

    /** Le membre qui demande et le propriétaire (chantier 2026-12-08-conversations). */
    public function conversationParticipants(string $topic): array
    {
        if ($topic !== Conversation::TOPIC_BOOKING) {
            return [];
        }
        $participants = [(int) $this->user_id => 'member'];
        if ($this->host_id !== null) {
            $participants[(int) $this->host_id] = 'owner';
        }

        return $participants;
    }

    /**
     * On écrit dans son fil quel que soit son statut, même refusée, annulée, expirée ou terminée (décision
     * 2026-12-25-fil-de-reservation-toujours-ouvert). Plus en cours, il se ferme si Stay l'a annulée, si l'un des deux a bloqué
     * l'autre, ou s'il n'est plus joignable (suspendu, supprimé).
     */
    public function acceptsMessages(string $topic): bool
    {
        if ($topic !== Conversation::TOPIC_BOOKING) {
            return false;
        }
        if ($this->isOngoing()) {
            return true;
        }
        if ($this->isCancelledByStay() || $this->user?->hasPage() !== true || $this->host?->hasPage() !== true) {
            return false;
        }

        return ! MemberBlock::between((int) $this->user_id, (int) $this->host_id);
    }

    /** Elle attend une réponse, ou est acceptée et pas terminée : elle suit son cours, même entre deux membres en blocage. */
    public function isOngoing(): bool
    {
        return $this->isAwaitingAnswer() || $this->isOngoingStay();
    }

    /** Acceptée et pas terminée : les deux parties gardent leurs coordonnées, même si l'une est suspendue ou supprimée. */
    public function isOngoingStay(): bool
    {
        return $this->status === BookingStatusEnum::ACCEPTED && ! $this->isCompleted();
    }

    /**
     * Le panneau de `$person` (son téléphone) s'ouvre depuis elle : suspendu ou supprimé, seulement acceptée et pas terminée (décision
     * 2026-12-22-membre-suspendu-sans-lien-profil).
     */
    public function opensMember(User $person): bool
    {
        return $person->hasPage() || $this->isOngoingStay();
    }

    /**
     * Annulée parce qu'un des deux comptes est suspendu, fermé ou supprimé, ou l'annonce désactivée (contrats
     * 2026-12-22-suspension-et-reservations, 2026-12-22-compte-vide-au-lieu-d-efface et
     * 2026-12-25-reservations-d-une-annonce-desactivee).
     */
    public function isCancelledByStay(): bool
    {
        if ($this->status !== BookingStatusEnum::CANCELLED) {
            return false;
        }
        if ($this->cancellation_reason !== null) {
            return ! $this->cancellation_reason->byMember();
        }

        // Annulée avant le 25 décembre 2026 : sa raison n'était pas gardée, son fil la dit.
        return (bool) $this->conversation(Conversation::TOPIC_BOOKING)?->messages()->whereIn('event', [BookingService::TEAM_CANCELLED, BookingService::ACCOUNT_DELETED])->exists();
    }

    /** Elle n'a pas abouti, et ce n'est pas le client : refusée, restée sans réponse, annulée par l'annonceur ou par Stay, ou il n'a pas pu séjourner. */
    public function isLostForGuest(): bool
    {
        if ($this->status === BookingStatusEnum::REFUSED || $this->isExpired()) {
            return true;
        }

        if ($this->status === BookingStatusEnum::CANCELLED && in_array($this->cancellation_reason, [BookingCancellationEnum::HOST, BookingCancellationEnum::NO_ACCESS], true)) {
            return true;
        }

        return $this->isCancelledByStay();
    }

    /** L'autre membre de la réservation : l'annonceur pour le client, le client pour l'annonceur. */
    public function otherThan(User $member): ?User
    {
        return (int) $this->user_id === (int) $member->getKey() ? $this->host : $this->user;
    }

    /** Une demande se discute à deux (décision 2026-12-09-conversation-groupe). */
    public function conversationIsGroup(string $topic): bool
    {
        return false;
    }

    /**
     * Sur sa carte (« Messages », « Demandes reçues ») : le titre de l'offre, puis le type et ses dates, comme le sous-titre
     * de son fil, et son statut (« Séjour du 1 déc. 2026 au 4 déc. 2026 · Acceptée », décision
     * 2026-12-10-demande-carte-comme-fil).
     */
    public function conversationCard(string $topic, User $reader): array
    {
        $kind = $this->cardStatusLabel();
        $name = $this->offerTitle(app()->getLocale());

        // Le statut en texte au bout, comme la pastille du fil, sans pastille ; rien en attente de réponse (décision
        // 2026-12-10-demande-carte-comme-fil).
        $dates = $this->threadSubtitle(app()->getLocale()).($this->isAwaitingAnswer() ? '' : ' · '.$this->statusTag()['label']);

        // Pour l'annonceur, le client sur sa ligne, avant les dates : plusieurs visites acceptées le même jour ne se
        // ressemblent plus (décision 2026-12-13-carte-message-nom-client).
        return ['context' => implode("\n", array_filter([$name, $this->cardGuestLine($topic, $reader), $dates])), 'name' => $name, 'photo' => $this->offer?->photoUrl('list'), 'kind' => $kind];
    }

    /**
     * Le nom du client (selon sa confidentialité) sur sa carte de « Messages », quand l'annonceur la lit et que le client
     * n'est pas déjà en tête, auteur du dernier message ; sinon rien (décision 2026-12-13-carte-message-nom-client).
     */
    private function cardGuestLine(string $topic, User $reader): ?string
    {
        if (! $this->isHostedBy($reader) || ! $this->user instanceof User) {
            return null;
        }
        $lastAuthor = $this->conversation($topic)?->messages()->reorder()->latest('created_at')->latest('id')->value('user_id');
        if ($lastAuthor !== null && (int) $lastAuthor === (int) $this->user->getKey()) {
            return null;
        }

        return (string) ActorData::forNotification($this->user, $reader, initials: false)['name'];
    }

    /** Le sous-titre de son fil et la ligne de sa carte : « Séjour du … au … », « Visite le … » (décision 2026-12-10-fil-demande-dates). */
    public function threadSubtitle(string $locale): string
    {
        return $this->type->label().' '.$this->period($locale);
    }

    /**
     * Sur sa carte de « Messages », où elle en est (décision 2026-12-09-carte-demande-statut) : « Demande de séjour
     * acceptée », « … refusée », « … annulée », « … expirée », « Séjour terminé » (terminée, ou acceptée et passée) ; en
     * attente, « Demande de séjour ».
     */
    private function cardStatusLabel(): string
    {
        if ($this->isCompleted()) {
            return (string) __('offer::booking.card_completed.'.$this->type->value);
        }
        if ($this->status === BookingStatusEnum::EXPIRED) {
            return (string) __('offer::booking.card_expired.'.$this->type->value);
        }
        $step = match ($this->status) {
            BookingStatusEnum::ACCEPTED => BookingStepEnum::ACCEPTED,
            BookingStatusEnum::REFUSED => BookingStepEnum::REFUSED,
            BookingStatusEnum::CANCELLED => BookingStepEnum::CANCELLED,
            default => null,
        };

        return $step === null ? (string) __('offer::booking.notify.card_title.'.$this->type->value) : BookingNotification::stepLabel($step, $this->type);
    }

    public function conversationPage(string $topic, User $reader): array
    {
        return [
            'title' => BookingNotification::title(BookingStepEnum::RECEIVED, false, $this->type),
            'booking_id' => (int) $this->getKey(),
        ];
    }

    /** « Message », ou l'étape : « Demande de séjour envoyée », « … acceptée »… (comme le suivi d'aujourd'hui). */
    public function conversationStepLabel(ConversationMessage $step): string
    {
        if (! $step->isEvent()) {
            return (string) __('offer::message.notify.title');
        }
        // L'étape qui n'est pas un statut : le rappel (décision 2026-12-09-contrat-sans-notifications) ; les avis n'en
        // ont plus (contrat 2026-12-09-avis-sans-conversation).
        if (in_array($step->event, ['reminder', BookingService::TEAM_CANCELLED, BookingService::ACCOUNT_DELETED, BookingService::UNREACHABLE, BookingService::REACHABLE], true)) {
            return (string) __('offer::booking.conversation_step.'.$step->event);
        }
        if (in_array($step->event, self::NO_STAY_STEPS, true)) {
            return $this->noStayText('steps.'.$step->event);
        }
        $enum = BookingStepEnum::tryFrom($step->event === 'requested' ? BookingStepEnum::RECEIVED->value : (string) $step->event);

        return $enum === null ? (string) $step->event : BookingNotification::stepLabel($enum, $this->type);
    }

    /**
     * Une étape de Stay sur un des deux (annulée à cause de lui, plus joignable, de nouveau joignable) est écrite pour l'autre,
     * qui est prévenu ; lui lit son propre texte, dans sa langue (contrat 2026-12-25-reservations-d-une-annonce-desactivee).
     */
    public function conversationStepText(ConversationMessage $step, ?User $reader = null): ?string
    {
        // Annulée par l'un des deux : « Réservation de séjour annulée. », puis le motif à la ligne ; l'app ne montre pas le nom
        // de l'étape. Au back-office (`$reader` nul), il est affiché à côté.
        if ($reader !== null && in_array($step->event, [BookingStepEnum::CANCELLED->value, ...self::NO_STAY_STEPS], true)) {
            $label = $this->conversationStepLabel($step);

            return blank($step->body) ? $label : $label.".\n".$step->body;
        }
        if ($reader === null || (int) ($step->data['about'] ?? 0) !== (int) $reader->getKey()) {
            return $step->body;
        }

        return (string) __('offer::booking.about_you.'.($step->data['reason'] ?? $step->event), [
            'app' => (string) config('app.name'),
            'name' => (string) $this->otherThan($reader)?->display_name,
            'request' => (string) __('offer::booking.notify.request_lower.'.$this->type->value),
        ]);
    }

    /**
     * Ses valeurs à enregistrer dans une étape : type, dates, voyageurs (chantier 2026-12-08-conversations,
     * amendement A).
     *
     * @return array<string, mixed>
     */
    public function stepData(): array
    {
        return array_filter([
            'type' => $this->type->value,
            'check_in' => $this->check_in?->toDateString(),
            'check_out' => $this->check_out?->toDateString(),
            'guests' => $this->guests,
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * L'empreinte de ce que l'annonceur lit avant de répondre : les dates, les voyageurs, le message. Le formulaire de réponse la
     * renvoie ; elle a changé, le client a modifié sa demande entre-temps (décision 2027-01-01-repondre-a-ce-qu-on-a-lu).
     */
    public function readStamp(): string
    {
        return hash('xxh128', (string) json_encode([$this->stepData(), (string) $this->message]));
    }
}
