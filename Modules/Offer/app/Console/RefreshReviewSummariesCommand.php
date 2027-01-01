<?php

namespace Modules\Offer\Console;

use App\Models\Setting;
use Illuminate\Console\Command;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Support\OfferRank;

/**
 * Chaque nuit, peu après minuit dans leur pays, recalcule la note des offres dont un avis vient d'être publié par la date limite des avis du séjour (contrat
 * 2026-12-25-moderation-et-delai-des-avis). Les avis publiés parce que les deux sont donnés recalculent la note tout de suite.
 */
class RefreshReviewSummariesCommand extends Command
{
    /** `--all` : toutes les offres déjà publiées ou qui ont des avis, une fois au déploiement de cette règle. */
    protected $signature = 'review:refresh-summaries {--all} {--hour= : seulement les pays où il est cette heure}';

    protected $description = 'Recalcule la note et le score des offres dont un avis vient d\'être publié par le délai, ou qui ne sont plus nouvelles.';

    public function handle(): int
    {
        // Les séjours notés dont la date limite des avis vient de passer ; les trois derniers jours : une nuit manquée se rattrape.
        $stays = Booking::query()->select('offer_id')->has('offerReview')
            ->when(! $this->option('all'), fn ($over) => $over->reviewsOver()
                ->reviewsFromSince(Setting::reviewDays() + 4));
        $offers = Offer::query()->withTrashed()
            ->atLocalHour($this->option('hour') === null ? null : (int) $this->option('hour'))
            ->where(fn ($due) => $due->whereIn('id', $stays)
                // Avec `--all`, aussi celles dont la note enregistrée n'a plus d'avis publié.
                ->when($this->option('all'), fn ($all) => $all->orWhere('reviews_count', '>', 0)->orWhereNotNull('published_at'))
                // Plus nouvelles depuis peu : leur avantage tombe (contrat 2026-12-26-ordre-des-annonces-par-note) ; les nuits manquées se rattrapent.
                ->orWhereBetween('published_at', [OfferRank::newSince()->subDays(4), OfferRank::newSince()]))
            ->lazyById(200);
        $count = 0;
        foreach ($offers as $offer) {
            $offer->refreshReviewSummary();
            $count++;
        }
        $this->info($count.' offre(s) recalculée(s).');

        return self::SUCCESS;
    }
}
