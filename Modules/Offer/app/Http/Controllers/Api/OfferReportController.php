<?php

namespace Modules\Offer\Http\Controllers\Api;

use Illuminate\Http\Response;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberReportService;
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
        app(MemberReportService::class)->report($reporter, (int) $offer->user_id, MemberReport::targetOfOffer((int) $offer->getKey()), $data, (string) __('offer::report.already'));

        return response()->noContent();
    }
}
