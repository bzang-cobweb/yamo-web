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
use Modules\Subscription\Forms\PackChooseForm;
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
        // Plus de bouton en bas : l'icône « + » de la barre (décision 2026-12-19-mes-packs-icone-plus).
        return null;
    }

    /**
     * « + » dans la barre du haut, comme l'icône de la discussion sur la page d'une réservation (« faire pareil pour mes
     * packs avec une icon + pour prendre un nouveau pack », décision 2026-12-19-mes-packs-icone-plus) : « Les packs » dans
     * un panneau, où l'on choisit une formule et la prend (décision 2026-12-16-les-packs-en-panneau).
     */
    public function barActionFor(array $filters): ?array
    {
        // Avec un pack déjà, « Prendre un nouveau pack » ; sinon « Voir les packs » (décision
        // 2026-12-16-mes-packs-sans-pack-ouvre-les-packs) : son libellé pour l'accessibilité.
        $label = $this->user instanceof User && self::hasAny($this->user) ? 'buy_new' : 'see';

        return [
            'key' => 'add',
            'label' => (string) __('subscription::subscription.pack.'.$label),
            'icon' => ['ios' => 'plus', 'android' => 'add'],
            'form' => ['form' => PackChooseForm::name(), 'record' => ''],
            'opens_in' => 'sheet',
        ];
    }

    /** Le compte a-t-il déjà un pack d'offres, quel qu'il soit ? Sans pack, « Mes packs » ouvre « Les packs ». */
    public static function hasAny(User $user): bool
    {
        return self::packCount($user) > 0;
    }

    /** Combien de packs d'offres a le compte, quels qu'ils soient : la deuxième ligne de « Mes packs ». */
    public static function packCount(User $user): int
    {
        return SubscriptionPack::query()->where('type', 'offer')->where('user_id', $user->getKey())->count();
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
            ->orderByRaw('case when expires_at is null then 0 when date(expires_at) >= '.SubscriptionPack::localTodaySql().' then 1 else 2 end')
            ->orderByRaw('case when date(expires_at) >= '.SubscriptionPack::localTodaySql().' then expires_at end asc')
            ->orderByDesc('expires_at')
            ->orderByDesc('id');
    }

    public function item(Model $record): ListItem
    {
        /** @var SubscriptionPack $record */
        $locale = app()->getLocale();
        // Ses pastilles, comme celles d'un partenaire (décision 2026-12-17-pastilles-des-packs) : sa date est dedans.
        $tags = $record->stateTags($locale);
        // Son nom, sinon « Pack 10 offres » (décision 2026-12-15-nom-du-pack).
        $item = ListItem::make($record->getKey(), $record->displayLabel($locale), $record->occupiedLabel($locale, (int) $record->members_count))
            // Sans sa référence (décision 2026-12-18-cartes-packs-sans-reference) : le paiement la donne.
            // Son prix par mois, comme le prix sur la carte d'une offre (« mettre prix dans cards mes packs »).
            ->highlight($record->priceLabel($locale))
            // Sa pastille au-dessus du titre (décision 2026-12-14-pastille-statut-pack).
            ->tag($tags[0]['label'], $tags[0]['tone'])
            // Ouvre sa page, comme celle d'une offre (« page pack faire une page comme page d'une offre ») ; la suppression est
            // dans son menu ⋮, pas sur sa carte (« cards mes packs enlever la suppression »).
            ->tap((string) __('subscription::subscription.pack.open'), link: PackSpaceMenu::link($record));
        // « Paiement en attente » à côté (une prolongation à payer).
        if (isset($tags[1])) {
            $item->secondTag($tags[1]['label'], $tags[1]['tone']);
        }

        return $item;
    }

    /** La suppression de `$pack`, puis retour à la liste qui se recharge. */
    public static function deletion(SubscriptionPack $pack): Submission
    {
        return Submission::toRoute('api.v1.subscription-packs.destroy', SuccessAction::BACK, (string) __('subscription::subscription.pack.deleted'), true, ['pack' => $pack->getKey()]);
    }
}
