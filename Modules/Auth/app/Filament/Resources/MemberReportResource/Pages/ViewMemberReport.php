<?php

namespace Modules\Auth\Filament\Resources\MemberReportResource\Pages;

use App\Filament\Pages\Concerns\HasRecordTitleBreadcrumbs;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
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
        return Action::make('messages')
            ->label(fn (MemberReport $record): string => __('auth::report.thread.list').' ('.$record->conversationFor()->messages()->count().')')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color(fn (MemberReport $record): string => self::awaitingReply($record) ? 'warning' : 'gray')
            ->visible(fn (MemberReport $record): bool => Auth::user()?->can('update', $record) ?? false)
            // Dans un panneau à droite (« ouvrir les messages dans un offcanvas à droite »).
            ->slideOver()
            ->modalHeading(fn (MemberReport $record): string => __('auth::report.thread.list').' · '.($record->reporter?->display_name ?? ''))
            ->modalSubmitActionLabel(__('auth::report.thread.reply'))
            ->schema(fn (MemberReport $record): array => [
                TextEntry::make('history')->hiddenLabel()->state(self::history($record))->html(),
                Textarea::make('reply')
                    ->label(__('auth::report.thread.reply_field'))
                    ->helperText(__('auth::report.thread.reply_help'))
                    ->required()
                    ->maxLength(MemberReportForm::MESSAGE_MAX)
                    ->rows(3),
            ])
            ->action(function (MemberReport $record, array $data): void {
                $by = Auth::user();
                app(MemberReportThreadService::class)->reply($record, $by instanceof User ? $by : null, (string) $data['reply']);
                Notification::make()->success()->title(__('auth::report.thread.replied'))->send();
            });
    }

    /** Le dernier message vient de son auteur. */
    private static function awaitingReply(MemberReport $record): bool
    {
        $last = $record->conversationFor()->messages()->reorder()->latest('created_at')->latest('id')->first();

        return $last !== null && $last->event !== MemberReport::EVENT_REPORTED && (int) $last->user_id === (int) $record->reporter_id;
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
