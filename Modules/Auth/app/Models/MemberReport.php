<?php

namespace Modules\Auth\Models;

use App\Models\Setting;
use Bza\Form\Support\AppScreen;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Auth\Enums\MemberReportActionEnum;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Forms\MemberReportMessageForm;
use Modules\Auth\Services\MemberReportThreadService;
use Modules\Conversation\Concerns\HasConversation;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;

/**
 * Le signalement d'un membre par un autre (décision 2026-12-20-signaler-un-membre) : vu et traité par l'équipe dans le
 * back-office ; le membre signalé n'en sait rien. Son fil (`report`), entre son auteur et l'équipe, suit son traitement
 * (contrat 2026-12-20-suivi-des-signalements).
 *
 * @property int $id
 * @property int $reporter_id
 * @property int $reported_id
 * @property int|null $offer_id l'annonce signalée (contrat 2026-12-21-signaler-une-annonce) ; son annonceur est le membre
 *                              signalé. La relation `offer` est déclarée par le module Offer (`resolveRelationUsing`).
 * @property MemberReportReasonEnum $reason
 * @property string|null $message
 * @property MemberReportActionEnum|null $action la mesure prise
 * @property string|null $note note interne de l'équipe
 * @property Carbon|null $handled_at
 * @property int|null $handled_by
 */
class MemberReport extends Model implements Conversable
{
    use HasConversation;

    /** La sorte de son fil, entre son auteur et l'équipe. */
    public const TOPIC = 'report';

    /** Les lignes de son fil : le signalement, une réponse de l'équipe, son traitement. */
    public const EVENT_REPORTED = 'reported';

    public const EVENT_REPLY = 'reply';

    public const EVENT_HANDLED = 'handled';

    protected $fillable = ['reporter_id', 'reported_id', 'offer_id', 'reason', 'message', 'action', 'note', 'handled_at', 'handled_by'];

    protected function casts(): array
    {
        return [
            'reason' => MemberReportReasonEnum::class,
            // La mesure prise, une fois traité (contrat 2026-12-20-suspension-et-suite-des-signalements).
            'action' => MemberReportActionEnum::class,
            'handled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> qui signale */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> le membre signalé */
    public function reported(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_id')->withTrashed();
    }

    /** Un signalement d'annonce, pas de membre. */
    public function isAboutOffer(): bool
    {
        return $this->offer_id !== null;
    }

    /**
     * Ce qui est signalé, tel que son auteur le lit : le titre de l'annonce, sinon le nom du membre ; vide s'il a
     * disparu.
     */
    public function subjectName(): string
    {
        if ($this->isAboutOffer()) {
            $offer = $this->getRelationValue('offer');

            return $offer === null ? '' : (string) $offer->getTranslation('title', app()->getLocale());
        }

        return (string) ($this->reported?->display_name ?? '');
    }

    /** Le titre de l'annonce signalée, ou `null` (signalement de membre, ou annonce supprimée). */
    public function offerTitle(): ?string
    {
        return $this->isAboutOffer() ? ($this->subjectName() ?: null) : null;
    }

    /** La première photo de l'annonce signalée, en petit ; `null` sans photo, ou annonce supprimée. */
    public function offerPhotoUrl(): ?string
    {
        return $this->isAboutOffer() ? $this->getRelationValue('offer')?->photoUrl('list') : null;
    }

    /** La page de l'annonce signalée au back-office, si l'équipe peut l'ouvrir ; sinon `null`. */
    public function offerAdminUrl(): ?string
    {
        $offer = $this->isAboutOffer() ? $this->getRelationValue('offer') : null;
        $resource = $offer === null ? null : Filament::getModelResource($offer);
        if ($resource === null || ! $resource::canEdit($offer)) {
            return null;
        }

        return $resource::getUrl('edit', ['record' => $offer]);
    }

    /** @return BelongsTo<User, $this> qui l'a traité */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by')->withTrashed();
    }

    /**
     * Les conversations où le membre signalé et l'auteur du signalement sont tous deux participants, de groupe comprises,
     * les plus récentes d'abord (contrat 2026-12-20-conversations-signalees).
     *
     * @return Collection<int, Conversation>
     */
    public function conversationsBetween(): Collection
    {
        return $this->sharedConversations()->orderByDesc('last_message_at')->orderByDesc('conversations.id')->get();
    }

    /**
     * La même chose en relation, pour l'onglet du back-office : celles de l'auteur du signalement où le membre signalé
     * participe aussi.
     *
     * @return BelongsToMany<Conversation, $this>
     */
    public function sharedConversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants', 'user_id', 'conversation_id', 'reporter_id')
            ->whereHas('participants', fn (Builder $users) => $users->whereKey($this->reported_id));
    }

    /** L'une d'elles, par son uuid, sinon `null` : aucune autre conversation ne se lit depuis ce signalement. */
    public function conversationBetween(string $uuid): ?Conversation
    {
        return $this->conversationsBetween()->firstWhere('uuid', $uuid);
    }

    /** @return HasMany<MemberReportConversationRead, $this> ses lectures au back-office, les plus récentes d'abord */
    public function conversationReads(): HasMany
    {
        return $this->hasMany(MemberReportConversationRead::class)->orderByDesc('read_at')->orderByDesc('id');
    }

    /** Les autres signalements du même membre. */
    public function othersAboutSameMember(): int
    {
        return self::query()->where('reported_id', $this->reported_id)->whereKeyNot($this->getKey())->count();
    }

    /**
     * Pas encore traités.
     *
     * @param  Builder<MemberReport>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('handled_at');
    }

    /**
     * Le compte de l'équipe dans son fil : celui qui reçoit les demandes de partenaires du pays, à défaut le premier super
     * administrateur (contrat 2026-12-20-suivi-des-signalements, décision 2026-12-23-comptes-prevenus-par-pays).
     */
    public static function team(?int $countryId = null): ?User
    {
        return Setting::partnerNotifyUser($countryId)
            ?? User::query()->whereHas('roles', fn ($roles) => $roles->where('name', RoleEnum::SUPER_ADMIN->value))->oldest('id')->first();
    }

    /** Son pays : celui de l'annonce signalée, sinon celui du membre signalé. */
    public function countryId(): ?int
    {
        return self::countryOf($this, $this->reported);
    }

    /**
     * Le pays d'un signalement ou d'une mesure : celui de l'annonce en cause (relation déclarée par le module Offer), sinon
     * celui du membre, à défaut celui de son téléphone.
     */
    public static function countryOf(Model $about, ?User $member): ?int
    {
        // Même supprimée, ou d'un autre pays que celui affiché : le compte prévenu ne change pas en cours de fil.
        $offer = $about->getAttribute('offer_id') === null ? null : $about->offer()->withoutGlobalScopes()->first();
        // L'avis retiré : le pays de son séjour.
        $stay = $about->getAttribute('booking_id') === null ? null : $about->getRelationValue('booking');
        $id = $offer?->getAttribute('country_id') ?? $stay?->getAttribute('country_id') ?? $member?->country_id ?? $member?->phone_country_id;

        return $id === null ? null : (int) $id;
    }

    /** Son auteur et l'équipe ; jamais le membre signalé. */
    public function conversationParticipants(string $topic): array
    {
        $participants = [(int) $this->reporter_id => 'member'];
        $team = self::team($this->countryId());
        if ($team !== null && ! isset($participants[(int) $team->getKey()])) {
            $participants[(int) $team->getKey()] = 'team';
        }

        return $participants;
    }

    public function conversationIsGroup(string $topic): bool
    {
        return false;
    }

    /** Son auteur peut toujours ajouter des faits, traité ou non. */
    public function acceptsMessages(string $topic): bool
    {
        return $topic === self::TOPIC;
    }

    /** « Signalement », et « Écrire » à l'équipe pour son auteur. */
    public function conversationPage(string $topic, User $reader): array
    {
        $author = (int) $reader->getKey() === (int) $this->reporter_id;

        return [
            // « Signalement · <motif> » ; le membre ou l'annonce en sous-titre (`AddMemberReportToConversation`).
            'title' => (string) __('auth::report.thread.title').' · '.$this->reason->label(),
            'link' => $author ? AppScreen::form(MemberReportMessageForm::name(), $this->getKey()) : null,
            'link_label' => $author ? (string) __('auth::report.thread.write') : null,
        ];
    }

    /** Sa carte de « Messages » : « Signalement · <statut> », puis « <membre ou annonce> · <motif> ». */
    public function conversationCard(string $topic, User $reader): array
    {
        $name = $this->subjectName();

        // « Signalement · <statut> », puis « <membre ou annonce> · <motif> ».
        return [
            'context' => implode("\n", [
                (string) __('auth::report.thread.title').' · '.$this->statusTag()['label'],
                implode(' · ', array_filter([$name, $this->reason->label()])),
            ]),
            'name' => $name,
            'photo' => null,
            'kind' => (string) __('auth::report.thread.title'),
        ];
    }

    public function conversationStepLabel(ConversationMessage $step): string
    {
        return match ($step->event) {
            self::EVENT_REPORTED => (string) __('auth::report.thread.reported', ['reason' => $this->reason->label()]),
            self::EVENT_HANDLED => (string) __('auth::report.thread.handled'),
            default => (string) __('auth::report.thread.message'),
        };
    }

    /** Son traitement : une phrase, sans jamais dire la mesure prise ; sinon le texte. */
    public function conversationStepText(ConversationMessage $step, ?User $reader = null): ?string
    {
        return $step->event === self::EVENT_HANDLED ? (string) __('auth::report.thread.handled_text') : $step->body;
    }

    /**
     * Son statut pour son auteur : « En cours » ou « Traité », en pastille dans le fil et au bout de sa carte.
     *
     * @return array{label: string, tone: string}
     */
    public function statusTag(): array
    {
        $pending = $this->handled_at === null;

        return ['label' => (string) __($pending ? 'auth::report.mine.pending' : 'auth::report.mine.handled'), 'tone' => $pending ? 'warning' : 'success'];
    }

    /** Le lien de son fil, pour son auteur. */
    public function threadLink(): string
    {
        return $this->conversationFor()->appLink();
    }

    /** Son fil, ouvert au premier besoin (pour un signalement d'avant ce fil : à partir de son message, sans alerte). */
    public function conversationFor(): Conversation
    {
        return app(MemberReportThreadService::class)->open($this);
    }
}
