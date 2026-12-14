<?php

namespace Modules\Subscription\Services;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\User;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Support\SubscribableTypes;

/**
 * Les abonnements (décisions 2026-12-03-abonnements et 2026-12-04-formules-abonnement) : « Prolonger » ouvre la liste
 * des formules ; en choisir une prend un abonnement ; gratuite, il est validé tout de suite ; payante, il attend le
 * paiement, fait hors de l'app avec sa référence, et l'équipe le valide ou le refuse au back-office. Valider prolonge la
 * période d'affichage de la durée de la formule ; un abonnement traité ne se traite plus.
 */
class SubscriptionService
{
    public function __construct(private readonly SubscribableTypes $types) {}

    /**
     * Les formules proposées pour `$target` : celles de son type et de son pays, actives, la plus courte d'abord ; sans
     * celles « une seule fois » qu'elle a déjà eues.
     *
     * @return Collection<int, Subscription>
     */
    public function plansFor(Subscribable&Model $target): Collection
    {
        $type = $this->types->typeOf($target);
        $countryId = (int) $target->getAttribute('country_id');
        if ($type === null || $countryId === 0) {
            return new Collection;
        }

        // Une formule « une seule fois » déjà validée pour elle ne lui est plus proposée (décision
        // 2026-12-13-formule-une-seule-fois) ; pour une cible en packs, déjà validée pour un pack de son compte (contrat
        // 2026-12-14-abonnements-packs).
        $used = ($target instanceof Packable ? $this->holderSubscriptions($target, $type) : $target->subscriptions())
            ->where('status', SubscriptionStatusEnum::VALIDATED)->pluck('subscription_id')->filter()->all();
        // Dans un pack, on le prolonge : les formules de sa taille seulement, pas de passage à un plus grand.
        $pack = $target instanceof Packable ? $target->subscriptionPack : null;

        return Subscription::query()->offeredFor($type, $countryId)
            ->when($used !== [], fn ($query) => $query->where(fn ($query) => $query->where('once_per_target', false)->orWhereNotIn('id', $used)))
            ->when($pack !== null, fn ($query) => $query->where('max_items', $pack->max_items))
            ->with('country')->get();
    }

    /**
     * Les abonnements des packs du compte de `$target`, de son type.
     *
     * @return Builder<UserSubscription>
     */
    private function holderSubscriptions(Packable&Model $target, string $type): Builder
    {
        return UserSubscription::query()->whereHas('pack', fn ($pack) => $pack->where('type', $type)->where('user_id', $target->packHolderId() ?? 0));
    }

    /**
     * Les packs où `$target` peut entrer, à la main (contrat 2026-12-14-abonnements-packs) : ceux de son compte, de son
     * type et de son pays, qui courent encore et ont une place libre, le plus ancien d'abord ; aucun si elle est déjà dans
     * un pack, ou si ce n'est pas une cible en packs.
     *
     * @return \Illuminate\Support\Collection<int, SubscriptionPack>
     */
    public function packsFor(Subscribable&Model $target): \Illuminate\Support\Collection
    {
        $type = $this->types->typeOf($target);
        $countryId = (int) $target->getAttribute('country_id');
        if (! $target instanceof Packable || $type === null || $countryId === 0 || $target->packHolderId() === null || $target->getAttribute('subscription_pack_id') !== null) {
            return collect();
        }

        return SubscriptionPack::query()->runningFor($type, $target->packHolderId(), $countryId)->withCount('members')->oldest('id')->get()
            ->filter(fn (SubscriptionPack $pack): bool => $pack->members_count < $pack->max_items)->values();
    }

    /**
     * Les cibles que le détenteur de `$pack` peut y ajouter (« Mes packs », décision 2026-12-14-mes-packs) : les siennes,
     * de son type et de son pays, publiées, dans aucun pack ; aucune si le pack est fini.
     *
     * @return \Illuminate\Support\Collection<int, Model&Packable>
     */
    public function candidatesFor(SubscriptionPack $pack): \Illuminate\Support\Collection
    {
        $class = $this->types->models()[$pack->type] ?? null;
        if ($class === null || ! $pack->isRunning()) {
            return collect();
        }

        return $class::query()->where('user_id', $pack->user_id)->where('country_id', $pack->country_id)->whereNull('subscription_pack_id')->latest('id')->get()
            ->filter(fn (Model $target): bool => $target instanceof Packable && $target->isPublishedForDisplay())->values();
    }

    /**
     * Ajoute à `$pack` les cibles `$ids` choisies par son détenteur `$user`, dans la limite de ses places libres ; sinon une
     * erreur sur le champ `offers`.
     *
     * @param  list<int|string>  $ids
     */
    public function addToPack(SubscriptionPack $pack, array $ids, User $user): void
    {
        DB::transaction(function () use ($pack, $ids, $user): void {
            // Verrouillé : deux ajouts au même instant ne dépassent pas ses places.
            $pack = SubscriptionPack::query()->lockForUpdate()->findOrFail($pack->getKey());
            abort_unless((int) $pack->user_id === (int) $user->getKey(), 404);
            $candidates = $this->candidatesFor($pack)->keyBy(fn (Model $target): int => (int) $target->getKey());
            $chosen = collect($ids)->map(fn (mixed $id): int => (int) $id)->unique()->values();
            if ($chosen->isEmpty() || $chosen->contains(fn (int $id): bool => ! $candidates->has($id))) {
                throw ValidationException::withMessages(['offers' => __('subscription::subscription.pack.choose')]);
            }
            $free = $pack->freePlaces();
            if ($chosen->count() > $free) {
                throw ValidationException::withMessages(['offers' => trans_choice('subscription::subscription.pack.too_many', $free, ['count' => $free])]);
            }
            $chosen->each(fn (int $id) => $candidates[$id]->joinPack($pack));
        });
    }

    /**
     * Retire de `$pack` les cibles `$ids` choisies par son détenteur `$user` : leur place se libère, leurs dates s'effacent.
     *
     * @param  list<int|string>  $ids
     */
    public function removeFromPack(SubscriptionPack $pack, array $ids, User $user): void
    {
        abort_unless((int) $pack->user_id === (int) $user->getKey(), 404);
        $members = $pack->members()->get()->keyBy(fn (Model $target): int => (int) $target->getKey());
        $chosen = collect($ids)->map(fn (mixed $id): int => (int) $id)->unique()->values();
        if ($chosen->isEmpty() || $chosen->contains(fn (int $id): bool => ! $members->has($id))) {
            throw ValidationException::withMessages(['offers' => __('subscription::subscription.pack.choose')]);
        }
        $chosen->each(fn (int $id) => $members[$id]->leavePack());
    }

    /**
     * Le choix du formulaire « Prolonger » d'une cible : `pack.{id}`, elle entre dans ce pack ; sinon l'identifiant d'une
     * formule, qu'elle prend (`request`).
     */
    public function choose(Subscribable&Model $target, mixed $choice, ?User $user): void
    {
        if (is_string($choice) && str_starts_with($choice, 'pack.')) {
            $this->join($target, substr($choice, 5));

            return;
        }
        $this->request($target, $this->planFor($target, $choice), $user);
    }

    /** `$target` entre dans le pack `$packId` s'il lui est proposé ; sinon une erreur sur le champ `subscription`. */
    public function join(Subscribable&Model $target, mixed $packId): SubscriptionPack
    {
        return DB::transaction(function () use ($target, $packId): SubscriptionPack {
            // Verrouillé : deux offres ne prennent pas la même dernière place.
            $pack = is_numeric($packId) ? SubscriptionPack::query()->lockForUpdate()->find((int) $packId) : null;
            if (! $pack instanceof SubscriptionPack || ! $target instanceof Packable || ! $this->packsFor($target)->contains('id', $pack->getKey())) {
                throw ValidationException::withMessages(['subscription' => __('subscription::subscription.choose')]);
            }
            $target->joinPack($pack);

            return $pack;
        });
    }

    /** La formule `$planId` si elle est proposée pour `$target` ; sinon une erreur sur le champ `subscription`. */
    public function planFor(Subscribable&Model $target, mixed $planId): Subscription
    {
        $plan = is_numeric($planId) ? $this->plansFor($target)->firstWhere('id', (int) $planId) : null;
        if (! $plan instanceof Subscription) {
            throw ValidationException::withMessages(['subscription' => __('subscription::subscription.choose')]);
        }

        return $plan;
    }

    /**
     * L'abonnement gratuit d'office (décision 2026-12-13-abonnement-gratuit-d-office) : à sa publication (une offre
     * publiée, un partenaire accepté), une cible sans aucun abonnement prend la formule gratuite proposée pour son type et
     * son pays, la plus longue s'il y en a plusieurs ; validée aussitôt, comme toute formule gratuite. Sans formule
     * gratuite, rien : le propriétaire choisit sur la page de détail.
     */
    public function grantFreePlan(Subscribable&Model $target): ?UserSubscription
    {
        if (! $target->isPublishedForDisplay() || ! $target->hasNoSubscriptionYet()) {
            return null;
        }
        // En packs, une fois par compte : pas si son compte a déjà eu un pack (contrat 2026-12-14-abonnements-packs).
        if ($target instanceof Packable && SubscriptionPack::query()->where('type', $this->types->typeOf($target))->where('user_id', $target->packHolderId() ?? 0)->exists()) {
            return null;
        }
        $free = $this->plansFor($target)->where('price', 0)->sortBy('months')->last();

        // Prise d'office, par personne : sans auteur.
        return $free instanceof Subscription ? $this->request($target, $free, null) : null;
    }

    /**
     * Prend la formule `$plan` pour `$target`, par `$user`. Un abonnement déjà en attente est rendu tel quel. Gratuite :
     * validé aussitôt, sans notification (le message de l'app suffit) ; payante : ses propriétaires reçoivent le
     * montant, la référence et les instructions de paiement.
     */
    public function request(Subscribable&Model $target, Subscription $plan, ?User $user): UserSubscription
    {
        return DB::transaction(function () use ($target, $plan, $user): UserSubscription {
            // Un seul en attente à la fois : la ligne verrouillée, deux demandes rapprochées n'en créent qu'une.
            $target->newQuery()->whereKey($target->getKey())->lockForUpdate()->first();
            $pack = $target instanceof Packable ? $target->subscriptionPack : null;
            // Un seul en attente par pack aussi.
            $pending = $target->pendingSubscription() ?? $pack?->pendingSubscription();
            if ($pending !== null) {
                return $pending;
            }

            $plan->loadMissing('country');
            /** @var UserSubscription $subscription */
            $subscription = $target->subscriptions()->create([
                'user_id' => $user?->getKey(),
                'subscription_id' => $plan->getKey(),
                // Le pack qu'il prolonge ; sans pack, il en ouvrira un à sa validation.
                'subscription_pack_id' => $pack?->getKey(),
                'reference' => UserSubscription::newReference($plan->country?->code, $target::class),
                'status' => SubscriptionStatusEnum::PENDING,
                'months' => $plan->months,
                'amount' => $plan->price,
                'currency' => $plan->price === 0 ? null : $plan->country?->currency,
            ]);

            if ($plan->price === 0) {
                return $this->validate($subscription, null, notify: false);
            }
            $this->notify($subscription, $target, SubscriptionNotification::REQUESTED);

            return $subscription;
        });
    }

    /**
     * Valide `$subscription` : sa cible est prolongée, la période obtenue gardée ; ses propriétaires prévenus. Déjà
     * traité, ou sa cible disparue : rien.
     */
    public function validate(UserSubscription $subscription, ?User $by, ?PaymentMethodEnum $method = null, ?string $paymentReference = null, bool $notify = true): UserSubscription
    {
        return DB::transaction(function () use ($subscription, $by, $method, $paymentReference, $notify): UserSubscription {
            // Relu verrouillé : deux validations au même instant ne prolongent qu'une fois.
            $subscription->setRawAttributes(UserSubscription::query()->lockForUpdate()->findOrFail($subscription->getKey())->getAttributes(), true);

            return $this->validateLocked($subscription, $by, $method, $paymentReference, $notify);
        });
    }

    private function validateLocked(UserSubscription $subscription, ?User $by, ?PaymentMethodEnum $method, ?string $paymentReference, bool $notify): UserSubscription
    {
        $target = $subscription->target();
        if (! $subscription->isPending() || ! $target instanceof Model) {
            return $subscription;
        }

        // En packs : son pack, ouvert au besoin, est prolongé, et tous ses membres avec (contrat
        // 2026-12-14-abonnements-packs) ; sinon la cible seule.
        $pack = $target instanceof Packable ? ($subscription->pack ?? $this->openPack($target, $subscription)) : null;
        if ($pack !== null) {
            $pack->extend($subscription->months);
        } else {
            $target->extendDisplay($subscription->months);
        }
        $target->refresh();
        $subscription->update([
            'status' => SubscriptionStatusEnum::VALIDATED,
            'subscription_pack_id' => $pack?->getKey(),
            'payment_method' => $method,
            'payment_reference' => $paymentReference,
            'starts_at' => $pack?->starts_at ?? $target->getAttribute('starts_at'),
            'expires_at' => $pack?->expires_at ?? $target->getAttribute('expires_at'),
            'processed_by' => $by?->getKey(),
            'processed_at' => now(),
        ]);
        if ($notify) {
            $this->notify($subscription, $target, SubscriptionNotification::VALIDATED);
        }

        return $subscription;
    }

    /**
     * Le pack qu'ouvre `$subscription` pour `$target`, qui y entre : du compte de la cible, de son pays, de la taille de sa
     * formule, à ses dates. Sans compte (cible orpheline) : `null`, la cible seule est prolongée.
     */
    private function openPack(Packable&Model $target, UserSubscription $subscription): ?SubscriptionPack
    {
        $holder = $target->packHolderId();
        $type = $this->types->typeOf($target);
        if ($holder === null || $type === null || (int) $target->getAttribute('country_id') === 0) {
            return null;
        }
        $pack = SubscriptionPack::query()->create([
            'type' => $type,
            'user_id' => $holder,
            'country_id' => (int) $target->getAttribute('country_id'),
            'subscription_id' => $subscription->subscription_id,
            'max_items' => max(1, (int) ($subscription->subscription?->max_items ?? 1)),
            // Ses dates d'affichage, s'il en a : une période qui court s'allonge, comme avant les packs.
            'starts_at' => $target->getAttribute('starts_at'),
            'expires_at' => $target->getAttribute('expires_at'),
        ]);
        $target->joinPack($pack);

        return $pack;
    }

    /** Refuse `$subscription` avec le motif `$reason` : ses propriétaires prévenus. Déjà traité : rien. */
    public function refuse(UserSubscription $subscription, ?User $by, string $reason): UserSubscription
    {
        return DB::transaction(function () use ($subscription, $by, $reason): UserSubscription {
            // Relu verrouillé, comme une validation.
            $subscription->setRawAttributes(UserSubscription::query()->lockForUpdate()->findOrFail($subscription->getKey())->getAttributes(), true);

            return $this->refuseLocked($subscription, $by, $reason);
        });
    }

    private function refuseLocked(UserSubscription $subscription, ?User $by, string $reason): UserSubscription
    {
        if (! $subscription->isPending()) {
            return $subscription;
        }

        $subscription->update([
            'status' => SubscriptionStatusEnum::REFUSED,
            'refusal_reason' => $reason,
            'processed_by' => $by?->getKey(),
            'processed_at' => now(),
        ]);
        $target = $subscription->target();
        if ($target !== null) {
            $this->notify($subscription, $target, SubscriptionNotification::REFUSED);
        }

        return $subscription;
    }

    /**
     * Un message au sujet d'un abonnement (décision 2026-12-04-messages-abonnement) : une seule notification, envoyée à
     * l'autre partie. Du propriétaire : au compte du back-office des abonnements (page Application, décision
     * 2026-12-04-compte-des-abonnements), à défaut au premier super administrateur. De l'équipe : à celui qui a pris l'abonnement s'il le gère encore, sinon au premier
     * qui le gère ; le fil de groupe d'un partenaire le montre à tous ses comptes. Sans destinataire, rien n'est envoyé.
     */
    public function message(UserSubscription $subscription, User $sender, string $text, bool $fromTeam): void
    {
        $recipient = $fromTeam ? $this->ownerRecipient($subscription) : self::team();
        // Dans la conversation d'abonnement de sa cible, avec l'abonnement dont il parle et son côté (chantier
        // 2026-12-08-conversations) ; le destinataire prévenu par e-mail ou SMS.
        $conversation = $this->conversation($subscription);
        if ($conversation !== null) {
            app(MessageService::class)->send($conversation, $sender, $text, $recipient === null ? [] : [$recipient], data: ['subscription_id' => (int) $subscription->getKey(), 'from_team' => $fromTeam]);
        }
    }

    /** Le compte du back-office qui reçoit les messages des propriétaires ; aussi participant de leur conversation. */
    public static function team(): ?User
    {
        // Le compte réglé pour les abonnements (décision 2026-12-04-compte-des-abonnements), à défaut le premier super
        // administrateur.
        // Sans que le rôle existe encore (base neuve), personne, plutôt qu'une erreur : appelé aussi pour les participants de
        // chaque conversation d'abonnement (chantier 2026-12-08-conversations).
        return Setting::subscriptionNotifyUser()
            ?? User::query()->whereHas('roles', fn ($roles) => $roles->where('name', RoleEnum::SUPER_ADMIN->value))->oldest('id')->first();
    }

    /** Le propriétaire qui reçoit les réponses de l'équipe. */
    private function ownerRecipient(UserSubscription $subscription): ?User
    {
        $owners = $subscription->target()?->subscriptionOwners() ?? collect();

        return $owners->first(fn (User $owner): bool => (int) $owner->getKey() === (int) $subscription->user_id) ?? $owners->first();
    }

    /**
     * Une seule notification par étape (décision 2026-12-04-fil-abonnement-partenaire-a-part) : à celui qui a pris
     * l'abonnement s'il le gère encore, sinon au premier qui le gère ; son fil est un fil de groupe, que lisent tous
     * ceux qui le gèrent.
     */
    private function notify(UserSubscription $subscription, Subscribable $target, string $event): void
    {
        $recipient = $this->ownerRecipient($subscription);
        $this->recordStep($subscription, $event, $recipient);
        $recipient?->notify(new SubscriptionNotification($subscription, $event));
    }

    /**
     * Remet les étapes d'un abonnement existant dans la conversation de sa cible, à leurs dates, sans prévenir personne
     * (`conversations:reset`, décision 2026-12-08-conversations-remises-a-zero).
     */
    public function replay(UserSubscription $subscription): void
    {
        $steps = [SubscriptionNotification::REQUESTED => $subscription->created_at];
        if ($subscription->status === SubscriptionStatusEnum::VALIDATED) {
            $steps[SubscriptionNotification::VALIDATED] = $subscription->processed_at ?? $subscription->updated_at;
        }
        if ($subscription->status === SubscriptionStatusEnum::REFUSED) {
            $steps[SubscriptionNotification::REFUSED] = $subscription->processed_at ?? $subscription->updated_at;
        }
        foreach ($steps as $event => $at) {
            $this->recordStep($subscription, $event, $this->ownerRecipient($subscription))?->forceFill(['created_at' => $at])->save();
        }
    }

    /**
     * L'étape, une fois, dans la conversation d'abonnement de la cible : demandée par celui qui l'a prise, validée ou
     * refusée par l'équipe ; la raison d'un refus en mot (chantier 2026-12-08-conversations, amendement A).
     */
    private function recordStep(UserSubscription $subscription, string $event, ?User $recipient): ?ConversationMessage
    {
        $conversation = $this->conversation($subscription);
        if ($conversation === null) {
            return null;
        }
        $requested = $event === SubscriptionNotification::REQUESTED;

        return app(MessageService::class)->record(
            $conversation,
            User::query()->find($requested ? $subscription->user_id : $subscription->processed_by),
            $event,
            $event === SubscriptionNotification::REFUSED ? $subscription->refusal_reason : null,
            ['subscription_id' => (int) $subscription->getKey(), 'months' => (int) $subscription->months],
            $requested ? array_filter([self::team()]) : array_filter([$recipient]),
        );
    }

    /** La conversation d'abonnement de sa cible (offre ou partenaire), créée au besoin. */
    private function conversation(UserSubscription $subscription): ?Conversation
    {
        $target = $subscription->target();

        return $target instanceof Conversable && $target instanceof Model ? app(ConversationService::class)->for($target, Conversation::TOPIC_SUBSCRIPTION) : null;
    }
}
