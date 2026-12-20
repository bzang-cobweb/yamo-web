<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ReadReportedConversation;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\MemberReportConversationRead;
use Modules\Conversation\Models\Conversation;

/**
 * Les conversations entre le membre signalé et l'auteur du signalement, en onglet sous le signalement (contrat
 * 2026-12-20-conversations-signalees) : leur sujet, leur dernier message et qui de l'équipe les a lues. En lecture
 * seule ; la ligne ouvre la conversation. Visible avec la permission de lire ces conversations.
 */
class ConversationsRelationManager extends RelationManager
{
    protected static string $relationship = 'conversations';

    /** Les lectures de ce signalement, par conversation, chargées une fois pour toute la table. */
    private ?Collection $reads = null;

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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('subject'))
            ->defaultSort('last_message_at', 'desc')
            ->emptyStateHeading(__('auth::report.conversations_none'))
            ->columns([
                TextColumn::make('topic')
                    ->label(__('auth::report.conversation'))
                    ->state(fn (Conversation $record): string => ReadReportedConversation::label($record, $report)),
                TextColumn::make('last_message_at')
                    ->label(__('auth::report.conversation_last_message'))
                    ->dateTime()
                    ->sortable(),
                // La dernière lecture par l'équipe et leur nombre ; jamais lue : un tiret.
                TextColumn::make('reads')
                    ->label(__('auth::report.conversation_reads'))
                    ->state(fn (Conversation $record): ?string => $this->lastRead($record))
                    ->placeholder('—'),
            ])
            ->recordUrl(fn (Conversation $record): string => MemberReportResource::getUrl('conversation', ['record' => $report, 'conversation' => $record->uuid]));
    }

    private function lastRead(Conversation $conversation): ?string
    {
        /** @var MemberReport $report */
        $report = $this->getOwnerRecord();
        $this->reads ??= $report->conversationReads()->with('reader')->get()->groupBy('conversation_id');
        /** @var Collection<int, MemberReportConversationRead>|null $reads */
        $reads = $this->reads->get($conversation->getKey());
        $last = $reads?->first();
        if ($last === null) {
            return null;
        }

        return (string) __('auth::report.conversation_last_read', [
            'name' => $last->reader?->display_name ?? '—',
            'date' => $last->read_at->translatedFormat('j M Y, H:i'),
            'count' => $reads->count(),
        ]);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('auth::report.conversations').' ('.$ownerRecord->conversations()->count().')';
    }

    public static function getModelLabel(): string
    {
        return __('auth::report.conversation');
    }

    public static function getPluralModelLabel(): string
    {
        return __('auth::report.conversations');
    }
}
