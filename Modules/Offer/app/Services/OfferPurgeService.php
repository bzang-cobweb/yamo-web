<?php

namespace Modules\Offer\Services;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Models\MemberReport;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;
use Throwable;

/**
 * Efface pour de bon les annonces supprimées depuis plus que le délai réglé (contrat
 * 2026-12-23-supprimer-ou-archiver-une-annonce) : textes, photos et leurs fichiers, adresse, téléphone, jours bloqués,
 * favoris, statistiques, questions des visiteurs et leur fil. Gardés : les réservations, avec leur copie, leur fil et leurs
 * avis ; les paiements et leurs packs ; les signalements et les mesures de l'équipe.
 */
class OfferPurgeService
{
    /** @return int le nombre d'annonces effacées */
    public function purge(): int
    {
        $erased = 0;
        $this->due()->eachById(function (Offer $offer) use (&$erased): void {
            // Une annonce qui échoue n'empêche pas les autres ; elle est reprise la nuit suivante.
            try {
                $erased += (int) $this->erase($offer);
            } catch (Throwable $exception) {
                report($exception);
            }
        });

        return $erased;
    }

    private function erase(Offer $offer): bool
    {
        return DB::transaction(function () use ($offer): bool {
            // Relue sous verrou : restaurée ou signalée entre-temps, elle n'est plus à effacer.
            $locked = $this->due()->whereKey($offer->getKey())->lockForUpdate()->first();
            if ($locked === null) {
                return false;
            }
            // Une par une : le fil d'une question part avec elle, ce que la base ne ferait pas.
            OfferQuestion::query()->where('offer_id', $locked->getKey())->eachById(fn (OfferQuestion $question) => $question->delete());

            // En dernier, ses photos et leurs fichiers partent avec elle ; le reste suit en base.
            return (bool) $locked->forceDelete();
        });
    }

    /**
     * Supprimées depuis plus que le délai ; attendent celles qui ont un signalement à traiter ou une réservation ouverte.
     *
     * @return Builder<Offer>
     */
    private function due(): Builder
    {
        return Offer::query()->withoutGlobalScopes()
            ->whereNotNull('offers.deleted_at')
            ->where('offers.deleted_at', '<=', now()->subMonthsNoOverflow(Setting::offerPurgeMonths()))
            ->whereNotIn('offers.id', MemberReport::query()->pending()->whereNotNull('offer_id')->select('offer_id'))
            ->whereNotIn('offers.id', Booking::query()->open()->whereNotNull('offer_id')->select('offer_id'));
    }
}
