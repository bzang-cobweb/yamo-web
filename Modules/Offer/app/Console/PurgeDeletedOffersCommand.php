<?php

namespace Modules\Offer\Console;

use Illuminate\Console\Command;
use Modules\Offer\Services\OfferPurgeService;

/** Chaque nuit, les annonces supprimées depuis plus que le délai réglé (contrat 2026-12-23-supprimer-ou-archiver-une-annonce). */
class PurgeDeletedOffersCommand extends Command
{
    protected $signature = 'offer:purge-deleted';

    protected $description = 'Efface pour de bon les annonces supprimées depuis plus que le délai réglé.';

    public function handle(OfferPurgeService $purge): int
    {
        $count = $purge->purge();
        $this->info(trans_choice('offer::offer.purge.done', $count, ['count' => $count]));

        return self::SUCCESS;
    }
}
