<?php

namespace Modules\Auth\Console;

use Illuminate\Console\Command;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Services\MemberReportThreadService;

/**
 * Ouvre le fil des signalements faits avant leur suivi (contrat 2026-12-20-suivi-des-signalements) : leur message en
 * première ligne, à leur date, sans alerte ; un fil déjà ouvert reste tel quel. À lancer une fois au déploiement.
 */
class OpenMemberReportThreadsCommand extends Command
{
    protected $signature = 'auth:open-report-threads';

    protected $description = 'Ouvre le fil des signalements qui n\'en ont pas encore.';

    public function handle(MemberReportThreadService $threads): int
    {
        $count = 0;
        MemberReport::query()->with('reporter')->lazyById()->each(function (MemberReport $report) use ($threads, &$count): void {
            $threads->open($report);
            $count++;
        });
        $this->info($count.' signalement(s) avec leur fil.');

        return self::SUCCESS;
    }
}
