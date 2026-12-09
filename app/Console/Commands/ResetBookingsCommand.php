<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;

use function Laravel\Prompts\confirm;

/**
 * Remet à zéro les demandes de démonstration (décision 2026-11-20-reset-booking) : vide toutes les demandes et leurs
 * conversations (étapes, messages, invitations à donner un avis), puis relance `DemoSeeder`, qui recrée les demandes
 * des visiteurs au membre, à chaque étape. Le reste (comptes, logements, partenaires, messages sur une offre) n'est pas
 * touché (décision 2026-12-09-contrat-sans-notifications). Jamais en production.
 *
 *     ddev artisan booking:reset          # demande confirmation
 *     ddev artisan booking:reset --force  # sans confirmation
 */
class ResetBookingsCommand extends Command
{
    protected $signature = 'booking:reset {--force : Sans demander de confirmation}';

    protected $description = 'Vide les demandes et leurs conversations, puis remet les demandes de démonstration';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Refusé en production.');

            return self::FAILURE;
        }

        $bookings = Booking::query()->count();
        $conversations = $this->bookingConversations()->count();

        if (! $this->option('force') && ! confirm("Supprimer {$bookings} demandes et leurs {$conversations} conversations, puis remettre les demandes de démonstration ?", default: false)) {
            $this->info('Rien n\'a été modifié.');

            return self::SUCCESS;
        }

        DB::transaction(function (): void {
            // Leurs conversations, supprimées par la requête sans les événements des modèles (chantier
            // 2026-12-08-conversations).
            $this->bookingConversations()->delete();
            Booking::query()->delete();
        });

        $this->callSilently('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        // Les avis sont partis avec leurs séjours (décision 2026-12-08-avis-offre-par-sejour) : chaque note se recalcule.
        Offer::withTrashed()->where(fn ($offers) => $offers->where('reviews_count', '>', 0)->orWhereHas('reviews'))->get()->each->refreshReviewSummary();

        $this->info(sprintf(
            'Supprimées : %d demandes et leurs %d conversations. Recréées : %d demandes et leurs %d conversations.',
            $bookings,
            $conversations,
            Booking::query()->count(),
            $this->bookingConversations()->count(),
        ));

        return self::SUCCESS;
    }

    /**
     * Les conversations des demandes (décision 2026-12-09-contrat-sans-notifications : plus de notifications en base).
     *
     * @return Builder<Conversation>
     */
    private function bookingConversations(): Builder
    {
        // Et celles de leurs avis (décision 2026-12-09-conversation-avis).
        return Conversation::query()->whereIn('topic', [Conversation::TOPIC_BOOKING, Conversation::TOPIC_REVIEW]);
    }
}
