<?php

namespace Modules\Partner\Console;

use Illuminate\Console\Command;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerNotifierService;

/**
 * Rattrapage, une fois : chaque partenaire qui a des comptes et pas encore de fil en reçoit un, la notification de son
 * statut, déjà lue, dans l'onglet seulement (décision 2026-12-03-partenaire-fil-des-le-depart).
 */
class StartPartnerThreadsCommand extends Command
{
    protected $signature = 'partner:start-threads';

    protected $description = 'Ouvre le fil des partenaires qui ont des comptes et pas encore de fil.';

    public function handle(PartnerNotifierService $partnerNotifierService): int
    {
        $count = 0;
        Partner::query()->has('users')->chunkById(100, function ($partners) use ($partnerNotifierService, &$count): void {
            foreach ($partners as $partner) {
                $count += $partnerNotifierService->startThread($partner, read: true) ? 1 : 0;
            }
        });
        $this->info(trans_choice('partner::partner.start_threads.done', $count, ['count' => $count]));

        return self::SUCCESS;
    }
}
