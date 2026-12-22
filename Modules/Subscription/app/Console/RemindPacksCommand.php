<?php

namespace Modules\Subscription\Console;

use Illuminate\Console\Command;
use Modules\Subscription\Services\PackReminderService;

/** Chaque matin, les rappels des packs (contrat 2026-12-22-rappels-de-fin-de-pack). */
class RemindPacksCommand extends Command
{
    protected $signature = 'pack:remind';

    protected $description = 'Prévient d’un pack bientôt terminé ou à son dernier jour, et relance une fois un premier achat impayé.';

    public function handle(PackReminderService $reminders): int
    {
        $this->info(__('subscription::subscription.reminder.sent', ['count' => $reminders->run()]));

        return self::SUCCESS;
    }
}
