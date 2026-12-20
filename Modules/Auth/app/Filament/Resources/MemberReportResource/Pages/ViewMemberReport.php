<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Enums\MemberReportActionEnum;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\SuspensionService;

/**
 * Le détail d'un signalement, et « Marquer traité » en haut tant qu'il est à traiter (décision 2026-12-20-signaler-un-membre).
 */
class ViewMemberReport extends ViewRecord
{
    use HasRecordTitleBreadcrumbs;

    protected static string $resource = MemberReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // « Marquer traité » : la mesure prise et une note interne ; « Compte suspendu » suspend aussi le membre (contrat
            // 2026-12-20-suspension-et-suite-des-signalements).
            Action::make('handle')
                ->label(__('auth::report.handle'))
                ->visible(fn (MemberReport $record): bool => $record->handled_at === null && (Auth::user()?->can('update', $record) ?? false))
                ->schema([
                    Select::make('action')
                        ->label(__('auth::report.action'))
                        ->options(MemberReportActionEnum::options())
                        ->required()
                        ->live(),
                    Textarea::make('note')
                        ->label(__('auth::report.note'))
                        ->helperText(fn (Get $get): string => (string) __($get('action') === MemberReportActionEnum::SUSPENDED->value ? 'auth::report.note_suspension_help' : 'auth::report.note_help'))
                        ->maxLength(2000),
                ])
                ->action(function (MemberReport $record, array $data): void {
                    $by = Auth::user();
                    $action = MemberReportActionEnum::from((string) $data['action']);
                    $note = trim((string) ($data['note'] ?? ''));
                    $record->forceFill(['action' => $action, 'note' => $note === '' ? null : $note, 'handled_at' => now(), 'handled_by' => Auth::id()])->save();
                    // Le compte suspendu au même moment : la note, sinon le motif du signalement, en motif.
                    $member = $record->reported;
                    if ($action === MemberReportActionEnum::SUSPENDED && $member !== null && ! $member->isSuspended()) {
                        app(SuspensionService::class)->suspend($member, $note !== '' ? $note : __('auth::report.suspension_from_report', ['reason' => $record->reason->label()]), $by instanceof User ? $by : null);
                    }
                    $this->refreshFormData(['handled_at', 'action', 'note']);
                    Notification::make()->success()->title(__('auth::report.handled_done'))->send();
                }),
            // « ajouter la suppression ».
            DeleteAction::make(),
        ];
    }
}
