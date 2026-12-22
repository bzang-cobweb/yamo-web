<?php

namespace Modules\Partner\Support;

use Bza\Form\Support\DisplayTime;
use Modules\Auth\Models\User;
use Modules\Partner\Models\Partner;
use Modules\Partner\Notifications\PartnerNotification;

/**
 * L'« Historique » d'un partenaire : sa dernière modification depuis l'app, quand et par qui, puis deux lignes par champ
 * changé, avant et après (décisions 2026-11-26-partenaire-dernieres-modifications, 2026-11-26-modifications-avant-apres
 * et 2026-11-26-modifications-date-auteur). Le même dans le menu ⋮ de son fil et sur sa page (décision
 * 2026-12-05-page-partenaire-membres-historique-statistiques).
 */
final class PartnerChangeLines
{
    /**
     * Ses lignes ; aucune modification : aucune ligne.
     *
     * @return list<array<string, string>>
     */
    public static function for(Partner $partner): array
    {
        $last = is_array($partner->last_changes) ? $partner->last_changes : [];
        $changes = is_array($last['changes'] ?? null) ? $last['changes'] : [];
        $lines = [];
        foreach ($changes as $change) {
            if (! is_array($change) || ! is_string($change['field'] ?? null)) {
                continue;
            }
            array_push($lines, ...PartnerNotification::changeLines($change['field'], (string) ($change['old'] ?? ''), (string) ($change['new'] ?? '')));
        }

        return $lines === [] ? [] : [...self::when($last), ...self::who($last), ...$lines];
    }

    /**
     * « Dernière modification » : la date et l'heure de la modification (« 26 nov. 2026 16:31 ») ; rien sans date.
     *
     * @param  array<string, mixed>  $last
     * @return list<array{key: string, label: string, value: string}>
     */
    private static function when(array $last): array
    {
        $at = is_string($last['at'] ?? null) ? DisplayTime::date($last['at'], 'll LT') : null;

        return $at === null ? [] : [['key' => 'changed_at', 'label' => (string) __('partner::partner.notify.changes.at'), 'value' => $at]];
    }

    /**
     * « Modifié par » : le nom du compte, lu à l'affichage, sans lien ; rien si le compte n'existe plus.
     *
     * @param  array<string, mixed>  $last
     * @return list<array{key: string, label: string, value: string}>
     */
    private static function who(array $last): array
    {
        $author = is_int($last['by'] ?? null) ? User::withTrashed()->find($last['by']) : null;
        if (! $author instanceof User) {
            return [];
        }

        // Son nom seul, sans lien vers sa page (décision 2026-12-05-historique-modifie-par-sans-lien).
        return [['key' => 'changed_by', 'label' => (string) __('partner::partner.notify.changes.by'), 'value' => (string) $author->full_name]];
    }
}
