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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\MemberReportActionEnum;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Filament\MemberMeasureThread;
use Modules\Auth\Filament\OfferBookingsChoice;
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
            // « Traiter » : la mesure prise et une note interne ; chaque mesure agit (contrat
            // 2026-12-21-mesures-d-un-signalement) : avertissement, annonce désactivée, compte suspendu, compte supprimé
            // après confirmation ; le membre reçoit le seul message automatique de sa mesure (« enlever le champ message au
            // membre »).
            Action::make('handle')
                ->label(__('auth::report.handle'))
                // Le bouton du panneau dit la même chose que celui qui l'ouvre.
                ->modalSubmitActionLabel(__('auth::report.handle'))
                ->visible(fn (MemberReport $record): bool => $record->handled_at === null && (Auth::user()?->can('update', $record) ?? false))
                ->schema([
                    Select::make('action')
                        ->label(__('auth::report.action'))
                        ->options(fn (MemberReport $record): array => MemberReportActionEnum::optionsFor(! $record->isAboutOffer() && ! $record->isAboutReview(), MemberMeasureService::offerDeactivatable($record), self::removal($record)))
                        ->helperText(fn (Get $get, MemberReport $record): ?string => $get('action') === MemberReportActionEnum::SUSPENDED->value ? self::suspensionHelp($record) : null)
                        ->required()
                        ->live(),
                    // Contrat 2026-12-25-reservations-d-une-annonce-desactivee ; suspendu, ses réservations suivent leur règle.
                    ...OfferBookingsChoice::components(fn (Get $get, MemberReport $record): ?int => $get('action') === MemberReportActionEnum::OFFER_DEACTIVATED->value ? (int) $record->offer_id : null),
                    // L'avis signalé retiré (contrat 2027-01-01-signaler-un-avis) : comme sur la page « Avis », un motif et un mot pour
                    // son auteur ; d'abord le motif du signalement.
                    Select::make('removal_reason')
                        ->label(__('auth::report.removal_reason'))
                        ->helperText(__('auth::report.removal_reason_help'))
                        ->options(MemberReportReasonEnum::reviewOptions())
                        ->default(fn (MemberReport $record): string => $record->reason->value)
                        ->visible(fn (Get $get): bool => self::removes($get('action')))
                        ->required(),
                    Textarea::make('removal_note')
                        ->label(__('auth::report.removal_note'))
                        ->helperText(__('auth::report.removal_note_help'))
                        ->visible(fn (Get $get): bool => self::removes($get('action')))
                        ->maxLength(500),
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
                    $cancelBookings = OfferBookingsChoice::cancels($data);
                    DB::transaction(function () use ($record, $by, $action, $note, $cancelBookings, $data): void {
                        $record->forceFill(['action' => $action, 'note' => $note === '' ? null : $note, 'handled_at' => now(), 'handled_by' => $by?->getKey()])->save();
                        // Son compte déjà supprimé : plus de mesure à prendre.
                        $member = $record->reported?->trashed() ? null : $record->reported;
                        // Suspendu pour une annonce : elle est désactivée aussi, et le reste quand le compte est réactivé (décision
                        // 2026-12-22-mesures-pour-une-annonce).
                        if ($action === MemberReportActionEnum::SUSPENDED && $member !== null && MemberMeasureService::offerDeactivatable($record)) {
                            app(MemberMeasureService::class)->deactivateReportedOffer($record, $by, alert: $member->isSuspended());
                        }
                        match ($action) {
                            MemberReportActionEnum::WARNING => $member === null ? null : app(MemberMeasureService::class)->warn($member, $record->reason, $by, $record),
                            MemberReportActionEnum::OFFER_DEACTIVATED => app(MemberMeasureService::class)->deactivateReportedOffer($record, $by, cancelBookings: $cancelBookings),
                            MemberReportActionEnum::REVIEW_REMOVED, MemberReportActionEnum::REPLY_REMOVED => app(MemberModeration::class)->removeReportedReview($record, MemberReportReasonEnum::from((string) $data['removal_reason']), $data['removal_note'] ?? null, $by),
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
            ->label(fn (MemberReport $record): string => TeamMessages::label((string) __('auth::report.thread.reporter'), self::unread($record)))
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color(fn (MemberReport $record): string => self::unread($record) > 0 ? 'warning' : 'gray')
            ->visible(fn (MemberReport $record): bool => Auth::user()?->can('update', $record) ?? false)
            ->modalHeading(fn (MemberReport $record): string => __('auth::report.thread.reporter').' · '.($record->reporter?->display_name ?? ''))
            ->modalSubmitActionLabel(__('auth::report.thread.reply'))
            ->action(function (MemberReport $record, array $data): void {
                $by = Auth::user();
                app(MemberReportThreadService::class)->reply($record, $by instanceof User ? $by : null, (string) $data['reply']);
                Notification::make()->success()->title(__('auth::report.thread.replied'))->send();
            });

        // Dans un panneau à droite, la réponse en bas au-dessus de « Répondre » (`TeamMessages`).
        return TeamMessages::configure($action, fn (MemberReport $record): string => self::history($record), fn (MemberReport $record): array => [$record->conversationFor()], (string) __('auth::report.thread.reply_field'), (string) __('auth::report.thread.reply_help'), MemberReportForm::MESSAGE_MAX);
    }

    /**
     * Le fil de la mesure avec le membre signalé : ses réponses, et celle de l'équipe, signée « Stay » (contrat
     * 2026-12-21-mesures-d-un-signalement) ; seulement pour un avertissement ou une annonce désactivée.
     */
    private function measureMessagesAction(): Action
    {
        $measure = fn (MemberReport $record): ?MemberMeasure => app(MemberMeasureService::class)->forReport($record);
        $action = Action::make('measureMessages')
            ->label(fn (MemberReport $record): string => TeamMessages::label((string) __('auth::measure.thread.list'), MemberMeasureThread::unread($measure($record))))
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color(fn (MemberReport $record): string => MemberMeasureThread::unread($measure($record)) > 0 ? 'warning' : 'gray')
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

        return TeamMessages::configure($action, fn (MemberReport $record): string => MemberMeasureThread::history($measure($record)), fn (MemberReport $record): array => [$measure($record)?->conversationFor()], (string) __('auth::report.thread.reply_field'), (string) __('auth::measure.thread.reply_help'), MemberReportForm::MESSAGE_MAX);
    }

    /** « Avis retiré » ou « Réponse retirée », si le signalement porte sur un avis encore en place ; sinon `null`. */
    private static function removal(MemberReport $record): ?MemberReportActionEnum
    {
        $by = Auth::user();
        if (! app()->bound(MemberModeration::class) || ! app(MemberModeration::class)->canRemoveReportedReview($record, $by instanceof User ? $by : null)) {
            return null;
        }

        return $record->isAboutReply() ? MemberReportActionEnum::REPLY_REMOVED : MemberReportActionEnum::REVIEW_REMOVED;
    }

    private static function removes(mixed $action): bool
    {
        return in_array($action, [MemberReportActionEnum::REVIEW_REMOVED->value, MemberReportActionEnum::REPLY_REMOVED->value], true);
    }

    /** Ce que fera la suspension : l'annonce signalée désactivée, ses réservations annulées ou gardées. */
    private static function suspensionHelp(MemberReport $record): ?string
    {
        $help = trim(implode(' ', [
            MemberMeasureService::offerDeactivatable($record) ? (string) __('auth::report.suspension_offer_help') : '',
            $record->reported?->isSuspended() === true ? '' : SuspensionService::effects($record->reported),
        ]));

        return $help === '' ? null : $help;
    }

    /** Les messages de son auteur que l'équipe n'a pas lus. */
    private static function unread(MemberReport $record): int
    {
        $conversation = $record->conversationFor();

        return TeamMessages::unread(
            $conversation->messages()->get(['id', 'type', 'user_id', 'created_at']),
            fn (ConversationMessage $line): bool => $line->user_id === null,
            fn (ConversationMessage $line): bool => ! $line->isEvent() && (int) $line->user_id === (int) $record->reporter_id,
            TeamMessages::readAt($conversation),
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
