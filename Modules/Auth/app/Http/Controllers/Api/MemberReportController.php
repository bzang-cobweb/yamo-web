<?php

namespace Modules\Auth\Http\Controllers\Api;

use Illuminate\Http\Response;
use Modules\Auth\Http\Requests\MemberReportRequest;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;

/**
 * « Signaler » un membre (décision 2026-12-20-signaler-un-membre) : enregistré pour l'équipe, qui le traite dans le
 * back-office. Pas soi-même : 404.
 */
class MemberReportController
{
    public function store(MemberReportRequest $request, User $member): Response
    {
        /** @var User $reporter */
        $reporter = $request->user();
        abort_if($member->is($reporter), 404);
        /** @var array{reason: string, message: string} $data */
        $data = $request->validated();

        MemberReport::query()->create([
            'reporter_id' => $reporter->getKey(),
            'reported_id' => $member->getKey(),
            'reason' => $data['reason'],
            'message' => trim((string) $data['message']),
        ]);

        return response()->noContent();
    }
}
