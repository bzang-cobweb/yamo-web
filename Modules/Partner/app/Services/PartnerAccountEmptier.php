<?php

namespace Modules\Partner\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\EmptiesAccount;
use Modules\Auth\Models\User;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;

/**
 * Un compte qu'on vide sort de ses partenaires et de leurs fils (`PartnerMember`) ; le plus ancien membre restant devient
 * administrateur s'il n'y en a plus. Leurs packs et leurs coordonnées sont à eux : ils restent. Les invitations qu'il a reçues
 * portent son e-mail ou son numéro : supprimées.
 */
final class PartnerAccountEmptier implements EmptiesAccount
{
    public function emptyAccount(User $user): void
    {
        $ids = DB::table(Partner::MEMBERS_TABLE)->where('user_id', $user->getKey())->pluck('partner_id');
        Partner::query()->withoutGlobalScopes()->whereKey($ids)->get()->each(function (Partner $partner) use ($user): void {
            $partner->users()->detach($user->getKey());
            $partner->ensureAdmin();
        });

        PartnerInvitation::query()->where(fn (Builder $received) => $received->where('user_id', $user->getKey())
            ->orWhereIn('contact', array_values(array_filter([$user->email, $user->phone]))))->delete();
    }

    public function deleteFiles(User $user): void
    {
        // Le logo est au partenaire.
    }
}
