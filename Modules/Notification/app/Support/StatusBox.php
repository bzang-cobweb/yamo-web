<?php

namespace Modules\Notification\Support;

/**
 * Le statut en tête de la page d'une notification, le même partout (décision 2026-12-05-statut-notification-partout) :
 * une demande, un abonnement, un partenaire. La pastille seule, centrée, sans cadre ni fond, collée à la barre du haut
 * (décisions 2026-12-04-encadre-statut-seul, 2026-12-04-encadre-note-centree et 2026-12-09-statut-sans-fond).
 */
final class StatusBox
{
    /**
     * L'encadré du haut pour la pastille `$tag`.
     *
     * @param  array{label: string, tone: string}  $tag
     * @return array<string, mixed>
     */
    public static function make(array $tag): array
    {
        return [
            'position' => 'top',
            'title' => '',
            'tag' => $tag,
            'text' => null,
            'centered' => true,
            'bordered' => false,
            'attached' => true,
            'fit' => true,
            // Sans fond : la pastille flotte seule au-dessus des messages (décision 2026-12-09-statut-sans-fond).
            'filled' => false,
        ];
    }

    /**
     * `$boxes` avec l'encadré du statut `$tag` en tête.
     *
     * @param  array{label: string, tone: string}  $tag
     * @param  list<array<string, mixed>>  $boxes
     * @return list<array<string, mixed>>
     */
    public static function prepend(array $tag, array $boxes): array
    {
        return [self::make($tag), ...$boxes];
    }
}
