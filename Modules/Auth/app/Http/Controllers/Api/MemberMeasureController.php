<?php

namespace Modules\Auth\Http\Controllers\Api;

use Illuminate\Http\Response;
use Modules\Auth\Http\Requests\MemberMeasureMessageRequest;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberMeasureService;

/** Le membre visé par une mesure écrit à l'équipe dans son fil (contrat 2026-12-21-mesures-d-un-signalement). */
class MemberMeasureController
{
    public function message(MemberMeasureMessageRequest $request, MemberMeasure $measure): Response
    {
        /** @var User $author */
        $author = $request->user();
        /** @var array{message: string} $data */
        $data = $request->validated();
        app(MemberMeasureService::class)->write($measure, $author, (string) $data['message']);

        return response()->noContent();
    }
}
