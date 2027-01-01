<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\InfoLists;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;

/**
 * Le détail d'un signalement (« ouvrir une page de détail avec liens sur les 2 membres », décision
 * 2026-12-20-signaler-un-membre) : le membre signalé et qui l'a signalé, chacun vers sa fiche ; le motif, le message ; son
 * statut, et qui l'a traité.
 */
abstract class MemberReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        // Supprimé, son nom sans lien : sa fiche ne s'ouvre pas.
        $user = fn (?User $member): ?string => $member === null || $member->trashed() ? null : UserResource::getUrl('edit', ['record' => $member]);

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('auth::report.singular'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('reported.display_name')
                            ->label(__('auth::report.reported'))
                            ->url(fn (MemberReport $record): ?string => $user($record->reported))
                            ->color('primary'),
                        TextEntry::make('reporter.display_name')
                            ->label(__('auth::report.reporter'))
                            ->url(fn (MemberReport $record): ?string => $user($record->reporter))
                            ->color('primary'),
                        // L'annonce signalée, vers sa page (contrat 2026-12-21-signaler-une-annonce) ; son annonceur est le
                        // membre signalé.
                        TextEntry::make('offer_title')
                            ->label(__('auth::report.offer'))
                            ->state(fn (MemberReport $record): ?string => $record->offerTitle())
                            ->url(fn (MemberReport $record): ?string => $record->offerAdminUrl())
                            ->color('primary')
                            ->columnSpanFull()
                            ->visible(fn (MemberReport $record): bool => $record->isAboutOffer()),
                        // L'avis ou la réponse signalé (contrat 2027-01-01-signaler-un-avis) : tel qu'il était, et où le lire.
                        TextEntry::make('kind')
                            ->label(__('auth::report.kind'))
                            ->state(fn (MemberReport $record): string => $record->kindLabel())
                            ->helperText(fn (MemberReport $record): ?string => $record->isReviewGone() ? (string) __('auth::report.'.($record->isAboutReply() ? 'reply_gone' : 'review_gone')) : null)
                            ->visible(fn (MemberReport $record): bool => $record->isAboutReview()),
                        TextEntry::make('review_rating')
                            ->label(__('auth::report.review_rating'))
                            ->numeric(1)
                            ->visible(fn (MemberReport $record): bool => $record->review_rating !== null),
                        TextEntry::make('review_text')
                            ->label(__('auth::report.review_text'))
                            ->helperText(__('auth::report.review_text_help'))
                            ->placeholder('—')
                            ->columnSpanFull()
                            ->visible(fn (MemberReport $record): bool => $record->isAboutReview()),
                        // Modifié ou publié de nouveau depuis : « Retirer » porte sur ce texte-là.
                        TextEntry::make('review_text_now')
                            ->label(__('auth::report.review_text_now'))
                            ->state(fn (MemberReport $record): ?string => $record->changedReviewText())
                            ->helperText(__('auth::report.review_text_now_help'))
                            ->columnSpanFull()
                            ->visible(fn (MemberReport $record): bool => $record->changedReviewText() !== null),
                        TextEntry::make('review_stay')
                            ->label(__('auth::report.review_stay'))
                            ->state(fn (MemberReport $record): ?string => $record->getRelationValue('booking')?->reference)
                            ->placeholder('—')
                            ->visible(fn (MemberReport $record): bool => $record->isAboutReview()),
                        TextEntry::make('review_link')
                            ->hiddenLabel()
                            ->state(__('auth::report.review_open'))
                            ->url(fn (MemberReport $record): ?string => $record->reviewAdminUrl())
                            ->color('primary')
                            ->visible(fn (MemberReport $record): bool => $record->reviewAdminUrl() !== null),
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
                        // Son auteur a-t-il aussi bloqué le membre ? (contrat 2026-12-20-bloquer-un-membre)
                        TextEntry::make('reporter_blocked')
                            ->label(__('auth::block.report_blocked'))
                            ->state(fn (MemberReport $record): string => (string) __(MemberBlock::has((int) $record->reporter_id, (int) $record->reported_id) ? 'auth::block.yes' : 'auth::block.no')),
                        // Ses autres signalements, vers la liste filtrée sur ce membre.
                        TextEntry::make('others')
                            ->label(__('auth::report.others'))
                            ->state(fn (MemberReport $record): string => trans_choice('auth::report.others_count', $count = $record->othersAboutSameMember(), ['count' => $count]))
                            ->url(fn (MemberReport $record): ?string => $record->othersAboutSameMember() === 0 ? null : MemberReportResource::getUrl('index', ['filters' => ['reported_id' => ['value' => (string) $record->reported_id], 'handled' => ['value' => '']]]))
                            ->color(fn (MemberReport $record): ?string => $record->othersAboutSameMember() === 0 ? null : 'primary')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
