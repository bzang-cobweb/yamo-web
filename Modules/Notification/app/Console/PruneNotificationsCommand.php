<?php

namespace Modules\Notification\Console;

use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Efface les alertes de l'app (décision 2026-12-08-conversations-nettoyage) : lues depuis plus de
 * `NOTIFICATION_READ_RETENTION_DAYS` jours (30 par défaut), ou plus anciennes que `NOTIFICATION_RETENTION_DAYS` jours
 * (90 par défaut ; décision 2026-11-19-contrat-centre-notifications), lues ou non. Les messages et les étapes vivent
 * dans les conversations, qui ne sont pas touchées. Planifiée chaque jour.
 */
class PruneNotificationsCommand extends Command
{
    protected $signature = 'notification:prune';

    protected $description = 'Efface les alertes lues depuis 30 jours et toutes celles de plus de 90 jours';

    public function handle(): int
    {
        $days = max(1, (int) config('notification.retention_days', 90));
        $readDays = max(1, (int) config('notification.read_retention_days', 30));
        $count = DatabaseNotification::query()
            ->where(fn ($old) => $old
                ->where('created_at', '<', now()->subDays($days))
                ->orWhere('read_at', '<', now()->subDays($readDays)))
            ->delete();

        $this->info(__('notification::notification.pruned', ['count' => $count, 'days' => $days, 'read_days' => $readDays]));

        return self::SUCCESS;
    }
}
