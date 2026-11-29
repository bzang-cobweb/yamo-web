<?php

namespace Modules\Auth\Filament\Resources\UserResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Models\User;
use Modules\Auth\Services\IdentityDocumentService;

class EditUser extends EditRecord
{
    use HasRecordTitleBreadcrumbs;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->validateIdentityAction(),
            $this->revokeIdentityAction(),
            DeleteAction::make(),
        ];
    }

    /**
     * « Valider l'identité » (décision 2026-11-25-identification) : après avoir regardé ses pièces d'identité, l'équipe
     * confirme ; la date d'identification est maintenant, sans formulaire (décision 2026-11-29-validation-identite-sans-date).
     */
    private function validateIdentityAction(): Action
    {
        return Action::make('validateIdentity')
            ->label(__('auth::identity.admin.validate'))
            ->icon('heroicon-o-identification')
            ->color('success')
            ->visible(fn (User $record): bool => ! $record->isIdentified())
            ->authorize(fn (User $record): bool => (bool) auth()->user()?->can('update', $record))
            ->requiresConfirmation()
            ->action(function (User $record): void {
                $record->forceFill(['identified_at' => now()])->save();
                // Les photos validées : retirées plus tard par l'utilisateur, elles sont archivées (décision
                // 2026-11-29-identite-revalidee-et-archivee).
                app(IdentityDocumentService::class)->markValidated($record);
                $this->refreshFormData(['identified_at']);
                Notification::make()->success()->title(__('auth::identity.admin.validated'))->send();
            });
    }

    /** Retirer l'identification : la date est vidée, le compte n'est plus affiché comme identifié. */
    private function revokeIdentityAction(): Action
    {
        return Action::make('revokeIdentity')
            ->label(__('auth::identity.admin.revoke'))
            ->icon('heroicon-o-x-circle')
            ->color('gray')
            ->requiresConfirmation()
            ->visible(fn (User $record): bool => $record->isIdentified())
            ->authorize(fn (User $record): bool => (bool) auth()->user()?->can('update', $record))
            ->action(function (User $record): void {
                $record->forceFill(['identified_at' => null])->save();
                $this->refreshFormData(['identified_at']);
                Notification::make()->success()->title(__('auth::identity.admin.revoked'))->send();
            });
    }
}
