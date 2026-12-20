<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use App\Filament\TeamMessages;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Enums\MemberReportActionEnum;
use Modules\Auth\Filament\Resources\MemberReportResource;
use Modules\Auth\Forms\MemberReportForm;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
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
            // « Marquer traité » : la mesure prise et une note interne ; « Compte suspendu » suspend aussi le membre (contrat
            // 2026-12-20-suspension-et-suite-des-signalements).
            Action::make('handle')
                ->label(__('auth::report.handle'))
                ->visible(fn (MemberReport $record): bool => $record->handled_at === null && (Auth::user()?->can('update', $record) ?? false))
                ->schema([
                    Select::make('action')
                        ->label(__('auth::report.action'))
                        ->options(MemberReportActionEnum::options())
                        ->required()
                        ->live(),
                    Textarea::make('note')
                        ->label(__('auth::report.note'))
                        ->helperText(fn (Get $get): string => (string) __($get('action') === MemberReportActionEnum::SUSPENDED->value ? 'auth::report.note_suspension_help' : 'auth::report.note_help'))
                        ->maxLength(2000),
                ])
                ->action(function (MemberReport $record, array $data): void {
                    $by = Auth::user();
                    $action = MemberReportActionEnum::from((string) $data['action']);
                    $note = trim((string) ($data['note'] ?? ''));
                    $record->forceFill(['action' => $action, 'note' => $note === '' ? null : $note, 'handled_at' => now(), 'handled_by' => Auth::id()])->save();
                    // Le compte suspendu au même moment : la note, sinon le motif du signalement, en motif.
                    $member = $record->reported;
                    if ($action === MemberReportActionEnum::SUSPENDED && $member !== null && ! $member->isSuspended()) {
                        app(SuspensionService::class)->suspend($member, $note !== '' ? $note : __('auth::report.suspension_from_report', ['reason' => $record->reason->label()]), $by instanceof User ? $by : null);
                    }
                    // Son auteur prévenu dans le fil, sans la mesure prise (contrat 2026-12-20-suivi-des-signalements).
                    app(MemberReportThreadService::class)->handled($record);
                    $this->refreshFormData(['handled_at', 'action', 'note']);
                    Notification::make()->success()->title(__('auth::report.handled_done'))->send();
                }),
            $this->messagesAction(),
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
