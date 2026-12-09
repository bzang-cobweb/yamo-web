<?php

namespace Modules\Auth\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Modules\Auth\Http\Requests\RegisterRequest;
use Modules\Auth\Http\Requests\RegisterStartRequest;
use Modules\Auth\Http\Resources\UserResource;
use Modules\Auth\Services\LoginService;
use Modules\Auth\Services\RegisterService;

/**
 * Créer son compte depuis l'app, dernière étape du parcours (formulaire `auth.register`, décision
 * 2026-11-28-connexion-panneau).
 */
class RegisterController
{
    /**
     * S'inscrire, première étape (formulaire `auth.register.start`) : un code part toujours vers l'identifiant, compte
     * connu ou non, et la réponse a la même forme (202). Après le code (`POST /auth/codes/verify`) : le mot de passe à
     * choisir, ou `next: exists` si l'identifiant a déjà un compte (décision 2026-11-30-connexion-et-inscription-separees).
     *
     * @unauthenticated
     *
     * @response 202 array{challenge: string, channel: 'email'|'sms', destination: string}
     */
    public function code(RegisterStartRequest $request, LoginService $loginService): JsonResponse
    {
        return response()->json($loginService->start($request->validated(), LoginService::VIA_SIGNUP), 202);
    }

    /**
     * Inscription : pour un défi d'inscription dont le code a été validé et le mot de passe choisi
     * (`POST /auth/session`), le prénom, le nom et l'autre moyen de contact, facultatif (le téléphone et son pays pour
     * une inscription par e-mail, l'e-mail pour une inscription par téléphone). Le compte est créé (identifiant
     * vérifié, autre contact non vérifié, pseudonyme tiré du prénom et du nom, rôle membre) et l'appareil connecté.
     * Défi inconnu, expiré ou sans mot de passe : 422 sur `code`.
     *
     * @unauthenticated
     *
     * @status 201
     *
     * @response 201 array{data: UserResource, token: string}
     */
    public function register(RegisterRequest $request, RegisterService $registerService): JsonResponse
    {
        $result = $registerService->register($request->validated(), (string) ($request->input('device_name') ?: 'app'));

        return (new UserResource($result['user']))->additional([
            /** Jeton Sanctum de l'appareil. */
            'token' => $result['token'],
        ])->response()->setStatusCode(201);
    }
}
