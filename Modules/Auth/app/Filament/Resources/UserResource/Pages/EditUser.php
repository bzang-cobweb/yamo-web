<?php

namespace Modules\Auth\Filament\Resources\UserResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use App\Filament\TeamMessages;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Collection;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Filament\MemberMeasureThread;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Forms\MemberReportForm;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\User;
use Modules\Auth\Services\AccountClosureService;
use Modules\Auth\Services\IdentityDocumentService;
use Modules\Auth\Services\MemberMeasureService;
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
            // Avertir, suspendre, supprimer d'elle-même, sans signalement (contrat 2026-12-21-mesures-sans-signalement).
            $this->warnAction(),
            $this->measureMessagesAction(),
            $this->suspendAction(),
            $this->reactivateAction(),
            // Supprimer depuis la fiche, c'est fermer le compte comme depuis un signalement, sans motif (contrat
            // 2026-12-21-mesures-d-un-signalement) : réservations à venir annulées, annonces désactivées, e-mail.
            DeleteAction::make()
                ->modalDescription(__('auth::measure.confirm_deletion'))
                ->schema([self::ruleField(required: false)])
                ->using(function (User $record, array $data): bool {
                    $by = auth()->user();
                    app(AccountClosureService::class)->close($record, $by instanceof User ? $by : null, rule: MemberReportReasonEnum::tryFrom((string) ($data['rule'] ?? '')));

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
                // La règle montrée au membre, facultative ; le motif ci-dessus reste interne.
                self::ruleField(required: false),
            ])
            ->action(function (User $record, array $data): void {
                $by = auth()->user();
                app(SuspensionService::class)->suspend($record, (string) $data['reason'], $by instanceof User ? $by : null, rule: MemberReportReasonEnum::tryFrom((string) ($data['rule'] ?? '')));
                $this->refreshFormData(['suspended_at']);
                Notification::make()->success()->title(__('auth::user.suspend_done'))->send();
            });
    }

    /** La règle enfreinte, montrée au membre dans son fil. */
    private static function ruleField(bool $required): Select
    {
        return Select::make('rule')
            ->label(__('auth::measure.admin.rule'))
            ->helperText(__($required ? 'auth::measure.admin.rule_help' : 'auth::measure.admin.rule_optional_help'))
            ->options(MemberReportReasonEnum::memberOptions())
            ->required($required);
    }

    /**
     * « Avertir » (contrat 2026-12-21-mesures-sans-signalement) : la règle enfreinte, obligatoire ; le même fil
     * « Avertissement » que depuis un signalement. Pas son propre compte.
     */
    private function warnAction(): Action
    {
        return Action::make('warn')
            ->label(__('auth::measure.admin.warn'))
            ->icon('heroicon-o-exclamation-triangle')
            ->color('warning')
            ->visible(fn (User $record): bool => ! $record->trashed() && ! $record->is(auth()->user()))
            ->authorize(fn (User $record): bool => (bool) auth()->user()?->can('update', $record))
            ->modalSubmitActionLabel(__('auth::measure.admin.warn'))
            ->schema([self::ruleField(required: true)])
            ->action(function (User $record, array $data): void {
                $by = auth()->user();
                app(MemberMeasureService::class)->warn($record, MemberReportReasonEnum::from((string) $data['rule']), $by instanceof User ? $by : null);
                Notification::make()->success()->title(__('auth::measure.admin.warned'))->send();
            });
    }

    /**
     * « Messages » : ses fils d'avertissement et d'annonce désactivée, le plus récent en dernier ; la réponse, signée
     * « Stay », va au plus récent (contrat 2026-12-21-mesures-sans-signalement).
     */
    private function measureMessagesAction(): Action
    {
        $measures = fn (User $record): Collection => MemberMeasure::query()->where('user_id', $record->getKey())
            ->whereIn('kind', [MemberMeasure::WARNING, MemberMeasure::OFFER_DEACTIVATED])->oldest('id')->get();
        $pending = fn (User $record): int => $measures($record)->sum(fn (MemberMeasure $measure): int => MemberMeasureThread::pending($measure));
        $action = Action::make('measureMessages')
            ->label(fn (User $record): string => TeamMessages::label((string) __('auth::report.thread.list'), $pending($record)))
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color(fn (User $record): string => $pending($record) > 0 ? 'warning' : 'gray')
            ->visible(fn (User $record): bool => $measures($record)->isNotEmpty() && (bool) auth()->user()?->can('update', $record))
            ->modalHeading(fn (User $record): string => __('auth::report.thread.list').' · '.$record->display_name)
            ->modalSubmitActionLabel(__('auth::report.thread.reply'))
            ->action(function (User $record, array $data) use ($measures): void {
                $by = auth()->user();
                $latest = $measures($record)->last();
                if ($latest !== null) {
                    app(MemberMeasureService::class)->reply($latest, $by instanceof User ? $by : null, (string) $data['reply']);
                }
                Notification::make()->success()->title(__('auth::report.thread.replied'))->send();
            });

        return TeamMessages::configure($action, fn (User $record): string => $measures($record)->map(fn (MemberMeasure $measure): string => MemberMeasureThread::history($measure, withHeading: true))->implode(''), (string) __('auth::report.thread.reply_field'), (string) __('auth::measure.thread.reply_help'), MemberReportForm::MESSAGE_MAX);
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
