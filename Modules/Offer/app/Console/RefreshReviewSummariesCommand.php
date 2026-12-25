<?php

namespace Modules\Offer\Console;

use App\Models\Setting;
use Illuminate\Console\Command;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;

/**
 * Chaque nuit, recalcule la note des offres dont un avis vient d'être publié par la date limite des avis du séjour (contrat
 * 2026-12-25-moderation-et-delai-des-avis). Les avis publiés parce que les deux sont donnés recalculent la note tout de suite.
 */
class RefreshReviewSummariesCommand extends Command
{
    /** `--all` : toutes les offres qui ont des avis, une fois au déploiement de cette règle. */
    protected $signature = 'review:refresh-summaries {--all}';

    protected $description = 'Recalcule la note des offres dont un avis vient d\'être publié par le délai.';

    public function handle(): int
    {
        // Les séjours notés dont la date limite des avis vient de passer ; les trois derniers jours : une nuit manquée se rattrape.
        $stays = Booking::query()->select('offer_id')->has('offerReview')
            ->when(! $this->option('all'), fn ($over) => $over->reviewsOver()
                ->whereRaw(Booking::REVIEWS_FROM.' >= ?', [today()->subDays(Setting::reviewDays() + 4)->toDateString()]));
        $offers = Offer::query()->withTrashed()
            ->where(fn ($due) => $due->whereIn('id', $stays)
                // Avec `--all`, aussi celles dont la note enregistrée n'a plus d'avis publié.
                ->when($this->option('all'), fn ($all) => $all->orWhere('reviews_count', '>', 0)))
            ->get();
        $offers->each->refreshReviewSummary();
        $this->info($offers->count().' offre(s) recalculée(s).');

        return self::SUCCESS;
    }
}
