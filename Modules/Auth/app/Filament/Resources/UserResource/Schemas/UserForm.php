<?php

namespace Modules\Auth\Filament\Resources\UserResource\Schemas;

use Bza\Form\Support\Field;
use Bza\Form\Support\Locales;
use Bza\MediaManager\Filament\Forms\PickFromLibrary;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Forms\PersonalInfoForm;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\User;
use Modules\Auth\Services\AvatarService;
use Modules\Auth\Services\IdentityDocumentService;
use Modules\Auth\Support\AuthChannels;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Location\Filament\Forms\SingleCountry;
use Modules\Location\Models\Country;
use Propaganistas\LaravelPhone\Rules\Phone;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

abstract class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // Des onglets plutôt que des sections (décision 2026-11-25-utilisateur-onglets).
                Tabs::make('user')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        static::getGeneralTab(),
                        static::getIdentityTab(),
                        static::getSuspensionTab(),
                        static::getBlocksTab(),
                        static::getMeasuresTab(),
                        static::getAccessTab(),
                    ]),
            ]);
    }

    public static function getGeneralTab(): Tab
    {
        return Tab::make(__('auth::user.sections.general'))
            ->columns(2)
            ->schema([
                static::getAvatarField(),
                TextInput::make('name')
                    ->label(__('auth::user.name'))
                    ->helperText(__('auth::user.name_help'))
                    ->maxLength(User::NAME_MAX_LENGTH)
                    ->unique(ignoreRecord: true)
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('first_name')
                    ->label(__('auth::user.first_name'))
                    ->maxLength(255)
                    ->required(),
                TextInput::make('last_name')
                    ->label(__('auth::user.last_name'))
                    ->maxLength(255)
                    ->required(),
                // Mêmes règles que le formulaire Informations personnelles de l'app.
                DatePicker::make('birth_date')
                    ->label(__('auth::user.birth_date'))
                    ->native(false)
                    ->displayFormat('d.m.Y')
                    ->minDate(PersonalInfoForm::BIRTH_DATE_MIN)
                    ->maxDate(now()),
                // Plus de pays ni de région : ceux de l'adresse de résidence (décision 2026-12-07-pays-region-de-la-residence).
                Textarea::make('description')
                    ->label(__('auth::user.description'))
                    ->maxLength(Field::TEXTAREA_MAX_LENGTH)
                    ->rows(4)
                    ->columnSpanFull(),
                // Un compte a un e-mail et/ou un téléphone, jamais aucun des deux ;
                // un canal désactivé dans l'application disparaît (sa valeur reste en base).
                TextInput::make('email')
                    ->label(__('auth::user.email'))
                    ->email()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->visible(AuthChannels::email())
                    ->required(! AuthChannels::phone())
                    ->when(AuthChannels::both(), fn (TextInput $input): TextInput => $input->requiredWithout('phone')),
                SingleCountry::lock(Select::make('phone_country_id')
                    ->label(__('auth::user.phone_country'))
                    ->options(fn (): array => Country::query()->active()->get()
                        ->mapWithKeys(fn (Country $country): array => [$country->getKey() => $country->label().' ('.$country->dial_code.')'])
                        ->sort()
                        ->all())
                    ->searchable()
                    ->visible(AuthChannels::phone())
                    ->requiredWith('phone'))
                    // Sans numéro, pas de pays du téléphone, même choisi d'office.
                    ->dehydrateStateUsing(fn (mixed $state, Get $get): mixed => blank($get('phone')) ? null : $state),
                TextInput::make('phone')
                    ->label(__('auth::user.phone'))
                    ->tel()
                    ->unique(ignoreRecord: true)
                    ->visible(AuthChannels::phone())
                    ->required(! AuthChannels::email())
                    ->when(AuthChannels::both(), fn (TextInput $input): TextInput => $input->requiredWithout('email'))
                    // Numéro vérifié selon le pays choisi, enregistré en E.164.
                    ->rule(fn (Get $get) => (new Phone)->country(Country::query()->find($get('phone_country_id'))?->code ?? 'ZZ'))
                    ->dehydrateStateUsing(fn (?string $state, Get $get): ?string => blank($state) ? null
                        : PhoneNumbers::toE164($state, (string) Country::query()->find($get('phone_country_id'))?->code)),
                Select::make('locale')
                    ->label(__('auth::user.locale'))
                    ->options(Locales::options())
                    ->default(Locales::default())
                    ->selectablePlaceholder(false)
                    ->required(),
                TextInput::make('password')
                    ->label(__('auth::user.password'))
                    ->password()
                    ->revealable()
                    ->maxLength(255)
                    ->required(fn (Page $livewire): bool => $livewire instanceof CreateRecord)
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (Page $livewire): ?string => $livewire instanceof CreateRecord ? null : __('auth::user.password_help')),
            ]);
    }

    /**
     * Photo de profil : mêmes règles et même optimisation que l'API
     * (`AvatarService`) ; l'original n'est pas conservé.
     */
    public static function getAvatarField(): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make('avatar')
            ->label(__('auth::user.avatar'))
            ->collection(AvatarService::COLLECTION)
            // Ou un fichier de la bibliothèque de médias, traité comme un téléversement ; le sélecteur s'ouvre
            // et téléverse dans « Utilisateurs/Photos de profil » de la bibliothèque, créé au besoin.
            ->hintAction(PickFromLibrary::make('Utilisateurs/Photos de profil'))
            ->conversion('detail')
            ->avatar()
            ->image()
            ->acceptedFileTypes(AvatarService::acceptedMimeTypes())
            ->maxSize(AvatarService::maxUploadKb())
            // Au moins la taille enregistrée (décision 2026-11-24-image-taille-minimale-enregistree).
            ->rules(AvatarService::uploadRules())
            ->saveUploadedFileUsing(
                fn (TemporaryUploadedFile $file, User $record): string => app(AvatarService::class)
                    ->store($record, $file->getRealPath())
                    ->uuid,
            )
            ->columnSpanFull();
    }

    /**
     * Sa suspension, quand il l'est (contrat 2026-12-20-suspension-et-suite-des-signalements) : depuis quand, par qui, et
     * le motif interne ; « Suspendre » et « Réactiver » sont en haut de la page.
     */
    public static function getSuspensionTab(): Tab
    {
        return Tab::make(__('auth::user.suspension'))
            ->visible(fn (Page $livewire, ?User $record): bool => ! $livewire instanceof CreateRecord && $record?->isSuspended() === true)
            ->schema([
                TextEntry::make('suspended_at')
                    ->label(__('auth::user.suspended_at'))
                    ->dateTime('d.m.Y H:i'),
                TextEntry::make('suspender.display_name')
                    ->label(__('auth::user.suspended_by'))
                    ->placeholder('—'),
                TextEntry::make('suspension_reason')
                    ->label(__('auth::user.suspension_reason'))
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Ses blocages, quand il en a (contrat 2026-12-20-bloquer-un-membre) : combien de membres il a bloqués, par combien il
     * est bloqué ; pour information, l'équipe n'a rien à faire.
     */
    public static function getBlocksTab(): Tab
    {
        $count = fn (string $column, ?User $record): int => $record === null ? 0 : MemberBlock::query()->where($column, $record->getKey())->count();
        $members = fn (int $count): string => trans_choice('auth::block.members_count', $count, ['count' => $count]);

        return Tab::make(__('auth::block.list'))
            ->visible(fn (Page $livewire, ?User $record): bool => ! $livewire instanceof CreateRecord && ($count('blocker_id', $record) + $count('blocked_id', $record)) > 0)
            ->schema([
                TextEntry::make('blocks')
                    ->label(__('auth::block.admin_blocks'))
                    ->state(fn (?User $record): string => $members($count('blocker_id', $record))),
                TextEntry::make('blocked_by')
                    ->label(__('auth::block.admin_blocked_by'))
                    ->state(fn (?User $record): string => $members($count('blocked_id', $record))),
            ]);
    }

    /**
     * Les mesures prises sur lui, quand il y en a (contrat 2026-12-21-mesures-d-un-signalement) : ses avertissements, ses
     * annonces désactivées ou supprimées et ses avis retirés par l'équipe (pour repérer une récidive), les séjours qui
     * n'ont pas eu lieu à cause de lui, sa fermeture.
     */
    public static function getMeasuresTab(): Tab
    {
        $warnings = fn (?User $record): int => $record === null ? 0 : MemberMeasure::query()->where('user_id', $record->getKey())->where('kind', MemberMeasure::WARNING)->count();
        // Supprimées par l'équipe, pas encore restaurées.
        $deleted = fn (?User $record): int => $record === null ? 0 : MemberMeasure::query()->where('user_id', $record->getKey())->where('kind', MemberMeasure::OFFER_DELETED)->whereNull('ended_at')->count();
        $removed = fn (?User $record, string $kind): int => $record === null ? 0 : MemberMeasure::query()->where('user_id', $record->getKey())->where('kind', $kind)->whereNull('ended_at')->count();
        $reviews = fn (?User $record): int => $removed($record, MemberMeasure::REVIEW_REMOVED);
        $replies = fn (?User $record): int => $removed($record, MemberMeasure::REPLY_REMOVED);
        $deactivated = fn (?User $record): int => $record === null || ! app()->bound(MemberModeration::class) ? 0 : app(MemberModeration::class)->deactivatedOffersCount($record);
        $noStays = fn (?User $record): array => $record === null || ! app()->bound(MemberModeration::class) ? [] : app(MemberModeration::class)->noStayCounts($record);
        $anyNoStay = fn (?User $record): bool => collect($noStays($record))->flatten(1)->sum('total') > 0;
        // « Séjours : 3 (montré aux membres : 2) · Visites : 1 (montré aux membres : rien) » : l'équipe sait ce que les autres lisent.
        $noStayLine = fn (?User $record, string $kind): string => collect($noStays($record)[$kind] ?? [])
            ->map(fn (array $count, string $type): string => __('auth::measure.no_stay_count.'.$type, ['total' => $count['total'], 'shown' => $count['shown'] ?: __('auth::measure.no_stay_count.nothing')]))
            ->implode(' · ');

        return Tab::make(__('auth::measure.admin.tab'))
            ->visible(fn (Page $livewire, ?User $record): bool => ! $livewire instanceof CreateRecord && ($warnings($record) + $deactivated($record) + $deleted($record) + $reviews($record) + $replies($record) > 0 || $anyNoStay($record) || $record?->isClosed() === true))
            ->schema([
                TextEntry::make('measure_warnings')
                    ->label(__('auth::measure.admin.warnings'))
                    ->state(fn (?User $record): int => $warnings($record)),
                TextEntry::make('measure_deactivated_offers')
                    ->label(__('auth::measure.deactivated_offers'))
                    ->state(fn (?User $record): int => $deactivated($record)),
                TextEntry::make('measure_deleted_offers')
                    ->label(__('auth::measure.deleted_offers'))
                    ->state(fn (?User $record): int => $deleted($record)),
                TextEntry::make('measure_removed_reviews')
                    ->label(__('auth::measure.removed_reviews'))
                    ->state(fn (?User $record): int => $reviews($record)),
                TextEntry::make('measure_removed_replies')
                    ->label(__('auth::measure.removed_replies'))
                    ->state(fn (?User $record): int => $replies($record)),
                TextEntry::make('measure_no_shows')
                    ->label(__('auth::measure.no_shows'))
                    ->state(fn (?User $record): string => $noStayLine($record, 'absent')),
                TextEntry::make('measure_no_accesses')
                    ->label(__('auth::measure.no_accesses'))
                    ->state(fn (?User $record): string => $noStayLine($record, 'no_access')),
                TextEntry::make('closed_at')
                    ->label(__('auth::measure.admin.closed_at'))
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—'),
            ]);
    }

    /**
     * L'identification (décision 2026-11-25-identification) : la date, remplie par « Valider l'identité » en haut de
     * la page, et les pièces d'identité envoyées depuis l'app, ouvertes par un lien signé de quelques minutes (elles
     * restent sur le disque privé). À la modification seulement.
     */
    public static function getIdentityTab(): Tab
    {
        return Tab::make(__('auth::identity.admin.section'))
            ->visible(fn (Page $livewire): bool => ! $livewire instanceof CreateRecord)
            ->schema([
                TextEntry::make('identified_at')
                    ->label(__('auth::identity.admin.identified_at'))
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—'),
                // Le pays et le type de la pièce saisis dans l'app (décision 2026-11-27-identite-pays-et-type-de-piece).
                TextEntry::make('identity_country')
                    ->label(__('auth::identity.admin.country'))
                    ->state(fn (?User $record): ?string => $record?->identityCountry?->label())
                    ->placeholder('—'),
                TextEntry::make('identity_document_type')
                    ->label(__('auth::identity.admin.document_type'))
                    ->state(fn (?User $record): ?string => $record?->identity_document_type?->label())
                    ->placeholder('—'),
                TextEntry::make('identity_documents')
                    ->label(__('auth::identity.admin.documents'))
                    ->state(fn (?User $record): array => $record === null ? [] : self::documentLinks(app(IdentityDocumentService::class)->active($record)))
                    ->html()
                    ->listWithLineBreaks()
                    ->placeholder(__('auth::identity.admin.no_documents')),
                // Validées puis retirées par l'utilisateur : gardées (décision 2026-11-29-identite-revalidee-et-archivee).
                TextEntry::make('identity_archive')
                    ->label(__('auth::identity.admin.archive'))
                    ->state(fn (?User $record): array => $record === null ? [] : self::documentLinks(app(IdentityDocumentService::class)->archived($record)))
                    ->html()
                    ->listWithLineBreaks()
                    ->placeholder('—'),
            ]);
    }

    /**
     * Des liens signés de quelques minutes vers des photos de pièce d'identité.
     *
     * @param  iterable<Media>  $media
     * @return list<string>
     */
    private static function documentLinks(iterable $media): array
    {
        $links = [];
        foreach ($media as $item) {
            $links[] = '<a href="'.e($item->getTemporaryUrl(now()->addMinutes(10))).'" target="_blank" rel="noopener" class="underline">'.e($item->file_name).'</a>';
        }

        return $links;
    }

    public static function getAccessTab(): Tab
    {
        return Tab::make(__('auth::user.sections.access'))
            ->schema([
                Select::make('roles')
                    ->label(__('auth::role.title'))
                    ->relationship(
                        'roles',
                        'name',
                        // Seul un super administrateur peut attribuer le rôle super administrateur.
                        modifyQueryUsing: fn (Builder $query): Builder => auth()->user()?->isSuperAdmin()
                            ? $query
                            : $query->where('name', '!=', RoleEnum::SUPER_ADMIN->value),
                    )
                    ->multiple()
                    ->preload()
                    ->searchable(),
            ]);
    }
}
