<?php

namespace Modules\Offer\Http\Controllers\Api;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberReportService;
use Modules\Offer\Http\Requests\ReviewReportRequest;
use Modules\Offer\Models\OfferReviewReply;
use Modules\Offer\Support\ReviewReport;

/**
 * « Signaler » un avis ou la réponse d'un annonceur (contrat 2027-01-01-signaler-un-avis) : un signalement de son auteur, qui garde
 * le texte et la note du moment. Une seule fois. L'auteur n'est pas prévenu, l'avis ne change pas.
 */
class ReviewReportController
{
    public function store(ReviewReportRequest $request, string $type, string $review): Response
    {
        $reported = ReviewReport::find($type, $review) ?? abort(404);
        Gate::authorize('report', $reported);
        /** @var User $reporter */
        $reporter = $request->user();
        /** @var array{reason: string, message: string} $data */
        $data = $request->validated();
        $reply = $reported instanceof OfferReviewReply;

        app(MemberReportService::class)->report(
            $reporter,
            (int) $reported->user_id,
            MemberReport::targetOfReview($type, (int) $reported->getKey()),
            $data,
            (string) __(ReviewReport::texts($reported).'already'),
            [
                'booking_id' => $reply ? $reported->review?->booking_id : $reported->booking_id,
                'review_rating' => $reply ? null : $reported->rating,
                'review_text' => $reported->comment,
            ],
        );

        return response()->noContent();
    }
}
