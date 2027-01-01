<?php

namespace Modules\Offer\Forms;

use App\Support\Currency;
use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\Locales;
use Bza\Form\Support\Step;
use Bza\Form\Support\Submission;
use Closure;
use Modules\Auth\Models\User;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Location\Models\Country;
use Modules\Location\Models\Region;
use Modules\Location\Support\CurrentCountry;
use Modules\Offer\Domains\Domain;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferAddress;
use Modules\Offer\Models\OfferCategory;
use Modules\Offer\Models\OfferInformation;
use Modules\Offer\Services\OfferPhotoService;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Une offre du compte, depuis « Mes logements » (ou le libellé du domaine) :
 * vide pour en ajouter une (`POST /api/v1/offers`), ou liée à l'une des siennes
 * (`?record=12`) pour la modifier (`PATCH /api/v1/offers/12`). Champs communs,
 * puis les attributs du domaine actif (décision 2026-11-18-offres-et-domaines).
 * Les textes se saisissent dans la langue du compte, préremplis dans cette langue
 * ou, à défaut, une autre. Sans domaine choisi, le formulaire n'existe pas.
 */
class OfferForm extends Form
{
    private ?Offer $offer = null;

    /**
     * Une seule étape, ouverte depuis « Informations » de la page de l'offre (décision 2026-12-05-page-offre-etapes) :
     * son numéro (à partir de 1, dans `allSteps()`) ; `null` : le formulaire entier.
     */
    private ?int $section = null;

    public static function name(): string
    {
        return 'offer.offer';
    }

    public static function isAvailable(): bool
    {
        return app(DomainRegistry::class)->active() !== null;
    }

    /**
     * Seule une offre du compte peut être ouverte ; une autre répond 404. « 12.3 » : la troisième étape seule (décision
     * 2026-12-05-page-offre-etapes) ; une étape qui n'existe pas répond 404.
     */
    public function forRecord(string $key): static
    {
        [$id, $section] = array_pad(explode('.', $key, 2), 2, null);
        abort_unless(ctype_digit((string) $id) && ($section === null || ctype_digit($section)), 404);
        $this->offer = Offer::query()
            ->where('user_id', $this->user?->getAuthIdentifier())
            ->where('country_id', CurrentCountry::require()->getKey())
            ->whereKey((int) $id)->first() ?? abort(404);
        if ($section !== null) {
            abort_unless(isset($this->allSteps()[(int) $section - 1]), 404);
            $this->section = (int) $section;
        }

        return $this;
    }

    /** L'enregistrement qui ouvre l'étape `$section` (à partir de 1) de l'offre `$offer`. */
    public static function record(Offer $offer, int $section): string
    {
        return $offer->getKey().'.'.$section;
    }

    /**
     * Une seule étape : ses champs seulement, précédés du choix de la langue quand l'étape a un texte à traduire (décision
     * 2026-12-05-etape-langue-en-tete), comme le formulaire d'un partenaire ; sinon tous.
     */
    public function fields(): array
    {
        if ($this->section === null) {
            return $this->allFields();
        }
        $names = $this->allSteps()[$this->section - 1]->fields;
        if (array_intersect($names, $this->translatableNames()) !== []) {
            $names = [self::CONTENT_LOCALE, ...$names];
        }

        // Dans l'ordre de l'étape, comme le formulaire entier les montre (« Prix de vente », « Négociable », « Statut »).
        $fields = collect($this->allFields())->keyBy(fn (Field $field): string => $field->name);
        $present = array_values(array_intersect($names, $fields->keys()->all()));
        // Les conditions sur un champ hors de l'étape (« Louer ou vendre », le type de location) tranchées avec les valeurs
        // de l'offre : l'app ne les reçoit pas (décision 2026-12-06-etape-seule-conditions).
        $values = $fields->map(fn (Field $field): mixed => $field->defaultValue())->all();

        return array_values(array_filter(array_map(fn (string $name): ?Field => $fields->get($name)?->settledFor($present, $values), $present)));
    }

    /**
     * Les valeurs actuelles de l'offre pour les champs hors de l'étape envoyée, comme si le formulaire entier était
     * renvoyé sans changement (décision 2026-12-05-page-offre-etapes) : l'enregistrement d'une étape ne touche pas au
     * reste. Sans les photos, les blocs d'informations ni le contact, que l'enregistrement garde quand ils manquent.
     *
     * @return array<string, mixed>
     */
    public function keptInput(): array
    {
        $sent = array_map(fn (Field $field): string => $field->name, $this->fields());
        $kept = [];
        foreach ($this->allFields() as $field) {
            if (in_array($field->name, $sent, true) || in_array($field->name, ['photos', 'informations', 'phone', self::CONTENT_LOCALE], true)) {
                continue;
            }
            // Un texte par langue : celui de la langue de saisie seulement, sans repli sur une autre ; absent, rien n'est
            // enregistré pour cette langue (une autre langue ne devient pas une « traduction »).
            $kept[$field->name] = in_array($field->name, $this->translatableNames(), true) ? $this->exactTranslation($field->name) : $field->defaultValue();
        }

        return $kept;
    }

    /** Le texte du champ `$name` dans la langue de saisie, sans repli ; `null` s'il n'y est pas saisi. */
    private function exactTranslation(string $name): mixed
    {
        $offer = $this->offer;
        $locale = $this->locale();
        $value = match ($name) {
            'title', 'description' => $offer?->getTranslations($name)[$locale] ?? null,
            'indication' => $offer?->offerAddress?->getTranslations('indication')[$locale] ?? null,
            default => $offer?->detail($name),
        };

        return is_array($value) && ! array_is_list($value) ? ($value[$locale] ?? null) : $value;
    }

    /**
     * Les champs dont le texte se saisit par langue : le titre, la description, l'indication, les blocs d'informations
     * et les attributs traduits du domaine.
     *
     * @return list<string>
     */
    private function translatableNames(): array
    {
        $domain = array_map(fn (Field $field): string => $field->name, array_filter($this->domain()->attributes(), fn (Field $field): bool => $field->isTranslatable()));

        return ['title', 'description', 'indication', 'informations', ...$domain];
    }

    /** Une seule étape est ouverte. */
    public function isSection(): bool
    {
        return $this->section !== null;
    }

    /** @return list<Field> */
    private function allFields(): array
    {
        $domain = $this->domain();
        $offer = $this->offer;
        // Sans « Règles » ni « Caractéristiques », des cases à part (décision 2026-11-25-cases-par-categories).
        $categories = OfferCategory::options(withoutRoots: $domain->flagRoots());

        return array_values(array_filter([
            // La langue de saisie, à l'édition seulement et si l'app a plusieurs langues
            // (décision 2026-11-19-contrat-langue-saisie-allemand) : la changer recharge le formulaire.
            $this->contentLocaleField(),
            Field::text('title')
                ->label(__('offer::offer.title_field'))
                ->default($offer?->getTranslation('title', $this->locale()))
                ->required()
                // 50 caractères au plus (décision 2026-11-25-titre-offre-50).
                ->maxLength(Offer::TITLE_MAX_LENGTH),
            Field::textarea('description')
                ->label(__('offer::offer.description'))
                ->default($offer?->getTranslation('description', $this->locale()))
                // 1000 caractères au plus (décision 2026-12-18-description-offre-1000).
                ->maxLength(Offer::DESCRIPTION_MAX_LENGTH),
            $categories === [] ? null : Field::select('category_id')
                ->label(__('offer::offer.category'))
                ->options($categories)
                ->default($offer?->category_id === null ? null : (string) $offer->category_id),
            ...(! $domain->hasPrice() ? [] : $this->priceFields($domain, (string) Currency::symbol(CurrentCountry::require()->currency), $offer)),
            // L'adresse saisie (décision 2026-11-19-contrat-adresse-offre-recherche) :
            // la rue propose les adresses existantes du pays ; à l'enregistrement, une
            // adresse identique est reprise, sinon créée. Jamais le carnet du compte.
            ! $domain->hasAddress() ? null : Field::text('street')
                ->label(__('offer::offer.street'))
                ->help(__('offer::offer.street_help'))
                ->suggestions('api.v1.addresses.suggestions')
                ->default($offer?->address?->street)
                ->required($domain->requiresAddress())
                ->maxLength(255)
                ->rules(['required_with:city']),
            ! $domain->hasAddress() ? null : Field::text('zip')
                ->label(__('offer::offer.zip'))
                ->default($offer?->address?->zip ?: null)
                ->maxLength(20),
            // La région, avant la ville (décision 2026-11-25-region-avant-ville), obligatoire avec l'adresse ; une liste cherchable des régions actives du pays
            // (décision 2026-11-25-region-de-l-adresse).
            ! $domain->hasAddress() ? null : Field::select('region')
                // Son nom dans le pays : « Canton », « District »… (décision 2026-11-25-regions-par-pays).
                ->label($this->regionCountry($offer)->regionLabel())
                ->options($this->regionOptions($offer))
                ->searchable()
                ->default($offer?->address?->region_id === null ? null : (string) $offer->address->region_id)
                ->required($domain->requiresAddress())
                ->rules(['required_with:street']),
            ! $domain->hasAddress() ? null : Field::text('city')
                ->label(__('offer::offer.city'))
                ->default($offer?->address?->city)
                ->required($domain->requiresAddress())
                ->maxLength(255)
                ->rules(['required_with:street']),
            // L'indication propre à l'offre, l'adresse étant partagée (décision 2026-11-19-contrat-adresse-offre-table).
            ! $domain->hasAddress() ? null : Field::textarea('indication')
                ->label(__('offer::offer.indication'))
                ->placeholder(__('offer::offer.indication_placeholder'))
                // Traduite (décision 2026-11-19-indication-traduisible) : la langue de saisie, sinon l'original.
                ->translatable()
                ->default($offer?->offerAddress?->getTranslation('indication', $this->locale()) ?: null)
                ->maxLength(OfferAddress::INDICATION_MAX_LENGTH),
            // Quand l'adresse est montrée : toujours (sur la fiche), après une demande acceptée (le défaut), jamais
            // (décisions 2026-11-21-afficher-adresse et 2026-11-29-consentements).
            ! $domain->hasAddress() ? null : Field::radio('address_visibility')
                ->label(__('offer::offer.address_visibility'))
                ->help(__('offer::offer.address_visibility_help'))
                ->options(collect(Offer::ADDRESS_VISIBILITIES)->mapWithKeys(fn (string $value): array => [$value => __('offer::offer.address_visibilities.'.$value)])->all())
                // Absent de l'envoi : gardé, ou « après une demande acceptée » pour une nouvelle offre.
                ->default($offer?->address_visibility ?? Offer::ADDRESS_ACCEPTED),
            // Montrer les dates occupées sur le calendrier d'une demande (décision 2026-11-29-consentements).
            $this->forRent($domain, Field::switch('show_taken_dates')
                ->label(__('offer::offer.show_taken_dates'))
                ->help(__('offer::offer.show_taken_dates_help'))
                ->default($offer?->show_taken_dates ?? true)),
            // Le téléphone de contact de l'offre, facultatif : montré au client sur la page de l'annonceur, ouverte depuis sa
            // réservation acceptée ; vide, celui du compte (décisions 2026-11-21-contact-offre et 2026-12-19-telephone-sans-email).
            // Plus d'e-mail de contact (« supprimer l'email de l'annonce »).
            Field::phone('phone')
                ->label(__('offer::offer.phone'))
                ->help(__('offer::offer.contact_help'))
                ->options(PhoneNumbers::countryOptions())
                ->default($offer?->phone === null
                    ? ['country' => CurrentCountry::get()?->code, 'number' => null]
                    : ['country' => (new PhoneNumber($offer->phone))->getCountry(), 'number' => PhoneNumbers::national($offer->phone)]),
            $this->status($offer, Field::select('status')
                ->label(__('offer::offer.status'))
                // Jamais « Désactivée par l'équipe » parmi les choix ; désactivée, le statut est en lecture seule (contrat
                // 2026-12-21-mesures-d-un-signalement).
                ->options($offer?->isDeactivated() === true ? [OfferStatusEnum::DEACTIVATED->value => OfferStatusEnum::DEACTIVATED->label()] : OfferStatusEnum::memberOptions())
                ->default(($offer?->status ?? OfferStatusEnum::DRAFT)->value)
                ->required()
                // Pas tant qu'elle a une réservation acceptée, pas terminée (contrat
                // 2026-12-23-supprimer-ou-archiver-une-annonce).
                ->rules([function (string $attribute, mixed $value, Closure $fail) use ($offer): void {
                    // Revenir à « Publiée » reste toujours possible.
                    if ($offer !== null && $value !== $offer->status->value && $value !== OfferStatusEnum::PUBLISHED->value && $offer->hasAcceptedBookings()) {
                        $fail(__('offer::offer.accepted_locked'));
                    }
                }])),
            // Les cases d'une catégorie : les ids enregistrés qui existent encore (décision 2026-11-25-categories-slug-traduit).
            ...array_map(fn (Field $field): Field => $this->fixedIfPublished($field->default(array_key_exists($field->name, $domain->flagGroups())
                ? $domain->checkedFlags($offer, $field->name)
                : $offer?->detailIn($field->name, $this->locale()) ?? $field->getDefault())), $domain->inputAttributes(CurrentCountry::require()->currency)),
            // Les blocs d'informations, ajoutés et retirés par le propriétaire (décision 2026-11-19-contrat-offer-informations).
            Field::repeater('informations')
                ->label(__('offer::offer.informations.label'))
                // Le titre de l'étape « Informations » suffit (décision 2026-11-19-etape-informations).
                ->hideLabel()
                ->help(__('offer::offer.informations.help'))
                ->addLabel(__('offer::offer.informations.add'))
                // Chaque bloc dans un panneau à la hauteur de son contenu (décision 2026-12-05-repeater-en-panneau).
                ->inPanel(__('offer::offer.informations.panel_submit'), __('offer::offer.informations.remove'))
                ->maxItems(OfferInformation::MAX_PER_OFFER)
                ->fields([
                    // L'identifiant d'un bloc enregistré : ses autres langues sont gardées.
                    Field::hidden('id'),
                    Field::text('title')
                        ->label(__('offer::offer.informations.title'))
                        ->placeholder(__('offer::offer.informations.title_placeholder'))
                        ->required()
                        ->maxLength(OfferInformation::TITLE_MAX_LENGTH),
                    Field::textarea('description')
                        ->label(__('offer::offer.informations.description'))
                        ->required()
                        ->maxLength(OfferInformation::DESCRIPTION_MAX_LENGTH),
                ])
                ->default($offer === null ? [] : $offer->informations->map(fn (OfferInformation $information): array => [
                    'id' => (string) $information->getKey(),
                    'title' => (string) $information->getTranslation('title', $this->locale()),
                    'description' => (string) $information->getTranslation('description', $this->locale()),
                ])->values()->all()),
            // Les photos, au moins une (décision 2026-11-19-contrat-champ-upload-photos).
            Field::upload('photos')
                ->label(__('offer::offer.photos'))
                // Le titre de l'étape « Photos » suffit (décision 2026-11-19-nuit-ordre-photos-libelle).
                ->hideLabel()
                ->help(__('offer::offer.photos_help', ['pixels' => OfferPhotoService::minUploadSize()]))
                ->accept(OfferPhotoService::acceptedMimeTypes())
                ->maxSize(OfferPhotoService::maxUploadKb())
                // Au moins la taille enregistrée (décision 2026-11-24-image-taille-minimale-enregistree).
                ->uploadRules(OfferPhotoService::uploadRules())
                ->maxFiles(OfferPhotoService::maxFiles())
                ->files(app(OfferPhotoService::class)->current($offer))
                ->required(),
        ]));
    }

    /**
     * Le prix, avec le symbole de sa devise et son unité ; l'unité peut suivre un
     * autre champ (« FCFA / jour » si meublé, décisions 2026-11-18-unite-prix-chambres
     * et 2026-11-19-contrat-formulaire-etapes-symbole-devise).
     */
    /**
     * Le prix ; un domaine qui connaît la vente : le loyer pour louer, le prix de vente (sans unité) pour vendre, chacun
     * avec la valeur actuelle de l'offre (décision 2026-12-06-contrat-vente).
     *
     * @return list<Field>
     */
    private function priceFields(Domain $domain, string $currency, ?Offer $offer): array
    {
        $price = $this->price($domain, $currency)
            ->default($offer?->price)
            ->required($domain->requiresPrice())
            // Jamais 0 (décision 2027-01-02-saisie-d-une-annonce).
            ->rules(['gt:0', 'max:100000000']);
        $conditions = $domain->priceConditions();
        if ($conditions === null) {
            return [$price];
        }

        return [
            $price->alsoVisibleWhen($conditions['rent']['field'], $conditions['rent']['values']),
            Field::number('sale_price')
                ->label((string) $domain->salePriceLabel())
                ->suffix($currency)
                ->default($offer?->price)
                ->required($domain->requiresPrice())
                ->rules(['gt:0', 'max:100000000000'])
                ->visibleWhen($conditions['sale']['field'], $conditions['sale']['values']),
        ];
    }

    /**
     * Un attribut limité une fois l'offre publiée (`Domain::valuesOncePublished`, décision 2026-12-06-vente-type-offre) :
     * une seule valeur permise (une vente), en lecture seule et ce qui est envoyé est ignoré ; plusieurs (une location),
     * seules elles sont proposées et acceptées. Une offre jamais publiée le garde libre.
     */
    /** Désactivée par l'équipe : le statut en lecture seule, et pourquoi. */
    private function status(?Offer $offer, Field $field): Field
    {
        if ($offer?->isDeactivated() === true) {
            return $field->readonly()->help(__('offer::offer.deactivated_help'));
        }
        $keeps = $offer === null ? null : $this->keptWithStatus($offer);
        $refused = $offer?->pendingRefusalNotice();
        // Ce qui arrive en brouillon ou archivée : ce qui court encore, puis les réservations en attente, refusées.
        $help = array_filter([
            $keeps === null ? null : __('offer::offer.status_keeps.'.$keeps),
            $refused === null ? null : __('offer::offer.status_refuses', ['notice' => $refused]),
        ]);

        return $help === [] ? $field : $field->help(implode(' ', $help));
    }

    /** Ce qui court encore quand elle n'est plus publiée : son pack, une mise en avant, les deux ; sinon `null`. */
    private function keptWithStatus(Offer $offer): ?string
    {
        $pack = $offer->subscriptionPack?->isRunning() === true;
        $promotion = $offer->isFeatured() || $offer->isBoosted();
        if ($pack && $promotion) {
            return 'both';
        }
        if ($pack) {
            return 'pack';
        }

        return $promotion ? 'promotion' : null;
    }

    private function fixedIfPublished(Field $field): Field
    {
        $allowed = $this->valuesOncePublished()[$field->name] ?? null;
        if ($allowed === null) {
            return $field;
        }
        if (count($allowed) === 1) {
            // Choisi à la création (le bien, la transaction) ; sinon une vente publiée.
            $help = in_array($field->name, $this->domain()->fixedOnEdit(), true) ? 'offer::offer.fixed_on_edit' : 'offer::rental.fixed_once_published';

            return $field->default($allowed[0])->readonly()->help(__($help));
        }

        return $field->onlyOptions($allowed)->help(__('offer::rental.rent_once_published'));
    }

    /**
     * Les valeurs encore permises, par attribut, d'une offre déjà publiée une fois ; rien pour une offre jamais publiée.
     *
     * @return array<string, list<string>>
     */
    private function valuesOncePublished(): array
    {
        $offer = $this->offer;
        if ($offer === null) {
            return [];
        }
        $values = $offer->published_at === null ? [] : $this->domain()->valuesOncePublished($offer);
        // En édition, publiée ou non : le bien et la transaction restent ceux de la création (décision
        // 2026-12-19-bien-et-transaction-fixes).
        foreach ($this->domain()->fixedOnEdit() as $name) {
            $current = $offer->detail($name);
            if (is_scalar($current) && (string) $current !== '') {
                $values[$name] = [(string) $current];
            }
        }

        return $values;
    }

    /**
     * Les valeurs figées (une seule permise, en lecture seule), par nom. Elles remplacent ce que l'app envoie, avant la
     * validation (les conditions qui en dépendent) et à l'enregistrement (décision 2026-12-06-louer-vendre-lecture-seule).
     *
     * @return array<string, string>
     */
    public function fixedValues(): array
    {
        return collect($this->valuesOncePublished())->filter(fn (array $values): bool => count($values) === 1)->map(fn (array $values): string => $values[0])->all();
    }

    /** Un champ de location seulement, quand le domaine connaît la vente (« Montrer les dates prises »). */
    private function forRent(Domain $domain, Field $field): Field
    {
        $conditions = $domain->priceConditions();

        return $conditions === null ? $field : $field->alsoVisibleWhen($conditions['rent']['field'], $conditions['rent']['values']);
    }

    private function price(Domain $domain, string $currency): Field
    {
        $field = Field::number('price')->label($domain->priceLabel());
        $unit = $domain->priceUnitWhen();

        if ($unit === null) {
            return $field->suffix($currency);
        }

        return $field
            ->suffix($currency.' / '.$unit['default'])
            ->suffixWhen($unit['field'], array_map(fn (string $value): string => $currency.' / '.$value, $unit['units']));
    }

    /**
     * Les étapes déclarées par le domaine (décision
     * 2026-11-19-contrat-formulaire-etapes-symbole-devise), réduites aux champs
     * présents ; un champ qu'aucune étape ne cite rejoint la dernière. Sans étapes
     * déclarées, le formulaire reste d'un seul tenant.
     *
     * @return list<Step>
     */
    public function steps(): array
    {
        // Une seule étape : servie sans étapes, comme un formulaire d'un seul tenant (décision 2026-12-05-page-offre-etapes).
        return $this->section === null ? $this->allSteps() : [];
    }

    /**
     * Toutes les étapes du formulaire entier, celles que liste « Informations » de la page de l'offre.
     *
     * @return list<Step>
     */
    public function allSteps(): array
    {
        $declared = $this->domain()->formSteps();

        if ($declared === []) {
            return [];
        }

        // L'étape « Langue » en premier, quand elle existe (décision 2026-11-19-contrat-langue-saisie-allemand).
        if ($this->hasContentLocale()) {
            $declared = [['title' => __('offer::offer.content_locale.step'), 'fields' => [self::CONTENT_LOCALE]], ...$declared];
        }

        $present = array_map(fn (Field $field): string => $field->name, $this->allFields());
        $steps = [];
        $placed = [];

        foreach ($declared as $step) {
            $names = array_values(array_intersect($step['fields'], $present));
            $placed = [...$placed, ...$names];
            $steps[] = ['title' => $step['title'], 'fields' => $names, 'visible_when' => $step['visible_when'] ?? []];
        }

        $last = count($steps) - 1;
        $steps[$last]['fields'] = [...$steps[$last]['fields'], ...array_values(array_diff($present, $placed))];

        // Une étape conditionnelle (« Règles » pour louer seulement, décision 2026-12-06-contrat-vente) garde ses conditions.
        return array_values(array_map(
            fn (array $step): Step => array_reduce($step['visible_when'], fn (Step $built, array $condition): Step => $built->visibleWhen($condition['field'], $condition['values']), Step::make($step['title'], $step['fields'])),
            array_filter($steps, fn (array $step): bool => $step['fields'] !== []),
        ));
    }

    /**
     * Titres d'étape centrés (décision 2026-11-19-alignement-titre-formulaire).
     */
    public function titleAlign(): string
    {
        return 'center';
    }

    /**
     * Les régions actives du pays de l'offre (sinon du pays courant), dans l'ordre du back-office : id => nom dans la
     * langue de l'app (décision 2026-11-25-region-de-l-adresse).
     *
     * @return array<string, string>
     */
    private function regionOptions(?Offer $offer): array
    {
        return Region::optionsIn($this->regionCountry($offer)->getKey());
    }

    /** Le pays de l'offre, sinon le pays courant : celui de ses régions. */
    private function regionCountry(?Offer $offer): Country
    {
        return $offer?->country ?? CurrentCountry::require();
    }

    public function title(): string
    {
        // Une seule étape : son titre (« Prix », « Photos »).
        if ($this->section !== null) {
            return (string) $this->allSteps()[$this->section - 1]->title;
        }

        // L'ajout : le titre du domaine, « Ajouter une annonce » pour la location (décision
        // 2026-12-19-titre-ajouter-une-annonce).
        if ($this->offer === null) {
            return $this->domain()->createTitle();
        }

        return __('offer::offer.form.edit_title', ['label' => $this->domain()->label()]);
    }

    public function submission(): Submission
    {
        $message = __('offer::offer.form.saved');

        if ($this->offer === null) {
            return Submission::toRoute('api.v1.offers.store', SuccessAction::BACK, $message);
        }

        // Une seule étape : `PATCH /api/v1/offers/12/3`, le reste gardé (décision 2026-12-05-page-offre-etapes).
        return Submission::toRoute('api.v1.offers.update', SuccessAction::BACK, $message, parameters: ['offer' => $this->offer->getKey(), ...($this->section === null ? [] : ['section' => $this->section])]);
    }

    public function submitLabel(): string
    {
        return __('offer::offer.form.save');
    }

    /**
     * La langue de saisie des textes : celle choisie à l'étape « Langue » (paramètre
     * ou champ `content_locale`), sinon la langue du compte.
     */
    public function locale(): string
    {
        $chosen = request()->input(self::CONTENT_LOCALE);

        if (is_string($chosen) && in_array($chosen, Locales::values(), true) && $this->hasContentLocale()) {
            return $chosen;
        }

        return $this->user instanceof User ? $this->user->preferredLocale() : app()->getLocale();
    }

    /** Le champ de la langue de saisie. */
    public const CONTENT_LOCALE = 'content_locale';

    /**
     * L'étape « Langue » existe-t-elle ? À l'édition, quand l'app propose plusieurs langues.
     */
    private function hasContentLocale(): bool
    {
        return $this->offer !== null && count(Locales::values()) > 1;
    }

    /**
     * « Dans quelle langue modifiez-vous cette annonce ? » : chaque langue avec son
     * état (langue d'origine, traduite, à traduire) ; la choisir recharge le formulaire.
     */
    private function contentLocaleField(): ?Field
    {
        if (! $this->hasContentLocale()) {
            return null;
        }

        $offer = $this->offer;
        $titles = array_keys(array_filter($offer?->getTranslations('title') ?? [], fn (mixed $title): bool => filled($title)));
        $options = [];

        foreach (Locales::options() as $code => $label) {
            $state = match (true) {
                $code === $offer?->locale => __('offer::offer.content_locale.original'),
                in_array($code, $titles, true) => __('offer::offer.content_locale.translated'),
                default => __('offer::offer.content_locale.to_translate'),
            };
            $options[$code] = $label.' — '.$state;
        }

        return Field::select(self::CONTENT_LOCALE)
            ->label(__('offer::offer.content_locale.label'))
            ->help(__('offer::offer.content_locale.help'))
            ->options($options)
            ->default($this->locale())
            // Facultatif : une app plus ancienne ne l'envoie pas, et la langue du compte vaut.
            ->reloads();
    }

    public function domain(): Domain
    {
        return app(DomainRegistry::class)->require();
    }
}
