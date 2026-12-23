<?php

namespace App\Filament\Resources;

use App\Filament\AbstractResource;
use App\Filament\NavigationGroup;
use App\Filament\Resources\SettingResource\Pages\EditSettings;
use App\Filament\Schemas\TranslatableTabs;
use App\Models\Setting;
use Bza\Form\Support\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;

/**
 * Réglages de l'application : une seule page, qui modifie l'unique ligne des
 * réglages (description traduite).
 */
class SettingResource extends AbstractResource
{
    protected static ?string $model = Setting::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 100;

    protected static ?string $slug = 'application';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // En onglets (décision 2026-11-23-application-en-onglets).
                Tabs::make('settings')
                    ->tabs([
                        Tab::make(__('settings.sections.general'))
                            ->schema([
                                // Traduite : un onglet par langue.
                                TranslatableTabs::make(fn (string $locale): array => [
                                    Textarea::make("description.{$locale}")
                                        ->label(__('settings.description'))
                                        ->helperText(__('settings.help.description'))
                                        ->maxLength(Field::TEXTAREA_MAX_LENGTH)
                                        ->rows(5),
                                ], 'description'),
                            ]),
                        // Combien de jours avant la fin « Prolonger » apparaît ; plus de période à la publication (décision
                        // 2026-12-05-sans-abonnement-gratuit).
                        Tab::make(__('settings.sections.display'))
                            ->columns(2)
                            ->schema([
                                // « Prolonger » et le compte à rebours, combien de jours avant la fin (décision
                                // 2026-12-04-delai-prolonger-par-type).
                                TextInput::make('offer_extend_days')
                                    ->label(__('settings.offer_extend_days'))
                                    ->helperText(__('settings.help.extend_days'))
                                    ->integer()
                                    ->minValue(0)
                                    ->maxValue(365)
                                    ->suffix(__('settings.days'))
                                    ->placeholder((string) Setting::EXTEND_DAYS_DEFAULT),
                                TextInput::make('partner_extend_days')
                                    ->label(__('settings.partner_extend_days'))
                                    ->helperText(__('settings.help.extend_days'))
                                    ->integer()
                                    ->minValue(0)
                                    ->maxValue(365)
                                    ->suffix(__('settings.days'))
                                    ->placeholder((string) Setting::EXTEND_DAYS_DEFAULT),
                                // « Bientôt terminé », à part de « Prolonger » (contrat 2026-12-22-rappels-de-fin-de-pack).
                                TextInput::make('pack_ending_days')
                                    ->label(__('settings.pack_ending_days'))
                                    ->helperText(__('settings.help.pack_ending_days'))
                                    ->integer()
                                    ->minValue(0)
                                    ->maxValue(365)
                                    ->suffix(__('settings.days'))
                                    ->placeholder((string) Setting::PACK_ENDING_DAYS_DEFAULT),
                            ]),
                        // Les abonnements ; leurs prix sont ceux des formules (décision 2026-12-04-formules-abonnement).
                        Tab::make(__('settings.sections.subscriptions'))
                            ->schema([
                                // Qui reçoit les messages des propriétaires (décision 2026-12-04-compte-des-abonnements).
                                Select::make('subscription_notify_user_id')
                                    ->label(__('settings.subscription_notify_user'))
                                    ->helperText(__('settings.help.subscription_notify_user'))
                                    ->options(fn (): array => self::backOfficeUsers())
                                    ->searchable(),
                                self::notifyUsersByCountry('country_subscription_notify_users'),
                            ]),
                        // Les instructions de paiement des abonnements, par pays seulement (décisions
                        // 2026-12-04-instructions-par-pays, 2026-12-04-sans-instructions-par-defaut et
                        // 2026-12-23-onglet-paiements).
                        Tab::make(__('settings.sections.payments'))
                            ->schema([
                                Repeater::make('country_payment_instructions')
                                    ->label(__('settings.country_payment_instructions'))
                                    ->helperText(__('settings.help.country_payment_instructions'))
                                    ->addActionLabel(__('settings.add_country_payment_instructions'))
                                    ->defaultItems(0)
                                    ->itemLabel(fn (array $state): ?string => self::countryName($state['country_id'] ?? null))
                                    ->collapsible()
                                    ->schema([
                                        Select::make('country_id')
                                            ->label(__('settings.country'))
                                            ->options(fn (): array => self::activeCountries())
                                            ->required()
                                            ->distinct()
                                            ->searchable(),
                                        TranslatableTabs::make(fn (string $locale): array => [
                                            Textarea::make("text.{$locale}")
                                                ->label(__('settings.payment_instructions'))
                                                ->maxLength(Field::TEXTAREA_MAX_LENGTH)
                                                ->rows(4),
                                        ], 'country_payment_instructions_text'),
                                    ])
                                    ->columnSpanFull(),
                            ]),
                        // Décision 2026-11-24-partenaire-compte-prevenu.
                        Tab::make(__('settings.sections.partners'))
                            ->schema([
                                Select::make('partner_notify_user_id')
                                    ->label(__('settings.partner_notify_user'))
                                    ->helperText(__('settings.help.partner_notify_user'))
                                    ->options(fn (): array => self::backOfficeUsers())
                                    ->searchable(),
                                self::notifyUsersByCountry('country_partner_notify_users'),
                                // La validité d'une invitation à rejoindre un partenaire (décision
                                // 2026-12-06-invitation-partenaire-duree-reglage).
                                TextInput::make('partner_invitation_days')
                                    ->label(__('settings.partner_invitation_days'))
                                    ->helperText(__('settings.help.partner_invitation_days'))
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(365)
                                    ->suffix(__('settings.days'))
                                    ->placeholder((string) Setting::PARTNER_INVITATION_DAYS_DEFAULT),
                            ]),
                        // Tout ce qui règle les réservations et leurs avis (décision 2026-12-23-onglet-reservations).
                        Tab::make(__('settings.sections.offers'))
                            ->schema([
                                // L'effacement d'une annonce supprimée (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
                                TextInput::make('offer_purge_months')
                                    ->label(__('settings.offer_purge_months'))
                                    ->helperText(__('settings.help.offer_purge_months'))
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(60)
                                    ->suffix(__('settings.months'))
                                    ->placeholder((string) Setting::OFFER_PURGE_MONTHS_DEFAULT),
                            ]),
                        Tab::make(__('settings.sections.bookings'))
                            ->schema([
                                // Le délai d'annulation d'une demande acceptée (décision 2026-12-02-annulation-48-heures).
                                TextInput::make('cancel_notice_hours')
                                    ->label(__('settings.cancel_notice_hours'))
                                    ->helperText(__('settings.help.cancel_notice_hours'))
                                    ->integer()
                                    ->minValue(0)
                                    ->maxValue(720)
                                    ->suffix(__('settings.hours'))
                                    ->placeholder((string) Setting::CANCEL_NOTICE_HOURS_DEFAULT),
                                // Le rappel à l'annonceur sans réponse (décision 2026-12-23-rappel-sans-reponse-72-heures).
                                TextInput::make('answer_reminder_hours')
                                    ->label(__('settings.answer_reminder_hours'))
                                    ->helperText(__('settings.help.answer_reminder_hours'))
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(720)
                                    ->suffix(__('settings.hours'))
                                    ->placeholder((string) Setting::ANSWER_REMINDER_HOURS_DEFAULT),
                                // Le délai pendant lequel un avis reste modifiable (décision 2026-12-02-avis-modifiable-14-jours).
                                TextInput::make('review_edit_days')
                                    ->label(__('settings.review_edit_days'))
                                    ->helperText(__('settings.help.review_edit_days'))
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(365)
                                    ->suffix(__('settings.days'))
                                    ->placeholder((string) Setting::REVIEW_EDIT_DAYS_DEFAULT),
                            ]),
                        // Décision 2026-11-19-age-minimum.
                        Tab::make(__('settings.sections.users'))
                            ->schema([
                                TextInput::make('minimum_age')
                                    ->label(__('settings.minimum_age'))
                                    ->helperText(__('settings.help.minimum_age'))
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(120)
                                    ->suffix(__('settings.years')),
                                // Le rôle des nouveaux comptes de l'app (décision 2026-11-29-role-par-defaut).
                                Select::make('default_role_id')
                                    ->label(__('settings.default_role'))
                                    ->helperText(__('settings.help.default_role'))
                                    ->options(fn (): array => Setting::assignableRoles()->orderBy('name')->pluck('name', 'id')->all())
                                    ->placeholder(RoleEnum::MEMBER->value),
                                // Le nombre maximal de listes de favoris d'un membre (décision 2026-12-01-limite-listes-reglage).
                                TextInput::make('max_wishlists')
                                    ->label(__('settings.max_wishlists'))
                                    ->helperText(__('settings.help.max_wishlists'))
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(50)
                                    ->placeholder((string) Setting::MAX_WISHLISTS_DEFAULT),
                            ]),
                        // Décision 2026-11-23-accueil-nombres-reglables.
                        Tab::make(__('settings.sections.home'))
                            ->columns(2)
                            ->schema([
                                TextInput::make('home_offers_per_city')
                                    ->label(__('settings.home_offers_per_city'))
                                    ->helperText(__('settings.help.home_count'))
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(50)
                                    ->placeholder((string) Setting::HOME_DEFAULT_COUNT),
                                TextInput::make('home_partners')
                                    ->label(__('settings.home_partners'))
                                    ->helperText(__('settings.help.home_count'))
                                    ->integer()
                                    ->minValue(1)
                                    ->maxValue(50)
                                    ->placeholder((string) Setting::HOME_DEFAULT_COUNT),
                                // Décision 2026-11-25-bloc-a-la-une.
                                TextInput::make('home_featured')
                                    ->label(__('settings.home_featured'))
                                    ->helperText(__('settings.help.home_featured'))
                                    ->integer()
                                    ->minValue(Setting::HOME_FEATURED_MIN)
                                    ->maxValue(Setting::HOME_FEATURED_MAX)
                                    ->placeholder((string) Setting::HOME_FEATURED_DEFAULT),
                            ]),
                    ]),
            ]);
    }

    /** Un compte prévenu par pays, un pays une seule fois (décision 2026-12-23-comptes-prevenus-par-pays). */
    private static function notifyUsersByCountry(string $name): Repeater
    {
        return Repeater::make($name)
            ->label(__('settings.country_notify_users'))
            ->helperText(__('settings.help.country_notify_users'))
            ->addActionLabel(__('settings.add_country_payment_instructions'))
            ->defaultItems(0)
            ->itemLabel(fn (array $state): ?string => self::countryName($state['country_id'] ?? null))
            ->columns(2)
            ->schema([
                Select::make('country_id')
                    ->label(__('settings.country'))
                    ->options(fn (): array => self::activeCountries())
                    ->required()
                    ->distinct()
                    ->searchable(),
                Select::make('user_id')
                    ->label(__('settings.notify_user'))
                    ->options(fn (): array => self::backOfficeUsers())
                    ->required()
                    ->searchable(),
            ])
            ->columnSpanFull();
    }

    /**
     * Les comptes du back-office (super-administrateurs, accès au back-office) : « Prénom Nom (e-mail) », par nom.
     *
     * @return array<int, string>
     */
    private static function backOfficeUsers(): array
    {
        return User::role(RoleEnum::SUPER_ADMIN->value)->get()
            ->merge(User::permission(PermissionEnum::ACCESS_ADMIN->value)->get())
            ->unique(fn (User $user): int => (int) $user->getKey())
            ->sortBy(fn (User $user): string => (string) $user->full_name)
            ->mapWithKeys(fn (User $user): array => [(int) $user->getKey() => $user->full_name.' ('.$user->email.')'])
            ->all();
    }

    /**
     * Les pays actifs, par nom, pour les réglages par pays.
     *
     * @return array<int, string>
     */
    private static function activeCountries(): array
    {
        return Country::query()->active()->get()
            ->mapWithKeys(fn (Country $country): array => [(int) $country->getKey() => (string) $country->name])
            ->sort()
            ->all();
    }

    /** Le nom du pays `$id`, en titre d'une ligne d'un réglage par pays ; sans pays : `null`. */
    private static function countryName(mixed $id): ?string
    {
        $country = $id === null || $id === '' ? null : Country::query()->find($id);

        return $country?->name;
    }

    public static function getPages(): array
    {
        return [
            'index' => EditSettings::route('/'),
        ];
    }

    public static function getNavigationGroup(): ?string
    {
        return NavigationGroup::Settings->label();
    }

    public static function getNavigationLabel(): string
    {
        return __('settings.title');
    }

    public static function getModelLabel(): string
    {
        return __('settings.title');
    }

    public static function getPluralModelLabel(): string
    {
        return __('settings.title');
    }
}
