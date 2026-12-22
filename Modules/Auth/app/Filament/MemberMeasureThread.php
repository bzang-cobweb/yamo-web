<?php

namespace Modules\Auth\Filament;

use App\Filament\TeamMessages;
use Modules\Auth\Models\MemberMeasure;
use Modules\Conversation\Models\ConversationMessage;

/**
 * Le fil d'une mesure au back-office (contrats 2026-12-21-mesures-d-un-signalement et 2026-12-21-mesures-sans-signalement) :
 * ses messages en attente d'une réponse et son historique, lus depuis la page d'un signalement, d'un compte ou d'une
 * annonce.
 */
final class MemberMeasureThread
{
    /** Les messages du membre venus après la dernière ligne de l'équipe. */
    public static function pending(?MemberMeasure $measure): int
    {
        return $measure === null ? 0 : TeamMessages::pending(
            $measure->conversationFor()->messages()->get(['id', 'type', 'user_id', 'created_at']),
            fn (ConversationMessage $line): bool => $line->user_id === null,
            fn (ConversationMessage $line): bool => ! $line->isEvent() && (int) $line->user_id === (int) $measure->user_id,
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
