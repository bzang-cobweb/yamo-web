<?php

namespace Modules\Auth\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Modules\Auth\Http\Requests\UserPhoneRequest;
use Modules\Auth\Http\Resources\UserResource;
use Modules\Auth\Models\User;
use Modules\Auth\Models\UserPhone;
use Modules\Auth\Services\UserPhoneService;

/**
 * Les numéros supplémentaires du compte (« Mes numéros », décision 2026-11-27-plusieurs-numeros) ; le principal reste
 * `phone`, changé par `POST /me/phone`. Le numéro d'un autre compte répond 404.
 */
class UserPhoneController
{
    /**
     * Ajouter un numéro : il est ajouté tout de suite, non vérifié, puis un code part par SMS vers lui ; sa validation
     * par `POST /auth/codes/verify` le marque vérifié et rend le compte (décision
     * 2026-11-28-numero-enregistre-avant-le-code).
     *
     * @response 202 array{challenge: string, channel: 'sms', destination: string}
     */
    public function store(UserPhoneRequest $request, UserPhoneService $userPhoneService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json($userPhoneService->start($user, $request->validated()), 202);
    }

    /**
     * En faire le numéro principal (connexion par SMS, codes) ; l'ancien principal rejoint les numéros supplémentaires.
     */
    public function primary(UserPhone $userPhone, UserPhoneService $userPhoneService): UserResource
    {
        return new UserResource($userPhoneService->makePrimary($userPhone));
    }

    /**
     * Vérifier un numéro supplémentaire (« Vérifier » de sa carte, décision 2026-11-28-numeros-depuis-les-cartes) : un
     * code part par SMS à ce numéro ; sa validation par `POST /auth/codes/verify` le marque vérifié et rend le compte.
     * Déjà vérifié : 422 sur `phone`.
     *
     * @response 202 array{challenge: string, channel: 'sms', destination: string}
     */
    public function verify(UserPhone $userPhone, UserPhoneService $userPhoneService): JsonResponse
    {
        return response()->json($userPhoneService->startVerification($userPhone), 202);
    }

    /**
     * Demander le retrait d'un numéro supplémentaire (« Supprimer » de sa carte) : un code part par SMS à ce numéro ;
     * sa validation par `POST /auth/codes/verify` le retire et rend le compte.
     *
     * @response 202 array{challenge: string, channel: 'sms', destination: string}
     */
    public function deletion(UserPhone $userPhone, UserPhoneService $userPhoneService): JsonResponse
    {
        return response()->json($userPhoneService->startRemoval($userPhone), 202);
    }

    /**
     * Retirer un numéro supplémentaire, sans code (gardé pour les versions de l'app d'avant la décision
     * 2026-11-28-numeros-depuis-les-cartes ; la liste ne le propose plus).
     */
    public function destroy(UserPhone $userPhone, UserPhoneService $userPhoneService): Response
    {
        $userPhoneService->remove($userPhone);

        return response()->noContent();
    }
}
