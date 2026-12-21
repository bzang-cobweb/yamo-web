<?php

namespace Modules\Auth\Filament\Resources\UserResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Models\User;
use Modules\Auth\Services\AccountClosureService;
use Modules\Auth\Services\IdentityDocumentService;
use Modules\Auth\Services\SuspensionService;

class EditUser extends EditRecord
{
    use HasRecordTitleBreadcrumbs;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->validateIdentityAction(),
            $this->revokeIdentityAction(),
            $this->suspendAction(),
            $this->reactivateAction(),
            // Supprimer depuis la fiche, c'est fermer le compte comme depuis un signalement, sans motif (contrat
            // 2026-12-21-mesures-d-un-signalement) : réservations à venir annulées, annonces désactivées, e-mail.
            DeleteAction::make()
                ->modalDescription(__('auth::measure.confirm_deletion'))
                ->using(function (User $record): bool {
                    $by = auth()->user();
                    app(AccountClosureService::class)->close($record, $by instanceof User ? $by : null);

                    return true;
                }),
        ];
    }

    /**
     * « Suspendre » (contrat 2026-12-20-suspension-et-suite-des-signalements) : un motif obligatoire, interne ; plus de
     * connexion, ses annonces et sa page masquées aux autres. Pas son propre compte.
     */
    private function suspendAction(): Action
    {
        return Action::make('suspend')
            ->label(__('auth::user.suspend'))
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->visible(fn (User $record): bool => ! $record->isSuspended() && ! $record->is(auth()->user()))
            ->authorize(fn (User $record): bool => (bool) auth()->user()?->can('update', $record))
            ->modalDescription(__('auth::user.suspend_confirm'))
            ->schema([
                Textarea::make('reason')
                    ->label(__('auth::user.suspension_reason'))
                    ->helperText(__('auth::user.suspension_reason_help'))
                    ->required()
                    ->maxLength(1000),
            ])
            ->action(function (User $record, array $data): void {
                $by = auth()->user();
                app(SuspensionService::class)->suspend($record, (string) $data['reason'], $by instanceof User ? $by : null);
                $this->refreshFormData(['suspended_at']);
                Notification::make()->success()->title(__('auth::user.suspend_done'))->send();
            });
    }

    /** « Réactiver » : tout revient comme avant. */
    private function reactivateAction(): Action
    {
        return Action::make('reactivate')
            ->label(__('auth::user.reactivate'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('success')
            ->visible(fn (User $record): bool => $record->isSuspended())
            ->authorize(fn (User $record): bool => (bool) auth()->user()?->can('update', $record))
            ->requiresConfirmation()
            ->modalDescription(__('auth::user.reactivate_confirm'))
            ->action(function (User $record): void {
                app(SuspensionService::class)->reactivate($record);
                $this->refreshFormData(['suspended_at']);
                Notification::make()->success()->title(__('auth::user.reactivate_done'))->send();
            });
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
