<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\InfoLists;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Models\MemberReport;

/**
 * Le détail d'un signalement (« ouvrir une page de détail avec liens sur les 2 membres », décision
 * 2026-12-20-signaler-un-membre) : le membre signalé et qui l'a signalé, chacun vers sa fiche ; le motif, le message ; son
 * statut, et qui l'a traité.
 */
abstract class MemberReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $user = fn (?int $id): ?string => $id === null ? null : UserResource::getUrl('edit', ['record' => $id]);

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('auth::report.singular'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('reported.display_name')
                            ->label(__('auth::report.reported'))
                            ->url(fn (MemberReport $record): ?string => $user($record->reported_id))
                            ->color('primary'),
                        TextEntry::make('reporter.display_name')
                            ->label(__('auth::report.reporter'))
                            ->url(fn (MemberReport $record): ?string => $user($record->reporter_id))
                            ->color('primary'),
                        TextEntry::make('created_at')
                            ->label(__('auth::report.created_at'))
                            ->dateTime(),
                        TextEntry::make('reason')
                            ->label(__('auth::report.reason'))
                            ->state(fn (MemberReport $record): string => $record->reason->label()),
                        TextEntry::make('message')
                            ->label(__('auth::report.message'))
                            ->columnSpanFull()
                            ->placeholder('—'),
                        TextEntry::make('status')
                            ->label(__('auth::report.status'))
                            ->badge()
                            ->state(fn (MemberReport $record): string => (string) __($record->handled_at === null ? 'auth::report.pending' : 'auth::report.handled'))
                            ->color(fn (MemberReport $record): string => $record->handled_at === null ? 'warning' : 'success'),
                        TextEntry::make('handled_at')
                            ->label(__('auth::report.handled_at'))
                            ->dateTime()
                            ->placeholder('—')
                            ->hint(fn (MemberReport $record): ?string => $record->handler?->display_name),
                    ]),
            ]);
    }
}
