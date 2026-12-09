<?php

namespace Modules\Partner\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Modules\Conversation\Models\Conversation;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Partner\Notifications\PartnerNotificationFilter;
use Modules\Partner\Services\PartnerNotifierService;

use function Laravel\Prompts\confirm;

/**
 * Remet à zéro les fils des partenaires (décision 2026-12-05-reset-partenaire), comme `booking:reset` pour les demandes :
 * vide les notifications des fils de partenaires (statut, invitations, nouveaux membres, messages) et les invitations,
 * puis rouvre le fil de chaque partenaire qui a des comptes, la notification de son statut, déjà lue (comme
 * `partner:start-threads`). Les partenaires, leurs membres, leurs abonnements et leurs fils d'abonnement ne sont pas
 * touchés. Jamais en production.
 *
 *     ddev artisan partner:reset          # demande confirmation
 *     ddev artisan partner:reset --force  # sans confirmation
 */
class ResetPartnersCommand extends Command
{
    protected $signature = 'partner:reset {--force : Sans demander de confirmation}';

    protected $description = 'Vide les fils des partenaires et leurs invitations, puis rouvre le fil de chaque partenaire';

    public function handle(PartnerNotifierService $partnerNotifierService): int
    {
        if (app()->isProduction()) {
            $this->error('Refusé en production.');

            return self::FAILURE;
        }

        $notifications = $this->partnerNotifications()->count();
        $invitations = PartnerInvitation::query()->count();

        if (! $this->option('force') && ! confirm("Supprimer {$notifications} notifications de partenaires et {$invitations} invitations, puis rouvrir le fil de chaque partenaire ?", default: false)) {
            $this->info('Rien n\'a été modifié.');

            return self::SUCCESS;
        }

        DB::transaction(function (): void {
            $this->partnerNotifications()->delete();
            // Leurs conversations de validation, comme leurs fils (chantier 2026-12-08-conversations, amendement E) ; pas
            // celles de leurs abonnements.
            Conversation::query()->where('topic', Conversation::TOPIC_VALIDATION)->delete();
            PartnerInvitation::query()->delete();
        });

        $threads = 0;
        Partner::query()->has('users')->chunkById(100, function ($partners) use ($partnerNotifierService, &$threads): void {
            foreach ($partners as $partner) {
                $threads += $partnerNotifierService->startThread($partner, read: true) ? 1 : 0;
            }
        });

        $this->info(sprintf('Supprimées : %d notifications de partenaires et %d invitations. Fils rouverts : %d.', $notifications, $invitations, $threads));

        return self::SUCCESS;
    }

    /**
     * Les notifications des fils de partenaires (`partner:…`) ; pas celles de leurs abonnements (`subscription:…`).
     *
     * @return Builder<DatabaseNotification>
     */
    private function partnerNotifications(): Builder
    {
        return DatabaseNotification::query()->where('thread', 'like', PartnerNotificationFilter::PARTNER.':%');
    }
}
