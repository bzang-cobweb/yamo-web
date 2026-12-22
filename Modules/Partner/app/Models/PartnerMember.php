<?php

namespace Modules\Partner\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Un compte rattaché à un partenaire, administrateur ou simple membre. Retiré, parti, ou plus administrateur, par l'app comme
 * au back-office, il sort des fils auxquels il n'a plus droit (décision 2026-12-22-abonnement-au-partenaire).
 *
 * @property int $partner_id
 * @property int $user_id
 */
final class PartnerMember extends Pivot
{
    protected $table = Partner::MEMBERS_TABLE;

    protected static function booted(): void
    {
        $close = fn (self $member) => Partner::query()->withTrashed()->find($member->partner_id)?->closeThreadsTo((int) $member->user_id);
        self::updated($close);
        self::deleted($close);
    }
}
