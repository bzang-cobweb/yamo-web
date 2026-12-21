<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use App\Filament\TeamMessages;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\MemberReportActionEnum;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Forms\MemberReportForm;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\AccountClosureService;
use Modules\Auth\Services\MemberMeasureService;
use Modules\Auth\Services\MemberReportThreadService;
use Modules\Auth\Services\SuspensionService;
use Modules\Conversation\Models\ConversationMessage;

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
            // « Marquer traité » : la mesure prise et une note interne ; chaque mesure agit (contrat
            // 2026-12-21-mesures-d-un-signalement) : avertissement et annonce désactivée avec un message au membre, compte
            // suspendu, compte supprimé après confirmation.
            Action::make('handle')
                ->label(__('auth::report.handle'))
                // Le bouton du panneau dit la même chose que celui qui l'ouvre.
                ->modalSubmitActionLabel(__('auth::report.handle'))
                ->visible(fn (MemberReport $record): bool => $record->handled_at === null && (Auth::user()?->can('update', $record) ?? false))
                ->schema([
                    Select::make('action')
                        ->label(__('auth::report.action'))
                        ->options(fn (MemberReport $record): array => MemberReportActionEnum::optionsFor(self::offerDeactivatable($record)))
                        ->required()
                        ->live()
                        // Le message prérempli de la mesure choisie, modifiable.
                        ->afterStateUpdated(fn (Set $set, ?string $state) => $set('member_message', self::needsMessage($state) ? MemberMeasureService::defaultMessage((string) $state) : null)),
                    Textarea::make('member_message')
                        ->label(__('auth::measure.member_message'))
                        ->helperText(__('auth::measure.member_message_help'))
                        ->visible(fn (Get $get): bool => self::needsMessage($get('action')))
                        ->required(fn (Get $get): bool => self::needsMessage($get('action')))
                        ->maxLength(MemberReportForm::MESSAGE_MAX)
                        ->rows(4),
                    Checkbox::make('confirm_deletion')
                        ->label(__('auth::measure.confirm_deletion'))
                        ->visible(fn (Get $get): bool => $get('action') === MemberReportActionEnum::DELETED->value)
                        ->accepted(fn (Get $get): bool => $get('action') === MemberReportActionEnum::DELETED->value),
                    Textarea::make('note')
                        ->label(__('auth::report.note'))
                        ->helperText(fn (Get $get): string => (string) __($get('action') === MemberReportActionEnum::SUSPENDED->value ? 'auth::report.note_suspension_help' : 'auth::report.note_help'))
                        ->maxLength(2000),
                ])
                ->action(function (MemberReport $record, array $data): void {
                    $by = Auth::user();
                    $by = $by instanceof User ? $by : null;
                    $action = MemberReportActionEnum::from((string) $data['action']);
                    $note = trim((string) ($data['note'] ?? ''));
                    $message = trim((string) ($data['member_message'] ?? ''));
                    DB::transaction(function () use ($record, $by, $action, $note, $message): void {
                        $record->forceFill(['action' => $action, 'note' => $note === '' ? null : $note, 'handled_at' => now(), 'handled_by' => $by?->getKey()])->save();
                        $member = $record->reported;
                        match ($action) {
                            MemberReportActionEnum::WARNING => app(MemberMeasureService::class)->warn($record, $message, $by),
                            MemberReportActionEnum::OFFER_DEACTIVATED => app(MemberMeasureService::class)->deactivateOffer($record, $message, $by),
                            // La note, sinon le motif du signalement, en motif interne de la suspension.
                            MemberReportActionEnum::SUSPENDED => $member === null || $member->isSuspended() ? null : app(SuspensionService::class)->suspend($member, $note !== '' ? $note : __('auth::report.suspension_from_report', ['reason' => $record->reason->label()]), $by, $record),
                            MemberReportActionEnum::DELETED => $member === null ? null : app(AccountClosureService::class)->close($member, $by, $record),
                            default => null,
                        };
                        // Son auteur prévenu dans le fil, sans la mesure prise (contrat 2026-12-20-suivi-des-signalements).
                        app(MemberReportThreadService::class)->handled($record);
                    });
                    $this->refreshFormData(['handled_at', 'action', 'note']);
                    Notification::make()->success()->title(__('auth::report.handled_done'))->send();
                }),
            $this->messagesAction(),
            $this->measureMessagesAction(),
            // « ajouter la suppression ».
            DeleteAction::make(),
        ];
    }

    /**
     * Le fil avec son auteur : l'historique, puis la réponse de l'équipe, signée « Stay » (contrat
     * 2026-12-20-suivi-des-signalements) ; en orange quand son dernier message attend une réponse.
     */
    private function messagesAction(): Action
    {
        $action = Action::make('messages')
            ->label(fn (MemberReport $record): string => TeamMessages::label((string) __('auth::report.thread.list'), self::pending($record)))
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color(fn (MemberReport $record): string => self::awaitingReply($record) ? 'warning' : 'gray')
            ->visible(fn (MemberReport $record): bool => Auth::user()?->can('update', $record) ?? false)
            ->modalHeading(fn (MemberReport $record): string => __('auth::report.thread.list').' · '.($record->reporter?->display_name ?? ''))
            ->modalSubmitActionLabel(__('auth::report.thread.reply'))
            ->action(function (MemberReport $record, array $data): void {
                $by = Auth::user();
                app(MemberReportThreadService::class)->reply($record, $by instanceof User ? $by : null, (string) $data['reply']);
                Notification::make()->success()->title(__('auth::report.thread.replied'))->send();
            });

        // Dans un panneau à droite, la réponse en bas au-dessus de « Répondre » (`TeamMessages`).
        return TeamMessages::configure($action, fn (MemberReport $record): string => self::history($record), (string) __('auth::report.thread.reply_field'), (string) __('auth::report.thread.reply_help'), MemberReportForm::MESSAGE_MAX);
    }

    /** L'annonce signalée peut être désactivée. */
    private static function offerDeactivatable(MemberReport $record): bool
    {
        return $record->isAboutOffer() && app()->bound(MemberModeration::class) && app(MemberModeration::class)->canDeactivateReportedOffer($record);
    }

    /** La mesure choisie demande un message au membre : avertissement, annonce désactivée. */
    private static function needsMessage(?string $action): bool
    {
        return in_array($action, [MemberReportActionEnum::WARNING->value, MemberReportActionEnum::OFFER_DEACTIVATED->value], true);
    }

    /**
     * Le fil de la mesure avec le membre signalé : ses réponses, et celle de l'équipe, signée « Stay » (contrat
     * 2026-12-21-mesures-d-un-signalement) ; seulement pour un avertissement ou une annonce désactivée.
     */
    private function measureMessagesAction(): Action
    {
        $measure = fn (MemberReport $record): ?MemberMeasure => app(MemberMeasureService::class)->forReport($record);
        $action = Action::make('measureMessages')
            ->label(fn (MemberReport $record): string => TeamMessages::label((string) __('auth::measure.thread.list'), self::measurePending($measure($record))))
            ->icon('heroicon-o-chat-bubble-left-ellipsis')
            ->color(fn (MemberReport $record): string => self::measurePending($measure($record)) > 0 ? 'warning' : 'gray')
            ->visible(fn (MemberReport $record): bool => ($measure($record)?->acceptsMessages(MemberMeasure::TOPIC) ?? false) && (Auth::user()?->can('update', $record) ?? false))
            ->modalHeading(fn (MemberReport $record): string => __('auth::measure.thread.list').' · '.($record->reported?->display_name ?? ''))
            ->modalSubmitActionLabel(__('auth::report.thread.reply'))
            ->action(function (MemberReport $record, array $data) use ($measure): void {
                $by = Auth::user();
                $target = $measure($record);
                if ($target !== null) {
                    app(MemberMeasureService::class)->reply($target, $by instanceof User ? $by : null, (string) $data['reply']);
                }
                Notification::make()->success()->title(__('auth::report.thread.replied'))->send();
            });

        return TeamMessages::configure($action, fn (MemberReport $record): string => self::measureHistory($measure($record)), (string) __('auth::report.thread.reply_field'), (string) __('auth::measure.thread.reply_help'), MemberReportForm::MESSAGE_MAX);
    }

    /** Les messages du membre venus après la dernière ligne de l'équipe. */
    private static function measurePending(?MemberMeasure $measure): int
    {
        return $measure === null ? 0 : TeamMessages::pending(
            $measure->conversationFor()->messages()->get(['id', 'type', 'user_id', 'created_at']),
            fn (ConversationMessage $line): bool => $line->user_id === null,
            fn (ConversationMessage $line): bool => ! $line->isEvent() && (int) $line->user_id === (int) $measure->user_id,
        );
    }

    /** Son historique, en HTML échappé, comme celui du fil de l'auteur. */
    private static function measureHistory(?MemberMeasure $measure): string
    {
        if ($measure === null) {
            return '';
        }

        return $measure->conversationFor()->messages()->get()->map(function (ConversationMessage $line) use ($measure): string {
            $author = $line->user_id === null ? (string) config('app.name') : (string) ($measure->user?->display_name ?? '');
            $when = $line->created_at?->copy()->locale(app()->getLocale())->isoFormat('lll') ?? '';

            return '<p><strong>'.e(trim($when.' · '.$author, ' ·')).'</strong> — '.e($measure->conversationStepLabel($line)).'<br>'.nl2br(e((string) $measure->conversationStepText($line))).'</p>';
        })->implode('');
    }

    /** Des messages de son auteur attendent une réponse. */
    private static function awaitingReply(MemberReport $record): bool
    {
        return self::pending($record) > 0;
    }

    /** Les messages de son auteur venus après la dernière réponse de l'équipe (ou son traitement). */
    private static function pending(MemberReport $record): int
    {
        return TeamMessages::pending(
            $record->conversationFor()->messages()->get(['id', 'type', 'user_id', 'created_at']),
            fn (ConversationMessage $line): bool => $line->user_id === null,
            fn (ConversationMessage $line): bool => ! $line->isEvent() && (int) $line->user_id === (int) $record->reporter_id,
        );
    }

    /** L'historique, en HTML échappé : « 20 déc. 2026 10:30 · Awa », ou « Stay » pour l'équipe, puis le texte. */
    private static function history(MemberReport $record): string
    {
        return $record->conversationFor()->messages()->get()->map(function (ConversationMessage $line) use ($record): string {
            $author = $line->user_id === null ? (string) config('app.name') : (string) ($record->reporter?->display_name ?? '');
            $when = $line->created_at?->copy()->locale(app()->getLocale())->isoFormat('lll') ?? '';
            $label = $record->conversationStepLabel($line);

            return '<p><strong>'.e(trim($when.' · '.$author, ' ·')).'</strong> — '.e($label).'<br>'.nl2br(e((string) $record->conversationStepText($line))).'</p>';
        })->implode('');
    }
}
