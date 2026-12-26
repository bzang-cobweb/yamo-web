<?php

namespace Modules\Offer\Domains;

use App\Support\Currency;
use Bza\Form\Support\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferCategory;

/**
 * Un domaine du projet (location, boutique, rencontre…) : ce qui distingue ses
 * offres, déclaré en code et choisi par `config('offer.domain')` (décision
 * 2026-11-18-offres-et-domaines). Le socle (modèle, API, formulaire et liste de
 * l'app, back-office) lit le domaine actif et ne change pas d'un domaine à l'autre.
 */
abstract class Domain
{
    /** Champs communs à toutes les offres : un attribut ne peut pas porter ces noms. */
    public const COMMON_FIELDS = ['title', 'description', 'category_id', 'price', 'sale_price', 'currency', 'address_id', 'indication', 'informations', 'content_locale', 'street', 'zip', 'region', 'city', 'status'];

    /**
     * Clé du domaine, celle de `config('offer.domain')`.
     */
    abstract public static function key(): string;

    /**
     * Une offre, au singulier (« Logement »).
     */
    abstract public function label(): string;

    /**
     * Les offres, au pluriel (« Logements »).
     */
    abstract public function pluralLabel(): string;

    /**
     * Les offres du compte, titre de la liste et du lien du menu (« Mes logements »).
     */
    abstract public function mineLabel(): string;

    /**
     * Libellé du lien de création (« Ajouter un logement »).
     */
    public function addLabel(): string
    {
        return __('offer::offer.list.create');
    }

    /** Titre du formulaire d'ajout : « Ajouter : Article » par défaut. */
    public function createTitle(): string
    {
        return __('offer::offer.form.create_title', ['label' => $this->label()]);
    }

    /**
     * Une demande sur une offre, titre de ses notifications (« Demande de logement »).
     */
    public function requestLabel(): string
    {
        return __('offer::booking.notify.title');
    }

    /**
     * Libellé du prix (« Loyer mensuel »).
     */
    public function priceLabel(): string
    {
        return __('offer::offer.price');
    }

    /**
     * Les attributs d'une offre, chacun à sa valeur par défaut quand l'offre ne l'a pas (une offre d'avant la vente est à
     * louer, décision 2026-12-06-contrat-vente) : ce que lisent les conditions d'affichage.
     *
     * @return array<string, mixed>
     */
    public function detailValues(Offer $offer): array
    {
        $defaults = collect($this->attributes())->mapWithKeys(fn (Field $field): array => [$field->name => $field->getDefault()])->filter(fn (mixed $value): bool => $value !== null)->all();

        return [...$defaults, ...array_filter($offer->details ?? [], fn (mixed $value): bool => $value !== null)];
    }

    /** Le libellé du prix d'une offre (« Loyer », « Prix de vente », décision 2026-12-06-contrat-vente) ; `priceLabel()` par défaut. */
    public function priceLabelFor(Offer $offer): string
    {
        return $this->priceLabel();
    }

    /** Une précision après le prix (« Négociable », décision 2026-12-06-contrat-vente) ; aucune par défaut. */
    public function priceNote(Offer $offer): ?string
    {
        return null;
    }

    /**
     * La condition du prix à l'unité (le loyer) et celle du prix de vente, `['field' => …, 'values' => […]]`, quand le
     * domaine connaît la vente (décision 2026-12-06-contrat-vente) ; `null` : un seul prix, toujours affiché.
     *
     * @return array{rent: array{field: string, values: list<string>}, sale: array{field: string, values: list<string>}}|null
     */
    public function priceConditions(): ?array
    {
        return null;
    }

    /** Le libellé du prix de vente dans le formulaire ; `null` sans vente. */
    public function salePriceLabel(): ?string
    {
        return null;
    }

    /**
     * Les valeurs encore permises, par attribut, une fois l'offre publiée (une location ne devient pas une vente,
     * décision 2026-12-06-vente-type-offre) ; aucune limite par défaut.
     *
     * @return array<string, list<string>>
     */
    public function valuesOncePublished(Offer $offer): array
    {
        return [];
    }

    /**
     * Les attributs choisis à la création, qu'on ne change plus en éditant l'annonce, publiée ou non (« quand on édite une
     * annonce, on ne peut plus changer le bien et la transaction », décision 2026-12-19-bien-et-transaction-fixes) ;
     * aucun par défaut.
     *
     * @return list<string>
     */
    public function fixedOnEdit(): array
    {
        return [];
    }

    /**
     * La qualité de l'annonce (décision 2026-12-11-qualite-de-l-annonce) : chaque critère, le champ de l'étape où le
     * compléter, s'il est rempli et ce qu'il faut faire sinon. Aucun par défaut.
     *
     * @return list<array{field: string, ok: bool, missing: string}>
     */
    public function qualityChecks(Offer $offer, string $locale): array
    {
        return [];
    }

    /** L'offre a-t-elle des règles (sa section « Règles », l'âge minimum) ? Oui par défaut. */
    public function hasRules(Offer $offer): bool
    {
        return true;
    }

    /** L'offre est-elle à vendre ? Non par défaut. */
    public function isSale(Offer $offer): bool
    {
        return false;
    }

    /**
     * Attributs propres au domaine, rangés dans la colonne JSON `details` : leur
     * schéma sert au formulaire de l'app, à la validation et au back-office.
     *
     * @return list<Field>
     */
    abstract public function attributes(): array;

    /**
     * Des cases à cocher tirées d'une catégorie racine (décision 2026-11-25-cases-par-categories) : nom du champ =>
     * slug de la racine dans la langue par défaut. Ses enfants sont les cases ; l'offre enregistre les ids des cases
     * cochées sous le nom du champ (`"rule_flags": ["3", "5"]`, décision 2026-11-25-categories-slug-traduit).
     *
     * @return array<string, string>
     */
    public function flagGroups(): array
    {
        return [];
    }

    /** Le champ de cases d'un groupe : les enfants de sa racine (id => nom), son nom en libellé, lus à la demande. */
    public function flagField(string $name): Field
    {
        $root = $this->flagGroups()[$name];

        // Calculés à la première lecture : aucune requête au chargement du domaine.
        return Field::checkboxGroup($name)
            ->labelUsing(fn (): string => OfferCategory::rootName($root) ?? $name)
            ->optionsUsing(fn (): array => OfferCategory::childrenOf($root));
    }

    /**
     * Les ids des cases cochées d'une offre pour un groupe, parmi celles qui existent encore.
     *
     * @return list<string>
     */
    public function checkedFlags(?Offer $offer, string $name): array
    {
        $checked = array_map('strval', (array) ($offer?->detail($name) ?? []));

        // Les clés numériques deviennent des entiers en PHP : remises en texte, comme les valeurs enregistrées.
        $existing = array_map('strval', array_keys(OfferCategory::childrenOf($this->flagGroups()[$name])));

        return array_values(array_intersect($existing, $checked));
    }

    /**
     * Les groupes de cases montrés sur la fiche en une ligne (leurs noms à la suite) plutôt qu'une ligne « Oui » par case.
     *
     * @return list<string>
     */
    public function flagsAsList(): array
    {
        return [];
    }

    /** Les slugs des racines de cases, à écarter du choix de la catégorie d'une offre. */
    public function flagRoots(): array
    {
        return array_values($this->flagGroups());
    }

    /**
     * Catégories de départ, en arbre (`children`), créées par le seeder si elles manquent.
     *
     * @return list<array{name: array<string, string>, children?: list<array<string, mixed>>}>
     */
    public function categories(): array
    {
        return [];
    }

    /**
     * Titre d'une offre dans les listes, construit par le domaine (décision
     * 2026-11-18-titre-liste-logement) ; `null` : le titre saisi.
     */
    public function itemTitle(Offer $offer): ?string
    {
        return null;
    }

    /**
     * La ligne sous le titre saisi d'une carte d'offre, en `$locale` (« Location meublée · Studio ·
     * Douala ») : accueil, « Mes logements », « Mes réservations » (décisions
     * 2026-11-21-reservations-ville-ligne-du-type et 2026-11-21-cartes-titre-saisi-ligne-type) ;
     * `null` : celle de `itemTitle()`.
     */
    public function itemTypeLine(Offer $offer, string $locale): ?string
    {
        return null;
    }

    /**
     * Unité du prix d'une offre (« jour », « mois »), affichée après le prix :
     * « 60 000 FCFA / jour » (décision 2026-11-18-prix-par-nuit-ou-mois) ;
     * `null` : aucune.
     */
    public function priceUnit(Offer $offer): ?string
    {
        return null;
    }

    /**
     * L'unité du prix pendant la saisie, quand elle dépend d'un autre champ :
     * `{field, units: valeur => unité, default}` ; `null` : aucune.
     *
     * @return array{field: string, units: array<string, string>, default: string}|null
     */
    public function priceUnitWhen(): ?array
    {
        return null;
    }

    /**
     * Détails d'une offre placés avant le prix dans le sous-titre des listes
     * (« 3 chambres »), dans l'ordre (décision 2026-11-18-unite-prix-chambres).
     *
     * @return list<string>
     */
    public function itemDetails(Offer $offer): array
    {
        return [];
    }

    /**
     * Le prix formaté, suivi de son unité s'il y en a une ; `null` sans prix.
     */
    final public function formattedPrice(Offer $offer, string $locale): ?string
    {
        if ($offer->price === null) {
            return null;
        }

        $price = Number::currency((float) $offer->price, (string) $offer->currency, $locale);
        $unit = $this->priceUnit($offer);
        $note = $this->priceNote($offer);

        return ($unit === null ? $price : $price.' / '.$unit).($note === null ? '' : ' · '.$note);
    }

    /**
     * Ce qu'un membre peut demander sur l'offre : un séjour, une visite, ou rien
     * (`null`, pas de bouton sur la fiche ; décision 2026-11-19-contrat-reservations).
     */
    public function bookingType(Offer $offer): ?BookingTypeEnum
    {
        return null;
    }

    /**
     * Tout ce qu'un membre peut demander sur l'offre, dans l'ordre du choix (décision 2026-12-06-contrat-vente : une
     * visite pour toute offre, un séjour en plus pour une location meublée) ; vide : rien. Par défaut, `bookingType()`.
     *
     * @return list<BookingTypeEnum>
     */
    public function bookingTypes(Offer $offer): array
    {
        $type = $this->bookingType($offer);

        return $type === null ? [] : [$type];
    }

    /**
     * Modules optionnels requis (ex. `Booking`), activés par `project:init`.
     *
     * @return list<string>
     */
    public function modules(): array
    {
        return [];
    }

    /** Le prix est-il demandé ? Obligatoire si `requiresPrice()`. */
    public function hasPrice(): bool
    {
        return true;
    }

    public function requiresPrice(): bool
    {
        return false;
    }

    /** L'offre se situe-t-elle à une adresse du compte ? Obligatoire si `requiresAddress()`. */
    public function hasAddress(): bool
    {
        return false;
    }

    public function requiresAddress(): bool
    {
        return false;
    }

    /** Un seul produit par compte (ex. le profil d'un site de rencontre). */
    public function onePerAccount(): bool
    {
        return false;
    }

    /** Un membre (rôle `member`) publie-t-il ses propres offres depuis l'app ? */
    public function membersCreateOffers(): bool
    {
        return true;
    }

    /**
     * Les caractéristiques en tête de la fiche, dans l'ordre (décision
     * 2026-11-19-fiche-offre-ordre) : noms d'attributs du domaine, `city` (la ville)
     * ou `category_id` (la catégorie). Les autres suivent dans leur ordre habituel.
     * Aucune par défaut.
     *
     * @return list<string>
     */
    public function leadingFacts(): array
    {
        return [];
    }

    /**
     * Les caractéristiques de la fiche, par nom, avant leur mise en ordre : le domaine peut en
     * ajouter, en retirer ou en renommer. Inchangées par défaut.
     *
     * @param  array<string, array{label: string, value: string}>  $facts
     * @return array<string, array{label: string, value: string}>
     */
    public function adjustFacts(Offer $offer, array $facts, string $locale): array
    {
        return $facts;
    }

    /**
     * Les étapes du formulaire de l'app (décision
     * 2026-11-19-contrat-formulaire-etapes-symbole-devise) : titre traduit (ou `null`, sans titre) et noms
     * des champs, attributs du domaine et champs communs (`COMMON_FIELDS`). Aucune
     * par défaut : un formulaire d'un seul tenant.
     *
     * @return list<array{title: string|null, fields: list<string>, visible_when?: list<array{field: string, values: list<string>}>}>
     */
    public function formSteps(): array
    {
        return [];
    }

    /**
     * Les filtres propres au domaine dans la vitrine (décision
     * 2026-11-19-contrat-filtres-vitrine), en champs ; aucun par défaut.
     *
     * @return list<Field>
     */
    public function filters(): array
    {
        return [];
    }

    /**
     * Les filtres du domaine à placer en tête, avant la région (« Louer / Acheter », décision 2026-12-06-contrat-vente) ;
     * aucun par défaut. Ils s'appliquent par `applyFilters()` comme les autres.
     *
     * @return list<Field>
     */
    public function leadingFilters(): array
    {
        return [];
    }

    /**
     * Le filtre du domaine après lequel vient « Prix » (décision 2026-12-06-recherche-prix-apres-salles-de-bain) ;
     * `null` : « Prix » avant les filtres du domaine.
     */
    public function priceFilterAfter(): ?string
    {
        return null;
    }

    /**
     * Restreint `$query` (des offres) aux valeurs de ces filtres, déjà validées.
     *
     * @param  Builder<Offer>  $query
     * @param  array<string, mixed>  $filters
     */
    public function applyFilters(Builder $query, array $filters): void {}

    /**
     * Les filtres de la recherche, déjà choisis, qui gardent les offres du même type que `$offer` (« Voir d'autres annonces »,
     * décision 2026-12-25-autres-annonces-si-l-annonceur-dit-non). Aucun par défaut.
     *
     * @return array<string, list<string>>
     */
    public function sameTypeFilters(Offer $offer): array
    {
        return [];
    }

    /**
     * La recherche, avec ces filtres, ne montre que des offres qui reçoivent des avis : elle se range par score (contrat
     * 2026-12-26-ordre-des-annonces-par-note). Jamais par défaut : par date.
     *
     * @param  array<string, mixed>  $filters
     */
    public function ranksByReviews(array $filters): bool
    {
        return false;
    }

    /**
     * Les types de l'offre (pour la location : type de logement, type de location), en listes
     * déroulantes : les filtres « type » des listes de demandes, appliqués par `applyFilters`
     * (décision 2026-11-21-reservations-filtre-type). Aucun par défaut.
     *
     * @return list<Field>
     */
    public function offerTypeFilters(): array
    {
        return [];
    }

    /**
     * Attributs placés dans l'onglet « Annonce » du back-office, avant la catégorie
     * (décision 2026-11-19-backoffice-loyer-type-annonce). Aucun par défaut : tous
     * vont dans « Caractéristiques ».
     *
     * @return list<string>
     */
    public function listingAttributes(): array
    {
        return [];
    }

    /**
     * Les attributs qui accompagnent le prix dans l'onglet « Prix » du back-office,
     * juste après lui (décision 2026-11-19-onglet-prix) ; aucun par défaut.
     *
     * @return list<string>
     */
    public function priceAttributes(): array
    {
        return [];
    }

    /**
     * Les attributs figés dans une réservation à la demande, même si l'annonce change ensuite : les montants, par défaut.
     *
     * @return list<string>
     */
    public function agreedAttributes(): array
    {
        return $this->priceAttributes();
    }

    /**
     * Attributs qui règlent l'accès à l'offre (« Disponible dès le ») : dans le
     * back-office, ils rejoignent la section « Accès » (décision
     * 2026-11-19-acces-avis-backoffice). Aucun par défaut.
     *
     * @return list<string>
     */
    public function accessAttributes(): array
    {
        return [];
    }

    /**
     * Attributs qui sont des règles du logement (« Arrivée à partir de », « Âge
     * minimum »…), décision 2026-11-19-contrat-regles-informations : la fiche les
     * sert à part (`rules`), le back-office les range dans l'onglet « Règles ».
     * Aucun par défaut.
     *
     * @return list<string>
     */
    public function ruleAttributes(): array
    {
        return [];
    }

    /**
     * Noms des attributs.
     *
     * @return list<string>
     */
    final public function attributeNames(): array
    {
        return array_map(fn (Field $field): string => $field->name, $this->attributes());
    }

    /**
     * Les attributs, tels qu'on les saisit : un montant prend le symbole de la
     * devise `$currency` (code ISO), s'il est connu. Les coordonnées ne sont plus
     * refusées (décision 2026-11-19-modele-proprietaire-payant).
     *
     * @return list<Field>
     */
    final public function inputAttributes(?string $currency = null): array
    {
        $symbol = Currency::symbol($currency);

        return array_map(
            fn (Field $field): Field => $field->inCurrency($symbol),
            $this->attributes(),
        );
    }
}
