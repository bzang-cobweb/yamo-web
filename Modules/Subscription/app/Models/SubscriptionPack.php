<?php

namespace Modules\Subscription\Models;

use App\Models\Concerns\HasLocalDay;
use Bza\Form\Support\AppScreen;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Conversation\Concerns\HasConversation;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Location\Models\Country;
use Modules\Subscription\Concerns\HasSubscriptions;
use Modules\Subscription\Contracts\OwnsPack;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Contracts\Promotable;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Notifications\PackReminder;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Un pack (contrats 2026-12-14-abonnements-packs et 2026-12-14-acheter-un-pack) : acheté par un compte, dans un pays,
 * d'une formule de `max_items` cibles ; c'est lui qui s'abonne (`Subscribable`), se paie, se prolonge, et dont on parle
 * avec l'équipe (`Conversable`, sa conversation d'abonnement). Sans dates tant que son premier abonnement n'est pas
 * validé ; puis il garde la période d'affichage, que ses membres (les cibles qui y sont entrées, au plus `max_items`)
 * recopient. Le prolonger les prolonge tous.
 *
 * @property int $id
 * @property string $type
 * @property int $user_id
 * @property int $country_id
 * @property string|null $name
 * @property int|null $subscription_id
 * @property int $max_items
 * @property Carbon|null $starts_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $ending_reminded_for
 * @property Carbon|null $last_day_reminded_for
 */
#[Fillable(['type', 'user_id', 'country_id', 'name', 'subscription_id', 'max_items', 'starts_at', 'expires_at'])]
class SubscriptionPack extends Model implements Conversable, Subscribable
{
    use HasConversation;
    use HasLocalDay;
    use HasSubscriptions;

    /** Son type parmi ce qui s'abonne (`SubscribableTypes`). */
    public const TYPE = 'pack';

    protected function casts(): array
    {
        return [
            'max_items' => 'integer',
            'starts_at' => 'date',
            'expires_at' => 'date',
            'ending_reminded_for' => 'date',
            'last_day_reminded_for' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        // Supprimé compris : son nom d'utilisateur reste (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** La formule qui l'a ouvert ; supprimée depuis, `null`. @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** Les abonnements qui l'ont ouvert ou prolongé. @return HasMany<UserSubscription, $this> */
    public function userSubscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    /** Ses abonnements : son achat, puis chacune de ses prolongations (décision 2026-12-16-achat-rattache-au-pack). @return HasMany<UserSubscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    /** Son abonnement validé qui va le plus loin : sa fin est celle du pack, sauf jours rendus ou ajoutés par l'équipe. @return HasOne<UserSubscription, $this> */
    public function latestPeriod(): HasOne
    {
        return $this->hasOne(UserSubscription::class)->ofMany(
            ['expires_at' => 'max', 'id' => 'max'],
            fn (Builder $query) => $query->where('status', SubscriptionStatusEnum::VALIDATED->value),
        );
    }

    /** Ses membres : les cibles de son type qui y sont. @return HasMany<Model, $this> */
    public function members(): HasMany
    {
        $models = app(SubscribableTypes::class)->models();
        // Sans type (le modèle vide d'un `withCount`) : le premier type en packs.
        /** @var class-string<Model> $class */
        $class = $models[$this->type ?? ''] ?? collect($models)->first(fn (string $model): bool => is_subclass_of($model, Packable::class));

        // Sur la colonne de son type : `featured_pack_id` d'une offre pour un pack « À la une » (contrat
        // 2026-12-18-mise-en-avant-par-packs).
        return $this->hasMany($class, app(SubscribableTypes::class)->column($this->type));
    }

    /**
     * Ceux qui courent encore (leur fin aujourd'hui ou plus tard), du compte `$userId`, du type `$type` et du pays
     * `$countryId`.
     *
     * @param  Builder<SubscriptionPack>  $query
     */
    public function scopeRunningFor(Builder $query, string $type, int $userId, int $countryId): void
    {
        $query->where('type', $type)->where('user_id', $userId)->where('country_id', $countryId)->running();
    }

    /**
     * Leurs membres comptés (`members_count`), chacun sur la colonne de son type : `withCount('members')` part d'un pack
     * sans type et compterait tous les packs sur `subscription_pack_id` (contrat 2026-12-18-mise-en-avant-par-packs).
     *
     * @param  Builder<SubscriptionPack>  $query
     */
    public function scopeWithMembersCount(Builder $query): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select($query->qualifyColumn('*'));
        }
        $types = app(SubscribableTypes::class);
        $parts = [];
        $bindings = [];
        foreach ($types->models() as $type => $model) {
            if (! $types->isPacked($type)) {
                continue;
            }
            $count = $model::query()->selectRaw('count(*)')->whereColumn((new $model)->qualifyColumn($types->column($type)), $query->qualifyColumn('id'));
            $parts[] = 'case when '.$query->qualifyColumn('type').' = ? then ('.$count->toSql().') else 0 end';
            $bindings = [...$bindings, $type, ...$count->getBindings()];
        }
        $query->selectRaw('('.($parts === [] ? '0' : implode(' + ', $parts)).') as members_count', $bindings);
    }

    /**
     * Ceux qui courent (leur fin aujourd'hui ou plus tard).
     *
     * @param  Builder<SubscriptionPack>  $query
     */
    public function scopeRunning(Builder $query): void
    {
        $query->whereRaw('date('.$query->qualifyColumn('expires_at').') >= '.self::localTodaySql());
    }

    public function isRunning(): bool
    {
        return $this->expires_at !== null && $this->expires_at->gte($this->localToday());
    }

    /**
     * Depuis quand il est en pause (contrat 2026-12-22-suspension-et-packs) : son compte suspendu, alors qu'il courait ;
     * validé pendant la suspension, depuis son début. L'abonnement d'un partenaire, resté visible, ne s'arrête pas.
     */
    public function pausedSince(): ?Carbon
    {
        $at = $this->user?->suspended_at;
        $suspended = $at === null ? null : $this->localDayOf($at);
        if ($suspended === null || $this->starts_at === null || $this->expires_at === null || $this->expires_at->lt($suspended)) {
            return null;
        }
        if ($this->isOwned()) {
            return null;
        }

        return $suspended->max($this->starts_at);
    }

    public function isPaused(): bool
    {
        return $this->pausedSince() !== null;
    }

    /** D'un type qui se possède lui-même (un partenaire), pas des annonces : mise en avant comprise. */
    public function isOwned(): bool
    {
        $model = app(SubscribableTypes::class)->models()[$this->type] ?? null;

        return $model !== null && is_subclass_of($model, OwnsPack::class);
    }

    /** « En pause » ; sinon `null`. */
    public function pausedLabel(?string $locale = null): ?string
    {
        return $this->isPaused() ? (string) __('subscription::subscription.pack.paused', [], $locale) : null;
    }

    /**
     * Sa cible à elle, quand le pack en a une (décision 2026-12-16-pack-partenaire) : le partenaire dont c'est le pack ;
     * un pack d'offres, `null`. Ce qu'il montre et qui le gère viennent alors d'elle.
     */
    public function owner(): (Model&OwnsPack)|null
    {
        // Gardée sur l'instance, pas en relation : une notification en file recharge ses relations, et celle-ci n'en est pas une.
        if ($this->ownerResolved === false) {
            $model = app(SubscribableTypes::class)->models()[$this->type] ?? null;
            // Pas un abonnement de mise en avant : son partenaire n'en est pas le propriétaire, il y est mis en avant
            // (contrat 2026-12-20-partenaire-en-vedette).
            $owner = $model !== null && is_subclass_of($model, OwnsPack::class) && ! $this->isPromotion() ? $this->members()->first() : null;
            $this->ownerResolved = $owner instanceof OwnsPack && $owner instanceof Model ? $owner : null;
        }

        return $this->ownerResolved;
    }

    /**
     * Un pack de mise en avant (`offer_featured`, `offer_boosted`) : l'abonnement d'une annonce, dit « abonnement » et non
     * « pack » (décision 2026-12-18-mise-en-avant-terme-abonnement).
     */
    public function isPromotion(): bool
    {
        return app(SubscribableTypes::class)->isPromotion($this->type);
    }

    /**
     * Le texte `promotion.{type}.$key` de sa mise en avant s'il existe (celle d'un partenaire, contrat
     * 2026-12-20-partenaire-en-vedette), sinon `promotion.$key` (celle d'une annonce).
     */
    public function promotionText(string $key, ?string $locale = null): string
    {
        $own = 'subscription::subscription.promotion.'.$this->type.'.'.$key;

        return (string) __(Lang::has($own, $locale) ? $own : 'subscription::subscription.promotion.'.$key, [], $locale);
    }

    /**
     * Le partenaire à qui il appartient, son abonnement comme sa mise en avant (décision
     * 2026-12-22-abonnement-au-partenaire) ; un pack d'un membre, `null`.
     */
    public function holder(): (Model&OwnsPack)|null
    {
        $holder = $this->owner() ?? $this->promotedTarget();

        return $holder instanceof OwnsPack ? $holder : null;
    }

    /**
     * Ceux que gère le compte `$user` : les siens, et ceux des partenaires qu'il administre.
     *
     * @param  Builder<SubscriptionPack>  $query
     */
    public function scopeManagedBy(Builder $query, User $user): void
    {
        $query->where(function (Builder $managed) use ($user): void {
            $managed->where('user_id', $user->getKey());
            foreach (self::ownedTypes() as $type => $class) {
                $column = app(SubscribableTypes::class)->column($type);
                $managed->orWhere(fn (Builder $owned) => $owned->where('type', $type)
                    ->whereIn('id', $class::query()->select($column)->whereKey($class::subscriptionKeysOf($user))->whereNotNull($column)));
            }
        });
    }

    /**
     * Les comptes qui en gèrent au moins un : le filtre « Membre » du back-office.
     *
     * @return array<int, string> compte => nom
     */
    public static function managerOptions(): array
    {
        $owners = array_merge(...array_values(array_map(fn (string $class): array => $class::subscriptionOwnerIds(), array_unique(self::ownedTypes()))), ...[[]]);

        return User::withTrashed()
            ->where(fn (Builder $query) => $query->whereIn('id', self::query()->select('user_id')->whereNotNull('user_id'))->orWhereIn('id', $owners))
            ->get()
            ->mapWithKeys(fn (User $user): array => [$user->getKey() => $user->getFilamentName()])
            ->sort()
            ->all();
    }

    /** @return array<string, class-string<Model&OwnsPack>> les types dont le pack appartient à sa cible (un partenaire) */
    private static function ownedTypes(): array
    {
        return array_filter(app(SubscribableTypes::class)->models(), fn (string $class): bool => is_subclass_of($class, OwnsPack::class));
    }

    /** L'annonce d'un abonnement de mise en avant ; sinon `null`. */
    public function promotedTarget(): ?Model
    {
        return $this->isPromotion() ? $this->members()->first() : null;
    }

    /**
     * Le nom de ce qu'il est, devant sa formule : « À la une », « En vedette dans la région » pour une mise en avant
     * (décision 2026-12-18-mise-en-avant-terme-abonnement), « Pack » sinon.
     */
    public function kindLabel(?string $locale = null): string
    {
        return (string) __($this->isPromotion() ? 'subscription::subscription.promotion.'.$this->type.'.label' : 'subscription::subscription.pack.page_title', [], $locale);
    }

    /** Sa cible à elle, une fois cherchée ; `false` : pas encore cherchée. */
    private (Model&OwnsPack)|false|null $ownerResolved = false;

    /** Ses places occupées. */
    public function usedPlaces(): int
    {
        return $this->members()->count();
    }

    public function freePlaces(): int
    {
        return max(0, $this->max_items - $this->usedPlaces());
    }

    /** Pas encore validé : son premier abonnement attend le paiement. */
    public function awaitsPayment(): bool
    {
        return $this->expires_at === null && $this->pendingSubscription() !== null;
    }

    /** Jamais validé, et rien en attente : son achat a été refusé. */
    public function wasRefused(): bool
    {
        return $this->expires_at === null && $this->pendingSubscription() === null;
    }

    /**
     * Sa pastille : « En cours » (vert), « Paiement en attente » (orange), « Refusé » (rouge), « Terminé » (gris).
     *
     * @return array{label: string, tone: string}
     */
    public function statusTag(?string $locale = null): array
    {
        [$key, $tone] = match (true) {
            $this->isRunning() => ['running', 'success'],
            $this->awaitsPayment() => ['awaiting_payment', 'warning'],
            $this->wasRefused() => ['refused', 'danger'],
            default => ['ended', 'neutral'],
        };

        // En cours, sa date de fin dans la pastille : « En cours jusqu'au 13 janv. 2027 » (« pastille en cours mettre la date »).
        if ($key === 'running') {
            return ['label' => (string) __('subscription::subscription.pack.running_until', ['date' => $this->expires_at->copy()->locale($locale ?? app()->getLocale())->isoFormat('ll')], $locale), 'tone' => $tone];
        }

        return ['label' => (string) __('subscription::subscription.pack.'.$key, [], $locale), 'tone' => $tone];
    }

    /**
     * Ses pastilles, comme celles d'un partenaire (décision 2026-12-17-pastilles-des-packs) : en cours, « Expire le … », ses
     * derniers jours « Expire dans 3 jours », « Expire demain », « Expire aujourd'hui » (vert) ; fini, « Expiré le … »
     * (gris) ; puis « Paiement en attente » (orange) quand un abonnement attend son paiement, seul s'il est fini ou jamais
     * validé ; jamais validé et rien en attente, « Refusé » (rouge).
     *
     * @return list<array{label: string, tone: string}>
     */
    public function stateTags(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $pending = $this->pendingSubscription() !== null;
        $awaiting = ['label' => (string) __('subscription::subscription.pack.awaiting_payment', [], $locale), 'tone' => 'warning'];
        if ($this->expires_at === null) {
            return [$pending ? $awaiting : ['label' => (string) __('subscription::subscription.pack.refused', [], $locale), 'tone' => 'danger']];
        }
        $date = $this->expires_at->copy()->locale($locale)->isoFormat('ll');
        if (! $this->isRunning()) {
            return [$pending ? $awaiting : ['label' => (string) __('subscription::subscription.pack.expired_on', ['date' => $date], $locale), 'tone' => 'neutral']];
        }
        $days = (int) $this->localToday()->diffInDays($this->expires_at->copy()->startOfDay());
        $label = match (true) {
            $days === 0 => __('subscription::subscription.pack.expires_today', [], $locale),
            $days === 1 => __('subscription::subscription.pack.expires_tomorrow', [], $locale),
            $days <= $this->extendDays() => __('subscription::subscription.pack.expires_in', ['count' => $days], $locale),
            default => __('subscription::subscription.pack.expires_on', ['date' => $date], $locale),
        };

        return array_values(array_filter([['label' => (string) $label, 'tone' => 'success'], $pending ? $awaiting : null]));
    }

    /** Ses derniers jours : le délai de « Prolonger » de ses offres (décision 2026-12-04-delai-prolonger-par-type). */
    private function extendDays(): int
    {
        $model = app(SubscribableTypes::class)->models()[$this->type] ?? null;

        return $model !== null && method_exists($model, 'extendDays') ? (int) $model::extendDays() : 7;
    }

    /**
     * Le prolonge de `$months` mois, comme une offre (`HasDisplayPeriod::extendDisplay`) : une période qui court
     * s'allonge, son début gardé, comme une période en pause ; finie ou sans dates, une nouvelle commence aujourd'hui. Ses membres recopient ses dates.
     */
    public function extend(int $months): void
    {
        $months = max(1, $months);
        if ($this->starts_at !== null && ($this->isRunning() || $this->isPaused())) {
            $this->expires_at = $this->expires_at->copy()->addMonthsNoOverflow($months);
        } else {
            $this->starts_at = $this->localToday();
            $this->expires_at = $this->localToday()->addMonthsNoOverflow($months)->subDay();
        }
        $this->save();
        $this->syncMembers();
    }

    /**
     * Sa fin avec `$days` jours de plus : repoussée s'il court ou s'il est en pause ; fini, il repart aujourd'hui, compris dans
     * ces jours (contrat 2026-12-23-ajouter-des-jours-a-un-pack).
     */
    public function endAfterDays(int $days): Carbon
    {
        return $this->isRunning() || $this->isPaused() ? $this->expires_at->copy()->addDays($days) : $this->localToday()->addDays($days - 1);
    }

    /** L'allonge de `$days` jours, sans achat. */
    public function addDays(int $days): void
    {
        $end = $this->endAfterDays($days);
        if (! $this->isRunning() && ! $this->isPaused()) {
            $this->starts_at = $this->localToday();
        }
        $this->expires_at = $end;
        $this->save();
    }

    /** Les jours ajoutés par l'équipe. @return HasMany<SubscriptionPackDays, $this> */
    public function addedDays(): HasMany
    {
        return $this->hasMany(SubscriptionPackDays::class);
    }

    /**
     * Ceux que ses messages préviennent : tous ceux qui lisent son fil (décision 2026-12-23-tout-lecteur-du-fil-averti), sans le compte de
     * l'équipe, simple membre d'un partenaire. Un suspendu ne le lit que dans son fil, à son retour (`reachableReaders`).
     *
     * @return Collection<int, User>
     */
    public function threadReaders(): Collection
    {
        $owners = $this->subscriptionOwners()->map(fn (User $owner): int => (int) $owner->getKey());
        $team = SubscriptionService::team((int) $this->country_id)?->getKey();

        return $this->subscriptionReaders()
            ->reject(fn (User $reader): bool => $reader->trashed())
            ->reject(fn (User $reader): bool => (int) $reader->getKey() === (int) $team && ! $owners->contains((int) $reader->getKey()))
            ->values();
    }

    /**
     * Parmi eux, ceux qui reçoivent aussi un e-mail ou un SMS.
     *
     * @return Collection<int, User>
     */
    public function reachableReaders(): Collection
    {
        return $this->threadReaders()->filter(fn (User $reader): bool => $reader->hasPage())->values();
    }

    /**
     * Celui qui le gère, un seul, dont la langue sert au texte gardé dans le fil : celui du dernier abonnement s'il le gère encore,
     * sinon le premier ; jamais un compte supprimé, ni suspendu, sauf `$suspended` : à défaut d'un autre.
     */
    public function contact(bool $suspended = false): ?User
    {
        $owners = $this->subscriptionOwners()->reject(fn (User $owner): bool => $owner->trashed());
        $reachable = $owners->filter(fn (User $owner): bool => $owner->hasPage());
        if ($reachable->isEmpty() && $suspended) {
            $reachable = $owners;
        }
        $buyer = (int) $this->subscriptions()->latest('id')->value('user_id');

        return $reachable->first(fn (User $owner): bool => (int) $owner->getKey() === $buyer) ?? $reachable->first();
    }

    /**
     * Plus rien à recopier : ses membres lisent ses dates (décision 2026-12-17-periode-lue-sur-le-pack). Gardée pour ceux
     * qui l'appellent après avoir changé ses dates.
     */
    public function syncMembers(): void {}

    /** « 2 places libres · jusqu'au 4 déc. 2026 ». */
    public function placesLabel(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $free = $this->freePlaces();

        return trans_choice('subscription::subscription.pack.places', $free, ['count' => $free, 'date' => $this->expires_at?->copy()->locale($locale)->isoFormat('ll') ?? ''], $locale);
    }

    /** « Pack · 3 offres sur 5 ». */
    public function usedLabel(?string $locale = null): string
    {
        return trans_choice('subscription::subscription.pack.used', $this->max_items, ['used' => $this->usedPlaces(), 'count' => $this->max_items], $locale);
    }

    /** « Pack 10 offres » (décision 2026-12-14-mes-packs). */
    public function titleLabel(?string $locale = null): string
    {
        // Une mise en avant : « Abonnement À la une » (décision 2026-12-18-mise-en-avant-terme-abonnement).
        $key = $this->isPromotion() ? 'subscription::subscription.promotion.'.$this->type.'.title' : 'subscription::subscription.pack.title';

        return trans_choice($key, $this->max_items, ['count' => $this->max_items], $locale);
    }

    /** Son achat : son premier abonnement, qui en garde la durée et le prix ; aucun (données anciennes), `null`. */
    public function purchase(): ?UserSubscription
    {
        return $this->subscriptions()->oldest('id')->first();
    }

    /** Dans « Messages » et sous le titre de son fil : « Pack 5 offres · 1 mois », plutôt que « Abonnement · 1 mois ». */
    public function subscriptionKindLine(UserSubscription $subscription, ?string $locale = null): string
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->subscriptionKindLine($subscription, $locale);
        }
        // Un abonnement de mise en avant : « En vedette dans la région · 1 mois ».
        if ($this->isPromotion()) {
            return $this->kindLabel($locale).' · '.trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale);
        }

        return $this->titleLabel($locale).' · '.trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale);
    }

    /**
     * Sa formule actuelle : son dernier achat validé, même s'il ne court pas encore (décision
     * 2026-12-16-pack-suit-sa-derniere-formule) ; aucun validé encore, son achat.
     */
    public function currentPurchase(): ?UserSubscription
    {
        return $this->subscriptions()->where('status', SubscriptionStatusEnum::VALIDATED)->latest('processed_at')->latest('id')->first() ?? $this->purchase();
    }

    /**
     * Le prix par mois de sa formule actuelle, sur sa carte et sa page : « 1 500 FCFA / mois », « Gratuit · 6 mois » (décision
     * 2026-12-23-page-pack-gratuit-avec-sa-duree) ; sans achat connu, `null`.
     */
    public function priceLabel(?string $locale = null): ?string
    {
        $purchase = $this->currentPurchase();

        if ($purchase === null) {
            return null;
        }
        $price = self::monthlyPrice($purchase, $locale);

        return (int) $purchase->amount === 0
            ? $price.' · '.trans_choice('subscription::subscription.months', $purchase->months, ['count' => $purchase->months], $locale)
            : $price;
    }

    /**
     * Le prix par mois de `$subscription` : « 2 000 FCFA / mois », « Gratuit ». Le mois en court, comme le prix d'une
     * offre (« le mois en version court », « garder les prix aussi »).
     */
    public static function monthlyPrice(UserSubscription $subscription, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if ((int) $subscription->amount === 0) {
            return $subscription->formattedAmount($locale);
        }
        $monthly = (int) round($subscription->amount / max(1, (int) $subscription->months));

        return (string) __('subscription::subscription.pack.per_month', ['price' => UserSubscription::formatAmount($monthly, $subscription->currency, $locale)], $locale);
    }

    /** Dans « Info » de son fil : « 10 offres · 2 000 FCFA / mois » (« ligne abonnement devient: pack: x offres . xxx / mois »). */
    public function infoLine(UserSubscription $subscription, ?string $locale = null): string
    {
        // Un abonnement de mise en avant : sa durée et son prix, comme un partenaire (décision
        // 2026-12-18-mise-en-avant-terme-abonnement).
        if ($this->isPromotion()) {
            return trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale).' · '.($subscription->amount > 0 ? $subscription->formattedAmount($locale ?? app()->getLocale()) : (string) __('subscription::subscription.free', [], $locale));
        }

        return trans_choice('subscription::subscription.pack.offers', $this->max_items, ['count' => $this->max_items], $locale).' · '.self::monthlyPrice($subscription, $locale);
    }

    /**
     * Sous son titre, sur sa page et son formulaire de suppression : « Pack 10 offres », sans son prix (décision
     * 2026-12-17-page-pack-sans-prix) ; sans nom, c'est déjà son titre : `null`.
     */
    public function pageSubtitle(?string $locale = null): ?string
    {
        $title = $this->titleLabel($locale);

        return $title === $this->displayLabel($locale) ? null : $title;
    }

    /** Son nom, donné par son détenteur (décision 2026-12-15-nom-du-pack) ; sans nom, « Pack 10 offres ». */
    public function displayLabel(?string $locale = null): string
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->subscriptionTitle($locale ?? app()->getLocale());
        }
        $name = trim((string) $this->name);

        return $name === '' ? $this->titleLabel($locale) : $name;
    }

    /** « 4/10 offres » ; `$used` : ses places occupées, déjà comptées, sinon comptées ici. */
    public function occupiedLabel(?string $locale = null, ?int $used = null): string
    {
        return trans_choice('subscription::subscription.pack.occupied', $this->max_items, ['used' => $used ?? $this->usedPlaces(), 'count' => $this->max_items], $locale);
    }

    /** « Jusqu'au 13 janv. 2027 » ; fini, « Terminé le 2 déc. 2026 » ; sans dates, `null`. */
    public function periodLabel(?string $locale = null): ?string
    {
        if ($this->expires_at === null) {
            return null;
        }
        $locale ??= app()->getLocale();

        return (string) __('subscription::subscription.pack.'.($this->isRunning() ? 'until' : 'ended_on'), ['date' => $this->expires_at->copy()->locale($locale)->isoFormat('ll')], $locale);
    }

    // Ce qui s'abonne (`Subscribable`, contrat 2026-12-14-acheter-un-pack).

    /** Un pack se prend et se prolonge toujours ; ses offres, elles, ne sont affichées que publiées. */
    public function isPublishedForDisplay(): bool
    {
        return true;
    }

    /**
     * Prolongeable : rien en attente, et jamais validé (refusé : il se reprend), fini, ou dans ses derniers jours (le délai
     * de « Prolonger » de ses offres, décision 2026-12-04-delai-prolonger-par-type).
     */
    public function canExtendDisplay(): bool
    {
        if ($this->pendingSubscription() !== null) {
            return false;
        }
        if ($this->expires_at === null || ! $this->isRunning()) {
            return true;
        }

        return (int) $this->localToday()->diffInDays($this->expires_at->copy()->startOfDay()) <= $this->extendDays();
    }

    /** Aucun abonnement encore. */
    public function hasNoSubscriptionYet(): bool
    {
        return $this->subscriptions()->doesntExist();
    }

    public function extendedDisplayEnd(int $months): Carbon
    {
        $months = max(1, $months);

        return $this->starts_at !== null && ($this->isRunning() || $this->isPaused())
            ? $this->expires_at->copy()->addMonthsNoOverflow($months)
            : $this->localToday()->addMonthsNoOverflow($months)->subDay();
    }

    /** « Jusqu'au 13 janv. 2027 » ; pas en cours, `null`. */
    public function displayUntilDateLabel(?string $locale = null): ?string
    {
        return $this->isRunning() ? $this->periodLabel($locale) : null;
    }

    public function extendDisplay(int $months): void
    {
        $this->extend($months);
    }

    /** « Pack 5 offres ». */
    public function subscriptionTitle(string $locale): string
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->subscriptionTitle($locale);
        }

        return $this->titleLabel($locale);
    }

    public function subscriptionStatusLabel(string $locale): string
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->subscriptionStatusLabel($locale);
        }

        return $this->subscriptionDisplayTag($locale)['label'];
    }

    /** En cours : « Jusqu'au … », en vert ; en pause, « En pause » ; sinon sa pastille. */
    public function subscriptionDisplayTag(string $locale): array
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->subscriptionDisplayTag($locale);
        }
        if (($paused = $this->pausedLabel($locale)) !== null) {
            return ['label' => $paused, 'tone' => 'warning'];
        }
        $tag = $this->statusTag($locale);

        return $this->isRunning() ? ['label' => (string) $this->periodLabel($locale), 'tone' => $tag['tone']] : $tag;
    }

    /** « 4/10 offres ». */
    public function subscriptionLocation(string $locale): ?string
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->subscriptionLocation($locale);
        }

        return $this->occupiedLabel($locale);
    }

    public function subscriptionSubtitle(string $locale): ?string
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->subscriptionSubtitle($locale);
        }

        return null;
    }

    /** Qui le gère : les administrateurs de son partenaire ; sinon son détenteur. */
    public function subscriptionOwners(): Collection
    {
        if (($holder = $this->holder()) !== null) {
            return $holder->subscriptionOwners();
        }

        return collect([$this->user])->filter()->values();
    }

    /** Qui le lit : tous les membres de son partenaire ; sinon son détenteur. */
    public function subscriptionReaders(): Collection
    {
        return $this->holder()?->subscriptionReaders() ?? $this->subscriptionOwners();
    }

    public function subscriptionRoleLabel(User $user): ?string
    {
        return $this->holder()?->subscriptionRoleLabel($user);
    }

    public function subscriptionNotificationData(): array
    {
        if (($owner = $this->owner()) !== null) {
            return [...$owner->subscriptionNotificationData(), 'subscription_pack_id' => (int) $this->getKey()];
        }

        return ['subscription_pack_id' => (int) $this->getKey()];
    }

    /** Ses packs. */
    public static function subscriptionKeysOf(User $user): array
    {
        return self::query()->where('user_id', $user->getKey())->pluck('id')->all();
    }

    /** « PK » dans la référence d'un abonnement (décision 2026-12-12-references). */
    public static function subscriptionReferenceCode(): string
    {
        return 'PK';
    }

    /** « Mes packs ». */
    public function subscriptionLink(): string
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->subscriptionLink();
        }
        // Un abonnement de mise en avant : la page de sa cible (une annonce, un partenaire).
        if (($target = $this->promotedTarget()) instanceof Promotable) {
            return $target->promotionPageLink();
        }

        return '/lists/subscription.packs.mine';
    }

    /** Sa page dans l'app, servie par le module des offres (`PackSpaceMenu`) : `/pages/pack.12`. */
    public function pageLink(): string
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->subscriptionLink();
        }
        if (($target = $this->promotedTarget()) instanceof Promotable) {
            return $target->promotionPageLink();
        }

        return AppScreen::page('pack.'.$this->getKey());
    }

    // Sa conversation d'abonnement (`Conversable`) : son détenteur et l'équipe.

    public function conversationParticipants(string $topic): array
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->conversationParticipants($topic);
        }

        return $topic === Conversation::TOPIC_SUBSCRIPTION ? $this->subscriptionParticipants() : [];
    }

    public function conversationIsGroup(string $topic): bool
    {
        return $this->holder()?->conversationIsGroup($topic) ?? false;
    }

    public function acceptsMessages(string $topic): bool
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->acceptsMessages($topic);
        }

        return $topic === Conversation::TOPIC_SUBSCRIPTION;
    }

    public function conversationPage(string $topic, User $reader): array
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->conversationPage($topic, $reader);
        }
        // Un abonnement de mise en avant : le titre de son annonce en titre (« fil messages pour booted et featured mettre le
        // titre de l'annonce comme titre de la page »), « En vedette dans la région · 1 mois » dessous (décision
        // 2026-12-18-mise-en-avant-fil-titre) ; l'annonce sortie de son pack, « Abonnement ».
        if ($this->isPromotion()) {
            $target = $this->promotedTarget();
            $title = $target instanceof Subscribable ? $target->subscriptionTitle(app()->getLocale()) : (string) __('subscription::subscription.label');

            return [...$this->subscriptionPage(), 'title' => $title];
        }

        return $this->subscriptionPage();
    }

    /**
     * Comme celle d'une offre : son nom, sinon « Pack 5 offres » (décision 2026-12-15-nom-du-pack, « messages cards le nom
     * du pack n'est pas affiché ») ; puis « Pack 5 offres · 1 mois · Validé ».
     */
    public function conversationCard(string $topic, User $reader): array
    {
        // Un rappel en dernière ligne : « Abonnement · Rappel » d'abord (« carte rappel Abonnement . rappel ») ; un message ou
        // une étape venus après, la carte habituelle.
        $label = (string) __('subscription::subscription.label');
        $last = $this->conversation($topic)?->messages()->reorder()->latest('created_at')->latest('id')->first();
        $reminder = $last instanceof ConversationMessage && $last->isEvent() && in_array($last->event, PackReminder::EVENTS, true)
            ? $label.' · '.__('subscription::subscription.reminder.card')
            : null;
        if (($owner = $this->owner()) !== null) {
            $card = $owner->conversationCard($topic, $reader);

            // Sous le nom du partenaire, « Abonnement » n'est pas redit : « 1 mois · Validé ».
            return $reminder === null || ! isset($card['line']) ? $card : [...$card, 'line' => $reminder."\n".Str::after((string) $card['line'], $label.' · ')];
        }
        // Un abonnement de mise en avant : « Abonnement » seul, sa sorte dessous (« En vedette dans la région · 1 mois ·
        // … », décision 2026-12-18-mise-en-avant-fil-titre).
        $name = $this->isPromotion() ? (string) __('subscription::subscription.label') : $this->displayLabel();
        $step = $this->conversation($topic)?->messages()->reorder()->where('type', ConversationMessage::TYPE_EVENT)->latest('created_at')->latest('id')->first();
        $kind = $step instanceof ConversationMessage ? $this->subscriptionStepLabel($step) : (string) __('subscription::subscription.label');

        return ['context' => implode("\n", array_filter([$reminder, $reminder !== null && $name === $label ? null : $name, $this->subscriptionCardLine()])), 'name' => $name, 'photo' => null, 'kind' => $kind];
    }

    /** Le pack d'un partenaire : comme dans le fil du partenaire (son panneau de membre). */
    public function conversationActorLink(string $topic, User $actor, User $reader): ?string
    {
        return $this->owner()?->conversationActorLink($topic, $actor, $reader);
    }

    public function conversationStepLabel(ConversationMessage $step): string
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->conversationStepLabel($step);
        }

        return $this->subscriptionStepLabel($step);
    }
}
