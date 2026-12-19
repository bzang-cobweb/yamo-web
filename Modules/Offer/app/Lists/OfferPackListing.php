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
use Modules\Offer\Forms\PackRemoveOfferForm;
use Modules\Offer\Models\Offer;
use Modules\Subscription\Forms\PackAddForm;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscribableTypes;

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
        // Sur la colonne de son type : `featured_pack_id` pour un pack « À la une » (contrat 2026-12-18-mise-en-avant-par-packs).
        $query->where(app(SubscribableTypes::class)->column($pack->type), $pack->getKey());
    }

    /** Avant la liste, les informations du pack : sa taille, ses places et sa période. */
    public function headingFor(array $filters, ?string $search = null): ?array
    {
        $pack = $this->chosenPack($filters);
        if ($pack === null) {
            return null;
        }

        // Le nombre de ses offres en tête, comme les autres listes (« x/y offres », recherche comprise) : ce qui compte sur
        // cette page, ses places prises.
        return ['title' => $pack->occupiedLabel(app()->getLocale(), $this->countFor($search, $filters))];
    }

    /**
     * Plus d'informations avant la recherche (« est-ce qu'on a besoin du contenu avant la recherche dans la page pack
     * offres ? », « oui, fais les trois ») : elles sont dans l'en-tête de la page du pack, d'où l'on vient ; son nom est
     * sous le titre de la barre (`subtitleFor`).
     */
    public function introFor(array $filters): ?array
    {
        return null;
    }

    /** Sous « Offres du pack » dans la barre du haut, le nom du pack, en petit : c'est lui qui dit de quel pack il s'agit. */
    public function subtitleFor(array $filters): ?string
    {
        return $this->chosenPack($filters)?->displayLabel(app()->getLocale());
    }

    /**
     * Pas de menu ⋮ (« pages offres pack […] enlever le menu ») : « Renommer », « Paiement » et « Supprimer » sont sur la
     * page du pack ; « Prolonger ce pack », dans le bouton du bas et le fil du pack.
     */
    public function headerActionsFor(array $filters): array
    {
        return [];
    }

    /**
     * « Offres du pack » dans la barre du haut, le nom du pack dessous (décision 2026-12-15-pack-offres-titre-offres) :
     * « Offres » seul se confondait avec « Mes offres » ou une offre (« on peut croire que offres on est dans une offre ? »).
     */
    public function titleFor(array $filters): string
    {
        return $this->chosenPack($filters) === null ? $this->title() : (string) __('subscription::subscription.pack.offers_title');
    }

    /**
     * En bas : « Ajouter des offres » quand il a une place, paiement en attente compris (décision
     * 2026-12-14-offres-avant-paiement) ; plus « Prolonger ce pack », qui est en bas de la page du pack (décision
     * 2026-12-17-page-pack-prolonger). Pas de « Messages » sous la recherche : il est sur la page du pack (« Oui, le
     * retirer »).
     */
    public function footerFor(array $filters): ?array
    {
        // Plus de bouton en bas : le « + » de la barre (décision 2026-12-19-mes-packs-icone-plus).
        return null;
    }

    /**
     * « + » dans la barre du haut, comme « Mes packs » (« faire pareil pour annonces du pack », décision
     * 2026-12-19-mes-packs-icone-plus) : « Ajouter des annonces » dans un panneau (décision
     * 2026-12-15-selecteur-dans-le-panneau), quand le pack a de la place.
     */
    public function barActionFor(array $filters): ?array
    {
        $pack = $this->chosenPack($filters);
        if ($pack === null || $this->addablePack($filters) === null) {
            return null;
        }

        return [
            'key' => 'add',
            'label' => (string) __('subscription::subscription.pack.add'),
            'icon' => ['ios' => 'plus', 'android' => 'add'],
            'form' => ['form' => PackAddForm::name(), 'record' => (string) $pack->getKey()],
            'opens_in' => 'sheet',
        ];
    }

    public function item(Model $record): ListItem
    {
        /** @var Offer $record */
        // La carte de « Mes offres » (statut, affichage, note, vues, adresse, réservations, non lus), vers sa page
        // (« page pack cards offres comme dans mes offres ») ; en plus, la croix sur la photo, « Retirer du pack », après
        // confirmation (« on doit confirmer le retrait du pack ») : elle n'est plus affichée.
        // Sans sa pastille d'abonnement (« Pas affichée »…) : le pack dit déjà l'affichage (« enlever le statut pour
        // abonnement »).
        // Sans les pastilles des réservations en bas (« pack offres cards enlever les pastilles à la dernière ligne ») : elles
        // sont sur la page de l'offre.
        return (new OfferListing($this->user))->card($record, displayTag: false, bookingCounters: false, stats: false)
            // Sans la pastille des messages non lus (« pack offres cards enlever la pastille pour le nombre de messages non
            // lus ») : ils sont sur la page de l'offre.
            ->unreadCount(0)
            ->delete(
                (string) __('subscription::subscription.pack.remove_one'),
                (string) __('subscription::subscription.pack.remove_confirm'),
                Submission::toRoute('api.v1.subscription-packs.offers.destroy', SuccessAction::BACK, (string) __('subscription::subscription.pack.removed'), true, ['pack' => $this->chosen?->getKey() ?? $record->subscription_pack_id, 'offer' => $record->getKey()]),
                onImage: true,
                confirmOnImage: true,
                // Un formulaire en panneau à la place de la confirmation (« faire un formulaire pour retirer une offre du
                // pack »).
                form: PackRemoveOfferForm::name(),
                record: PackRemoveOfferForm::record($record, $this->chosen),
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
