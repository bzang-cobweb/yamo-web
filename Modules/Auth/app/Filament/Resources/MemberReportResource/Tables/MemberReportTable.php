<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;

/**
 * Les signalements, les plus récents d'abord, ceux à traiter par défaut (décision 2026-12-20-signaler-un-membre) : quand,
 * quel membre (et quelle annonce, contrat 2026-12-21-signaler-une-annonce), par qui, le motif, le statut ; la ligne ouvre son détail.
 */
abstract class MemberReportTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['reported', 'reporter', 'offer']))
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('auth::report.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('reported.display_name')
                    ->label(__('auth::report.reported')),
                // L'annonce signalée, pour un signalement d'annonce (contrat 2026-12-21-signaler-une-annonce).
                TextColumn::make('offer_title')
                    ->label(__('auth::report.offer'))
                    ->state(fn (MemberReport $record): ?string => $record->offerTitle())
                    ->placeholder('—')
                    ->limit(40),
                TextColumn::make('reporter.display_name')
                    ->label(__('auth::report.reporter')),
                TextColumn::make('reason')
                    ->label(__('auth::report.reason'))
                    ->state(fn (MemberReport $record): string => $record->reason->label()),
                // La mesure prise, une fois traité (contrat 2026-12-20-suspension-et-suite-des-signalements).
                TextColumn::make('action')
                    ->label(__('auth::report.action'))
                    ->state(fn (MemberReport $record): ?string => $record->action?->label())
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label(__('auth::report.status'))
                    ->badge()
                    ->state(fn (MemberReport $record): string => (string) __($record->handled_at === null ? 'auth::report.pending' : 'auth::report.handled'))
                    ->color(fn (MemberReport $record): string => $record->handled_at === null ? 'warning' : 'success'),
            ])
            ->filters([
                // Les signalements d'un membre (ses autres signalements, depuis un détail).
                SelectFilter::make('reported_id')
                    ->label(__('auth::report.reported'))
                    ->options(fn (): array => self::members('reported_id'))
                    ->searchable(),
                // Les signalements envoyés par un membre.
                SelectFilter::make('reporter_id')
                    ->label(__('auth::report.reporter'))
                    ->options(fn (): array => self::members('reporter_id'))
                    ->searchable(),
                // Les signalements d'une annonce.
                SelectFilter::make('offer_id')
                    ->label(__('auth::report.offer'))
                    ->options(fn (): array => self::offers())
                    ->searchable(),
                SelectFilter::make('reason')
                    ->label(__('auth::report.reason'))
                    ->options(fn (): array => MemberReportReasonEnum::options()),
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
            // La ligne ouvre son détail, avec le message et « Marquer traité » (« enlever la colonne message et le lien marqué
            // traité de la liste, ouvrir une page de détail avec liens sur les 2 membres »).
            ->recordUrl(fn (MemberReport $record): string => MemberReportResource::getUrl('view', ['record' => $record]))
            // La suppression de plusieurs à la fois (« ajouter la suppression »).
            ->toolbarActions(MemberReportResource::getBulkActions());
    }

    /**
     * Les annonces signalées, par titre.
     *
     * @return array<string, string>
     */
    private static function offers(): array
    {
        return MemberReport::query()->whereNotNull('offer_id')->with('offer')->get()
            ->mapWithKeys(fn (MemberReport $report): array => [(string) $report->offer_id => (string) $report->offerTitle()])
            ->filter()
            ->sort()
            ->all();
    }

    /**
     * Les membres présents dans une colonne des signalements, par nom.
     *
     * @return array<string, string>
     */
    private static function members(string $column): array
    {
        return User::withTrashed()->whereIn('id', MemberReport::query()->select($column))->get()
            ->mapWithKeys(fn (User $user): array => [(string) $user->getKey() => (string) $user->display_name])
            ->sort()
            ->all();
    }
}
