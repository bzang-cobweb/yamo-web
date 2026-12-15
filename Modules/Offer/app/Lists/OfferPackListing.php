<?php

namespace Modules\Offer\Lists;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Bza\Form\Support\Locales;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Models\Offer;
use Modules\Subscription\Forms\PackAddForm;
use Modules\Subscription\Forms\PackPaymentForm;
use Modules\Subscription\Forms\PackRenameForm;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\ExtendAction;

/**
 * Les offres d'un pack, ouvertes depuis « Mes packs » (décision 2026-12-14-mes-packs) : en tête, les informations du
 * pack (« Pack 10 offres », puis sur leur ligne « 4/10 offres » et « Jusqu'au … ») ; ses offres en cartes, comme celles d'une liste de
 * favoris (photo, titre, note, détails et prix), qui ouvrent leur page ; la croix sur la photo les retire, après confirmation ;
 * « Ajouter des offres » dans le menu ⋮ et en bas, s'il court, a une place et qu'une offre peut y entrer. Le pack par
 * un filtre caché, `pack` ; un pack d'un autre compte : aucune carte.
 */
class OfferPackListing extends Listing
{
    public const PACK = 'pack';

    private ?SubscriptionPack $chosen = null;

    private ?string $chosenFor = null;

    public static function name(): string
    {
        return 'offer.pack';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function title(): string
    {
        return (string) __('subscription::subscription.pack.page_title');
    }

    /** « Rechercher… », le même partout (décision 2026-11-22-recherche-placeholder-unique). */
    public function searchPlaceholder(): string
    {
        return (string) __('form::mobile.form.search');
    }

    /** Le titre de ses offres, toutes langues confondues, comme « Mes offres » (décision 2026-12-14-page-pack-liste). */
    protected function search(Builder $query, string $term): void
    {
        $this->orWhereContains($query, array_map(fn (string $locale): string => "title->{$locale}", Locales::values()), $term);
    }

    public function emptyText(): string
    {
        return (string) __('subscription::subscription.pack.no_offer');
    }

    public function filters(): array
    {
        return [Field::hidden(self::PACK)];
    }

    /** @return Builder<Offer> */
    public function query(): Builder
    {
        // Comme « Mes offres » : les siennes, avec leurs compteurs (« page pack cards offres comme dans mes offres »).
        return (new OfferListing($this->user))->query()->reorder()->orderByDesc('id');
    }

    protected function constrain(Builder $query, array $filters): void
    {
        $pack = $this->chosenPack($filters);
        if ($pack === null) {
            $query->whereRaw('1 = 0');

            return;
        }
        $query->where('subscription_pack_id', $pack->getKey());
    }

    /** Avant la liste, les informations du pack : sa taille, ses places et sa période. */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        $pack = $this->chosenPack($filters);
        if ($pack === null) {
            return null;
        }

        // Le nombre de ses offres en tête, comme les autres listes (« x/y offres », recherche comprise) ; ses informations
        // sont avant la recherche (`introFor`, décision 2026-12-15-page-pack-infos-en-tete).
        return ['title' => $pack->occupiedLabel(app()->getLocale(), $this->countFor($search, $filters))];
    }

    /**
     * Avant la recherche, centrées, même sans offre : son nom, « Pack 10 offres » s'il a un nom, sa période et son prix
     * par mois, chacun sur sa ligne ; sa pastille de statut en dernier (décision 2026-12-15-page-pack-infos-en-tete).
     */
    public function introFor(array $filters): ?array
    {
        $pack = $this->chosenPack($filters);
        if ($pack === null) {
            return null;
        }
        $locale = app()->getLocale();
        $named = trim((string) $pack->name) !== '';

        return [
            'title' => $pack->displayLabel($locale),
            // En cours, sa date est dans sa pastille.
            'subtitle' => implode("\n", array_filter([$named ? $pack->titleLabel($locale) : null, $pack->isRunning() ? null : $pack->periodLabel($locale), $pack->priceLabel($locale)])),
            'tag' => $pack->statusTag($locale),
            // Son nom au style du titre d'une page (« le nom du pack un peu plus grand »).
            'title_style' => 'title',
            'align' => 'center',
        ];
    }

    /**
     * Le menu ⋮ (décision 2026-12-14-page-pack-liste) : « Prolonger ce pack » quand c'est permis ; « Renommer » ;
     * « Paiement » ; « Supprimer », pas en cours, en rouge, après confirmation (décision 2026-12-14-supprimer-un-pack).
     * « Messages » est sous la recherche (`topLinkFor`).
     */
    public function headerActionsFor(array $filters): array
    {
        $pack = $this->chosenPack($filters);
        if ($pack === null) {
            return [];
        }
        $extend = $this->extendRecord($pack);

        return array_values(array_filter([
            // « Ajouter des offres » n'est que le bouton du bas (« pack page menu enlever lien ajouter des offres »).
            $extend === null ? null : $this->headerAction((string) __('subscription::subscription.pack.extend'), form: SubscriptionExtendForm::name(), record: $extend),
            // « Renommer le pack » (décision 2026-12-15-nom-du-pack).
            $this->headerAction((string) __('subscription::subscription.pack.menu_rename'), form: PackRenameForm::name(), record: $pack->getKey()),
            // « Paiement » : son abonnement, sa référence, les indications de paiement (« mettre le lien info paiement dans
            // menu page pack », « renommer lien info paiement par paiement partout »).
            $pack->subscriptions()->exists() ? $this->headerAction((string) __('subscription::subscription.info.menu'), form: PackPaymentForm::name(), record: $pack->getKey()) : null,
            $pack->isRunning() ? null : $this->headerAction((string) __('subscription::subscription.pack.menu_delete'), 'destructive', (string) __('subscription::subscription.pack.delete_confirm'), MyPackListing::deletion($pack)),
        ]));
    }

    /**
     * Sous la recherche, « Messages » : sa conversation avec l'équipe, l'icône des messages et ses non lus en pastille,
     * comme « Filtres » (« déplacer le lien messages en dessous de la recherche avec son icone et le nombre de messages
     * non lus »).
     */
    public function topLinkFor(array $filters): ?array
    {
        $pack = $this->chosenPack($filters);
        $thread = $pack === null ? null : $this->thread($pack);
        if ($pack === null || $thread === null || ! $this->user instanceof User) {
            return null;
        }

        return [
            'label' => (string) __('subscription::subscription.pack.thread'),
            'link' => $thread,
            'icon' => ['ios' => 'bubble.left.and.bubble.right', 'android' => 'forum'],
            'count' => $pack->conversationUnreadFor(Conversation::TOPIC_SUBSCRIPTION, $this->user),
        ];
    }

    /**
     * En bas : « Ajouter des offres » quand il a une place, paiement en attente compris (décision
     * 2026-12-14-offres-avant-paiement) ; sinon « Prolonger ce pack » quand c'est permis. « Messages » est
     * dans le menu ⋮.
     */
    public function footerFor(array $filters): ?array
    {
        $pack = $this->chosenPack($filters);
        if ($pack === null) {
            return null;
        }
        if ($this->addablePack($filters) !== null) {
            // Dans un panneau, comme depuis le menu ⋮ (décision 2026-12-15-selecteur-dans-le-panneau).
            return ['label' => (string) __('subscription::subscription.pack.add'), 'form' => PackAddForm::name(), 'link' => null, 'record' => (string) $pack->getKey(), 'opens_in' => 'sheet'];
        }
        $extend = $this->extendRecord($pack);

        return $extend === null ? null : ['label' => (string) __('subscription::subscription.pack.extend'), 'form' => SubscriptionExtendForm::name(), 'link' => null, 'record' => $extend];
    }

    /** L'enregistrement de « Prolonger ce pack » (`pack.3`), quand c'est permis et qu'une formule de sa taille est proposée. */
    private function extendRecord(SubscriptionPack $pack): ?string
    {
        return $this->user instanceof User ? ExtendAction::record($pack, Gate::forUser($this->user)->allows('extend', $pack)) : null;
    }

    /** Sa conversation d'abonnement, si le compte y participe. */
    private function thread(SubscriptionPack $pack): ?string
    {
        return $this->user instanceof User ? $pack->conversationLinkFor(Conversation::TOPIC_SUBSCRIPTION, $this->user) : null;
    }

    public function item(Model $record): ListItem
    {
        /** @var Offer $record */
        // La carte de « Mes offres » (statut, affichage, note, vues, adresse, réservations, non lus), vers sa page
        // (« page pack cards offres comme dans mes offres ») ; en plus, la croix sur la photo, « Retirer du pack », après
        // confirmation (« on doit confirmer le retrait du pack ») : elle n'est plus affichée.
        // Sans sa pastille d'abonnement (« Pas affichée »…) : le pack dit déjà l'affichage (« enlever le statut pour
        // abonnement »).
        return (new OfferListing($this->user))->card($record, displayTag: false)
            ->delete(
                (string) __('subscription::subscription.pack.remove_one'),
                (string) __('subscription::subscription.pack.remove_confirm'),
                Submission::toRoute('api.v1.subscription-packs.offers.destroy', SuccessAction::BACK, (string) __('subscription::subscription.pack.removed'), true, ['pack' => $record->subscription_pack_id, 'offer' => $record->getKey()]),
                onImage: true,
                confirmOnImage: true,
            );
    }

    /** Le pack des filtres, s'il est au compte. */
    private function chosenPack(array $filters): ?SubscriptionPack
    {
        $value = $filters[self::PACK] ?? null;
        if (! is_scalar($value) || ! ctype_digit((string) $value)) {
            return null;
        }
        if ($this->chosenFor !== (string) $value) {
            $this->chosenFor = (string) $value;
            $this->chosen = SubscriptionPack::query()->whereKey((int) $value)->where('user_id', (int) ($this->user?->getAuthIdentifier() ?? 0))->first();
        }

        return $this->chosen;
    }

    /** Le pack, s'il court, a une place et qu'une offre peut y entrer. */
    private function addablePack(array $filters): ?SubscriptionPack
    {
        $pack = $this->chosenPack($filters);

        return $pack !== null && $pack->freePlaces() > 0 && app(SubscriptionService::class)->candidatesFor($pack)->isNotEmpty() ? $pack : null;
    }
}
