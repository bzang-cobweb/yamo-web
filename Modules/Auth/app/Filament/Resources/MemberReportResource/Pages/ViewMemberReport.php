<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Models\MemberReport;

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
            Action::make('handle')
                ->label(__('auth::report.handle'))
                ->visible(fn (MemberReport $record): bool => $record->handled_at === null && (Auth::user()?->can('update', $record) ?? false))
                ->action(function (MemberReport $record): void {
                    $record->forceFill(['handled_at' => now(), 'handled_by' => Auth::id()])->save();
                    $this->refreshFormData(['handled_at']);
                }),
            // « ajouter la suppression ».
            DeleteAction::make(),
        ];
    }
}
