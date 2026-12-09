<?php

namespace Modules\Auth\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Modules\Auth\Enums\VerificationChannel;
use Modules\Auth\Http\Requests\EmailChangeRequest;
use Modules\Auth\Models\User;
use Modules\Auth\Services\ContactVerificationService;
use Modules\Auth\Services\EmailChangeService;

/**
 * Ajouter ou changer son e-mail (formulaire `auth.profile.email`).
 */
class EmailChangeController
{
    /**
     * Un code part vers la nouvelle adresse ; elle n'est enregistrée qu'une fois le
     * code validé par `POST /auth/codes/verify`. L'adresse actuelle non vérifiée : le code part vers elle et sa
     * validation la vérifie (décision 2026-11-28-formulaires-profil-simplifies) ; déjà vérifiée : 422 sur `email`.
     *
     * @response 202 array{challenge: string, channel: 'email', destination: string}
     */
    public function store(EmailChangeRequest $request, EmailChangeService $emailChangeService, ContactVerificationService $contactVerificationService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $email = (string) $request->validated('email');

        if ($user->email !== null && strcasecmp($user->email, $email) === 0) {
            return response()->json($contactVerificationService->start($user, VerificationChannel::EMAIL), 202);
        }

        return response()->json($emailChangeService->start($user, $request->validated()), 202);
    }
}
