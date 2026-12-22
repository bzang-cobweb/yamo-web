<?php

namespace Modules\Auth\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Filament\Resources\UserResource\Pages\CreateUser;
use Modules\Auth\Filament\Resources\UserResource\Pages\EditUser;
use Modules\Auth\Filament\Resources\UserResource\Pages\ListUsers;
use Modules\Auth\Filament\Resources\UserResource\RelationManagers\AddressesRelationManager;
use Modules\Auth\Filament\Resources\UserResource\RelationManagers\PhonesRelationManager;
use Modules\Auth\Filament\Resources\UserResource\Schemas\UserForm;
use Modules\Auth\Filament\Resources\UserResource\Tables\UserTable;
use Modules\Auth\Models\User;
use Modules\Auth\Services\AccountClosureService;
use Modules\Auth\Services\AccountEmptyingService;
use Modules\Auth\Support\AuthChannels;

class UserResource extends AbstractAuthResource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'last_name';

    /**
     * Modifier, supprimer, restaurer, vider. Supprimer passe toujours par `AccountClosureService`, depuis la liste comme
     * depuis la fiche (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
     *
     * @return array<int, Action>
     */
    public static function getActions(): array
    {
        return [
            EditAction::make(),
            self::deleteAction(),
            RestoreAction::make(),
            self::emptyAction(),
        ];
    }

    /**
     * Supprimer, c'est fermer le compte comme depuis un signalement (contrat 2026-12-21-mesures-d-un-signalement) :
     * réservations à venir annulées, annonces désactivées, e-mail ; la règle enfreinte, facultative, lui est rappelée.
     */
    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->modalDescription(__('auth::measure.confirm_deletion'))
            ->schema([
                Select::make('rule')
                    ->label(__('auth::measure.admin.rule'))
                    ->helperText(__('auth::measure.admin.rule_optional_help'))
                    ->options(MemberReportReasonEnum::memberOptions()),
            ])
            ->using(function (User $record, array $data): bool {
                self::close($record, MemberReportReasonEnum::tryFrom((string) ($data['rule'] ?? '')));

                return true;
            });
    }

    /**
     * Le compte supprimé vidé sans attendre la fin du délai, par le même code que la tâche de chaque nuit. Pendant un séjour en
     * cours, impossible : la fenêtre le dit.
     */
    private static function emptyAction(): Action
    {
        return Action::make('empty')
            ->label(__('auth::user.empty'))
            ->icon('heroicon-o-archive-box-x-mark')
            ->color('danger')
            ->visible(fn (User $record): bool => $record->trashed() && ! $record->isEmptied())
            ->authorize('forceDelete')
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => ($until = AccountEmptyingService::heldUntil($record)) === null
                ? (string) __('auth::user.empty_confirm', ['name' => (string) $record->name])
                : (string) __('auth::user.empty_held', ['date' => $until->copy()->locale(app()->getLocale())->isoFormat('ll')]))
            ->modalSubmitAction(fn (Action $action, User $record): Action|false => AccountEmptyingService::heldUntil($record) === null ? $action : false)
            ->action(function (User $record): void {
                $emptied = app(AccountEmptyingService::class)->empty($record);
                $notification = Notification::make()->title(__($emptied ? 'auth::user.empty_done' : 'auth::user.empty_refused'));
                ($emptied ? $notification->success() : $notification->danger())->send();
            });
    }

    /** @return array<int, ActionGroup> */
    public static function getBulkActions(): array
    {
        return [
            BulkActionGroup::make([
                DeleteBulkAction::make()
                    ->authorizeIndividualRecords('delete')
                    ->modalDescription(__('auth::measure.confirm_deletion'))
                    ->using(fn (Collection $records) => $records->each(fn (User $record) => self::close($record, null))),
            ]),
        ];
    }

    private static function close(User $record, ?MemberReportReasonEnum $rule): void
    {
        $by = auth()->user();
        app(AccountClosureService::class)->close($record, $by instanceof User ? $by : null, rule: $rule);
    }

    /** Vidé, un compte n'est plus dans la liste, même parmi les supprimés ; ses packs, achats et réservations se consultent. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNull('emptied_at');
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UserTable::configure($table);
    }

    /**
     * Ses adresses, sur le pivot (décision 2026-11-18-adresses-liste-generique).
     */
    public static function getRelations(): array
    {
        return [
            AddressesRelationManager::class,
            // Numéros supplémentaires (décision 2026-11-27-plusieurs-numeros).
            PhonesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    public static function getRecordTitle(?Model $record): ?string
    {
        return $record instanceof User ? $record->full_name : null;
    }

    public static function getGloballySearchableAttributes(): array
    {
        // Les identifiants ne sont cherchés que sur les canaux actifs de l'application.
        return [
            'name', 'first_name', 'last_name',
            ...(AuthChannels::email() ? ['email'] : []),
            ...(AuthChannels::phone() ? ['phone'] : []),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('auth::user.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('auth::user.plural');
    }
}
