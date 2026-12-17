<?php

namespace Modules\Subscription\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Auth\Models\User;
use Modules\Conversation\Concerns\HasConversation;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Location\Models\Country;
use Modules\Subscription\Concerns\HasSubscriptions;
use Modules\Subscription\Contracts\OwnsPack;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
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
 */
#[Fillable(['type', 'user_id', 'country_id', 'name', 'subscription_id', 'max_items', 'starts_at', 'expires_at'])]
class SubscriptionPack extends Model implements Conversable, Subscribable
{
    use HasConversation;
    use HasSubscriptions;

    /** Son type parmi ce qui s'abonne (`SubscribableTypes`). */
    public const TYPE = 'pack';

    protected function casts(): array
    {
        return [
            'max_items' => 'integer',
            'starts_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    /** Ses membres : les cibles de son type qui y sont. @return HasMany<Model, $this> */
    public function members(): HasMany
    {
        $models = app(SubscribableTypes::class)->models();
        // Sans type (le modèle vide d'un `withCount`) : le premier type en packs.
        /** @var class-string<Model> $class */
        $class = $models[$this->type ?? ''] ?? collect($models)->first(fn (string $model): bool => is_subclass_of($model, Packable::class));

        return $this->hasMany($class, 'subscription_pack_id');
    }

    /**
     * Ceux qui courent encore (leur fin aujourd'hui ou plus tard), du compte `$userId`, du type `$type` et du pays
     * `$countryId`.
     *
     * @param  Builder<SubscriptionPack>  $query
     */
    public function scopeRunningFor(Builder $query, string $type, int $userId, int $countryId): void
    {
        $query->where('type', $type)->where('user_id', $userId)->where('country_id', $countryId)->whereDate('expires_at', '>=', today());
    }

    public function isRunning(): bool
    {
        return $this->expires_at !== null && $this->expires_at->gte(today());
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
            $owner = $model !== null && is_subclass_of($model, OwnsPack::class) ? $this->members()->first() : null;
            $this->ownerResolved = $owner instanceof OwnsPack && $owner instanceof Model ? $owner : null;
        }

        return $this->ownerResolved;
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
        $days = (int) today()->diffInDays($this->expires_at->copy()->startOfDay());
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
     * s'allonge, son début gardé ; finie ou sans dates, une nouvelle commence aujourd'hui. Ses membres recopient ses dates.
     */
    public function extend(int $months): void
    {
        $months = max(1, $months);
        if ($this->starts_at !== null && $this->isRunning()) {
            $this->expires_at = $this->expires_at->copy()->addMonthsNoOverflow($months);
        } else {
            $this->starts_at = today();
            $this->expires_at = today()->addMonthsNoOverflow($months)->subDay();
        }
        $this->save();
        $this->syncMembers();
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
        return trans_choice('subscription::subscription.pack.title', $this->max_items, ['count' => $this->max_items], $locale);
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

    /** Le prix par mois de sa formule actuelle : « 1 500 FCFA / mois », « Gratuit » ; sans achat connu, `null`. */
    public function priceLabel(?string $locale = null): ?string
    {
        $purchase = $this->currentPurchase();

        return $purchase === null ? null : self::monthlyPrice($purchase, $locale);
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

        return (int) today()->diffInDays($this->expires_at->copy()->startOfDay()) <= $this->extendDays();
    }

    /** Aucun abonnement encore. */
    public function hasNoSubscriptionYet(): bool
    {
        return $this->subscriptions()->doesntExist();
    }

    public function extendedDisplayEnd(int $months): Carbon
    {
        $months = max(1, $months);

        return $this->starts_at !== null && $this->isRunning()
            ? $this->expires_at->copy()->addMonthsNoOverflow($months)
            : today()->addMonthsNoOverflow($months)->subDay();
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

    /** En cours : « Jusqu'au … », en vert ; sinon sa pastille. */
    public function subscriptionDisplayTag(string $locale): array
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->subscriptionDisplayTag($locale);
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

    /** Son détenteur. */
    public function subscriptionOwners(): Collection
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->subscriptionOwners();
        }

        return collect([$this->user])->filter()->values();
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

        return '/lists/subscription.packs.mine';
    }

    /** Sa page dans l'app, servie par le module des offres (`PackSpaceMenu`) : `/profile/menu/pack.12`. */
    public function pageLink(): string
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->subscriptionLink();
        }

        return '/profile/menu/pack.'.$this->getKey();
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
        if (($owner = $this->owner()) !== null) {
            return $owner->conversationIsGroup($topic);
        }

        return false;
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

        return $this->subscriptionPage();
    }

    /**
     * Comme celle d'une offre : son nom, sinon « Pack 5 offres » (décision 2026-12-15-nom-du-pack, « messages cards le nom
     * du pack n'est pas affiché ») ; puis « Pack 5 offres · 1 mois · Validé ».
     */
    public function conversationCard(string $topic, User $reader): array
    {
        if (($owner = $this->owner()) !== null) {
            return $owner->conversationCard($topic, $reader);
        }
        $name = $this->displayLabel();
        $step = $this->conversation($topic)?->messages()->reorder()->where('type', ConversationMessage::TYPE_EVENT)->latest('created_at')->latest('id')->first();
        $kind = $step instanceof ConversationMessage ? $this->subscriptionStepLabel($step) : (string) __('subscription::subscription.label');

        return ['context' => implode("\n", array_filter([$name, $this->subscriptionCardLine()])), 'name' => $name, 'photo' => null, 'kind' => $kind];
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
