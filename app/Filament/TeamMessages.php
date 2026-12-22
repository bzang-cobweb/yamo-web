<?php

namespace App\Filament;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\MessageService;

/**
 * Les messages avec l'équipe au back-office (signalement, abonnement, validation d'un partenaire) : dans un panneau à
 * droite ; le fil défile, la réponse reste en bas, au-dessus de son bouton fixe (« le champ votre réponse […] dans le
 * footer du offcanvas au dessus de son bouton répondre », « pas toujours dans le footer »). Filament ne met que des boutons
 * dans le pied d'un panneau : le champ est poussé en bas du contenu, qui seul défile (`STYLE`, posée par `AdminPanelProvider`).
 */
final class TeamMessages
{
    /** La classe de la réponse épinglée. */
    public const REPLY_CLASS = 'stay-team-reply';

    /**
     * La règle CSS : dans un panneau qui a une réponse, la fenêtre ne défile plus, seul son contenu défile ; la réponse est
     * poussée en bas de ce contenu (chaque bloc qui la contient remplit la hauteur) et y reste, juste au-dessus du pied et
     * de « Répondre », quelle que soit la longueur du fil ; fond clair ou sombre.
     */
    public const STYLE = '<style>'
        .'.fi-modal-window:has(.'.self::REPLY_CLASS.'){overflow:hidden}'
        .'.fi-modal-window:has(.'.self::REPLY_CLASS.') .fi-modal-content{min-height:0;overflow-y:auto;display:flex;flex-direction:column}'
        .'.fi-modal-content :has(.'.self::REPLY_CLASS.'){display:flex;flex-direction:column;flex:1 0 auto}'
        .'.'.self::REPLY_CLASS.'{margin-top:auto;position:sticky;bottom:0;z-index:10;padding-top:.75rem;background:#fff}'
        .'.dark .'.self::REPLY_CLASS.'{background:var(--gray-900)}'
        .'</style>';

    /**
     * « Messages (2) » : ses messages en attente d'une réponse de l'équipe, ceux venus après sa dernière intervention ;
     * aucun : « Messages » (« le nombre de message en attente et non le nombre total de messages échangés »).
     */
    public static function label(string $label, int $pending): string
    {
        return $pending > 0 ? $label.' ('.$pending.')' : $label;
    }

    /**
     * Ses messages en attente : `$lines` du plus ancien au plus récent ; on compte depuis la fin ceux qui `$waits`, jusqu'à la
     * dernière ligne `$fromTeam`.
     *
     * @template T
     *
     * @param  iterable<T>  $lines
     * @param  Closure(T): bool  $fromTeam
     * @param  Closure(T): bool  $waits
     */
    public static function pending(iterable $lines, Closure $fromTeam, Closure $waits): int
    {
        $pending = 0;
        foreach ($lines as $line) {
            if ($fromTeam($line)) {
                $pending = 0;
            } elseif ($waits($line)) {
                $pending++;
            }
        }

        return $pending;
    }

    /**
     * Le panneau de `$action` : l'historique (`$history`, du HTML échappé), puis le champ `reply`, obligatoire. L'ouvrir
     * marque lus les fils qu'il montre (`$conversations`) : le membre voit ses messages « lus » (décision
     * 2026-12-22-lu-par-l-equipe).
     *
     * @param  Closure(mixed): string  $history
     * @param  Closure(mixed): iterable<Conversation|null>  $conversations
     */
    public static function configure(Action $action, Closure $history, Closure $conversations, string $replyLabel, ?string $replyHelp, int $maxLength): Action
    {
        return $action
            ->slideOver()
            ->stickyModalFooter()
            ->beforeFormFilled(function (mixed $record) use ($conversations): void {
                foreach ($conversations($record) as $conversation) {
                    if ($conversation !== null) {
                        app(MessageService::class)->markReadByTeam($conversation);
                    }
                }
            })
            ->schema(fn (mixed $record): array => [
                TextEntry::make('history')->hiddenLabel()->state($history($record))->html(),
                Group::make([
                    Textarea::make('reply')
                        ->label($replyLabel)
                        ->helperText($replyHelp)
                        ->required()
                        ->maxLength($maxLength)
                        ->rows(3),
                ])->extraAttributes(['class' => self::REPLY_CLASS]),
            ]);
    }
}
