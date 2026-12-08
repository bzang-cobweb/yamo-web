<?php

namespace Modules\Offer\Console;

use App\Models\Setting;
use Illuminate\Console\Command;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;

/**
 * Chaque nuit, recalcule la note des offres dont un avis vient d'être publié par le délai (décision
 * 2026-12-08-avis-publie-apres-le-proprietaire) : sans avis du propriétaire, l'avis d'un membre se publie
 * `Setting::reviewEditDays()` jours après avoir été donné. Les avis publiés par l'avis du propriétaire recalculent la
 * note tout de suite.
 */
class RefreshReviewSummariesCommand extends Command
{
    /** `--all` : toutes les offres qui ont des avis, une fois au déploiement de cette règle. */
    protected $signature = 'review:refresh-summaries {--all}';

    protected $description = 'Recalcule la note des offres dont un avis vient d\'être publié par le délai.';

    public function handle(): int
    {
        $due = now()->subDays(Setting::reviewEditDays());
        // Les trois derniers jours : une nuit manquée se rattrape.
        $reviews = OfferReview::query()->select('booking_id');
        if (! $this->option('all')) {
            $reviews->whereBetween('created_at', [$due->copy()->subDays(3), $due]);
        }
        $offers = Offer::query()->withTrashed()
            ->where(fn ($due) => $due->whereIn('id', Booking::query()->select('offer_id')->whereIn('id', $reviews))
                // Avec `--all`, aussi celles dont la note enregistrée n'a plus d'avis publié.
                ->when($this->option('all'), fn ($all) => $all->orWhere('reviews_count', '>', 0)))
            ->get();
        $offers->each->refreshReviewSummary();
        $this->info($offers->count().' offre(s) recalculée(s).');

        return self::SUCCESS;
    }
}
