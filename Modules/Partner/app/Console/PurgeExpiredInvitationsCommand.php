<?php

namespace Modules\Partner\Console;

use Illuminate\Console\Command;
use Modules\Partner\Enums\PartnerInvitationStatusEnum;
use Modules\Partner\Models\PartnerInvitation;

/**
 * Chaque jour, supprime les invitations de partenaire expirées (décision 2026-12-13-invitations-supprimees) ; et, au
 * passage, celles d'un autre statut gardées avant cette décision. Les répondues et les annulées le sont déjà aussitôt.
 */
class PurgeExpiredInvitationsCommand extends Command
{
    protected $signature = 'partner:purge-invitations';

    protected $description = 'Supprime les invitations de partenaire expirées.';

    public function handle(): int
    {
        $count = PartnerInvitation::query()
            ->where(fn ($query) => $query
                ->where('expires_at', '<=', now())
                ->orWhere('status', '!=', PartnerInvitationStatusEnum::PENDING->value))
            ->delete();
        $this->info(trans_choice('partner::partner.invitation.purged', $count, ['count' => $count]));

        return self::SUCCESS;
    }
}
