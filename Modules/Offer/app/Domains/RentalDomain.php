<?php

namespace Modules\Offer\Domains;

use Bza\Form\Support\Field;
use Bza\Form\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Enums\RentalTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferCategory;
use Modules\Offer\Rules\NotBelowWeeklyDiscount;
use Modules\Offer\Services\OfferAvailability;

/**
 * Location de logements, meublés ou non (décision 2026-11-18-offres-et-domaines) :
 * le prix est le loyer, par jour pour un meublé, par mois sinon (décision
 * 2026-11-18-prix-par-nuit-ou-mois) ; l'adresse est obligatoire.
 */
class RentalDomain extends Domain
{
    public const PROPERTY_TYPES = ['apartment', 'house', 'studio', 'room', 'land'];

    /** Un terrain (décision 2026-12-06-contrat-vente) : à louer (longue durée seulement) ou à vendre ; sa surface seule. */
    public const LAND = 'land';

    public static function key(): string
    {
        return 'rental';
    }

    public function label(): string
    {
        return __('offer::rental.singular');
    }

    public function pluralLabel(): string
    {
        return __('offer::rental.plural');
    }

    public function mineLabel(): string
    {
        return __('offer::rental.mine');
    }

    public function addLabel(): string
    {
        return __('offer::rental.add');
    }

    /** « Ajouter une annonce » (« formulaire ajouter une annonce titre: ajouter une annonce », décision 2026-12-19-titre-ajouter-une-annonce). */
    public function createTitle(): string
    {
        return $this->addLabel();
    }

    public function requestLabel(): string
    {
        return __('offer::rental.request');
    }

    public function priceLabel(): string
    {
        return __('offer::rental.price');
    }

    /** « Prix de vente » pour une vente, « Loyer » sinon (décision 2026-12-06-contrat-vente). */
    public function priceLabelFor(Offer $offer): string
    {
        return $this->isSale($offer) ? (string) __('offer::rental.sale_price') : $this->priceLabel();
    }

    /** « Négociable » après le prix d'une vente qui l'est (décision 2026-12-06-contrat-vente). */
    public function priceNote(Offer $offer): ?string
    {
        return $this->isSale($offer) && filter_var($offer->detail('negotiable'), FILTER_VALIDATE_BOOL) ? (string) __('offer::rental.negotiable') : null;
    }

    public function priceConditions(): ?array
    {
        // La vente, une valeur du type d'offre (décision 2026-12-06-vente-type-offre).
        return [
            'rent' => ['field' => 'rental_type', 'values' => RentalTypeEnum::rentValues()],
            'sale' => ['field' => 'rental_type', 'values' => [RentalTypeEnum::SALE->value]],
        ];
    }

    public function salePriceLabel(): ?string
    {
        return (string) __('offer::rental.sale_price');
    }

    public function valuesOncePublished(Offer $offer): array
    {
        // Le même nombre sert de loyer et de prix de vente : une offre publiée ne passe plus de la location à la vente
        // ni l'inverse ; une location peut encore changer de type (décision 2026-12-06-vente-type-offre).
        return ['rental_type' => $this->isSale($offer) ? [RentalTypeEnum::SALE->value] : RentalTypeEnum::rentValues()];
    }

    /** Le bien et la transaction, choisis à la création (décision 2026-12-19-bien-et-transaction-fixes). */
    public function fixedOnEdit(): array
    {
        return ['property_type', 'rental_type'];
    }

    public function isSale(Offer $offer): bool
    {
        return RentalTypeEnum::of($offer)?->isSale() === true;
    }

    public function hasRules(Offer $offer): bool
    {
        // Ni une vente, ni un terrain (décisions 2026-12-06-vente-sans-regles et 2026-12-06-terrain-sans-regles).
        return ! $this->isSale($offer) && $offer->detail('property_type') !== self::LAND;
    }

    /**
     * « Studio · meublé · Douala » : le type, « meublé » accordé s'il l'est, la
     * ville s'il y en a une, séparés par « · », comme les détails (décisions
     * 2026-11-18-titre-liste-logement et 2026-11-19-titre-separateur-point).
     */
    public function itemTitle(Offer $offer): ?string
    {
        $type = (string) $offer->detail('property_type');

        if (! in_array($type, self::PROPERTY_TYPES, true)) {
            return null;
        }

        return implode(' · ', array_filter([
            __('offer::rental.property_types.'.$type),
            ! $this->isSale($offer) && RentalTypeEnum::of($offer)?->isFurnished() ? __('offer::rental.furnished_words.'.$type) : null,
            $offer->address?->city,
        ]));
    }

    /**
     * Type de location, type de logement et ville : « Location meublée · Studio · Douala » (décision
     * 2026-11-21-reservations-ville-ligne-du-type).
     */
    public function itemTypeLine(Offer $offer, string $locale): ?string
    {
        $type = (string) $offer->detail('property_type');
        // Une vente : « Vente », son type d'offre (décisions 2026-12-06-titre-compose-vente et 2026-12-06-vente-type-offre).
        $rental = RentalTypeEnum::of($offer);

        if (! in_array($type, self::PROPERTY_TYPES, true) && $rental === null) {
            return null;
        }

        return implode(' · ', array_filter([
            $rental === null ? null : __('offer::rental.rental_types.'.$rental->value, [], $locale),
            in_array($type, self::PROPERTY_TYPES, true) ? __('offer::rental.property_types.'.$type, [], $locale) : null,
            $offer->address?->city,
        ]));
    }

    /**
     * Meublé : au jour ; sinon au mois (décisions 2026-11-18-prix-par-nuit-ou-mois
     * et 2026-11-18-prix-meuble-par-jour).
     */
    public function priceUnit(Offer $offer): ?string
    {
        // Une vente : un prix total, sans unité (décision 2026-12-06-contrat-vente).
        if ($this->isSale($offer)) {
            return null;
        }

        return __('offer::rental.price_units.'.(RentalTypeEnum::of($offer)?->isFurnished() ? 'day' : 'month'));
    }

    /**
     * Pendant la saisie : « / jour » pour une location meublée, « / mois » sinon.
     */
    public function priceUnitWhen(): ?array
    {
        return [
            'field' => 'rental_type',
            'units' => [
                RentalTypeEnum::FURNISHED->value => __('offer::rental.price_units.day'),
                RentalTypeEnum::LONG_TERM->value => __('offer::rental.price_units.month'),
                RentalTypeEnum::SHARED->value => __('offer::rental.price_units.month'),
            ],
            'default' => __('offer::rental.price_units.month'),
        ];
    }

    /**
     * Les cases de départ, sous deux catégories racines au même niveau, « Règles » et « Équipements » (décision
     * 2026-11-25-cases-par-categories) : les clés de leurs libellés ; leurs slugs sont tirés des noms (décision
     * 2026-11-25-categories-slug-traduit). Les anciens équipements en tête des « Équipements » (décision 2026-11-25-equipements-en-categories) ;
     * les libellés des « Équipements » sont dans `offer::rental.amenities`, ceux des « Règles » dans `offer::rental.rules`.
     */
    public const FLAG_TREE = [
        'rules' => ['pets', 'smoking', 'parties'],
        // Sans « Forage » : « Réserve d'eau / forage » le couvre (décision 2026-11-25-forage-en-double).
        // « Parking gratuit » juste après « Parking » (décision 2026-11-26-parking-gratuit).
        'features' => ['wifi', 'parking', 'free_parking', 'air_conditioning', 'hot_water', 'water_tank', 'security', 'equipped_kitchen', 'washing_machine', 'iron', 'tv', 'balcony', 'pool', 'cameras', 'generator'],
    ];

    /** La clé de traduction du nom d'une case de départ. */
    public static function flagLabelKey(string $root, string $key): string
    {
        return match (true) {
            $root === 'rules' => 'offer::rental.rules.'.$key,
            in_array($key, self::FLAG_TREE['features'], true) => 'offer::rental.amenities.'.$key,
            default => 'offer::rental.'.$key,
        };
    }

    /**
     * Les ids des cases de départ `$keys` d'un groupe (`rule_flags`, `feature_flags`), retrouvées par leur nom dans la
     * langue par défaut ; une case absente est ignorée. Pour les données de démonstration.
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    public function flagIds(string $field, array $keys): array
    {
        $root = $field === 'rule_flags' ? 'rules' : 'features';
        $byName = array_flip(OfferCategory::childrenOf($this->flagGroups()[$field]));

        return array_values(array_filter(array_map(fn (string $key): ?string => isset($byName[$name = (string) __(self::flagLabelKey($root, $key), [], Locales::default())]) ? (string) $byName[$name] : null, $keys)));
    }

    /** Les « Équipements » sur la fiche : une ligne, leurs noms à la suite, comme avant (décision 2026-11-25-equipements-en-categories). */
    public function flagsAsList(): array
    {
        return ['feature_flags'];
    }

    /** Documents qu'un propriétaire peut demander (décision 2026-11-19-contrat-regles-informations). */
    public const DOCUMENTS = ['id_card', 'passport', 'residence_permit', 'proof_of_income', 'guarantor', 'deposit'];

    public function flagGroups(): array
    {
        // Les racines par leur slug dans la langue par défaut (« regles », « equipements »).
        return [
            'rule_flags' => Str::slug(__('offer::rental.flag_roots.rules', [], Locales::default())),
            'feature_flags' => Str::slug(__('offer::rental.flag_roots.features', [], Locales::default())),
        ];
    }

    /**
     * « Règles » et « Équipements », deux racines au même niveau, et leurs cases (décision 2026-11-25-cases-par-categories) ; le seeder les crée si
     * elles manquent, le back-office les gère ensuite.
     */
    public function categories(): array
    {
        $names = fn (string $key): array => collect(Locales::values())->mapWithKeys(fn (string $locale): array => [$locale => (string) __($key, [], $locale)])->all();
        $label = fn (string $root, string $key): string => self::flagLabelKey($root, $key);

        // Les slugs sont tirés des noms, dans chaque langue ; le seeder retrouve une catégorie par son nom.
        return collect(self::FLAG_TREE)->map(fn (array $children, string $root): array => [
            'name' => $names('offer::rental.flag_roots.'.$root),
            'children' => array_map(fn (string $key): array => ['name' => $names($label($root, $key))], $children),
        ])->values()->all();
    }

    public function attributes(): array
    {
        return [
            Field::select('property_type')
                ->label(__('offer::rental.property_type'))
                ->options(collect(self::PROPERTY_TYPES)->mapWithKeys(fn (string $type): array => [$type => __('offer::rental.property_types.'.$type)])->all())
                ->required(),
            // Le type d'offre, obligatoire : il remplace « Meublé » (décision 2026-11-20-contrat-type-de-location) ; « Vente »
            // en est une valeur, tout ce qui suit en dépend (décision 2026-12-06-vente-type-offre). Un terrain : longue durée
            // ou vente (décision 2026-12-06-contrat-vente).
            Field::select('rental_type')
                ->label(__('offer::rental.rental_type'))
                ->dependsOn('property_type')
                ->options(self::rentalTypeOptions())
                ->required(),
            // Facultatives (décision 2026-11-19-charges-meuble-surface-facultative).
            Field::number('surface')
                ->label(__('offer::rental.surface'))
                ->suffix('m²')
                // Obligatoire pour un terrain, sa seule caractéristique (décision 2026-12-06-terrain-surface-titre-obligatoires).
                ->requiredWhen('property_type', self::LAND)
                ->rules(['min:1', 'max:10000']),
            // Un terrain n'a ni pièces, ni chambres, ni salles de bain, ni équipements (décision 2026-12-06-contrat-vente).
            Field::number('rooms')
                ->label(__('offer::rental.rooms'))
                ->help(__('offer::rental.rooms_help'))
                ->visibleWhen('property_type', self::buildingTypes())
                ->rules(['min:1', 'max:50']),
            // Obligatoire (décision 2026-11-20-chambres-obligatoires) : 0 pour un studio.
            Field::number('bedrooms')
                ->label(__('offer::rental.bedrooms'))
                ->required()
                ->visibleWhen('property_type', self::buildingTypes())
                ->rules(['integer', 'min:0', 'max:50']),
            // Le nombre de voyageurs que loge un meublé, facultatif : « Réserver » refuse au-delà (contrat
            // 2026-12-28-maximum-de-voyageurs).
            Field::number('max_guests')
                ->label(__('offer::rental.max_guests'))
                ->help(__('offer::rental.max_guests_help'))
                ->visibleWhen('rental_type', RentalTypeEnum::FURNISHED->value)
                ->rules(['integer', 'min:1', 'max:'.Booking::MAX_GUESTS]),
            // Facultatif (décision 2026-11-21-salles-de-bain).
            Field::number('bathrooms')
                ->label(__('offer::rental.bathrooms'))
                ->visibleWhen('property_type', self::buildingTypes())
                ->rules(['integer', 'min:0', 'max:20']),
            // Comme les salles de bain : facultatif, pas pour un terrain (décision 2026-12-18-cuisines).
            Field::number('kitchens')
                ->label(__('offer::rental.kitchens'))
                ->visibleWhen('property_type', self::buildingTypes())
                ->rules(['integer', 'min:0', 'max:20']),
            // Les cases de « Équipements » : wifi, parking… caméras, forage, groupe électrogène (décision 2026-11-25-equipements-en-categories).
            $this->flagField('feature_flags')->visibleWhen('property_type', self::buildingTypes()),
            // Un terrain à vendre : son titre foncier, oui ou non (décision 2026-12-06-contrat-vente).
            Field::select('land_title')
                ->label(__('offer::rental.land_title'))
                ->options(['yes' => __('offer::rental.yes'), 'no' => __('offer::rental.no')])
                // Obligatoire (décision 2026-12-06-terrain-surface-titre-obligatoires) : seulement quand il est montré.
                ->required()
                ->visibleWhen('rental_type', RentalTypeEnum::SALE->value)
                ->alsoVisibleWhen('property_type', self::LAND),
            // Une vente : son prix se discute-t-il ? (décision 2026-12-06-contrat-vente).
            Field::switch('negotiable')
                ->label(__('offer::rental.negotiable'))
                ->visibleWhen('rental_type', RentalTypeEnum::SALE->value),
            // Pas pour un meublé, qui se réserve par dates (décision 2026-11-20-disponibilite-sans-meuble).
            Field::date('available_from')
                ->label(__('offer::rental.available_from'))
                ->visibleWhen('rental_type', RentalTypeEnum::unfurnishedValues()),
            Field::number('charges')
                ->label(__('offer::rental.charges'))
                ->help(__('offer::rental.charges_help'))
                // Un montant mensuel : « FCFA / mois », la devise venant de qui l'affiche.
                ->money(__('offer::rental.price_units.month'))
                // Un meublé se loue charges comprises : pas de charges.
                ->visibleWhen('rental_type', RentalTypeEnum::unfurnishedValues())
                // Le maximum du loyer (décision 2027-01-02-saisie-d-une-annonce).
                ->rules(['min:0', 'max:100000000']),
            // La caution et l'avance de loyer, en mois, pour une location non meublée, facultatives
            // (décision 2026-11-20-caution-avance-loyer).
            Field::number('deposit_months')
                ->label(__('offer::rental.deposit_months'))
                ->suffix(__('offer::rental.months'))
                ->visibleWhen('rental_type', RentalTypeEnum::unfurnishedValues())
                ->rules(['integer', 'min:0', 'max:24']),
            Field::number('advance_months')
                ->label(__('offer::rental.advance_months'))
                ->suffix(__('offer::rental.months'))
                ->visibleWhen('rental_type', RentalTypeEnum::unfurnishedValues())
                ->rules(['integer', 'min:0', 'max:24']),
            // La caution d'un meublé : un montant, pas un nombre de mois (décision 2026-11-20-caution-meuble).
            Field::number('deposit')
                ->label(__('offer::rental.deposit'))
                ->money()
                ->visibleWhen('rental_type', RentalTypeEnum::FURNISHED->value)
                ->rules(['integer', 'min:0', 'max:100000000']),
            // La durée minimum d'un séjour meublé, en jours, facultative (décision
            // 2026-12-11-duree-minimum-et-prevenance) : appliqués à « Réserver ».
            Field::number('min_days')
                ->label(__('offer::rental.min_days'))
                ->help(__('offer::rental.min_days_help'))
                ->suffix(__('offer::rental.days'))
                ->visibleWhen('rental_type', RentalTypeEnum::FURNISHED->value)
                ->rules(['integer', 'min:1', 'max:'.Booking::MAX_DAYS]),
            // La règle d'annulation d'un séjour meublé, obligatoire (décision 2026-12-25-regle-d-annulation-en-jours) : combien de jours
            // avant l'arrivée le client peut encore annuler ; 1 : jusqu'à la veille.
            Field::number('cancel_days')
                ->label(__('offer::rental.cancel_days'))
                ->help(__('offer::rental.cancel_days_help'))
                ->suffix(__('offer::rental.days'))
                ->visibleWhen('rental_type', RentalTypeEnum::FURNISHED->value)
                ->required()
                ->default(Offer::CANCEL_DAYS_DEFAULT)
                ->rules(['integer', 'min:1', 'max:'.Offer::CANCEL_DAYS_MAX]),
            // Les réductions d'un séjour meublé à la semaine (7 jours et plus) et au mois (28 jours et plus), en pour cent,
            // facultatives (décision 2026-12-11-reductions-semaine-mois).
            Field::number('weekly_discount')
                ->label(__('offer::rental.weekly_discount'))
                ->help(__('offer::rental.weekly_discount_help'))
                ->suffix('%')
                ->visibleWhen('rental_type', RentalTypeEnum::FURNISHED->value)
                ->rules(['integer', 'min:0', 'max:90']),
            Field::number('monthly_discount')
                ->label(__('offer::rental.monthly_discount'))
                ->help(__('offer::rental.monthly_discount_help'))
                ->suffix('%')
                ->visibleWhen('rental_type', RentalTypeEnum::FURNISHED->value)
                ->rules(['integer', 'min:0', 'max:90', new NotBelowWeeklyDiscount]),
            // Règles, toutes facultatives (décision 2026-11-19-contrat-regles-informations). Pas d'âge
            // minimum propre à l'offre : celui de l'application vaut pour toutes (décision
            // 2026-11-19-age-minimum-de-l-app).
            // Les heures d'arrivée et de départ d'un meublé, de retour (décision 2026-11-20-heures-arrivee-depart) :
            // elles datent l'arrivée et le départ d'une demande.
            Field::select('check_in_from')
                ->label(__('offer::rental.rules.check_in_from'))
                ->options($this->hourOptions())
                ->visibleWhen('rental_type', RentalTypeEnum::FURNISHED->value),
            Field::select('check_out_until')
                ->label(__('offer::rental.rules.check_out_until'))
                ->options($this->hourOptions())
                ->visibleWhen('rental_type', RentalTypeEnum::FURNISHED->value),
            // Les instructions d'arrivée (accès, clés, digicode), privées : montrées au client sur la page de sa réservation
            // une fois acceptée, jamais sur la fiche (décision 2026-12-10-instructions-d-arrivee).
            Field::textarea('arrival_instructions')
                ->label(__('offer::rental.arrival_instructions'))
                ->help(__('offer::rental.arrival_instructions_help'))
                ->maxLength(2000)
                ->visibleWhen('rental_type', RentalTypeEnum::rentValues())
                ->alsoVisibleWhen('property_type', self::buildingTypes()),
            // Les cases de « Règles » : animaux, fumeurs, fêtes (décision 2026-11-25-cases-par-categories).
            // Ni pour une vente, ni pour un terrain (décision 2026-12-06-terrain-sans-regles).
            $this->flagField('rule_flags')->visibleWhen('rental_type', RentalTypeEnum::rentValues())->alsoVisibleWhen('property_type', self::buildingTypes()),
            // Les documents en dernier (décision 2026-11-19-documents-en-dernier), en cases dans un cadre comme
            // « Règles » (décision 2026-12-01-documents-en-cases).
            Field::checkboxGroup('documents')
                ->label(__('offer::rental.rules.documents'))
                ->visibleWhen('rental_type', RentalTypeEnum::rentValues())
                ->alsoVisibleWhen('property_type', self::buildingTypes())
                ->options(collect(self::DOCUMENTS)->mapWithKeys(fn (string $document): array => [$document => __('offer::rental.rules.document_options.'.$document)])->all()),
        ];
    }

    /**
     * Les choix de « Transaction » et les biens de chacun : la location et la vente pour tout bien, la location meublée et
     * la colocation pour un bien bâti (décision 2026-12-06-contrat-vente).
     *
     * @return array<string, array{label: string, parent: list<string>}>
     */
    private static function rentalTypeOptions(): array
    {
        return collect(RentalTypeEnum::cases())->mapWithKeys(fn (RentalTypeEnum $type): array => [$type->value => [
            'label' => $type->label(),
            'parent' => in_array($type, [RentalTypeEnum::LONG_TERM, RentalTypeEnum::SALE], true) ? self::PROPERTY_TYPES : self::buildingTypes(),
        ]])->all();
    }

    /**
     * Les types de bien bâtis : tous sauf le terrain.
     *
     * @return list<string>
     */
    public static function buildingTypes(): array
    {
        return array_values(array_diff(self::PROPERTY_TYPES, [self::LAND]));
    }

    /**
     * Les règles, à part sur la fiche et dans l'onglet « Règles » du back-office.
     */
    public function ruleAttributes(): array
    {
        return ['check_in_from', 'check_out_until', 'rule_flags', 'documents'];
    }

    /**
     * « 06:00 », « 06:30 »… « 23:00 » : les heures d'arrivée et de départ proposées.
     *
     * @return array<string, string>
     */
    private function hourOptions(): array
    {
        $hours = [];
        for ($minutes = 6 * 60; $minutes <= 23 * 60; $minutes += 30) {
            $time = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
            $hours[$time] = $time;
        }

        return $hours;
    }

    /**
     * Cinq étapes dans l'app (décisions 2026-11-19-etapes-formulaire-ordre-final et 2026-11-19-contrat-champ-upload-photos) :
     * la présentation (type, meublé, catégorie, titre, description), les
     * caractéristiques, le prix et la disponibilité (avec le statut), l'adresse, puis les photos.
     */
    /**
     * Les montants vides ou nuls (charges, caution, avance) ne s'affichent pas ; une location non
     * meublée affiche son loyer mensuel après les charges, « (sans charges) » s'il y en a
     * (décision 2026-11-20-fiche-loyer-caution) ; un meublé, son prix par jour avant sa caution
     * (décision 2026-11-20-fiche-prix-par-jour).
     */
    public function adjustFacts(Offer $offer, array $facts, string $locale): array
    {
        // Le type de logement et le type de location sont dans le titre composé, sous le titre : plus dans les
        // caractéristiques (décision 2026-11-22-fiche-sections-ordre).
        unset($facts['property_type'], $facts['rental_type']);
        // Privées : sur la page de la réservation acceptée seulement (décision 2026-12-10-instructions-d-arrivee).
        unset($facts['arrival_instructions']);
        // « Négociable » suit le prix (décision 2026-12-06-contrat-vente).
        unset($facts['negotiable']);

        // La caution d'un meublé, elle, s'affiche toujours, 0 sans montant (décision 2026-11-20-caution-meuble-toujours).
        // Sans durée minimum (1 jour) : rien à dire (décision 2026-12-11-duree-minimum-et-prevenance).
        foreach (['charges', 'deposit_months', 'advance_months', 'weekly_discount', 'monthly_discount'] as $name) {
            if (! is_numeric($value = $offer->detail($name)) || (float) $value <= 0) {
                unset($facts[$name]);
            }
        }
        if (! is_numeric($value = $offer->detail('min_days')) || (int) $value <= 1) {
            unset($facts['min_days']);
        }
        // « 1 jour », « 3 jours » : au singulier comme au pluriel.
        if (isset($facts['min_days'])) {
            $facts['min_days']['value'] = trans_choice('offer::rental.days_count', (int) $offer->detail('min_days'), ['count' => (int) $offer->detail('min_days')], $locale);
        }
        // La règle d'annulation d'un meublé, toujours dite, même par défaut (décision 2026-12-25-regle-d-annulation-en-jours).
        if (RentalTypeEnum::of($offer)?->isFurnished()) {
            $cancelDays = $offer->cancelDays();
            $facts['cancel_days'] = ['label' => (string) __('offer::rental.cancel_days'), 'value' => trans_choice('offer::rental.cancel_days_value', $cancelDays, ['count' => $cancelDays], $locale)];
        }

        // « Disponible : Maintenant » une fois la date arrivée (décision 2027-01-02-saisie-d-une-annonce).
        if (isset($facts['available_from'])) {
            $facts['available_from'] = self::availability((string) $offer->detail('available_from'), $offer->localToday(), $locale);
        }

        if ($offer->price === null) {
            return $facts;
        }

        $money = Number::currency((float) $offer->price, (string) $offer->currency, $locale);
        // Une vente : « Prix de vente », à la fin, avec « Négociable » s'il l'est (décision 2026-12-06-contrat-vente).
        if ($this->isSale($offer)) {
            return [...$facts, 'sale_price' => ['label' => $this->priceLabelFor($offer), 'value' => (string) $this->formattedPrice($offer, $locale)]];
        }
        $keys = array_keys($facts);
        // La place du premier de ces noms parmi les caractéristiques, `null` si aucun.
        $position = function (string ...$names) use ($keys): ?int {
            foreach ($names as $name) {
                if (($index = array_search($name, $keys, true)) !== false) {
                    return $index;
                }
            }

            return null;
        };

        if (RentalTypeEnum::of($offer)?->isFurnished()) {
            // Un meublé : « Prix par jour » puis sa caution, toujours, à la fin (décisions
            // 2026-11-20-fiche-prix-par-jour et 2026-11-20-caution-meuble-toujours).
            $deposit = is_numeric($value = $offer->detail('deposit')) ? (float) $value : 0.0;
            unset($facts['deposit']);

            return [
                ...$facts,
                'rent' => ['label' => (string) __('offer::booking.lines.price_per', ['unit' => (string) $this->priceUnit($offer)]), 'value' => $money],
                'deposit' => ['label' => (string) __('offer::rental.deposit'), 'value' => Number::currency($deposit, (string) $offer->currency, $locale)],
            ];
        }

        $rent = ['label' => (string) __(isset($facts['charges']) ? 'offer::booking.lines.rent_net' : 'offer::booking.lines.rent'), 'value' => $money];
        // Après les charges, sinon avant la caution et l'avance, sinon à la fin.
        $at = isset($facts['charges']) ? array_search('charges', $keys, true) + 1 : ($position('deposit_months', 'advance_months') ?? count($keys));

        return [...array_slice($facts, 0, $at, true), 'rent' => $rent, ...array_slice($facts, $at, null, true)];
    }

    /**
     * Quand le logement est libre : « Disponible dès le 1 mars 2027 », puis « Disponible : Maintenant » à partir de ce jour dans son pays.
     *
     * @return array{label: string, value: string}
     */
    public static function availability(string $date, Carbon $today, string $locale): array
    {
        $day = Carbon::parse($date)->startOfDay();

        return $day->toDateString() <= $today->toDateString()
            ? ['label' => (string) __('offer::rental.available', [], $locale), 'value' => (string) __('offer::rental.available_now', [], $locale)]
            : ['label' => (string) __('offer::rental.available_from', [], $locale), 'value' => $day->locale($locale)->isoFormat('ll')];
    }

    /**
     * Type, meublé, catégorie en tête de la fiche (décisions 2026-11-19-fiche-offre-ordre
     * et 2026-11-19-fiche-sans-ville).
     */
    public function leadingFacts(): array
    {
        return ['category_id'];
    }

    /** Le nombre de photos et la longueur de description d'une annonce complète (décision 2026-12-11-qualite-de-l-annonce). */
    public const QUALITY_PHOTOS = 5;

    public const QUALITY_DESCRIPTION = 150;

    /**
     * Au moins 5 photos, une description de 150 caractères, l'adresse ; pour un bien bâti, la surface et les équipements
     * (décision 2026-12-11-qualite-de-l-annonce).
     */
    public function qualityChecks(Offer $offer, string $locale): array
    {
        $photos = $offer->getMedia(Offer::PHOTOS)->count();
        $building = in_array($this->detailValues($offer)['property_type'] ?? null, self::buildingTypes(), true);
        $check = fn (string $field, bool $ok, string $missing): array => ['field' => $field, 'ok' => $ok, 'missing' => $missing];

        return array_values(array_filter([
            $check('photos', $photos >= self::QUALITY_PHOTOS, trans_choice('offer::offer.quality.photos', max(1, self::QUALITY_PHOTOS - $photos), ['count' => max(1, self::QUALITY_PHOTOS - $photos)], $locale)),
            $check('description', mb_strlen(trim((string) $offer->getTranslation('description', $locale))) >= self::QUALITY_DESCRIPTION, (string) __('offer::offer.quality.description', ['count' => self::QUALITY_DESCRIPTION], $locale)),
            $building ? $check('surface', filled($offer->detail('surface')), (string) __('offer::offer.quality.surface', [], $locale)) : null,
            $building ? $check('feature_flags', $this->checkedFlags($offer, 'feature_flags') !== [], (string) __('offer::offer.quality.features', [], $locale)) : null,
            $check('street', filled($offer->address?->street), (string) __('offer::offer.quality.address', [], $locale)),
        ]));
    }

    public function formSteps(): array
    {
        return [
            // « Présentation » (décision 2026-11-19-etape-1-presentation).
            ['title' => __('offer::rental.steps.presentation'), 'fields' => ['property_type', 'rental_type', 'category_id', 'title', 'description']],
            ['title' => __('offer::rental.steps.features'), 'fields' => ['surface', 'rooms', 'bedrooms', 'max_guests', 'bathrooms', 'kitchens', 'feature_flags', 'land_title']],
            // Louer : « Prix et disponibilité » ; vendre : « Prix », le prix de vente et « Négociable » (décision
            // 2026-12-06-contrat-vente). Le statut dans les deux, une seule visible à la fois.
            ['title' => __('offer::rental.steps.price'), 'fields' => ['price', 'charges', 'deposit_months', 'advance_months', 'deposit', 'weekly_discount', 'monthly_discount', 'min_days', 'cancel_days', 'available_from', 'show_taken_dates', 'status'], 'visible_when' => [['field' => 'rental_type', 'values' => RentalTypeEnum::rentValues()]]],
            ['title' => __('offer::rental.steps.sale_price'), 'fields' => ['sale_price', 'negotiable', 'status'], 'visible_when' => [['field' => 'rental_type', 'values' => [RentalTypeEnum::SALE->value]]]],
            // « Règles » (décisions 2026-11-19-contrat-regles-informations et 2026-11-19-etape-informations) : pas pour
            // une vente (décision 2026-12-06-contrat-vente).
            // Ni pour un terrain (décision 2026-12-06-terrain-sans-regles).
            ['title' => __('offer::rental.steps.rules'), 'fields' => $this->ruleAttributes(), 'visible_when' => [['field' => 'rental_type', 'values' => RentalTypeEnum::rentValues()], ['field' => 'property_type', 'values' => self::buildingTypes()]]],
            // Les blocs d'informations, à part (décision 2026-11-19-etape-informations).
            ['title' => __('offer::rental.steps.informations'), 'fields' => ['informations']],
            ['title' => __('offer::rental.steps.place'), 'fields' => ['street', 'zip', 'region', 'city', 'indication', 'arrival_instructions', 'address_visibility', 'phone']],
            // Les photos en dernier (décision 2026-11-19-contrat-champ-upload-photos).
            ['title' => __('offer::rental.steps.photos'), 'fields' => ['photos']],
        ];
    }

    /**
     * Type (plusieurs), meublé, chambres au moins, disponible dès le (décision
     * 2026-11-19-contrat-filtres-vitrine).
     */
    public function filters(): array
    {
        return [
            // Le type de logement en puces, comme les équipements et les règles (décision 2026-11-26-filtres-en-puces).
            Field::chips('property_type')
                ->label(__('offer::rental.property_type'))
                ->options(collect(self::PROPERTY_TYPES)->mapWithKeys(fn (string $type): array => [$type => __('offer::rental.property_types.'.$type)])->all()),
            // Le type de location en puces aussi, plusieurs à la fois (décision 2026-11-26-filtres-en-puces).
            Field::chips('rental_type')
                ->label(__('offer::rental.rental_type'))
                // « Vente » parmi eux (décision 2026-12-06-vente-type-offre) ; selon les biens cochés, comme le formulaire de
                // l'offre : un terrain, location ou vente ; aucun bien coché, tous (décision
                // 2026-12-06-filtres-comme-le-formulaire).
                ->dependsOn('property_type')
                ->options(self::rentalTypeOptions()),
            // Juste sous le type de location, dont il dépend (décision 2026-11-27-filtre-des-le-sous-type). Pas pour la
            // location meublée, qui se réserve par dates : visible seulement une location ou une colocation
            // choisie, plus sans type de location (décision 2026-11-27-filtre-des-le-location) ; plusieurs types choisis,
            // tous non meublés (décision 2026-11-26-filtres-en-puces).
            Field::date('available_from')
                ->label(__('offer::rental.filters.available_from'))
                ->help(__('offer::rental.filters.available_from_help'))
                ->visibleWhen('rental_type', RentalTypeEnum::unfurnishedValues()),
            ...$this->stayFilters(),
            // Chambres et salles de bain en puces : les nombres choisis, le dernier « et plus » (décision
            // 2026-11-26-filtres-en-puces, remplace « au moins » de la décision 2026-11-21-salles-de-bain).
            // Pas pour un terrain seul : ni chambres, ni salles de bain, ni équipements, ni règles (décision
            // 2026-12-06-filtres-selon-bien-transaction) ; visibles sans bien choisi.
            Field::chips('bedrooms')
                ->label(__('offer::rental.filters.bedrooms'))
                ->options(self::countOptions(self::BEDROOMS_FILTER_MAX))
                ->visibleWhen('property_type', self::buildingFilterValues()),
            Field::chips('bathrooms')
                ->label(__('offer::rental.filters.bathrooms'))
                ->options(self::countOptions(self::BATHROOMS_FILTER_MAX))
                ->visibleWhen('property_type', self::buildingFilterValues()),
            // Les « Équipements » cherchés, par id de case (décision 2026-11-25-equipements-en-categories), en puces (décision
            // 2026-11-26-filtres-en-puces).
            Field::chips('feature_flags')
                ->label(__('offer::rental.amenities_label'))
                ->help(__('offer::rental.filters.amenities_help'))
                ->optionsUsing(fn (): array => OfferCategory::childrenOf($this->flagGroups()['feature_flags']))
                ->visibleWhen('property_type', self::buildingFilterValues()),
            // Les « Règles » cherchées, en puces comme les équipements : chaque règle choisie doit être cochée (décision
            // 2026-11-26-filtres-en-puces, remplace un Oui / Non par règle). Une case ajoutée au back-office a sa puce.
            Field::chips('rule_flags')
                ->label(__('offer::rental.flag_roots.rules'))
                ->help(__('offer::rental.filters.rules_help'))
                ->optionsUsing(fn (): array => OfferCategory::childrenOf($this->flagGroups()['rule_flags']))
                // Ni pour un terrain seul, ni pour une vente seule (décision 2026-12-06-filtres-selon-bien-transaction).
                ->visibleWhen('property_type', self::buildingFilterValues())
                ->alsoVisibleWhen('rental_type', [...RentalTypeEnum::rentValues(), '']),
        ];
    }

    /**
     * « Arrivée » et « Départ », à la place de « Libre le » pour la location meublée choisie seule (contrat
     * 2026-12-28-recherche-par-dates) : de demain, dans le pays courant, à `Booking::MAX_DAYS` jours, comme « Réserver ».
     *
     * @return list<Field>
     */
    private function stayFilters(): array
    {
        $today = CurrentCountry::require()->today();
        $first = $today->copy()->addDay();
        $latest = $today->copy()->addDays(Booking::MAX_DAYS)->toDateString();

        return [
            Field::date('check_in')
                ->label(__('offer::rental.filters.check_in'))
                ->visibleWhen('rental_type', RentalTypeEnum::FURNISHED->value)
                ->dateRange($first->toDateString(), $latest)
                ->calendar([])
                ->rules(['date', 'after_or_equal:'.$first->toDateString(), 'before_or_equal:'.$latest]),
            Field::date('check_out')
                ->label(__('offer::rental.filters.check_out'))
                ->help(__('offer::rental.filters.check_out_help'))
                ->visibleWhen('rental_type', RentalTypeEnum::FURNISHED->value)
                ->dateRange($first->copy()->addDay()->toDateString(), $latest)
                ->calendar([], after: 'check_in')
                ->rules(['date', 'after:check_in', 'before_or_equal:'.$latest]),
        ];
    }

    /**
     * Les offres qu'on peut demander du `$in` au `$out` : libres, et leur durée minimum respectée (contrat
     * 2026-12-28-recherche-par-dates).
     *
     * @param  Builder<Offer>  $query
     */
    private function filterStay(Builder $query, Carbon $in, Carbon $out): void
    {
        app(OfferAvailability::class)->whereFree($query, $in, $out);
        // Un nombre envoyé par l'app peut être gardé en texte : converti, « 10 » se compare comme 10 dans toutes les bases.
        $minDays = 'cast('.$query->getQuery()->getGrammar()->wrap('details->min_days').' as decimal)';
        $query->where(fn (Builder $minimum) => $minimum
            ->whereNull('details->min_days')
            ->orWhereRaw($minDays.' <= ?', [(int) $in->diffInDays($out)]));
    }

    /**
     * Les biens bâtis, plus « aucun choisi », pour un filtre qui ne sert pas à un terrain : des puces cochées, chacune
     * doit en être.
     *
     * @return list<string>
     */
    private static function buildingFilterValues(): array
    {
        return [...self::buildingTypes(), ''];
    }

    /** « Prix » juste après « Salles de bain » (décision 2026-12-06-recherche-prix-apres-salles-de-bain). */
    public function priceFilterAfter(): ?string
    {
        return 'bathrooms';
    }

    /** Location, location meublée, colocation ou vente. */
    public function sameTypeFilters(Offer $offer): array
    {
        $type = RentalTypeEnum::of($offer);

        return $type === null ? [] : ['rental_type' => [$type->value]];
    }

    /** « Location meublée » choisie, seule : les autres types n'ont pas de séjour, donc jamais d'avis. */
    public function ranksByReviews(array $filters): bool
    {
        return array_values(array_unique((array) ($filters['rental_type'] ?? []))) === [RentalTypeEnum::FURNISHED->value];
    }

    public function offerTypeFilters(): array
    {
        return [
            // En puces, plusieurs à la fois (décision 2026-11-26-reservations-filtres-en-puces).
            Field::chips('property_type')
                ->label(__('offer::rental.property_type'))
                ->options(collect(self::PROPERTY_TYPES)->mapWithKeys(fn (string $type): array => [$type => __('offer::rental.property_types.'.$type)])->all()),
            Field::chips('rental_type')
                ->label(__('offer::rental.rental_type'))
                ->options(RentalTypeEnum::options()),
        ];
    }

    /** La dernière puce des chambres, « 4+ » (décision 2026-11-26-filtres-en-puces). */
    public const BEDROOMS_FILTER_MAX = 4;

    /** La dernière puce des salles de bain, « 3+ ». */
    public const BATHROOMS_FILTER_MAX = 3;

    /**
     * Les puces d'un nombre : 1, 2… jusqu'à `$max`, la dernière « et plus » (« 4+ »).
     *
     * @return array<string, string>
     */
    private static function countOptions(int $max): array
    {
        return collect(range(1, $max))->mapWithKeys(fn (int $count): array => [(string) $count => $count === $max ? $count.'+' : (string) $count])->all();
    }

    /**
     * Garde les offres dont le nombre `$column` est l'un des `$chosen` ; `$max` vaut « `$max` ou plus ». Une valeur hors
     * des puces est ignorée ; aucune, rien n'est filtré.
     *
     * @param  Builder<Offer>  $query
     */
    private static function filterCount(Builder $query, string $column, mixed $chosen, int $max): void
    {
        $counts = array_values(array_filter(array_map('intval', array_filter((array) $chosen, 'is_numeric')), fn (int $count): bool => $count >= 1 && $count <= $max));
        if ($counts === []) {
            return;
        }
        $query->where(function (Builder $any) use ($column, $counts, $max): void {
            $exact = array_values(array_filter($counts, fn (int $count): bool => $count < $max));
            if ($exact !== []) {
                $any->orWhereIn($column, $exact);
            }
            if (in_array($max, $counts, true)) {
                $any->orWhere($column, '>=', $max);
            }
        });
    }

    public function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['property_type'])) {
            $query->whereIn('details->property_type', (array) $filters['property_type']);
        }
        // Les types d'offre choisis, « Vente » comprise (décisions 2026-11-26-filtres-en-puces et 2026-12-06-vente-type-offre) ; aucun, ou une valeur inconnue, ne filtre rien.
        $rentalTypes = array_values(array_filter(array_map('strval', (array) ($filters['rental_type'] ?? [])), fn (string $type): bool => RentalTypeEnum::tryFrom($type) !== null));
        if ($rentalTypes !== []) {
            $query->whereIn('details->rental_type', $rentalTypes);
        }
        self::filterCount($query, 'details->bedrooms', $filters['bedrooms'] ?? [], self::BEDROOMS_FILTER_MAX);
        self::filterCount($query, 'details->bathrooms', $filters['bathrooms'] ?? [], self::BATHROOMS_FILTER_MAX);
        // Libre à cette date : disponible avant ou ce jour-là, ou sans date (libre tout de suite) ;
        // un meublé n'a pas de date de disponibilité (décision 2026-11-20-disponibilite-sans-meuble).
        if (isset($filters['available_from'])) {
            $query->where(fn (Builder $dates) => $dates
                ->where('details->rental_type', RentalTypeEnum::FURNISHED->value)
                ->orWhereNull('details->available_from')
                ->orWhere('details->available_from', '<=', (string) $filters['available_from']));
        }
        // Les deux dates ensemble ; une seule ne filtre rien (contrat 2026-12-28-recherche-par-dates).
        if (isset($filters['check_in'], $filters['check_out'])) {
            $this->filterStay($query, Carbon::parse((string) $filters['check_in'])->startOfDay(), Carbon::parse((string) $filters['check_out'])->startOfDay());
        }
        // Tous les équipements choisis, par id de case (décision 2026-11-25-equipements-en-categories).
        foreach ((array) ($filters['feature_flags'] ?? []) as $id) {
            $query->whereJsonContains('details->feature_flags', (string) $id);
        }
        // Toutes les règles choisies, cochées sur l'offre, par id de case (décision 2026-11-26-filtres-en-puces).
        foreach ((array) ($filters['rule_flags'] ?? []) as $id) {
            $query->whereJsonContains('details->rule_flags', (string) $id);
        }
    }

    /**
     * Back-office : type et meublé dans « Général » (décision 2026-11-19-backoffice-loyer-type-annonce).
     */
    public function listingAttributes(): array
    {
        return ['property_type', 'rental_type'];
    }

    /**
     * Une location meublée se réserve par dates ; une location longue durée ou une
     * colocation se visite (décisions 2026-11-19-contrat-reservations et 2026-11-20-contrat-type-de-location).
     */
    public function bookingType(Offer $offer): ?BookingTypeEnum
    {
        return $this->bookingTypes($offer)[0];
    }

    /**
     * Une visite pour toute offre, louée ou vendue ; une location meublée : un séjour d'abord, ou une visite (décision
     * 2026-12-06-contrat-vente).
     */
    public function bookingTypes(Offer $offer): array
    {
        return ! $this->isSale($offer) && RentalTypeEnum::of($offer)?->isFurnished() ? [BookingTypeEnum::STAY, BookingTypeEnum::VISIT] : [BookingTypeEnum::VISIT];
    }

    /**
     * Les charges, la caution et l'avance de loyer, après le loyer, dans l'onglet « Prix »
     * (décisions 2026-11-19-onglet-prix et 2026-11-23-caution-avance-onglet-prix).
     */
    public function priceAttributes(): array
    {
        return ['charges', 'deposit_months', 'advance_months', 'deposit'];
    }

    /** La règle d'annulation acceptée par le client à sa demande ne change plus (décision 2026-12-25-regle-d-annulation-en-jours), ni le maximum de voyageurs (contrat 2026-12-28-maximum-de-voyageurs). */
    public function agreedAttributes(): array
    {
        return [...$this->priceAttributes(), 'cancel_days', 'max_guests'];
    }

    public function accessAttributes(): array
    {
        // Les instructions d'arrivée, dans l'onglet « Accès » du back-office (décision 2026-12-10-instructions-d-arrivee).
        return ['available_from', 'arrival_instructions'];
    }

    public function requiresPrice(): bool
    {
        return true;
    }

    public function hasAddress(): bool
    {
        return true;
    }

    public function requiresAddress(): bool
    {
        return true;
    }
}
