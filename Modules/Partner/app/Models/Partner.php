<?php

namespace Modules\Partner\Models;

use App\Models\Concerns\HasCountry;
use App\Models\Concerns\HasDisplayPeriod;
use App\Models\Setting;
use Bza\Form\Support\AppScreen;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Conversation\Concerns\HasConversation;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Partner\Database\Factories\PartnerFactory;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Events\PartnerStatusChanged;
use Modules\Partner\Forms\PartnerMemberForm;
use Modules\Partner\Lists\MyPartnerListing;
use Modules\Partner\Notifications\PartnerMemberDeclined;
use Modules\Partner\Notifications\PartnerMemberJoined;
use Modules\Partner\Notifications\PartnerNotification;
use Modules\Partner\Services\PartnerLogoService;
use Modules\Subscription\Concerns\DisplaysPackPeriod;
use Modules\Subscription\Concerns\HasSubscriptions;
use Modules\Subscription\Contracts\OwnsPack;
use Modules\Subscription\Contracts\Promotable;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Support\SubscribableTypes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasTranslatableSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * Un partenaire de l'accueil (décision 2026-11-23-module-partenaires) : une entreprise qui paie pour un
 * espace dans l'app, dans un pays, le temps de sa campagne.
 *
 * @property int $id
 * @property string $name
 * @property PartnerStatusEnum $status
 * @property int $position
 * @property string|null $contact_email
 * @property string|null $contact_phone
 * @property int $views_count
 * @property int $clicks_count
 * @property int|null $featured_pack_id son pack « En vedette », d'une place (contrat 2026-12-20-partenaire-en-vedette)
 * @property-read Collection<int, User> $users les comptes qui l'administrent
 * @property int|null $subscription_pack_id son pack, d'une place (décision 2026-12-16-pack-partenaire)
 */
#[Fillable(['country_id', 'name', 'slogan', 'description', 'website', 'cta_label', 'status', 'starts_at', 'expires_at', 'position', 'contact_email', 'contact_phone'])]
#[UseFactory(PartnerFactory::class)]
class Partner extends Model implements Conversable, HasMedia, OwnsPack, Promotable
{
    /** Sa mise en avant, « En vedette », par un abonnement (contrat 2026-12-20-partenaire-en-vedette). */
    public const FEATURED = 'partner_featured';

    /** La table des comptes rattachés, avec `is_admin` (décision 2026-12-05-table-partner-users). */
    public const MEMBERS_TABLE = 'partner_users';

    /** @use HasFactory<PartnerFactory> */
    // Supprimé : en corbeille, restaurable depuis le back-office (décision 2026-12-03-partenaire-corbeille).
    use DisplaysPackPeriod, HasConversation, HasCountry, HasDisplayPeriod, HasFactory, HasSubscriptions, HasTranslatableSlug, HasTranslations, InteractsWithMedia, SoftDeletes;

    /** Son pack, d'où vient sa période d'affichage (décision 2026-12-17-periode-lue-sur-le-pack). */
    protected $with = ['subscriptionPack'];

    /** Ses dates, lues sur son pack, avec ses attributs (le formulaire du back-office). */
    protected $appends = ['starts_at', 'expires_at'];

    /** Le logo, une seule image. */
    public const LOGO = 'logo';

    /**
     * Le nom, saisi dans l'app comme au back-office : 30 caractères au plus (« limiter à 30 caractères max le nom du
     * partenaire », décision 2026-12-20-nom-partenaire-30) ; le slogan, 50 (décision 2026-11-24-partenaire-nom-slogan-50).
     * La base en garde davantage.
     */
    public const NAME_MAX_LENGTH = 30;

    public const SLOGAN_MAX_LENGTH = 50;

    /** @var list<string> */
    public array $translatable = ['name', 'url', 'slogan', 'description', 'website', 'cta_label'];

    /**
     * Le slug `url`, tiré du nom dans chaque langue (décision 2026-11-25-slug-url-offres-partenaires), unique par
     * pays et par langue (décision 2026-11-25-slug-unique-par-pays).
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()->generateSlugsFrom('name')->saveSlugsTo('url')
            ->extraScope(fn (Builder $query): Builder => $query->where('country_id', $this->country_id));
    }

    /** Un nouveau partenaire se range à la fin (décision 2026-11-23-partenaires-triables) ; un changement de statut est annoncé. */
    protected static function booted(): void
    {
        static::creating(function (Partner $partner): void {
            if (! $partner->isDirty('position')) {
                $partner->position = (int) self::query()->max('position') + 1;
            }
        });

        // Un changement de statut, d'où qu'il vienne, prévient ses comptes (décision 2026-11-24-partenaires-notifications) ;
        // celui qui le change n'est pas prévenu.
        static::updated(function (Partner $partner): void {
            if ($partner->wasChanged('status')) {
                $previous = $partner->getOriginal('status');
                PartnerStatusChanged::dispatch($partner, $previous instanceof PartnerStatusEnum ? $previous : PartnerStatusEnum::from((string) $previous), request()->user()?->getKey());
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => PartnerStatusEnum::class,
            'position' => 'integer',
            'views_count' => 'integer',
            'clicks_count' => 'integer',
            // La dernière modification depuis l'app : `changes` (champ, avant, après), `by`, `at` (décision
            // 2026-11-26-partenaire-dernieres-modifications).
            'last_changes' => 'array',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::LOGO)->singleFile()->useDisk('public');
    }

    /**
     * Les comptes qui lui sont rattachés : plusieurs, ajoutés au back-office ; `pivot.is_admin` : administrateur,
     * vrai pour celui qui le propose (décision 2026-11-24-partenaires-par-les-membres). Seul un administrateur le modifie
     * et le retire (décision 2026-11-27-partenaire-modifier-admin).
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, self::MEMBERS_TABLE)->using(PartnerMember::class)->withPivot('is_admin')->withTimestamps();
    }

    /**
     * Ceux qu'administre le compte `$userId`, dans le pays courant.
     *
     * @param  Builder<Partner>  $query
     */
    public function scopeAdministeredBy(Builder $query, int|string|null $userId): void
    {
        $query->visibleCountry()->whereHas('users', fn (Builder $users) => $users->whereKey($userId));
    }

    /**
     * Le compte `$userId` en est-il un administrateur (`is_admin`) ?
     */
    public function hasAdmin(int|string|null $userId): bool
    {
        if ($userId === null) {
            return false;
        }

        return $this->users()->whereKey($userId)->wherePivot('is_admin', true)->exists();
    }

    /**
     * « Depuis le 14 déc. 2026 » (le jour, le mois court, l'année) : l'arrivée d'un compte dans un partenaire, sur sa carte de « Membres » et dans son
     * panneau (décisions 2026-12-05-avatar-sous-titre et 2026-12-14-membres-depuis) ; sans date, `null`.
     */
    public static function memberSince(mixed $joinedAt): ?string
    {
        if ($joinedAt === null || $joinedAt === '') {
            return null;
        }

        return (string) __('partner::partner.member.since', ['date' => Carbon::parse($joinedAt)->locale(app()->getLocale())->isoFormat('ll')]);
    }

    /**
     * Le compte `$userId` est son seul administrateur : il ne perd ce rôle ni n'est détaché tant que d'autres comptes y
     * restent (décision 2026-12-13-partenaire-toujours-un-administrateur).
     */
    public function isLastAdmin(int|string $userId): bool
    {
        $admins = $this->users()->wherePivot('is_admin', true)->pluck('users.id')->map(fn ($id): int => (int) $id);

        return $admins->count() === 1 && $admins->first() === (int) $userId;
    }

    /**
     * Toujours un administrateur : sans aucun, le premier compte rattaché le devient (décision
     * 2026-12-13-partenaire-toujours-un-administrateur).
     */
    public function ensureAdmin(): void
    {
        if ($this->users()->wherePivot('is_admin', true)->exists()) {
            return;
        }
        $first = $this->users()->orderBy(self::MEMBERS_TABLE.'.created_at')->orderBy(self::MEMBERS_TABLE.'.id')->first();
        if ($first !== null) {
            $this->users()->updateExistingPivot($first->getKey(), ['is_admin' => true]);
        }
    }

    /**
     * Le compte `$userId` lui est-il rattaché ?
     */
    public function isAdministeredBy(int|string|null $userId): bool
    {
        if ($userId === null) {
            return false;
        }

        return $this->users()->whereKey($userId)->exists();
    }

    /**
     * Affiché dans l'app maintenant, la même règle que `scopeVisible()` hors pays : publié et dans sa période
     * d'affichage (décision 2026-12-03-periode-affichage-toujours).
     */
    public function isShown(): bool
    {
        if ($this->status !== PartnerStatusEnum::PUBLISHED) {
            return false;
        }

        return $this->isInDisplayPeriod();
    }

    /**
     * Sa validation, la première pastille de sa carte (décision 2026-12-05-deux-pastilles) : « En validation »,
     * « Validé », « Refusé » ; validé, son affichage (`displayTag()`).
     *
     * @return array{label: string, tone: string}
     */
    public function statusTag(): array
    {
        return ['label' => $this->status->label(), 'tone' => $this->status->tone()];
    }

    /**
     * Son affichage, que donne un abonnement validé (décisions 2026-12-05-deux-pastilles et
     * 2026-12-05-sans-abonnement-gratuit) : « Expire le 23 févr. 2027 », le compte à rebours des derniers jours,
     * « Affiché à partir du … », « Expiré le … », « Pas affiché » sans période.
     *
     * @return array{label: string, tone: string}
     */
    public function displayTag(): array
    {
        $locale = app()->getLocale();
        if ($this->isInDisplayPeriod()) {
            return ['label' => (string) $this->displayUntilLabel($locale), 'tone' => 'success'];
        }
        if ($this->hasDisplayPeriod() && ! $this->isDisplayStarted()) {
            return ['label' => __('partner::partner.member.status.shown_from', ['date' => $this->starts_at->copy()->locale($locale)->isoFormat('ll')]), 'tone' => 'neutral'];
        }
        if ($this->hasDisplayPeriod()) {
            return ['label' => __('partner::partner.member.status.expired_on', ['date' => $this->expires_at->copy()->locale($locale)->isoFormat('ll')]), 'tone' => 'neutral'];
        }

        return ['label' => __('partner::partner.member.status.hidden'), 'tone' => 'neutral'];
    }

    /**
     * Ses pastilles, les mêmes sur sa carte, sa page et sa page « Abonnement » (décision
     * 2026-12-17-page-partenaire-pastilles-comme-la-carte) : pas encore validé, sa validation ; validé, son affichage ; puis
     * « Paiement en attente » quand un abonnement attend son paiement. Expiré avec un paiement en attente : « Paiement en
     * attente » seul, plus « Expiré le … » (décision 2026-12-17-expire-masque-si-paiement-en-attente).
     *
     * @return list<array{label: string, tone: string}>
     */
    public function stateTags(): array
    {
        $pending = $this->pendingSubscription() !== null;
        $expired = $this->isPublishedForDisplay() && $this->hasDisplayPeriod() && $this->isDisplayStarted() && ! $this->isInDisplayPeriod();

        return array_values(array_filter([
            $pending && $expired ? null : ($this->isPublishedForDisplay() ? $this->displayTag() : $this->statusTag()),
            $pending ? ['label' => (string) __('subscription::subscription.pack.awaiting_payment'), 'tone' => 'warning'] : null,
        ]));
    }

    /** Validé : il peut prendre un abonnement, qui l'affiche (décision 2026-12-05-sans-abonnement-gratuit). */
    public function isPublishedForDisplay(): bool
    {
        return $this->status === PartnerStatusEnum::PUBLISHED;
    }

    /** Combien de jours avant sa fin « Prolonger » apparaît : le réglage de la page Application (décision 2026-12-04-delai-prolonger-par-type). */
    public static function extendDays(): int
    {
        return Setting::partnerExtendDays();
    }

    public function subscriptionTitle(string $locale): string
    {
        return (string) $this->getTranslation('name', $locale);
    }

    /** La pastille de sa carte, en note de la page « Abonnement » (décision 2026-12-04-page-abonnement-note-statut). */
    public function subscriptionStatusLabel(string $locale): string
    {
        return $this->subscriptionDisplayTag($locale)['label'];
    }

    public function subscriptionDisplayTag(string $locale): array
    {
        // Dans la langue `$locale`, celle du lecteur, puis la langue d'avant remise.
        $previous = App::getLocale();
        App::setLocale($locale);
        try {
            return $this->displayTag();
        } finally {
            App::setLocale($previous);
        }
    }

    /** « PA » dans la référence de ses abonnements, « STAY-CMPASB-… » (décision 2026-12-12-references). */
    public static function subscriptionReferenceCode(): string
    {
        return 'PA';
    }

    /**
     * Les partenaires qu'il administre, dont il gère les abonnements ; pas ceux dont il est simple membre.
     */
    public static function subscriptionKeysOf(User $user): array
    {
        return array_values(self::query()->whereHas('users', fn (Builder $users) => $users->whereKey($user->getKey())->where('is_admin', true))->pluck('id')->all());
    }

    /** `partner_id`, comme ses autres notifications. */
    public function subscriptionNotificationData(): array
    {
        return ['partner_id' => (int) $this->getKey()];
    }

    /** Pas d'adresse en sous-titre de sa page « Abonnement ». */
    public function subscriptionLocation(string $locale): ?string
    {
        return null;
    }

    /** Pas de sous-titre. */
    public function subscriptionSubtitle(string $locale): ?string
    {
        return null;
    }

    /**
     * Son pack, d'une place, à lui seul (décision 2026-12-16-pack-partenaire) : créé à son premier abonnement, prolongé
     * ensuite.
     *
     * @return BelongsTo<SubscriptionPack, $this>
     */
    public function subscriptionPack(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPack::class);
    }

    /**
     * Aucun abonnement encore : aucun achat sur son pack. Son pack peut exister sans achat, ne portant que des dates posées
     * au back-office (décision 2026-12-17-periode-lue-sur-le-pack).
     */
    public function hasNoSubscriptionYet(): bool
    {
        return $this->subscriptions()->doesntExist();
    }

    /** Ses administrateurs. */
    public function subscriptionOwners(): SupportCollection
    {
        return $this->users()->wherePivot('is_admin', true)->get()->toBase();
    }

    /** Tous ses comptes : un simple membre lit ses abonnements et y écrit, sans les gérer. */
    public function subscriptionReaders(): SupportCollection
    {
        return $this->users()->get()->toBase();
    }

    /** « Administrateur » ou « Membre » ; parti ou étranger, `null`. */
    public function subscriptionRoleLabel(User $user): ?string
    {
        $member = $this->users()->whereKey($user->getKey())->first();
        if ($member === null) {
            return null;
        }

        return (string) __($member->pivot->is_admin ? 'partner::partner.fields.is_admin' : 'partner::partner.fields.is_member');
    }

    /** Les comptes qui administrent au moins un partenaire. */
    public static function subscriptionOwnerIds(): array
    {
        return DB::table(self::MEMBERS_TABLE)->where('is_admin', true)->distinct()->pluck('user_id')->map(fn (mixed $id): int => (int) $id)->values()->all();
    }

    /**
     * Le compte `$userId`, parti ou retiré, sort des fils auxquels il n'a plus droit : validation, abonnement, « En
     * vedette » (décision 2026-12-22-abonnement-au-partenaire). Redevenu simple membre, il les garde (contrat
     * 2026-12-23-ce-que-peut-un-membre-d-un-partenaire). Ses messages y restent.
     */
    public function closeThreadsTo(int $userId): void
    {
        foreach ([[$this, Conversation::TOPIC_VALIDATION], [$this->subscriptionPack()->first(), Conversation::TOPIC_SUBSCRIPTION], [$this->featuredPack()->first(), Conversation::TOPIC_SUBSCRIPTION]] as [$subject, $topic]) {
            if ($subject !== null && ! isset($subject->conversationParticipants($topic)[$userId])) {
                $subject->conversation($topic)?->participants()->detach($userId);
            }
        }
    }

    /**
     * Ses deux conversations (chantier 2026-12-08-conversations) : `validation` (ses comptes, administrateurs ou non, et le
     * compte de l'équipe réglé pour les partenaires) ; `subscription` (les mêmes, et le compte des abonnements).
     */
    public function conversationParticipants(string $topic): array
    {
        if ($topic === Conversation::TOPIC_SUBSCRIPTION) {
            return $this->subscriptionParticipants();
        }
        if ($topic !== Conversation::TOPIC_VALIDATION) {
            return [];
        }
        $participants = [];
        foreach ($this->users()->get() as $user) {
            $participants[(int) $user->getKey()] = $user->pivot->is_admin ? 'admin' : 'member';
        }
        $team = Setting::partnerNotifyUser((int) $this->country_id);
        if ($team !== null && ! isset($participants[(int) $team->getKey()])) {
            $participants[(int) $team->getKey()] = 'team';
        }

        return $participants;
    }

    /**
     * Une ligne de l'une de ses conversations : l'abonnement comme une offre ; sa validation : « Message », son statut
     * (« Partenaire validé »), une modification de l'équipe ou depuis l'app, un membre qui rejoint.
     */
    public function conversationStepLabel(ConversationMessage $step): string
    {
        if ($step->conversation?->topic === Conversation::TOPIC_SUBSCRIPTION) {
            return $this->subscriptionStepLabel($step);
        }
        if (! $step->isEvent()) {
            return (string) __('partner::partner.message.title');
        }
        if ($step->event === 'member_joined') {
            return (string) __('partner::partner.invitation.joined_title');
        }
        // Un invité a refusé (décision 2026-12-13-invitation-refusee-signalee).
        if ($step->event === 'member_declined') {
            return (string) __('partner::partner.invitation.declined_title');
        }
        $status = PartnerStatusEnum::tryFrom((string) $step->event);
        if ($status !== null) {
            return PartnerNotification::title($status, null);
        }
        $action = str_ends_with((string) $step->event, '_created') ? PartnerNotification::CREATED : PartnerNotification::UPDATED;

        return PartnerNotification::title($this->status, $action);
    }

    /**
     * Le texte d'une ligne : son message ; un nouveau membre ou un refus, la phrase dans la langue de celui qui lit, pour
     * tous les membres : « Awa Ngono a rejoint « Yamo » sur invitation de Paul Etoa. », « Awa Ngono a refusé de rejoindre
     * « Yamo ». » (décision 2026-12-13-nouveau-membre-dans-le-fil).
     */
    public function conversationStepText(ConversationMessage $step, ?User $reader = null): ?string
    {
        if (! in_array($step->event, ['member_joined', 'member_declined'], true)) {
            return $step->body;
        }
        $member = User::withTrashed()->find($step->data['member_id'] ?? $step->user_id);
        $inviterId = $step->data['inviter_id'] ?? null;
        $inviter = $inviterId === null ? null : User::withTrashed()->find($inviterId);
        $name = $member instanceof User ? (string) $member->full_name : '';

        return $step->event === 'member_joined'
            ? PartnerMemberJoined::body($this, $name, $inviter)
            : PartnerMemberDeclined::body($this, $name, $inviter);
    }

    /**
     * Un membre, touché par un autre membre dans le fil : son panneau de membre, sans actions (décision
     * 2026-12-14-fil-partenaire-panneau-membre) ; sinon sa page de membre.
     */
    public function conversationActorLink(string $topic, User $actor, User $reader): ?string
    {
        if (Gate::forUser($reader)->denies('space', $this) || ! $this->users()->whereKey($actor->getKey())->exists()) {
            return null;
        }

        return PartnerMemberForm::threadLink($this, $actor);
    }

    /** Toutes ses conversations sont des groupes (ses membres, l'équipe) (décision 2026-12-09-conversation-groupe). */
    public function conversationIsGroup(string $topic): bool
    {
        return true;
    }

    /** « Validation · le partenaire » ou « Abonnement · le partenaire » (décision 2026-12-09-carte-abonnement). */
    public function conversationCard(string $topic, User $reader): array
    {
        $kind = (string) ($topic === Conversation::TOPIC_SUBSCRIPTION ? __('subscription::subscription.label') : __('partner::partner.space.validation'));

        $name = (string) $this->getTranslation('name', app()->getLocale());

        // Son abonnement, comme une demande : sous le partenaire, le sous-titre du fil et le statut (décision
        // 2026-12-10-carte-abonnement-comme-fil).
        $line = $topic === Conversation::TOPIC_SUBSCRIPTION ? ['line' => $this->subscriptionCardLine()] : [];

        return ['context' => implode(' · ', array_filter([$kind, $name])), 'name' => $name, 'photo' => $this->logoUrl('list'), 'kind' => $kind, ...$line];
    }

    public function conversationPage(string $topic, User $reader): array
    {
        if ($topic === Conversation::TOPIC_SUBSCRIPTION) {
            return $this->subscriptionPage();
        }

        return [
            'title' => (string) __('partner::partner.message.title'),
            'partner_id' => (int) $this->getKey(),
        ];
    }

    /** Tant qu'il existe. */
    public function acceptsMessages(string $topic): bool
    {
        return in_array($topic, [Conversation::TOPIC_VALIDATION, Conversation::TOPIC_SUBSCRIPTION], true) && ! $this->trashed();
    }

    /** « Mes partenaires ». */
    public function subscriptionLink(): string
    {
        return MyPartnerListing::link();
    }

    /**
     * Les textes de sa pastille pour `HasDisplayPeriod::displayUntilLabel()` : « En ligne jusqu'au … », « En ligne, expire
     * dans … ».
     *
     * @return array{until: string, in: string, tomorrow: string, today: string}
     */
    protected function displayUntilKeys(): array
    {
        return [
            'until' => 'partner::partner.member.status.shown_until',
            'in' => 'partner::partner.member.status.expires_in',
            'tomorrow' => 'partner::partner.member.status.expires_tomorrow',
            'today' => 'partner::partner.member.status.expires_today',
        ];
    }

    /**
     * La même règle que `scopeVisible()`, pour un partenaire chargé (décision 2026-11-24-partenaires-policy-routes).
     */
    public function isVisible(): bool
    {
        if (! $this->isInCountry()) {
            return false;
        }

        return $this->isShown();
    }

    /**
     * Visibles dans l'app : publiés (décision 2026-11-24-partenaires-statuts), du pays courant, dans leur période
     * d'affichage, toujours appliquée, sans condition de paiement (décision 2026-12-03-periode-affichage-toujours), comme
     * les offres.
     *
     * @param  Builder<Partner>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', PartnerStatusEnum::PUBLISHED)
            ->visibleCountry()
            ->inDisplayPeriod();
    }

    /**
     * En vedette maintenant : son abonnement « En vedette » court (contrat 2026-12-20-partenaire-en-vedette ; avant, une
     * date saisie à la main, décision 2026-11-25-vedette-en-dates).
     *
     * @param  Builder<Partner>  $query
     */
    public function scopeFeatured(Builder $query): void
    {
        $query->whereHas('featuredPack', fn (Builder $pack) => $pack->running());
    }

    /**
     * Pas en vedette maintenant.
     *
     * @param  Builder<Partner>  $query
     */
    public function scopeNotFeatured(Builder $query): void
    {
        $query->whereDoesntHave('featuredPack', fn (Builder $pack) => $pack->running());
    }

    /**
     * La fin de son abonnement « En vedette » la plus lointaine d'abord.
     *
     * @param  Builder<Partner>  $query
     */
    public function scopeOrderByFeaturedEnd(Builder $query): void
    {
        $query->orderByDesc(SubscriptionPack::query()->select('expires_at')->whereColumn('subscription_packs.id', $query->qualifyColumn('featured_pack_id')));
    }

    /** @return BelongsTo<SubscriptionPack, $this> son pack « En vedette » */
    public function featuredPack(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPack::class, 'featured_pack_id');
    }

    public function isFeatured(): bool
    {
        return $this->featuredPack?->isRunning() === true;
    }

    // Sa mise en avant (`Promotable`, contrat 2026-12-20-partenaire-en-vedette) : son pack « En vedette », sur sa colonne ;
    // son abonnement à lui reste le sien (`OwnsPack`).

    /** Aucun compte : ses packs sont à lui, ses administrateurs les gèrent (décision 2026-12-22-abonnement-au-partenaire). */
    public function packHolderId(): ?int
    {
        return null;
    }

    /** Toujours : il n'est mis en avant que s'il est affiché (`scopeVisible`). */
    public function canHoldPackPlace(?string $type = null): bool
    {
        return true;
    }

    public function packIdFor(?string $type = null): ?int
    {
        $id = $this->getAttribute(app(SubscribableTypes::class)->column($type ?? app(SubscribableTypes::class)->typeOf($this)));

        return $id === null ? null : (int) $id;
    }

    public function joinPack(SubscriptionPack $pack): void
    {
        $column = app(SubscribableTypes::class)->column($pack->type);
        $this->forceFill([$column => $pack->getKey()])->saveQuietly();
        $this->setRelation(Str::camel(Str::beforeLast($column, '_id')), $pack);
    }

    public function leavePack(?string $type = null): void
    {
        $column = app(SubscribableTypes::class)->column($type ?? app(SubscribableTypes::class)->typeOf($this));
        $left = static::query()->withoutGlobalScopes()->whereKey($this->getKey())->whereNotNull($column)->update([$column => null]);
        if ($left > 0) {
            $this->setRawAttributes(array_merge($this->getAttributes(), [$column => null]), true);
            $this->unsetRelation(Str::camel(Str::beforeLast($column, '_id')));
        }
    }

    /** Sa page dans l'app, où se trouve « En vedette ». */
    public function promotionPageLink(): string
    {
        return AppScreen::page('partner.'.$this->getKey());
    }

    /**
     * Le slogan seul, `null` sans slogan : sous le nom d'une carte de « Mes partenaires », de « Partenaires » et de la page
     * du partenaire (décisions 2026-12-05-page-partenaire-slogan-seul, 2026-12-05-mes-partenaires-slogan-seul et
     * 2026-12-05-partenaires-slogan-seul).
     */
    public function slogan(string $locale): ?string
    {
        $slogan = (string) $this->getTranslation('slogan', $locale);

        return $slogan === '' ? null : $slogan;
    }

    /**
     * Une conversion par endroit où le logo s'affiche (`PartnerLogoService::conversions()`, décision
     * 2026-11-24-partenaire-logo-conversions), produite tout de suite : aucune file d'attente ne tourne.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (PartnerLogoService::conversions() as $name => $size) {
            $this->addMediaConversion((string) $name)
                ->performOnCollections(self::LOGO)
                ->fit(Fit::Max, (int) $size, (int) $size)
                ->format('webp')
                ->quality(PartnerLogoService::quality())
                ->nonOptimized()
                ->nonQueued();
        }
    }

    /**
     * L'adresse du logo ; avec `$conversion` (`home`, `list`, `detail`), celle de sa conversion, ou celle du
     * logo tant que la conversion n'est pas produite ; `null` sans logo.
     */
    public function logoUrl(?string $conversion = null): ?string
    {
        $media = $this->getFirstMedia(self::LOGO);
        if ($media === null) {
            return null;
        }
        if ($conversion === null) {
            return $media->getUrl();
        }
        if (! $media->hasGeneratedConversion($conversion)) {
            return $media->getUrl();
        }

        return $media->getUrl($conversion);
    }
}
