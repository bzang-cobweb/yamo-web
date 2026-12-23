<?php

namespace Modules\Subscription\Services;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\User;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Subscription\Contracts\OwnsPack;
use Modules\Subscription\Contracts\Packable;
use Modules\Subscription\Contracts\Promotable;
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
     * Les formules proposées pour `$target` : celles de son type et de son pays, actives, la moins chère d'abord ; sans
     * celles « une seule fois » qu'elle a déjà eues. Un pack (contrat 2026-12-14-acheter-un-pack) : les formules de ses
     * offres, de sa taille, sans celles « une seule fois » déjà eues par son compte ; une offre : celles de son compte.
     *
     * @return Collection<int, Subscription>
     */
    public function plansFor(Subscribable&Model $target): Collection
    {
        if ($target instanceof SubscriptionPack) {
            // La mise en avant d'un partenaire : celles qui lui sont proposées, « une seule fois » par partenaire.
            if (($holder = $target->holder()) instanceof Promotable && $target->isPromotion()) {
                return $this->promotionPlansFor($holder, $target->type);
            }

            return $this->plansForHolder((int) $target->user_id, $target->type, (int) $target->country_id)->where('max_items', $target->max_items)->values();
        }
        $type = $this->types->typeOf($target);
        $countryId = (int) $target->getAttribute('country_id');
        if ($type === null || $countryId === 0) {
            return new Collection;
        }
        if ($target instanceof Packable) {
            return $target->packHolderId() === null ? new Collection : $this->plansForHolder($target->packHolderId(), $type, $countryId);
        }

        // Une formule « une seule fois » déjà validée pour elle ne lui est plus proposée (décision
        // 2026-12-13-formule-une-seule-fois).
        $used = $target->subscriptions()->where('status', SubscriptionStatusEnum::VALIDATED)->pluck('subscription_id')->filter()->all();

        return Subscription::query()->offeredFor($type, $countryId)
            ->when($used !== [], fn ($query) => $query->where(fn ($query) => $query->where('once_per_target', false)->orWhereNotIn('id', $used)))
            ->with('country')->get();
    }

    /**
     * Les formules de mise en avant `$type` proposées à `$target` (une annonce), comme celles d'un partenaire (décision
     * 2026-12-18-mise-en-avant-comme-abonnement-partenaire) : de ce type et de son pays, sans celles « une seule fois » déjà
     * validées pour son pack de ce type.
     *
     * @return Collection<int, Subscription>
     */
    public function promotionPlansFor(Promotable&Model $target, string $type): Collection
    {
        $countryId = (int) $target->getAttribute('country_id');
        if (! $this->types->isPromotion($type) || ! in_array($type, $this->types->packedTypesOf($target), true) || $countryId === 0) {
            return new Collection;
        }
        $packId = $target->packIdFor($type);
        $used = $packId === null ? [] : UserSubscription::query()->where('subscription_pack_id', $packId)->where('status', SubscriptionStatusEnum::VALIDATED)->pluck('subscription_id')->filter()->all();

        return Subscription::query()->offeredFor($type, $countryId)
            ->when($used !== [], fn ($query) => $query->where(fn ($query) => $query->where('once_per_target', false)->orWhereNotIn('id', $used)))
            ->with('country')->get();
    }

    /**
     * Prend la formule de mise en avant `$planId` pour `$target`, par `$user`, comme l'abonnement d'un partenaire (décision
     * 2026-12-18-mise-en-avant-comme-abonnement-partenaire) : son pack de ce type, d'une place, créé au premier achat puis
     * prolongé ; gratuit, validé aussitôt ; payant, en attente de paiement. Une formule qui ne lui est pas proposée : une
     * erreur sur le champ `subscription`.
     */
    public function requestPromotion(Promotable&Model $target, string $type, mixed $planId, ?User $user): UserSubscription
    {
        if (is_array($planId) && count($planId) === 1) {
            $planId = reset($planId);
        }
        $plan = is_numeric($planId) ? $this->promotionPlansFor($target, $type)->firstWhere('id', (int) $planId) : null;
        if (! $plan instanceof Subscription || ($target->packHolderId() === null && ! $target instanceof OwnsPack)) {
            throw ValidationException::withMessages(['subscription' => __('subscription::subscription.choose')]);
        }

        return DB::transaction(function () use ($target, $type, $plan, $user): UserSubscription {
            // Verrouillée : deux choix rapprochés ne créent qu'un pack.
            $target->newQuery()->whereKey($target->getKey())->lockForUpdate()->first();
            $pack = SubscriptionPack::query()->find($target->packIdFor($type));
            if (! $pack instanceof SubscriptionPack) {
                $pack = SubscriptionPack::query()->create([
                    'type' => $type,
                    'user_id' => $target->packHolderId(),
                    'country_id' => (int) $target->getAttribute('country_id'),
                    'subscription_id' => $plan->getKey(),
                    'max_items' => 1,
                ]);
                $target->joinPack($pack);
            }

            return $this->request($pack, $plan, $user);
        });
    }

    /**
     * Les packs que le compte `$holderId` peut acheter (« Tarifs », contrat 2026-12-14-acheter-un-pack) : les formules du
     * type en packs `$type` et du pays `$countryId`, sans celles « une seule fois » déjà validées pour un de ses packs.
     *
     * @return Collection<int, Subscription>
     */
    public function plansForHolder(int $holderId, string $type, int $countryId): Collection
    {
        if (! $this->types->isPacked($type) || $countryId === 0) {
            return new Collection;
        }
        $used = UserSubscription::query()->where('status', SubscriptionStatusEnum::VALIDATED)
            ->whereHas('pack', fn ($pack) => $pack->where('type', $type)->where('user_id', $holderId))
            ->pluck('subscription_id')->filter()->all();

        return Subscription::query()->offeredFor($type, $countryId)
            ->when($used !== [], fn ($query) => $query->where(fn ($query) => $query->where('once_per_target', false)->orWhereNotIn('id', $used)))
            ->with('country')->get();
    }

    /**
     * Achète pour le compte `$holderId` un pack de la formule `$plan`, par `$by` (sans auteur : pris d'office) : un pack
     * sans dates, et son abonnement ; gratuit, validé aussitôt, le pack démarre ; payant, il attend le paiement (contrat
     * 2026-12-14-acheter-un-pack). Une formule qui ne lui est pas proposée : une erreur sur le champ `subscription`.
     */
    public function buyPack(int $holderId, Subscription $plan, ?User $by, ?string $name = null): UserSubscription
    {
        return DB::transaction(function () use ($holderId, $plan, $by, $name): UserSubscription {
            // Verrouillé par compte : deux achats « une seule fois » au même instant n'en font qu'un.
            User::query()->whereKey($holderId)->lockForUpdate()->first();
            // Une mise en avant se prend depuis son annonce (`requestPromotion`), jamais seule : personne ne pourrait y entrer.
            if ($this->types->isPromotion($plan->type) || ! $this->plansForHolder($holderId, (string) $plan->type, (int) $plan->country_id)->contains('id', $plan->getKey())) {
                throw ValidationException::withMessages(['subscription' => __('subscription::subscription.choose')]);
            }
            $pack = SubscriptionPack::query()->create([
                'type' => $plan->type,
                'user_id' => $holderId,
                'country_id' => (int) $plan->country_id,
                // Son nom, donné à l'achat (décision 2026-12-15-nom-du-pack) ; pris d'office, aucun.
                'name' => $name === null || trim($name) === '' ? null : trim($name),
                'subscription_id' => $plan->getKey(),
                'max_items' => max(1, (int) $plan->max_items),
            ]);

            return $this->request($pack, $plan, $by);
        });
    }

    /**
     * Les packs où `$target` peut entrer, à la main (contrat 2026-12-14-abonnements-packs) : ses packs ouverts
     * (`openPacksFor`) qui ont une place libre, le plus ancien d'abord, sauf le sien ; aucun si ce n'est pas une cible en
     * packs. Déjà dans un pack, elle peut passer dans un autre (« page offre lien pack : si il y a au moins 1 pack avec de
     * la place, proposer le formulaire qui permet de cocher un pack »).
     *
     * @return \Illuminate\Support\Collection<int, SubscriptionPack>
     */
    public function packsFor(Subscribable&Model $target, ?string $type = null): \Illuminate\Support\Collection
    {
        $current = $target instanceof Packable ? (int) $target->packIdFor($type) : 0;

        return $this->openPacksFor($target, $type)
            ->filter(fn (SubscriptionPack $pack): bool => (int) $pack->getKey() !== $current && $pack->members_count < $pack->max_items)->values();
    }

    /**
     * Les packs ouverts du compte de `$target`, de son type et de son pays, pleins ou non, le plus ancien d'abord : en cours,
     * ou en attente de paiement comme dans « Mes packs » (« proposer aussi les packs en attente de paiement ») — elle y a sa
     * place et s'affiche dès sa validation (décision 2026-12-14-offres-avant-paiement) ; ni refusés ni terminés. Aucun si
     * ce n'est pas une cible en packs. Leurs offres comptées (`members_count`). Aucun pour un `$type` de mise en avant : elle
     * reste à l'annonce pour qui elle a été prise (décision 2026-12-22-statut-sans-effet-sur-les-packs).
     *
     * @return \Illuminate\Support\Collection<int, SubscriptionPack>
     */
    public function openPacksFor(Subscribable&Model $target, ?string $type = null): \Illuminate\Support\Collection
    {
        $type ??= $this->types->typeOf($target);
        $countryId = (int) $target->getAttribute('country_id');
        if (! $target instanceof Packable || $this->types->isPromotion($type) || ! in_array($type, $this->types->packedTypesOf($target), true) || ! $target->canHoldPackPlace($type) || $type === null || $countryId === 0 || $target->packHolderId() === null) {
            return collect();
        }

        return SubscriptionPack::query()->where('type', $type)->where('user_id', $target->packHolderId())->where('country_id', $countryId)
            ->where(fn (Builder $query) => $query->whereDate('expires_at', '>=', today())->orWhereNull('expires_at'))
            ->withMembersCount()->oldest('id')->get()
            ->filter(fn (SubscriptionPack $pack): bool => $pack->isRunning() || $pack->awaitsPayment())->values();
    }

    /**
     * Les formules de pack que le compte de `$target` peut acheter pour elle (« Prendre un pack » depuis sa page, décision
     * 2026-12-16-prendre-un-pack-depuis-une-offre) ; aucune si ce n'est pas une cible en packs.
     *
     * @return Collection<int, Subscription>
     */
    public function plansToBuyFor(Subscribable&Model $target, ?string $type = null): Collection
    {
        $type ??= $this->types->typeOf($target);
        if (! $target instanceof Packable || $this->types->isPromotion($type) || ! in_array($type, $this->types->packedTypesOf($target), true) || ! $target->canHoldPackPlace($type) || $type === null || $target->packHolderId() === null) {
            return new Collection;
        }

        return $this->plansForHolder($target->packHolderId(), $type, (int) $target->getAttribute('country_id'));
    }

    /**
     * Achète pour le compte de `$target` un pack de la formule `$planId`, nommé `$name`, et l'y fait entrer (« bouton
     * enregistrer qui va assigner l'offre en cours au pack qu'on vient de créer », décision
     * 2026-12-16-prendre-un-pack-depuis-une-offre) : gratuit, le pack démarre et elle prend ses dates ; payant, elle y a sa
     * place, sans dates, jusqu'à la validation. Une formule qui ne lui est pas proposée : une erreur sur le champ `plan`.
     */
    public function buyPackFor(Subscribable&Model $target, mixed $planId, string $name, ?User $by, ?string $type = null): SubscriptionPack
    {
        $plan = is_numeric($planId) ? $this->plansToBuyFor($target, $type)->firstWhere('id', (int) $planId) : null;
        if (! $plan instanceof Subscription || ! $target instanceof Packable) {
            throw ValidationException::withMessages(['plan' => __('subscription::subscription.choose')]);
        }

        return DB::transaction(function () use ($target, $plan, $name, $by): SubscriptionPack {
            $pack = $this->buyPack((int) $target->packHolderId(), $plan, $by, $name)->pack;
            abort_unless($pack instanceof SubscriptionPack, 500);
            $target->joinPack($pack->fresh());

            return $pack;
        });
    }

    /**
     * Les packs à cocher dans « Choisir un pack » : son pack actuel en premier, s'il en a un, puis ceux où elle peut entrer
     * (`packsFor`).
     *
     * @return \Illuminate\Support\Collection<int, SubscriptionPack>
     */
    public function packChoicesFor(Subscribable&Model $target, ?string $type = null): \Illuminate\Support\Collection
    {
        $others = $this->packsFor($target, $type);
        $current = $target instanceof Packable ? SubscriptionPack::query()->find($target->packIdFor($type)) : null;

        // Même sans autre pack avec une place : son pack seul, coché (« si l'offre a déjà un pack on affiche toujours choisir un
        // pack même s'il n'y plus de place »).
        return $current === null ? $others : collect([$current])->merge($others)->values();
    }

    /**
     * Les cibles que le détenteur de `$pack` peut y ajouter (« Mes packs », décision 2026-12-14-mes-packs) : les siennes,
     * de son type et de son pays, publiées ou en brouillon (décision 2026-12-14-brouillon-dans-un-pack), dans aucun pack ;
     * aucune si le pack est fini ou refusé. En attente de paiement, oui : elles y ont leur place et sont affichées dès sa
     * validation (décision 2026-12-14-offres-avant-paiement).
     *
     * @return \Illuminate\Support\Collection<int, Model&Packable>
     */
    public function candidatesFor(SubscriptionPack $pack): \Illuminate\Support\Collection
    {
        $class = $this->types->models()[$pack->type] ?? null;
        // Une mise en avant ne change pas d'annonce (décision 2026-12-22-statut-sans-effet-sur-les-packs).
        if ($class === null || $pack->isPromotion() || (! $pack->isRunning() && ! $pack->awaitsPayment())) {
            return collect();
        }

        // Dans aucun pack de son type : sa colonne (`featured_pack_id` pour un pack « À la une »).
        return $class::query()->where('user_id', $pack->user_id)->where('country_id', $pack->country_id)->whereNull($this->types->column($pack->type))->latest('id')->get()
            ->filter(fn (Model $target): bool => $target instanceof Packable && $target->canHoldPackPlace($pack->type))->values();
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
     * Supprime `$pack` (décision 2026-12-14-supprimer-un-pack) : pas en cours (paiement en attente, refusé ou terminé). Ses
     * offres en sortent, ses abonnements (demandes, paiements) et sa conversation avec l'équipe sont supprimés.
     */
    public function deletePack(SubscriptionPack $pack): void
    {
        DB::transaction(function () use ($pack): void {
            // Verrouillé : pas supprimé pendant que l'équipe le valide.
            $pack = SubscriptionPack::query()->lockForUpdate()->findOrFail($pack->getKey());
            abort_if($pack->isRunning(), 403);
            $pack->members()->get()->each(fn (Model $member) => $member instanceof Promotable ? $member->leavePack($pack->type) : null);
            UserSubscription::query()->where('subscription_pack_id', $pack->getKey())->delete();
            // Sa conversation part avec lui (`HasConversation`).
            $pack->delete();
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
        // Une mise en avant garde son annonce (décision 2026-12-22-statut-sans-effet-sur-les-packs).
        if ($pack->isPromotion() || $chosen->isEmpty() || $chosen->contains(fn (int $id): bool => ! $members->has($id))) {
            throw ValidationException::withMessages(['offers' => __('subscription::subscription.pack.choose')]);
        }
        $chosen->each(fn (int $id) => $members[$id]->leavePack($pack->type));
    }

    /**
     * Le choix du formulaire « Prolonger » d'une cible : `pack.{id}`, elle entre dans ce pack ; sinon l'identifiant d'une
     * formule, qu'elle prend (`request`).
     */
    public function choose(Subscribable&Model $target, mixed $choice, ?User $user, ?string $type = null): void
    {
        // Un pack coché dans la liste (« Choisir un pack ») : une liste d'un seul choix.
        if (is_array($choice)) {
            $choice = count($choice) === 1 ? reset($choice) : null;
        }
        if (is_string($choice) && str_starts_with($choice, 'pack.')) {
            $this->join($target, substr($choice, 5), $type);

            return;
        }
        // Une offre ne prend plus de formule : elle choisit un pack (contrat 2026-12-14-acheter-un-pack).
        if ($target instanceof Packable) {
            throw ValidationException::withMessages(['subscription' => __('subscription::subscription.choose')]);
        }
        $this->request($target, $this->planFor($target, $choice), $user);
    }

    /** `$target` entre dans le pack `$packId` s'il lui est proposé ; sinon une erreur sur le champ `subscription`. */
    public function join(Subscribable&Model $target, mixed $packId, ?string $type = null): SubscriptionPack
    {
        return DB::transaction(function () use ($target, $packId, $type): SubscriptionPack {
            // Verrouillé : deux offres ne prennent pas la même dernière place.
            $pack = is_numeric($packId) ? SubscriptionPack::query()->lockForUpdate()->find((int) $packId) : null;
            // Son pack actuel, laissé coché : rien ne change.
            if ($pack instanceof SubscriptionPack && $target instanceof Packable && $target->packIdFor($type) === (int) $pack->getKey()) {
                return $pack;
            }
            // Un autre pack avec une place : elle y passe, sa place dans l'ancien libérée (`joinPack` remplace son pack).
            if (! $pack instanceof SubscriptionPack || ! $target instanceof Packable || ! $this->packsFor($target, $type)->contains('id', $pack->getKey())) {
                throw ValidationException::withMessages(['subscription' => __('subscription::subscription.choose')]);
            }
            $target->joinPack($pack);

            return $pack;
        });
    }

    /** La formule `$planId` si elle est proposée pour `$target` ; sinon une erreur sur le champ `subscription`. */
    public function planFor(Subscribable&Model $target, mixed $planId): Subscription
    {
        // Le sélecteur en liste envoie sa formule dans un tableau (décision 2026-12-16-partenaire-choisir-un-abonnement).
        if (is_array($planId) && count($planId) === 1) {
            $planId = reset($planId);
        }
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
        // Un pack ne se donne pas lui-même.
        if ($target instanceof SubscriptionPack || ! $target->isPublishedForDisplay() || ! $target->hasNoSubscriptionYet()) {
            return null;
        }
        $free = $this->plansFor($target)->where('price', 0)->sortBy('months')->last();
        if (! $free instanceof Subscription) {
            return null;
        }
        if (! $target instanceof Packable) {
            // Un partenaire sans administrateur pour détenir son pack (décision 2026-12-16-pack-partenaire) : rien.
            if ($target instanceof OwnsPack && $target->getAttribute('subscription_pack_id') === null && $target->subscriptionOwners()->isEmpty()) {
                return null;
            }

            // Prise d'office, par personne : sans auteur.
            return $this->request($target, $free, null);
        }
        // En packs, une fois par compte : pas si son compte a déjà eu un pack (contrat 2026-12-14-abonnements-packs) ; le
        // pack gratuit acheté d'office, l'offre y entre (contrat 2026-12-14-acheter-un-pack).
        $holder = (int) $target->packHolderId();
        if (SubscriptionPack::query()->where('type', $this->types->typeOf($target))->where('user_id', $holder)->exists()) {
            return null;
        }
        $subscription = $this->buyPack($holder, $free, null);
        $pack = $subscription->pack;
        if ($pack instanceof SubscriptionPack && $pack->isRunning()) {
            $target->joinPack($pack);
        }

        return $subscription;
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
            // Une offre ne s'abonne plus : c'est son pack (contrat 2026-12-14-acheter-un-pack).
            if ($target instanceof Packable) {
                throw new \LogicException('Une cible en packs ne prend pas de formule : son pack, oui.');
            }
            // Un partenaire s'abonne par son pack, d'une place, créé à son premier abonnement (décision
            // 2026-12-16-pack-partenaire).
            if ($target instanceof OwnsPack) {
                $own = $this->ownPackFor($target, $plan, $user);

                return $own === null ? throw ValidationException::withMessages(['subscription' => __('subscription::subscription.choose')]) : $this->request($own, $plan, $user);
            }
            // Un achat est toujours celui d'un pack (décision 2026-12-16-achat-rattache-au-pack).
            if (! $target instanceof SubscriptionPack) {
                throw new \LogicException('Seul un pack prend une formule.');
            }
            $pack = $target;
            $pack->newQuery()->whereKey($pack->getKey())->lockForUpdate()->first();
            $pending = $pack->pendingSubscription();
            if ($pending !== null) {
                return $pending;
            }

            $plan->loadMissing('country');
            /** @var UserSubscription $subscription */
            $subscription = $pack->subscriptions()->create([
                'user_id' => $user?->getKey(),
                'subscription_id' => $plan->getKey(),
                // Le pack d'un partenaire garde la référence d'un partenaire (« PA »).
                'reference' => UserSubscription::newReference($plan->country?->code, ($pack->owner() ?? $pack)::class),
                'status' => SubscriptionStatusEnum::PENDING,
                'months' => $plan->months,
                'amount' => $plan->price,
                'currency' => $plan->price === 0 ? null : $plan->country?->currency,
            ]);

            if ($plan->price === 0) {
                return $this->validate($subscription, null, notify: false);
            }
            $this->notify($subscription, SubscriptionNotification::REQUESTED);

            return $subscription;
        });
    }

    /**
     * Le pack de `$target`, d'une place (décision 2026-12-16-pack-partenaire) : le sien, sinon créé, de son type et de son
     * pays, sans détenteur (décision 2026-12-22-abonnement-au-partenaire) ; sans auteur (l'abonnement gratuit d'office) ni
     * administrateur pour le gérer, `null`.
     */
    public function ownPackFor(OwnsPack&Model $target, Subscription $plan, ?User $user): ?SubscriptionPack
    {
        return DB::transaction(function () use ($target, $plan, $user): ?SubscriptionPack {
            $packId = $target->newQuery()->whereKey($target->getKey())->lockForUpdate()->value('subscription_pack_id');
            $pack = $packId === null ? null : SubscriptionPack::query()->find((int) $packId);
            if ($pack instanceof SubscriptionPack) {
                return $pack;
            }
            $type = $this->types->typeOf($target);
            if ($type === null || ($user === null && $target->subscriptionOwners()->isEmpty())) {
                return null;
            }
            $pack = SubscriptionPack::query()->create([
                'type' => $type,
                'country_id' => (int) $target->getAttribute('country_id'),
                'subscription_id' => $plan->getKey(),
                'max_items' => 1,
            ]);
            // Sans événement : rien du partenaire ne change pour son historique.
            $target->newQuery()->whereKey($target->getKey())->update(['subscription_pack_id' => $pack->getKey()]);
            $target->setAttribute('subscription_pack_id', $pack->getKey())->syncOriginalAttribute('subscription_pack_id');
            $target->unsetRelation('subscriptionPack')->unsetRelation('pendingSubscriptions');

            return $pack;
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

        // Un pack : il démarre ou s'allonge, et tous ses membres avec (contrat 2026-12-14-acheter-un-pack) ; sinon la cible
        // seule.
        $pack = $target instanceof SubscriptionPack ? $target : null;
        if ($pack !== null) {
            // Il suit sa dernière formule validée, dès sa validation (décision 2026-12-16-pack-suit-sa-derniere-formule).
            if ($subscription->subscription_id !== null) {
                $pack->subscription_id = (int) $subscription->subscription_id;
            }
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
            $this->notify($subscription, SubscriptionNotification::VALIDATED);
        }

        return $subscription;
    }

    /**
     * L'annonce ou le partenaire `$target` est supprimé : les paiements en attente de ses packs à lui (l'abonnement d'un
     * partenaire, les mises en avant) sont refusés, leurs lecteurs prévenus. Un pack d'annonces n'est pas à l'annonce : il sert
     * aux autres, rien ne change (décision 2026-12-23-suppression-refuse-le-paiement).
     */
    public function refuseForDeleted(Model&Subscribable $target): void
    {
        $types = app(SubscribableTypes::class);
        $kind = $types->typeOf($target);
        foreach ($types->models() as $type => $model) {
            $key = $target instanceof $model ? $target->getAttribute($types->column($type)) : null;
            $pack = $key === null ? null : SubscriptionPack::query()->where('type', $type)->find($key);
            if ($pack === null || (! $pack->isOwned() && ! $pack->isPromotion())) {
                continue;
            }
            $reason = (string) __('subscription::subscription.target_deleted.'.$kind, [], $pack->contact(suspended: true)?->preferredLocale());
            foreach ($pack->pendingSubscriptions()->get() as $subscription) {
                $this->refuse($subscription, null, $reason, $target);
            }
        }
    }

    /**
     * Refuse `$subscription` avec le motif `$reason` : ses propriétaires prévenus. Déjà traité : rien. `$deleted` : ce qu'il
     * payait, en cours de suppression, que l'alerte nomme encore.
     */
    public function refuse(UserSubscription $subscription, ?User $by, string $reason, ?Model $deleted = null): UserSubscription
    {
        return DB::transaction(function () use ($subscription, $by, $reason, $deleted): UserSubscription {
            // Relu verrouillé, comme une validation.
            $subscription->setRawAttributes(UserSubscription::query()->lockForUpdate()->findOrFail($subscription->getKey())->getAttributes(), true);

            return $this->refuseLocked($subscription, $by, $reason, $deleted);
        });
    }

    private function refuseLocked(UserSubscription $subscription, ?User $by, string $reason, ?Model $deleted): UserSubscription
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
            $this->notify($subscription, SubscriptionNotification::REFUSED, deleted: $deleted);
        }

        return $subscription;
    }

    /**
     * Le membre annule sa prolongation, tant qu'elle est en attente (contrat 2026-12-23-annuler-une-prolongation-impayee) : son pack ne
     * change pas ; une étape dans son fil, qui avertit les autres. Traitée entre-temps : rien ne change, et il le lit.
     */
    public function cancelExtension(UserSubscription $subscription, User $user): void
    {
        DB::transaction(function () use ($subscription, $user): void {
            // Relu verrouillé, comme une validation : l'une des deux seulement passe.
            $locked = UserSubscription::query()->lockForUpdate()->findOrFail($subscription->getKey());
            Gate::forUser($user)->authorize('manage', $locked->pack ?? abort(404));
            if (Gate::forUser($user)->denies('cancel', $locked)) {
                throw ValidationException::withMessages(['subscription' => __('subscription::subscription.cancel_extension.processed')]);
            }
            $locked->update(['status' => SubscriptionStatusEnum::CANCELLED, 'processed_by' => $user->getKey(), 'processed_at' => now()]);
            $this->notify($locked, SubscriptionNotification::CANCELLED, $user);
        });
    }

    /**
     * Un message au sujet d'un abonnement (décision 2026-12-04-messages-abonnement) : à tous ceux qui lisent le fil, sauf son
     * auteur (décision 2026-12-23-tout-lecteur-du-fil-averti). D'un membre, aussi au compte du back-office des abonnements (page Application,
     * décision 2026-12-04-compte-des-abonnements), à défaut au premier super administrateur.
     */
    public function message(UserSubscription $subscription, User $sender, string $text, bool $fromTeam): void
    {
        $conversation = $this->conversation($subscription);
        if ($conversation === null) {
            return;
        }
        $team = $fromTeam ? [] : array_filter([self::team(self::countryOf($subscription))]);
        // Dans la conversation d'abonnement de sa cible, avec l'abonnement dont il parle et son côté (chantier
        // 2026-12-08-conversations) ; un compte suspendu, sans e-mail ni SMS.
        app(MessageService::class)->send(
            $conversation,
            $sender,
            $text,
            $subscription->pack?->threadReaders()->concat($team) ?? $team,
            data: ['subscription_id' => (int) $subscription->getKey(), 'from_team' => $fromTeam],
            alerted: $subscription->pack?->reachableReaders()->concat($team) ?? $team,
        );
    }

    /** Le pays de ce qu'il paie : celui de son pack. */
    private static function countryOf(UserSubscription $subscription): ?int
    {
        return $subscription->pack === null ? null : (int) $subscription->pack->country_id;
    }

    /** Le compte du back-office qui reçoit les messages des propriétaires du pays ; aussi participant de leur conversation. */
    public static function team(?int $countryId = null): ?User
    {
        // Le compte réglé pour les abonnements (décision 2026-12-04-compte-des-abonnements), à défaut le premier super
        // administrateur.
        // Sans que le rôle existe encore (base neuve), personne, plutôt qu'une erreur : appelé aussi pour les participants de
        // chaque conversation d'abonnement (chantier 2026-12-08-conversations).
        return Setting::subscriptionNotifyUser($countryId)
            ?? User::query()->whereHas('roles', fn ($roles) => $roles->where('name', RoleEnum::SUPER_ADMIN->value))->oldest('id')->first();
    }

    /** Le compte de l'équipe, averti de ce qu'un membre fait : une demande, une annulation ; pas de ce qu'elle décide. */
    private static function toldTeam(UserSubscription $subscription, string $event): ?User
    {
        return in_array($event, [SubscriptionNotification::REQUESTED, SubscriptionNotification::CANCELLED], true) ? self::team(self::countryOf($subscription)) : null;
    }

    /**
     * Une étape, dans le fil et par e-mail et SMS, à tous ceux qui le lisent (décision 2026-12-23-tout-lecteur-du-fil-averti) ; un compte
     * suspendu : dans son fil seulement.
     * `$except` : celui qui annule n'est pas averti ; celui qui demande l'est, pour savoir comment payer.
     */
    private function notify(UserSubscription $subscription, string $event, ?User $except = null, ?Model $deleted = null): void
    {
        $this->recordStep($subscription, $event, $subscription->pack?->threadReaders());
        $readers = $subscription->pack?->reachableReaders()->reject(fn (User $reader): bool => $except !== null && $reader->is($except)) ?? collect();
        $readers->each(fn (User $reader) => $reader->notify(new SubscriptionNotification($subscription, $event, deleted: $deleted)));

        $team = self::toldTeam($subscription, $event);
        if ($team === null || $team->is($except) || (int) $team->getKey() === (int) $subscription->user_id || $readers->contains(fn (User $reader): bool => $reader->is($team))) {
            return;
        }
        $team->notify(new SubscriptionNotification($subscription, $event, forTeam: true));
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
        if ($subscription->status === SubscriptionStatusEnum::CANCELLED) {
            $steps[SubscriptionNotification::CANCELLED] = $subscription->processed_at ?? $subscription->updated_at;
        }
        foreach ($steps as $event => $at) {
            $this->recordStep($subscription, $event, $subscription->pack?->threadReaders())?->forceFill(['created_at' => $at])->save();
        }
    }

    /**
     * L'étape, une fois, dans la conversation d'abonnement de la cible : demandée par celui qui l'a prise, validée ou
     * refusée par l'équipe, annulée par le membre ; la raison d'un refus en mot (chantier 2026-12-08-conversations, amendement A).
     *
     * @param  iterable<User>|null  $readers  ceux qui l'ont non lue ; une demande, l'équipe aussi
     */
    private function recordStep(UserSubscription $subscription, string $event, ?iterable $readers): ?ConversationMessage
    {
        $conversation = $this->conversation($subscription);
        if ($conversation === null) {
            return null;
        }
        $requested = $event === SubscriptionNotification::REQUESTED;

        return app(MessageService::class)->record(
            $conversation,
            User::withTrashed()->find($requested ? $subscription->user_id : $subscription->processed_by),
            $event,
            $event === SubscriptionNotification::REFUSED ? $subscription->refusal_reason : null,
            ['subscription_id' => (int) $subscription->getKey(), 'months' => (int) $subscription->months],
            [...($readers ?? []), ...array_filter([self::toldTeam($subscription, $event)])],
        );
    }

    /** La conversation d'abonnement de sa cible (offre ou partenaire), créée au besoin. */
    private function conversation(UserSubscription $subscription): ?Conversation
    {
        $target = $subscription->target();

        return $target instanceof Conversable && $target instanceof Model ? app(ConversationService::class)->for($target, Conversation::TOPIC_SUBSCRIPTION) : null;
    }
}
