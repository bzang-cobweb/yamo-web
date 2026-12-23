<?php

namespace Modules\Offer\Http\Controllers\Api;

use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberReportThreadService;
use Modules\Offer\Forms\OfferReportForm;
use Modules\Offer\Http\Requests\OfferReportRequest;
use Modules\Offer\Models\Offer;

/**
 * « Signaler l'annonce » (contrat 2026-12-21-signaler-une-annonce) : un signalement de son annonceur, qui porte l'annonce,
 * suivi comme un signalement de membre (son fil s'ouvre avec lui). La garde `can:report` refuse son annonceur et une
 * annonce que les autres ne voient pas (404). Une seule fois par annonce. L'annonceur n'est pas prévenu.
 */
class OfferReportController
{
    public function store(OfferReportRequest $request, Offer $offer): Response
    {
        /** @var User $reporter */
        $reporter = $request->user();
        /** @var array{reason: string, message: string} $data */
        $data = $request->validated();
        if (OfferReportForm::reportOf($reporter, $offer) !== null) {
            throw ValidationException::withMessages(['reason' => __('offer::report.already')]);
        }

        $report = MemberReport::query()->create([
            'reporter_id' => $reporter->getKey(),
            'reported_id' => $offer->user_id,
            'offer_id' => $offer->getKey(),
            'reason' => $data['reason'],
            'message' => trim((string) $data['message']),
        ]);
        app(MemberReportThreadService::class)->start($report);

        return response()->noContent();
    }
}
