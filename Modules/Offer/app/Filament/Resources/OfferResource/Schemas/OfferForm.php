<?php

namespace Modules\Offer\Filament\Resources\OfferResource\Schemas;

use App\Filament\Schemas\TranslatableTabs;
use Bza\Form\Filament\FieldComponent;
use Bza\Form\Support\Field;
use Bza\Form\Support\Locales;
use Bza\MediaManager\Filament\Forms\PickFromLibrary;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Modules\Auth\Models\User;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Location\Filament\Forms\SingleCountry;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Domains\Domain;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferAddress;
use Modules\Offer\Models\OfferCategory;
use Modules\Offer\Models\OfferInformation;
use Modules\Offer\Services\OfferPhotoService;
use Modules\Subscription\Models\SubscriptionPack;
use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Formulaire d'une offre dans le back-office : champs communs, attributs du
 * domaine actif (même schéma que l'app, dans `details`), photos.
 */
abstract class OfferForm
{
    /**
     * Les attributs du domaine d'un onglet : `listing` (« Général »), `price` (onglet
     * « Prix », après le prix), `access` (« Accès »), `rules` (« Règles ») ou
     * `features` (« Caractéristiques », tous les autres) ; un attribut traduisible a
     * un onglet par langue.
     *
     * @return list<Component>
     */
    private static function attributes(Domain $domain, string $tab): array
    {
        $fields = array_values(array_filter($domain->inputAttributes(), fn (Field $field): bool => match (true) {
            in_array($field->name, $domain->listingAttributes(), true) => $tab === 'listing',
            in_array($field->name, $domain->priceAttributes(), true) => $tab === 'price',
            in_array($field->name, $domain->accessAttributes(), true) => $tab === 'access',
            // Règles et informations (décision 2026-11-19-contrat-regles-informations).
            in_array($field->name, $domain->ruleAttributes(), true) => $tab === 'rules',
            default => $tab === 'features',
        }));

        return array_map(fn (Field $field): Component => array_key_exists($field->name, $domain->flagGroups())
            // Les cases d'une catégorie : les ids des catégories cochées (décision 2026-11-25-categories-slug-traduit).
            // À hauteur fixe, comme dans l'app (décision 2026-11-25-cases-hauteur-fixe).
            ? FieldComponent::boundedCheckboxList(CheckboxList::make('details.'.$field->name)
                ->label($field->getLabel())
                ->options($field->optionLabels())
                ->columns(2)
                ->columnSpanFull())
            : ($field->isTranslatable()
            ? TranslatableTabs::make(fn (string $locale): array => [
                FieldComponent::make($field, "details.{$field->name}.{$locale}")
                    ->required($field->isRequired() && $locale === Locales::default()),
            ], "details-{$field->name}")->columnSpanFull()
            : FieldComponent::component($field, 'details.'.$field->name)), $fields);
    }

    /**
     * Le prix (libellé du domaine, « Loyer ») puis les attributs qui l'accompagnent
     * (« Charges mensuelles »), dans l'onglet « Prix » (décision 2026-11-19-onglet-prix).
     *
     * @return list<Component>
     */
    /** Un pack de mise en avant : son nom et sa fin (« Vacances · Jusqu'au 13 janv. 2027 ») ; aucun, `null`. */
    private static function promotionState(?SubscriptionPack $pack): ?string
    {
        if ($pack === null) {
            return null;
        }

        return implode(' · ', array_filter([$pack->displayLabel(), $pack->pausedLabel() ?? $pack->periodLabel() ?? (string) __('subscription::subscription.pack.awaiting_payment')]));
    }

    private static function price(Domain $domain): array
    {
        return [
            TextInput::make('price')
                ->label($domain->priceLabel())
                ->helperText(__('offer::offer.price_currency_help'))
                ->numeric()
                ->rule('gt:0')
                ->required($domain->requiresPrice())
                ->visible($domain->hasPrice()),
            ...self::attributes($domain, 'price'),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        $domain = app(DomainRegistry::class)->require();

        return $schema
            ->columns(2)
            ->components([
                // Des onglets (décisions 2026-11-19-ombre-coeur-onglets-offre et
                // 2026-11-19-onglets-localisation-informations), dans l'ordre des étapes de l'app :
                // le général, la localisation, le prix, l'accès, les caractéristiques, les règles,
                // les informations, les photos (décision 2026-11-19-onglet-prix) ; les avis restent
                // sous le formulaire.
                Tabs::make('offer')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make(__('offer::offer.tabs.listing'))
                            ->columns(2)
                            ->schema([
                                Select::make('user_id')
                                    ->label(__('offer::offer.owner'))
                                    ->relationship('user', 'name')
                                    ->getOptionLabelFromRecordUsing(fn (User $user): string => $user->getFilamentName())
                                    ->searchable(['name', 'first_name', 'last_name', 'email'])
                                    // Choisi à la création, il ne change plus, pour personne : un champ désactivé n'est pas
                                    // enregistré (décision 2026-12-22-statut-sans-effet-sur-les-packs).
                                    ->disabled(fn (?Offer $record): bool => $record !== null)
                                    ->helperText(fn (?Offer $record): ?string => $record === null ? null : __('offer::offer.fixed_on_edit'))
                                    ->required(),
                                // Après le propriétaire : la catégorie, puis le type et le type de location (décision
                                // 2026-11-25-offre-categorie-cameras).
                                Select::make('category_id')
                                    ->label(__('offer::offer.category'))
                                    // Sans les racines des cases (décision 2026-11-25-cases-par-categories).
                                    ->options(fn (): array => OfferCategory::options(withoutRoots: $domain->flagRoots())),
                                ...self::attributes($domain, 'listing'),
                                // Traduits : un onglet par langue ; un titre dans au moins une langue
                                // (décision 2026-11-19-contrat-langue-saisie-allemand), l'erreur sous la langue par défaut.
                                TranslatableTabs::make(fn (string $locale): array => [
                                    TextInput::make("title.{$locale}")
                                        ->label(__('offer::offer.title_field'))
                                        ->required(fn (Get $get): bool => $locale === Locales::default() && collect(Locales::values())->every(fn (string $other): bool => blank($get("title.{$other}"))))
                                        // 50 caractères au plus, comme dans l'app (décision 2026-11-25-titre-offre-50).
                                        ->maxLength(Offer::TITLE_MAX_LENGTH),
                                    Textarea::make("description.{$locale}")
                                        ->label(__('offer::offer.description'))
                                        // 1000 caractères au plus, comme dans l'app (décision 2026-12-18-description-offre-1000).
                                        ->maxLength(Offer::DESCRIPTION_MAX_LENGTH)
                                        ->rows(4),
                                ], 'texts')->columnSpanFull(),
                            ]),
                        // Le pays aussi (décision 2026-11-19-pays-dans-localisation) : l'onglet est
                        // toujours là ; l'adresse, pour un domaine qui en a une.
                        Tab::make(__('offer::offer.tabs.location'))
                            ->schema([
                                // L'espace de l'offre (décision 2026-11-18-espace-pays) ; verrouillé s'il n'y a qu'un pays.
                                SingleCountry::lock(Select::make('country_id')
                                    ->label(__('offer::offer.country'))
                                    ->live()
                                    ->options(fn (): array => Country::options())
                                    ->searchable()
                                    // De même.
                                    ->disabled(fn (?Offer $record): bool => $record !== null)
                                    ->helperText(fn (?Offer $record): ?string => $record === null ? null : __('offer::offer.fixed_on_edit'))
                                    ->required()),
                                // L'adresse et son indication, dans `offer_addresses` (décision
                                // 2026-11-19-contrat-adresse-offre-table) : sans adresse choisie, la ligne
                                // n'est pas créée, ou elle est retirée.
                                Group::make([
                                    Select::make('address_id')
                                        ->label(__('offer::offer.address'))
                                        // Une adresse du pays de l'offre (décision 2026-11-18-espace-pays).
                                        ->relationship('address', 'street', fn ($query, Get $get) => $query->when(filled($get('../country_id')), fn ($query) => $query->inCountry($get('../country_id'))))
                                        ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                            // Le pays d'une adresse : celui de sa région (décision 2026-11-25-adresse-sans-pays).
                                            if (filled($value) && filled($get('../country_id')) && ! Address::query()->whereKey($value)->inCountry($get('../country_id'))->exists()) {
                                                $fail(__('offer::offer.address_country'));
                                            }
                                        })
                                        ->getOptionLabelFromRecordUsing(fn (Address $address): string => $address->street.', '.$address->zip.' '.$address->city)
                                        ->searchable(['street', 'zip', 'city'])
                                        ->required($domain->requiresAddress())
                                        ->columnSpanFull(),
                                    // Traduite : un onglet par langue (décision 2026-11-19-indication-traduisible).
                                    TranslatableTabs::make(fn (string $locale): array => [
                                        Textarea::make("indication.{$locale}")
                                            ->label(__('offer::offer.indication'))
                                            ->maxLength(OfferAddress::INDICATION_MAX_LENGTH)
                                            ->rows(2),
                                    ], 'indication')->columnSpanFull(),
                                ])
                                    ->relationship('offerAddress', condition: fn (?array $state): bool => filled($state['address_id'] ?? null))
                                    ->visible($domain->hasAddress())
                                    ->columnSpanFull(),
                                // Montrer les dates occupées, comme dans l'app (décision 2026-11-29-consentements).
                                Toggle::make('show_taken_dates')
                                    ->label(__('offer::offer.show_taken_dates'))
                                    ->helperText(__('offer::offer.show_taken_dates_help'))
                                    ->default(true)
                                    ->columnSpanFull(),
                                // Quand l'adresse est montrée, comme dans l'app (décision 2026-11-29-consentements).
                                Radio::make('address_visibility')
                                    ->label(__('offer::offer.address_visibility'))
                                    ->helperText(__('offer::offer.address_visibility_help'))
                                    ->options(collect(Offer::ADDRESS_VISIBILITIES)->mapWithKeys(fn (string $value): array => [$value => __('offer::offer.address_visibilities.'.$value)])->all())
                                    ->default(Offer::ADDRESS_ACCEPTED)
                                    ->required()
                                    ->visible($domain->hasAddress())
                                    ->columnSpanFull(),
                                // Le contact de l'offre, facultatif ; le téléphone saisi au format international et
                                // enregistré en E.164 (décision 2026-11-21-contact-offre).
                                TextInput::make('phone')
                                    ->label(__('offer::offer.phone'))
                                    ->helperText(__('offer::offer.contact_help'))
                                    ->tel()
                                    ->placeholder('+237 6 70 00 00 00')
                                    ->rule('phone:INTERNATIONAL')
                                    ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : PhoneNumbers::international($state))
                                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? (new PhoneNumber((string) $state))->formatE164() : null),
                            ]),
                        // Le prix et ce qui l'accompagne (décision 2026-11-19-onglet-prix) ; pas d'onglet
                        // pour un domaine sans prix.
                        Tab::make(__('offer::offer.tabs.price'))
                            ->columns(2)
                            ->visible($domain->hasPrice() || $domain->priceAttributes() !== [])
                            ->schema(self::price($domain)),
                        // L'accès à l'offre : statut, vedette, disponibilité, paiement (décision 2026-11-19-acces-avis-backoffice).
                        Tab::make(__('offer::offer.access'))
                            ->columns(2)
                            ->schema([
                                // « Désactivée par l'équipe » se pose depuis un signalement et se lève par « Réactiver » : pas dans
                                // ce choix, et désactivée, le statut ne s'y change pas (contrat
                                // 2026-12-21-mesures-d-un-signalement).
                                Select::make('status')
                                    ->label(__('offer::offer.status'))
                                    ->options(fn (?Offer $record): array => $record?->isDeactivated() === true ? OfferStatusEnum::options() : OfferStatusEnum::memberOptions())
                                    ->disabled(fn (?Offer $record): bool => $record?->isDeactivated() === true)
                                    ->dehydrated(fn (?Offer $record): bool => $record?->isDeactivated() !== true)
                                    ->default(OfferStatusEnum::DRAFT->value)
                                    ->required(),
                                // Juste après le statut : « Disponible dès le » (décision 2026-11-25-disponible-apres-statut).
                                ...self::attributes($domain, 'access'),
                                // Sa mise en avant, en lecture : ses packs « À la une » et « En vedette dans la région » et leur
                                // fin ; elle s'achète comme un pack (contrat 2026-12-18-mise-en-avant-par-packs).
                                TextEntry::make('featured_pack')
                                    ->label(__('offer::offer.featured_until'))
                                    ->state(fn (?Offer $record): ?string => self::promotionState($record?->featuredPack))
                                    ->helperText(__('offer::offer.featured_help'))
                                    ->placeholder('—'),
                                TextEntry::make('boosted_pack')
                                    ->label(__('offer::offer.boosted_until'))
                                    ->state(fn (?Offer $record): ?string => self::promotionState($record?->boostedPack))
                                    ->helperText(__('offer::offer.boosted_help'))
                                    ->placeholder('—'),
                                // Le début de la période payée (décision 2026-11-23-offre-paye-a-partir-du).
                                // Les dates de son pack, en lecture : les changer changerait celles de toutes ses offres
                                // (décision 2026-12-17-periode-lue-sur-le-pack).
                                DatePicker::make('starts_at')
                                    ->label(__('offer::offer.starts_at'))
                                    ->helperText(__('offer::offer.pack_period_help'))
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->native(false),
                                // La date d'expiration, effective si le paiement est appliqué (décision 2026-11-19-contrat-paiement-visibilite-avis).
                                DatePicker::make('expires_at')
                                    ->label(__('offer::offer.expires_at'))
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->native(false),
                            ]),
                        Tab::make(__('offer::offer.attributes'))
                            ->columns(2)
                            ->schema(self::attributes($domain, 'features')),
                        // Un domaine sans règles n'a pas cet onglet.
                        Tab::make(__('offer::offer.tabs.rules'))
                            ->columns(2)
                            ->visible($domain->ruleAttributes() !== [])
                            ->schema(self::attributes($domain, 'rules')),
                        // Décision 2026-11-19-onglets-localisation-informations.
                        Tab::make(__('offer::offer.tabs.informations'))
                            ->schema([
                                // Les blocs d'informations, réordonnables (décision 2026-11-19-contrat-offer-informations).
                                Repeater::make('informations')
                                    ->hiddenLabel()
                                    ->helperText(__('offer::offer.informations.help'))
                                    ->relationship()
                                    ->orderColumn('position')
                                    // Aucun bloc vide d'office : les blocs sont facultatifs.
                                    ->defaultItems(0)
                                    ->maxItems(OfferInformation::MAX_PER_OFFER)
                                    ->addActionLabel(__('offer::offer.informations.add'))
                                    ->itemLabel(fn (array $state): ?string => $state['title'][Locales::default()] ?? null)
                                    ->collapsible()
                                    ->schema([
                                        TranslatableTabs::make(fn (string $locale): array => [
                                            TextInput::make("title.{$locale}")
                                                ->label(__('offer::offer.informations.title'))
                                                ->required($locale === Locales::default())
                                                ->maxLength(OfferInformation::TITLE_MAX_LENGTH),
                                            Textarea::make("description.{$locale}")
                                                ->label(__('offer::offer.informations.description'))
                                                ->required($locale === Locales::default())
                                                ->maxLength(OfferInformation::DESCRIPTION_MAX_LENGTH)
                                                ->rows(3),
                                        ], 'information'),
                                    ])
                                    ->columnSpanFull(),
                            ]),
                        // L'adresse et son indication (décision 2026-11-19-onglets-localisation-informations).
                        Tab::make(__('offer::offer.photos'))
                            ->schema([
                                SpatieMediaLibraryFileUpload::make('photos')
                                    ->hiddenLabel()
                                    ->collection(Offer::PHOTOS)
                                    // Ou un fichier de la bibliothèque de médias, traité comme un téléversement ; le sélecteur s'ouvre
                                    // et téléverse dans « Offres/Photos » de la bibliothèque, créé au besoin.
                                    ->hintAction(PickFromLibrary::make('Offres/Photos'))
                                    ->multiple()
                                    ->reorderable()
                                    ->image()
                                    ->acceptedFileTypes(OfferPhotoService::acceptedMimeTypes())
                                    ->maxSize(OfferPhotoService::maxUploadKb())
                                    ->maxFiles(OfferPhotoService::maxFiles())
                                    // Au moins la taille enregistrée (décision 2026-11-24-image-taille-minimale-enregistree).
                                    ->rules(OfferPhotoService::uploadRules())
                                    ->helperText(__('offer::offer.photos_help', ['pixels' => OfferPhotoService::minUploadSize()]))
                                    ->conversion('form')
                                    // Optimisées comme depuis l'app (décision 2026-11-24-avatar-photos-offre-conversions).
                                    ->saveUploadedFileUsing(
                                        fn (TemporaryUploadedFile $file, Offer $record): string => app(OfferPhotoService::class)
                                            ->store($record, $file->getRealPath())
                                            ->uuid,
                                    ),
                            ]),
                        // Lus seulement, comme ceux d'un partenaire : l'app les tient à jour (décision
                        // 2026-11-25-compteurs-offres).
                        Tab::make(__('offer::offer.tabs.stats'))
                            ->columns(2)
                            ->visibleOn('edit')
                            ->schema([
                                TextInput::make('views_count')
                                    ->label(__('offer::offer.views_count'))
                                    ->disabled()
                                    ->dehydrated(false),
                                TextInput::make('clicks_count')
                                    ->label(__('offer::offer.clicks_count'))
                                    ->disabled()
                                    ->dehydrated(false),
                            ]),
                    ]),
            ]);
    }
}
