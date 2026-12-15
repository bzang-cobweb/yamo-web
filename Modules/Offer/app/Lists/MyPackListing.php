<?php

namespace Modules\Offer\Lists;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Offer\Support\PackSpaceMenu;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Lists\OfferPricingListing;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * « Mes packs » (décision 2026-12-14-mes-packs, contrat 2026-12-14-acheter-un-pack) : les packs d'offres du compte, ceux
 * qui attendent le paiement d'abord, puis en cours, puis les autres ; une carte par pack (« Pack 10 offres »,
 * « 4/10 offres », « Jusqu'au 13 janv. 2027 » ou sa référence, sa pastille) qui ouvre sa page (`PackSpaceMenu`).
 * « Prendre un pack » dans le menu ⋮ ouvre « Tarifs ».
 */
class MyPackListing extends Listing
{
    public static function name(): string
    {
        return 'subscription.packs.mine';
    }

    /**
     * La deuxième ligne de « Mes packs » dans « Espace annonceur », comme « Réservations reçues » : « 1 en attente · 2 en
     * cours » (paiement en attente, en cours), les zéros omis ; aucun des deux, `null`.
     */
    public static function runningLine(User $user): ?string
    {
        $packs = SubscriptionPack::query()->where('type', 'offer')->where('user_id', $user->getKey());
        $running = (clone $packs)->whereDate('expires_at', '>=', today())->count();
        $pending = (clone $packs)->whereNull('expires_at')->whereHas('subscriptions', fn ($subscriptions) => $subscriptions->where('status', SubscriptionStatusEnum::PENDING))->count();
        $parts = array_filter([
            $pending > 0 ? trans_choice('subscription::subscription.pack.line_pending', $pending, ['count' => $pending]) : null,
            $running > 0 ? trans_choice('subscription::subscription.pack.line_running', $running, ['count' => $running]) : null,
        ]);

        return $parts === [] ? null : implode(' · ', $parts);
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    /** Le nombre de ses packs avant la liste, comme les autres listes : « 2 packs » (« mes packs mettre x packs avant la liste »). */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        $count = $this->countFor($search, $filters);

        return ['title' => trans_choice('subscription::subscription.pack.count', $count, ['count' => $count])];
    }

    /**
     * « Voir les packs », en bas, toujours visible : « Packs », où chaque formule se compare et se prend ; plus dans le menu
     * ⋮ (« faut-il déplacer le lien prendre un pack en un bouton toujours visible sur la page mes packs ? », puis « renomme
     * en Voir les packs » : on peut regarder sans acheter).
     */
    public function footerFor(array $filters): ?array
    {
        return ['label' => (string) __('subscription::subscription.pack.see'), 'form' => null, 'link' => '/lists/'.OfferPricingListing::name()];
    }

    /** Le compte a-t-il déjà un pack d'offres, quel qu'il soit ? Sans pack, « Mes packs » montre l'accroche des formules. */
    public static function hasAny(User $user): bool
    {
        return SubscriptionPack::query()->where('type', 'offer')->where('user_id', $user->getKey())->exists();
    }

    public function title(): string
    {
        return (string) __('subscription::subscription.pack.mine');
    }

    /** « Rechercher… », le même partout (décision 2026-11-22-recherche-placeholder-unique). */
    public function searchPlaceholder(): string
    {
        return (string) __('form::mobile.form.search');
    }

    /** Son nom ; un nombre, sa taille (« 10 » : les packs de 10 offres) (« ajouter la recherche sur mes packs »). */
    protected function search(Builder $query, string $term): void
    {
        $query->where(function (Builder $match) use ($term): void {
            $this->orWhereContains($match, ['name'], $term);
            if (ctype_digit(trim($term))) {
                $match->orWhere('max_items', (int) trim($term));
            }
        });
    }

    public function emptyText(): ?string
    {
        return (string) __('subscription::subscription.pack.empty');
    }

    /** @return Builder<SubscriptionPack> */
    public function query(): Builder
    {
        return SubscriptionPack::query()
            ->where('type', 'offer')
            ->where('user_id', (int) ($this->user?->getAuthIdentifier() ?? 0))
            ->withCount('members')
            ->with('pendingSubscriptions')
            // Sans dates (paiement en attente ou refusé) d'abord, puis en cours, la fin la plus proche en tête ; puis les
            // finis, le plus récent d'abord.
            ->orderByRaw('case when expires_at is null then 0 when expires_at >= ? then 1 else 2 end', [today()->toDateString()])
            ->orderByRaw('case when expires_at >= ? then expires_at end asc', [today()->toDateString()])
            ->orderByDesc('expires_at')
            ->orderByDesc('id');
    }

    public function item(Model $record): ListItem
    {
        /** @var SubscriptionPack $record */
        $locale = app()->getLocale();
        $tag = $record->statusTag($locale);
        // Sans dates : la référence de son abonnement en attente, pour payer.
        $pending = $record->pendingSubscription();
        // En cours, sa date est dans sa pastille ; terminé, « Terminé le … » ; sans dates, sa référence pour payer.
        $detail = $record->isRunning() ? null : ($record->periodLabel($locale) ?? ($pending === null ? null : (string) __('subscription::subscription.pack.reference', ['reference' => $pending->reference], $locale)));

        // Son nom, sinon « Pack 10 offres » (décision 2026-12-15-nom-du-pack).
        return ListItem::make($record->getKey(), $record->displayLabel($locale), $record->occupiedLabel($locale, (int) $record->members_count))
            ->detail($detail)
            // Son prix par mois, comme le prix sur la carte d'une offre (« mettre prix dans cards mes packs »).
            ->highlight($record->priceLabel($locale))
            // Sa pastille au-dessus du titre (décision 2026-12-14-pastille-statut-pack).
            ->tag($tag['label'], $tag['tone'])
            // Ouvre sa page, comme celle d'une offre (« page pack faire une page comme page d'une offre ») ; la suppression est
            // dans son menu ⋮, pas sur sa carte (« cards mes packs enlever la suppression »).
            ->tap((string) __('subscription::subscription.pack.open'), link: PackSpaceMenu::link($record));
    }

    /** La suppression de `$pack`, puis retour à la liste qui se recharge. */
    public static function deletion(SubscriptionPack $pack): Submission
    {
        return Submission::toRoute('api.v1.subscription-packs.destroy', SuccessAction::BACK, (string) __('subscription::subscription.pack.deleted'), true, ['pack' => $pack->getKey()]);
    }
}
