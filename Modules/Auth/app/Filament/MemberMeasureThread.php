<?php

namespace Modules\Auth\Filament;

use App\Filament\TeamMessages;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Forms\MemberReportForm;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberMeasureService;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;

/**
 * Le fil d'une mesure au back-office (contrats 2026-12-21-mesures-d-un-signalement et 2026-12-21-mesures-sans-signalement) :
 * ses messages non lus et son historique, lus depuis la page d'un signalement, d'un compte ou d'une
 * annonce.
 */
final class MemberMeasureThread
{
    /**
     * « Membre signalé », sur la fiche d'un compte ou d'une annonce : ses fils (`$measures`, du plus ancien au plus récent),
     * chacun sous son titre quand il y en a plusieurs ; la réponse, signée « Stay », va au plus récent.
     *
     * @param  Closure(mixed): Collection<int, MemberMeasure>  $measures
     * @param  Closure(mixed): string  $memberName
     * @param  string  $ability  le droit demandé sur la fiche
     * @param  string|null  $label  son libellé, quand la fiche a deux fils à montrer séparément (un avis et sa réponse)
     */
    public static function action(Closure $measures, Closure $memberName, string $ability = 'update', string $name = 'measureMessages', ?string $label = null): Action
    {
        $unread = fn (mixed $record): int => (int) $measures($record)->sum(fn (MemberMeasure $measure): int => self::unread($measure));
        $label ??= (string) __('auth::report.thread.list');
        $action = Action::make($name)
            ->label(fn (mixed $record): string => TeamMessages::label($label, $unread($record)))
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color(fn (mixed $record): string => $unread($record) > 0 ? 'warning' : 'gray')
            ->visible(fn (mixed $record): bool => $measures($record)->isNotEmpty() && (Auth::user()?->can($ability, $record) ?? false))
            ->modalHeading(fn (mixed $record): string => $label.' · '.$memberName($record))
            ->modalSubmitActionLabel(__('auth::report.thread.reply'))
            ->action(function (mixed $record, array $data) use ($measures): void {
                $by = Auth::user();
                $latest = $measures($record)->last();
                if ($latest !== null) {
                    app(MemberMeasureService::class)->reply($latest, $by instanceof User ? $by : null, (string) $data['reply']);
                }
                Notification::make()->success()->title(__('auth::report.thread.replied'))->send();
            });

        return TeamMessages::configure(
            $action,
            function (mixed $record) use ($measures): string {
                $threads = $measures($record);

                return $threads->map(fn (MemberMeasure $measure): string => self::history($measure, withHeading: $threads->count() > 1))->implode('');
            },
            fn (mixed $record): array => $measures($record)->map(fn (MemberMeasure $measure): Conversation => $measure->conversationFor())->all(),
            (string) __('auth::report.thread.reply_field'),
            (string) __('auth::measure.thread.reply_help'),
            MemberReportForm::MESSAGE_MAX,
        );
    }

    /** Les messages du membre que l'équipe n'a pas lus. */
    public static function unread(?MemberMeasure $measure): int
    {
        if ($measure === null) {
            return 0;
        }
        $conversation = $measure->conversationFor();

        return TeamMessages::unread(
            $conversation->messages()->get(['id', 'type', 'user_id', 'created_at']),
            fn (ConversationMessage $line): bool => $line->user_id === null,
            fn (ConversationMessage $line): bool => ! $line->isEvent() && (int) $line->user_id === (int) $measure->user_id,
            TeamMessages::readAt($conversation),
        );
    }

    /** Son historique, en HTML échappé ; `$withHeading` : son titre et son sous-titre d'abord, quand il y en a plusieurs. */
    public static function history(?MemberMeasure $measure, bool $withHeading = false): string
    {
        if ($measure === null) {
            return '';
        }
        $heading = $withHeading ? '<h3><strong>'.e(implode(' · ', array_filter([$measure->kindLabel(), $measure->subtitle()]))).'</strong></h3>' : '';

        return $heading.$measure->conversationFor()->messages()->get()->map(function (ConversationMessage $line) use ($measure): string {
            $author = $line->user_id === null ? (string) config('app.name') : (string) ($measure->user?->display_name ?? '');
            $when = $line->created_at?->copy()->locale(app()->getLocale())->isoFormat('lll') ?? '';

            return '<p><strong>'.e(trim($when.' · '.$author, ' ·')).'</strong> — '.e($measure->conversationStepLabel($line)).'<br>'.nl2br(e((string) $measure->conversationStepText($line))).'</p>';
        })->implode('');
    }
}
