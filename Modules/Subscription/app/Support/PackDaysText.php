<?php

namespace Modules\Subscription\Support;

use Modules\Subscription\Models\SubscriptionPack;

/** Ce que lit le membre quand l'équipe ajoute des jours à son pack (contrat 2026-12-23-ajouter-des-jours-a-un-pack). */
final class PackDaysText
{
    private const KEY = 'subscription::subscription.days.';

    public static function title(?string $locale = null): string
    {
        return (string) __(self::KEY.'title', [], $locale);
    }

    /** Combien de jours, à quoi, puis sa nouvelle fin ; en pause, pas de date : elle bougera à la réactivation. `$inThread` : signé Stay, il ne nomme pas l'équipe. */
    public static function body(SubscriptionPack $pack, int $days, bool $restarted, string $locale, bool $inThread = false): string
    {
        $kind = PackReminderText::kind($pack);
        $added = trans_choice(self::KEY.($inThread ? 'added_in_thread.' : 'added.').$kind, $days, [
            'app' => (string) config('app.name'),
            'days' => trans_choice(self::KEY.'count', $days, ['count' => $days], $locale),
            'title' => PackReminderText::name($pack, $locale),
            'kind' => $pack->kindLabel($locale),
        ], $locale);
        if ($pack->isPaused()) {
            return $added;
        }

        return $added.' '.__(self::KEY.($restarted ? 'restarted.' : 'end.').$kind, ['date' => $pack->expires_at->copy()->locale($locale)->isoFormat('LL')], $locale);
    }
}
