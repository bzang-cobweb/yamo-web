<?php

namespace Modules\Auth\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Modules\Auth\Http\Requests\PhoneChangeRequest;
use Modules\Auth\Models\User;
use Modules\Auth\Services\PhoneChangeService;

/**
 * Ajouter ou changer son téléphone (formulaire `auth.profile.phone`).
 */
class PhoneChangeController
{
    /**
     * Le nouveau numéro est enregistré tout de suite, non vérifié, puis un code part par SMS vers lui ; sa validation
     * par `POST /auth/codes/verify` le marque vérifié et rend le compte (décision
     * 2026-11-28-numero-enregistre-avant-le-code). Porté comme principal par un autre compte qui ne le tient pas : il
     * n'est enregistré qu'à la validation du code.
     *
     * @response 202 array{challenge: string, channel: 'sms', destination: string}
     */
    public function store(PhoneChangeRequest $request, PhoneChangeService $phoneChangeService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json($phoneChangeService->start($user, $request->validated()), 202);
    }
}
