<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ReadReportedConversation;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\MemberReportConversationRead;
use Modules\Conversation\Models\Conversation;

/**
 * Les lectures par l'équipe des conversations entre les deux membres d'un signalement : qui, quelle conversation, quand
 * (contrat 2026-12-20-conversations-signalees). En lecture seule ; la ligne rouvre la conversation. Visible avec la
 * permission de lire ces conversations.
 */
class ConversationReadsRelationManager extends RelationManager
{
    protected static string $relationship = 'conversationReads';

    public function isReadOnly(): bool
    {
        return true;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof MemberReport && (Auth::user()?->can('viewConversations', $ownerRecord) ?? false);
    }

    public function table(Table $table): Table
    {
        /** @var MemberReport $report */
        $report = $this->getOwnerRecord();

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['reader', 'conversation.subject']))
            ->defaultSort('read_at', 'desc')
            ->columns([
                TextColumn::make('reader.display_name')
                    ->label(__('auth::report.conversation_reader'))
                    ->placeholder('—'),
                TextColumn::make('conversation')
                    ->label(__('auth::report.conversation'))
                    ->state(fn (MemberReportConversationRead $record): string => $record->conversation instanceof Conversation ? ReadReportedConversation::label($record->conversation, $report) : '—'),
                TextColumn::make('read_at')
                    ->label(__('auth::report.conversation_read_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordUrl(fn (MemberReportConversationRead $record): ?string => $record->conversation instanceof Conversation
                ? MemberReportResource::getUrl('conversation', ['record' => $report, 'conversation' => $record->conversation->uuid])
                : null);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('auth::report.conversation_reads').' ('.$ownerRecord->conversationReads()->count().')';
    }

    public static function getModelLabel(): string
    {
        return __('auth::report.conversation_read');
    }

    public static function getPluralModelLabel(): string
    {
        return __('auth::report.conversation_reads');
    }
}
