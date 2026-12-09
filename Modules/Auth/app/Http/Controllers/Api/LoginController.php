<?php

namespace Modules\Auth\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Modules\Auth\Http\Requests\LoginRequest;
use Modules\Auth\Http\Requests\RegisterStartRequest;
use Modules\Auth\Services\LoginService;

/**
 * Connexion de l'application mobile (décision 2026-11-30-connexion-et-inscription-separees).
 */
class LoginController
{
    /**
     * Se connecter : e-mail ou téléphone, et mot de passe (formulaire `auth.login`). Bon : un code part vers
     * l'identifiant (202) ; sa validation (`POST /auth/codes/verify`) ouvre la session, ou propose de récupérer un
     * compte en attente de suppression. Identifiant inconnu ou mot de passe faux : 422 sur `password`, le même message.
     *
     * @unauthenticated
     *
     * @response 202 array{challenge: string, channel: 'email'|'sms', destination: string}
     */
    public function login(LoginRequest $request, LoginService $loginService): JsonResponse
    {
        return response()->json($loginService->attempt($request->validated()), 202);
    }

    /**
     * « Bon retour » : un code part vers l'identifiant mémorisé ; validé (`POST /auth/codes/verify`), il ouvre la
     * session. Un identifiant inconnu reçoit un code d'inscription.
     *
     * @unauthenticated
     *
     * @response 202 array{challenge: string, channel: 'email'|'sms', destination: string}
     */
    public function code(RegisterStartRequest $request, LoginService $loginService): JsonResponse
    {
        return response()->json($loginService->start($request->validated(), LoginService::VIA_CODE), 202);
    }
}
