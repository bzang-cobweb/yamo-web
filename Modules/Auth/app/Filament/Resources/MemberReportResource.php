<?php

namespace Modules\Auth\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Auth\Filament\Resources\MemberReportResource\InfoLists\MemberReportInfolist;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ListMemberReports;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ReadReportedConversation;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ViewMemberReport;
use Modules\Auth\Filament\Resources\MemberReportResource\RelationManagers\ConversationReadsRelationManager;
use Modules\Auth\Filament\Resources\MemberReportResource\Tables\MemberReportTable;
use Modules\Auth\Models\MemberReport;

/**
 * Les signalements de membres, envoyés depuis l'app (décision 2026-12-20-signaler-un-membre) : à lire et à marquer
 * traités ; leur nombre à traiter dans le menu.
 */
class MemberReportResource extends AbstractAuthResource
{
    protected static ?string $model = MemberReport::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static ?int $navigationSort = 15;

    public static function infolist(Schema $schema): Schema
    {
        return MemberReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MemberReportTable::configure($table);
    }

    /** Les lectures des conversations entre les deux membres (contrat 2026-12-20-conversations-signalees). */
    public static function getRelations(): array
    {
        return [ConversationReadsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMemberReports::route('/'),
            'view' => ViewMemberReport::route('/{record}'),
            // Une conversation entre les deux membres, en lecture seule (contrat 2026-12-20-conversations-signalees).
            'conversation' => ReadReportedConversation::route('/{record}/conversations/{conversation}'),
        ];
    }

    /** Son titre : le membre signalé. */
    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof MemberReport ? (string) $record->reported?->display_name : (string) __('auth::report.singular');
    }

    /** Ceux à traiter, dans le menu. */
    public static function getNavigationBadge(): ?string
    {
        $pending = MemberReport::query()->pending()->count();

        return $pending === 0 ? null : (string) $pending;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getModelLabel(): string
    {
        return __('auth::report.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('auth::report.plural');
    }
}
