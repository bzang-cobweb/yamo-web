<?php

namespace Modules\Auth\Http\Controllers\Api;

use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Http\Requests\MemberReportMessageRequest;
use Modules\Auth\Http\Requests\MemberReportRequest;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberReportThreadService;

/**
 * « Signaler » un membre (décision 2026-12-20-signaler-un-membre) : enregistré pour l'équipe, qui le traite dans le
 * back-office. Pas soi-même : 404. Une seule fois par membre ; son fil s'ouvre avec lui, et son auteur y écrit ensuite
 * (contrat 2026-12-20-suivi-des-signalements).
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
        if (MemberReport::query()->where('reporter_id', $reporter->getKey())->where('reported_id', $member->getKey())->whereNull('offer_id')->exists()) {
            throw ValidationException::withMessages(['reason' => __('auth::report.already')]);
        }

        $report = MemberReport::query()->create([
            'reporter_id' => $reporter->getKey(),
            'reported_id' => $member->getKey(),
            'reason' => $data['reason'],
            'message' => trim((string) $data['message']),
        ]);
        app(MemberReportThreadService::class)->start($report);

        return response()->noContent();
    }

    /** Un message de son auteur à l'équipe, dans le fil du signalement ; à un autre : 404. */
    public function message(MemberReportMessageRequest $request, MemberReport $report): Response
    {
        /** @var User $author */
        $author = $request->user();
        abort_unless((int) $report->reporter_id === (int) $author->getKey(), 404);
        /** @var array{message: string} $data */
        $data = $request->validated();
        app(MemberReportThreadService::class)->write($report, $author, (string) $data['message']);

        return response()->noContent();
    }
}
