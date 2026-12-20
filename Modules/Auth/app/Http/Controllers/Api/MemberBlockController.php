<?php

namespace Modules\Auth\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;

/**
 * Bloquer et débloquer un membre (contrat 2026-12-20-bloquer-un-membre) : le blocage vaut dans les deux sens ; personne
 * n'est prévenu. Pas soi-même : 404. Bloquer deux fois, débloquer un membre non bloqué : sans effet.
 */
class MemberBlockController
{
    public function store(Request $request, User $member): Response
    {
        $blocker = $this->blocker($request, $member);
        MemberBlock::query()->firstOrCreate(['blocker_id' => $blocker->getKey(), 'blocked_id' => $member->getKey()]);

        return response()->noContent();
    }

    public function destroy(Request $request, User $member): Response
    {
        $blocker = $this->blocker($request, $member);
        MemberBlock::query()->where('blocker_id', $blocker->getKey())->where('blocked_id', $member->getKey())->get()->each->delete();

        return response()->noContent();
    }

    private function blocker(Request $request, User $member): User
    {
        /** @var User $blocker */
        $blocker = $request->user();
        abort_if($member->is($blocker), 404);

        return $blocker;
    }
}
