<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\InfoLists;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ReadReportedConversation;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Models\MemberReport;
use Modules\Conversation\Models\Conversation;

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
                        // La mesure prise et la note interne, une fois traité (contrat
                        // 2026-12-20-suspension-et-suite-des-signalements).
                        TextEntry::make('action')
                            ->label(__('auth::report.action'))
                            ->state(fn (MemberReport $record): ?string => $record->action?->label())
                            ->placeholder('—'),
                        TextEntry::make('note')
                            ->label(__('auth::report.note'))
                            ->placeholder('—'),
                        // Ses autres signalements, vers la liste filtrée sur ce membre.
                        TextEntry::make('others')
                            ->label(__('auth::report.others'))
                            ->state(fn (MemberReport $record): string => trans_choice('auth::report.others_count', $count = $record->othersAboutSameMember(), ['count' => $count]))
                            ->url(fn (MemberReport $record): ?string => $record->othersAboutSameMember() === 0 ? null : MemberReportResource::getUrl('index', ['filters' => ['reported_id' => ['value' => (string) $record->reported_id], 'handled' => ['value' => '']]]))
                            ->color(fn (MemberReport $record): ?string => $record->othersAboutSameMember() === 0 ? null : 'primary')
                            ->columnSpanFull(),
                    ]),
                // Les conversations entre les deux membres, à lire sur une page à part ; leurs lectures dans l'onglet en dessous (contrat
                // 2026-12-20-conversations-signalees) ; avec la permission de les lire.
                Section::make(__('auth::report.conversations'))
                    ->visible(fn (MemberReport $record): bool => Auth::user()?->can('viewConversations', $record) ?? false)
                    ->schema([
                        TextEntry::make('conversations_between')
                            ->hiddenLabel()
                            ->state(fn (MemberReport $record): HtmlString|string => self::conversations($record)),
                    ]),
            ]);
    }

    /** Les conversations entre eux, chacune vers sa page de lecture ; aucune : une phrase. */
    private static function conversations(MemberReport $record): HtmlString|string
    {
        $conversations = $record->conversationsBetween();
        if ($conversations->isEmpty()) {
            return (string) __('auth::report.conversations_none');
        }

        return new HtmlString($conversations->map(fn (Conversation $conversation): string => sprintf(
            '<a href="%s" class="text-primary-600 hover:underline">%s</a> <span class="text-gray-500">· %s</span>',
            e(MemberReportResource::getUrl('conversation', ['record' => $record, 'conversation' => $conversation->uuid])),
            e(ReadReportedConversation::label($conversation, $record)),
            e((string) __('auth::report.conversation_last', ['date' => $conversation->last_message_at?->translatedFormat('j M Y, H:i') ?? '—'])),
        ))->implode('<br>'));
    }
}
