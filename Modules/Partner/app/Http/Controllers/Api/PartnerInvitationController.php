<?php

namespace Modules\Partner\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Auth\Models\User;
use Modules\Partner\Forms\PartnerInvitationAnswerForm;
use Modules\Partner\Http\Requests\PartnerInvitationAnswerRequest;
use Modules\Partner\Http\Requests\PartnerInviteRequest;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Partner\Services\PartnerInvitationService;

/**
 * Les invitations à rejoindre un partenaire, depuis l'app (décision 2026-12-05-invitations-partenaire) : un
 * administrateur invite et annule ; l'invité répond. Les réponses sont vides : rien ne dit si un compte existe.
 */
class PartnerInvitationController
{
    public function store(PartnerInviteRequest $request, Partner $partner, PartnerInvitationService $partnerInvitationService): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var array{email?: string|null, phone?: string|null, phone_country?: string|null} $data */
        $data = $request->validated();
        $partnerInvitationService->invite($partner, $data, $actor);

        return response()->noContent();
    }

    public function destroy(Request $request, Partner $partner, PartnerInvitation $invitation, PartnerInvitationService $partnerInvitationService): Response
    {
        $partnerInvitationService->cancel($partner, $invitation);

        return response()->noContent();
    }

    public function answer(PartnerInvitationAnswerRequest $request, PartnerInvitation $invitation, PartnerInvitationService $partnerInvitationService): Response
    {
        /** @var User $user */
        $user = $request->user();
        $partnerInvitationService->answer($invitation, $user, $request->string('answer')->toString() === PartnerInvitationAnswerForm::ACCEPT);

        return response()->noContent();
    }
}
