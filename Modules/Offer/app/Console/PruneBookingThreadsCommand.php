<?php

namespace Modules\Offer\Console;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;

/**
 * Chaque nuit, supprime en entier le fil (étapes et messages) d'une demande close, son délai passé (décision
 * 2026-12-07-fil-demande-supprime-apres-cloture) :
 * - refusée, annulée ou expirée : `Setting::closedThreadDays()` jours après (30 par défaut) ;
 * - terminée : `Setting::completedThreadDays()` jours après son dernier jour (90 par défaut).
 * Une demande en attente, acceptée, à venir ou en cours n'est jamais touchée. La demande reste ; sa carte ouvre alors sa
 * page réduite (`offer.booking.summary`). Chaque demande n'est traitée qu'une fois (`thread_pruned_at`). Les fils de
 * demandes échappent à `notification:prune`.
 */
class PruneBookingThreadsCommand extends Command
{
    protected $signature = 'booking:prune-threads';

    protected $description = 'Supprime le fil des demandes closes, une fois leur délai passé.';

    public function handle(): int
    {
        $closed = now()->subDays(Setting::closedThreadDays());
        $completed = today()->subDays(Setting::completedThreadDays())->toDateString();
        $count = 0;

        Booking::query()
            ->whereNull('thread_pruned_at')
            ->where(fn (Builder $due) => $due
                ->orWhere(fn (Builder $refused) => $refused->where('status', BookingStatusEnum::REFUSED)->whereRaw('coalesce(answered_at, updated_at) < ?', [$closed]))
                ->orWhere(fn (Builder $cancelled) => $cancelled->where('status', BookingStatusEnum::CANCELLED)->whereRaw('coalesce(cancelled_at, updated_at) < ?', [$closed]))
                ->orWhere(fn (Builder $expired) => $expired->expired()->whereRaw(Booking::EXPIRES_AFTER.' < ?', [$closed->toDateString()]))
                ->orWhere(fn (Builder $done) => $done->completed()->whereRaw(Booking::LAST_DAY.' < ?', [$completed])))
            ->orderBy('id')
            ->chunkById(500, function ($bookings) use (&$count): void {
                DatabaseNotification::query()->whereIn('thread', $bookings->map(fn (Booking $booking): string => $booking->thread())->all())->delete();
                Booking::query()->whereKey($bookings->modelKeys())->update(['thread_pruned_at' => now()]);
                $count += $bookings->count();
            });

        $this->info(__('offer::booking.threads_pruned', ['count' => $count]));

        return self::SUCCESS;
    }
}
