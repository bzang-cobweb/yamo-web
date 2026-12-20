<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\Tables;

use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Models\MemberReport;

/**
 * Les signalements, les plus récents d'abord, ceux à traiter par défaut (décision 2026-12-20-signaler-un-membre) : qui,
 * quel membre, le motif, le message ; « Marquer traité ».
 */
abstract class MemberReportTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('auth::report.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('reported.display_name')
                    ->label(__('auth::report.reported')),
                TextColumn::make('reporter.display_name')
                    ->label(__('auth::report.reporter')),
                TextColumn::make('reason')
                    ->label(__('auth::report.reason'))
                    ->state(fn (MemberReport $record): string => $record->reason->label()),
                TextColumn::make('message')
                    ->label(__('auth::report.message'))
                    ->wrap()
                    ->limit(200)
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label(__('auth::report.status'))
                    ->badge()
                    ->state(fn (MemberReport $record): string => (string) __($record->handled_at === null ? 'auth::report.pending' : 'auth::report.handled'))
                    ->color(fn (MemberReport $record): string => $record->handled_at === null ? 'warning' : 'success'),
            ])
            ->filters([
                TernaryFilter::make('handled')
                    ->label(__('auth::report.status'))
                    ->trueLabel((string) __('auth::report.handled'))
                    ->falseLabel((string) __('auth::report.pending'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('handled_at'),
                        false: fn (Builder $query) => $query->whereNull('handled_at'),
                    )
                    ->default(false),
            ])
            ->recordActions([
                Action::make('handle')
                    ->label(__('auth::report.handle'))
                    ->visible(fn (MemberReport $record): bool => $record->handled_at === null && (Auth::user()?->can('update', $record) ?? false))
                    ->action(fn (MemberReport $record) => $record->forceFill(['handled_at' => now(), 'handled_by' => Auth::id()])->save()),
            ]);
    }
}
