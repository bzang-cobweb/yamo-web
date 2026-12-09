<?php

namespace Modules\Auth\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Modules\Auth\Http\Requests\PersonalDataRequest;
use Modules\Auth\Models\User;
use Modules\Auth\Services\PersonalDataService;

/**
 * « Mes données » (formulaire `auth.profile.privacy.data`, décision 2026-11-27-confidentialite).
 */
class PersonalDataController
{
    /**
     * Un code part à l'adresse e-mail vérifiée du compte (202) ; sa validation par `POST /auth/codes/verify` envoie les
     * données, en JSON, à cette adresse (décision 2026-11-28-mes-donnees-par-code). Sans adresse vérifiée : 422,
     * erreur sur `email`. Trois demandes par heure au plus.
     *
     * @response 202 array{challenge: string, channel: 'email', destination: string}
     */
    public function store(PersonalDataRequest $request, PersonalDataService $personalDataService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json($personalDataService->start($user), 202);
    }
}
