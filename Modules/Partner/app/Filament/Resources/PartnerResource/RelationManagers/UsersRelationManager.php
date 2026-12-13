<?php

namespace Modules\Partner\Filament\Resources\PartnerResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Models\User;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerNotifierService;

/**
 * Les comptes rattachés à un partenaire (décision 2026-11-24-partenaires-par-les-membres) : ils le modifient depuis
 * l'app ; un administrateur (`is_admin`) peut aussi le retirer. On les rattache et on les détache ici, et on coche
 * qui est administrateur ; il faut pouvoir modifier le partenaire. Toujours un administrateur : le premier rattaché le
 * devient, le dernier ne perd ni son rôle ni son rattachement (décision 2026-12-13-partenaire-toujours-un-administrateur).
 */
class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (User $record): string => $record->getFilamentName().' ('.$record->email.')')
            ->columns([
                TextColumn::make('name')
                    ->label(__('partner::partner.fields.user'))
                    ->state(fn (User $record): string => $record->getFilamentName())
                    ->searchable(['name', 'first_name', 'last_name', 'email']),
                TextColumn::make('email')
                    ->label(__('partner::partner.fields.contact_email')),
                IconColumn::make('pivot.is_admin')
                    ->label(__('partner::partner.fields.is_admin'))
                    ->boolean(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->recordSelectSearchColumns(['name', 'first_name', 'last_name', 'email'])
                    ->preloadRecordSelect()
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Toggle::make('is_admin')->label(__('partner::partner.fields.is_admin')),
                    ])
                    // Le premier compte rattaché ouvre son fil, s'il n'en a pas (décision 2026-12-03-partenaire-fil-des-le-depart) ;
                    // sans administrateur encore, il le devient (décision 2026-12-13-partenaire-toujours-un-administrateur).
                    ->after(function (): void {
                        $this->partner()->ensureAdmin();
                        app(PartnerNotifierService::class)->startThread($this->partner());
                    })
                    ->visible(fn (): bool => $this->canManage()),
            ])
            ->recordActions([
                // Administrateur ou pas : un geste.
                Action::make('toggleAdmin')
                    ->label(fn (User $record): string => $record->pivot->is_admin ? __('partner::partner.fields.remove_admin') : __('partner::partner.fields.make_admin'))
                    ->action(function (User $record): void {
                        // Le dernier administrateur garde son rôle (décision 2026-12-13-partenaire-toujours-un-administrateur).
                        if ($this->keepsLastAdmin($record)) {
                            return;
                        }
                        $this->partner()->users()->updateExistingPivot($record->getKey(), ['is_admin' => ! $record->pivot->is_admin]);
                    })
                    ->visible(fn (User $record): bool => $this->canManage() && ! $this->keepsLastAdmin($record)),
                DetachAction::make()->visible(fn (User $record): bool => $this->canDetach($record)),
            ]);
    }

    private function canManage(): bool
    {
        return (bool) auth()->user()?->can('update', $this->getOwnerRecord());
    }

    private function partner(): Partner
    {
        /** @var Partner $partner */
        $partner = $this->getOwnerRecord();

        return $partner;
    }

    /** Son seul administrateur, avec d'autres comptes encore rattachés : ni son rôle ni son rattachement ne se retirent. */
    private function keepsLastAdmin(User $record): bool
    {
        return $this->partner()->isLastAdmin($record->getKey()) && $this->partner()->users()->count() > 1;
    }

    /**
     * « Comptes (2) ».
     */
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        /** @var Partner $ownerRecord */
        return __('partner::partner.admins').' ('.$ownerRecord->users()->count().')';
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (bool) auth()->user()?->can('view', $ownerRecord);
    }

    protected function canAttach(): bool
    {
        return $this->canManage();
    }

    protected function canDetach(Model $record): bool
    {
        return $this->canManage() && ! ($record instanceof User && $this->keepsLastAdmin($record));
    }
}
