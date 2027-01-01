<?php

namespace Modules\Auth\Models;

use Bza\Form\Support\AppScreen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Forms\MemberMeasureMessageForm;
use Modules\Conversation\Concerns\HasConversation;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Services\ConversationService;

/**
 * Une mesure prise sur un membre, avec son fil entre lui et l'équipe, signé « Stay » (contrat
 * 2026-12-21-mesures-d-un-signalement) : un avertissement, une annonce désactivée, un compte suspendu ou fermé. Le
 * membre n'y apprend jamais qui l'a signalé ni le texte du signalement ; il apprend la règle enfreinte.
 *
 * @property int $id
 * @property int $user_id
 * @property string $kind
 * @property int|null $report_id
 * @property int|null $offer_id
 * @property int|null $booking_id le séjour d'un avis retiré
 * @property string|null $reason
 * @property int|null $created_by
 * @property Carbon|null $ended_at annonce réactivée ou restaurée, compte réactivé ou restauré
 */
class MemberMeasure extends Model implements Conversable
{
    use HasConversation;

    public const TOPIC = 'measure';

    public const WARNING = 'warning';

    public const OFFER_DEACTIVATED = 'offer_deactivated';

    /** Supprimée par l'équipe (contrat 2026-12-24-annonce-supprimee-ou-restauree-par-l-equipe). */
    public const OFFER_DELETED = 'offer_deleted';

    /** Un avis retiré par l'équipe, sur un séjour (contrat 2026-12-25-moderation-et-delai-des-avis). */
    public const REVIEW_REMOVED = 'review_removed';

    /** La réponse d'un annonceur à un avis, retirée par l'équipe, sur un séjour (contrat 2026-12-29-repondre-publiquement-a-un-avis). */
    public const REPLY_REMOVED = 'reply_removed';

    /** Celles qui portent sur un avis ou sa réponse, donc sur un séjour. */
    public const ABOUT_REVIEW = [self::REVIEW_REMOVED, self::REPLY_REMOVED];

    public const SUSPENDED = 'suspended';

    /** Celles dont le fil accepte des messages, donc que l'équipe suit sur la fiche du compte. */
    public const ANSWERABLE = [self::WARNING, self::OFFER_DEACTIVATED, self::OFFER_DELETED, self::REVIEW_REMOVED, self::REPLY_REMOVED];

    public const CLOSED = 'closed';

    /** Toutes, dans l'ordre du filtre « Concerne » de Messages. */
    public const KINDS = [self::OFFER_DEACTIVATED, self::OFFER_DELETED, self::REVIEW_REMOVED, self::REPLY_REMOVED, self::WARNING, self::SUSPENDED, self::CLOSED];

    /** Les lignes de son fil : la mesure (la règle enfreinte), le message de l'équipe, une réponse, sa fin. */
    public const EVENT_ISSUED = 'issued';

    public const EVENT_TEAM_MESSAGE = 'team_message';

    public const EVENT_REPLY = 'reply';

    public const EVENT_ENDED = 'ended';

    protected $fillable = ['user_id', 'kind', 'report_id', 'offer_id', 'booking_id', 'reason', 'created_by', 'ended_at'];

    protected function casts(): array
    {
        return ['ended_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> le membre */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<MemberReport, $this> */
    public function report(): BelongsTo
    {
        return $this->belongsTo(MemberReport::class, 'report_id');
    }

    /** Le motif du signalement, s'il y en a un. */
    public function reasonEnum(): ?MemberReportReasonEnum
    {
        return $this->reason === null ? null : MemberReportReasonEnum::tryFrom($this->reason);
    }

    /**
     * Le titre de l'annonce en cause ; la relation `offer` est déclarée par le module Offer (`resolveRelationUsing`), le
     * module Auth ne connaissant pas les annonces.
     */
    public function offerTitle(?string $locale = null): ?string
    {
        $offer = $this->offer_id === null ? null : $this->getRelationValue('offer');
        $title = $offer === null ? null : (string) $offer->getTranslation('title', $locale ?? app()->getLocale());

        return $title ?: null;
    }

    /** « Studio meublé · Séjour du 3 au 6 déc. 2026 », le séjour d'un avis retiré ; la relation `booking` vient du module Offer. */
    public function stayLabel(): ?string
    {
        $booking = $this->booking_id === null ? null : $this->getRelationValue('booking');

        return $booking === null ? null : $booking->offerTitle(app()->getLocale()).' · '.$booking->type->label().' '.$booking->period(app()->getLocale());
    }

    /** « Avertissement », « Annonce désactivée », « Compte suspendu », « Compte fermé ». */
    public function kindLabel(?string $locale = null): string
    {
        return (string) __('auth::measure.kinds.'.$this->kind, [], $locale);
    }

    /** Une annonce est en cause : désactivée, ou nommée par un avertissement. */
    public function isAboutOffer(): bool
    {
        return $this->offer_id !== null;
    }

    /**
     * Le titre de la page de son fil : « Annonce désactivée · <motif> » ou « Avertissement · <motif> », comme
     * « Signalement · <motif> » (décision 2026-12-22-fil-annonce-desactivee-motif-au-titre) ; une mesure sans annonce, son nom seul.
     */
    public function pageTitle(): string
    {
        if (! $this->isAboutOffer() && ! in_array($this->kind, self::ABOUT_REVIEW, true)) {
            return $this->kindLabel();
        }

        return implode(' · ', array_filter([$this->kindLabel(), $this->reasonEnum()?->label()]));
    }

    /** Sous le titre de la page de son fil : l'annonce seule quand le motif est au titre ; sinon le motif. */
    public function pageSubtitle(): ?string
    {
        return $this->stayLabel() ?? ($this->isAboutOffer() ? $this->offerTitle() : $this->subtitle());
    }

    /** Sur sa carte : « <titre de l'annonce> · <motif> », ou le motif seul. */
    public function subtitle(): ?string
    {
        return implode(' · ', array_filter([$this->stayLabel() ?? $this->offerTitle(), $this->reasonEnum()?->label()])) ?: null;
    }

    /**
     * Sa pastille : « Avertissement » ; « Désactivée » puis « Réactivée » ; « Suspendu » puis « Réactivé » ; « Fermé »
     * puis « Restauré ».
     *
     * @return array{label: string, tone: string}
     */
    public function statusTag(): array
    {
        if ($this->kind === self::WARNING) {
            return ['label' => $this->kindLabel(), 'tone' => 'warning'];
        }
        $ended = $this->ended_at !== null;

        return ['label' => (string) __('auth::measure.status.'.$this->kind.($ended ? '_ended' : '')), 'tone' => $ended ? 'success' : 'danger'];
    }

    /** Son pays : celui de l'annonce en cause, sinon celui du membre. */
    public function countryId(): ?int
    {
        return MemberReport::countryOf($this, $this->user);
    }

    /** Lui et l'équipe ; jamais l'auteur d'un signalement. */
    public function conversationParticipants(string $topic): array
    {
        $participants = [(int) $this->user_id => 'member'];
        $team = MemberReport::team($this->countryId());
        if ($team !== null && ! isset($participants[(int) $team->getKey()])) {
            $participants[(int) $team->getKey()] = 'team';
        }

        return $participants;
    }

    public function conversationIsGroup(string $topic): bool
    {
        return false;
    }

    /** Il peut répondre à un avertissement, ou à une annonce désactivée ou supprimée, pour s'expliquer. */
    public function acceptsMessages(string $topic): bool
    {
        return $topic === self::TOPIC && in_array($this->kind, self::ANSWERABLE, true);
    }

    public function conversationPage(string $topic, User $reader): array
    {
        $member = (int) $reader->getKey() === (int) $this->user_id && $this->acceptsMessages($topic);

        return [
            'title' => $this->pageTitle(),
            'link' => $member ? AppScreen::form(MemberMeasureMessageForm::name(), $this->getKey()) : null,
            'link_label' => $member ? (string) __('auth::measure.thread.write') : null,
        ];
    }

    /** Sa carte : « Avertissement · Stay » (ou « Annonce désactivée · Désactivée »…), puis le sous-titre. */
    public function conversationCard(string $topic, User $reader): array
    {
        $first = $this->kind === self::WARNING ? (string) config('app.name') : $this->statusTag()['label'];

        return [
            'context' => implode("\n", array_filter([$this->kindLabel().' · '.$first, $this->subtitle()])),
            'name' => (string) config('app.name'),
            'photo' => null,
            'kind' => $this->kindLabel(),
        ];
    }

    public function conversationStepLabel(ConversationMessage $step): string
    {
        return match ($step->event) {
            self::EVENT_ISSUED => implode(' · ', array_filter([$this->kindLabel(), $this->reasonEnum()?->label()])),
            self::EVENT_TEAM_MESSAGE => (string) __('auth::measure.thread.team_message'),
            self::EVENT_ENDED => (string) __('auth::measure.ended.'.$this->kind.'.label'),
            default => (string) __('auth::measure.thread.message'),
        };
    }

    public function conversationStepText(ConversationMessage $step, ?User $reader = null): ?string
    {
        return $step->body;
    }

    /** Son fil, ouvert au premier besoin. */
    public function conversationFor(): Conversation
    {
        return app(ConversationService::class)->for($this, self::TOPIC);
    }
}
