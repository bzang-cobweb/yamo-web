<?php

namespace Modules\Auth\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Modules\Auth\Enums\VerificationChannel;
use Modules\Auth\Enums\VerificationPurpose;
use Modules\Auth\Http\Requests\ResendCodeRequest;
use Modules\Auth\Http\Requests\VerifyCodeRequest;
use Modules\Auth\Http\Resources\UserResource;
use Modules\Auth\Models\User;
use Modules\Auth\Services\AccountDeletionService;
use Modules\Auth\Services\ContactVerificationService;
use Modules\Auth\Services\EmailChangeService;
use Modules\Auth\Services\LoginService;
use Modules\Auth\Services\PasswordResetService;
use Modules\Auth\Services\PersonalDataService;
use Modules\Auth\Services\PhoneChangeService;
use Modules\Auth\Services\UserPhoneService;
use Modules\Auth\Services\VerificationCodeService;

/**
 * Codes de vérification (formulaire `auth.code`) : connexion, inscription,
 * changement ou vérification d'e-mail ou de téléphone, suppression du compte.
 */
class VerificationController
{
    /**
     * Valider un code. Selon l'opération du défi :
     * - connexion et inscription (décision 2026-11-30-connexion-et-inscription-separees), pour un compte l'identifiant
     *   prouvé marqué vérifié :
     *   - code de `POST /auth/login` (après le mot de passe) ou de `POST /auth/login/code` (« Bon retour ») :
     *     l'utilisateur et le jeton de l'appareil (`device_name`), le défi clos ;
     *   - code de `POST /auth/register/code` : pas de compte, `{next: "password", challenge, mode: "register"}` ; compte
     *     sans mot de passe, `mode: "create"` (le défi reste ouvert pour `POST /auth/session`) ; compte avec mot de
     *     passe, `{next: "exists", challenge}`, le défi clos ;
     *   - compte en attente de suppression : `{next: "restore", challenge, deletion_date, deletion_date_text}` ;
     * - changement d'e-mail ou de téléphone (connecté) : l'utilisateur à jour ; avant un changement d'e-mail, le code
     *   du titulaire validé rend le défi de la nouvelle adresse (décision 2026-11-29-changement-email-securise) ; de
     *   même pour le numéro (décision 2026-11-29-changement-numero-securise) ;
     * - ajout d'un numéro supplémentaire (connecté) : l'utilisateur ;
     * - vérification de l'e-mail ou du téléphone actuel (connecté) : l'utilisateur à jour ;
     * - suppression du compte (connecté) : le compte supprimé (l'app déconnecte) ;
     * - vérification ou retrait d'un numéro supplémentaire, envoi de « Mes données » (connecté) : l'utilisateur ;
     * - mot de passe oublié : `{next: "password", challenge}`, puis
     *   `POST /auth/password/reset`.
     *
     * @unauthenticated
     */
    public function verify(
        VerifyCodeRequest $request,
        VerificationCodeService $codeService,
        LoginService $loginService,
        EmailChangeService $emailChangeService,
        PhoneChangeService $phoneChangeService,
        PasswordResetService $passwordResetService,
        ContactVerificationService $contactVerificationService,
        AccountDeletionService $accountDeletionService,
        UserPhoneService $userPhoneService,
        PersonalDataService $personalDataService,
    ): UserResource|JsonResponse {
        /** @var User|null $actingUser */
        $actingUser = $request->user('sanctum');
        $channel = $request->filled('channel') ? VerificationChannel::from((string) $request->input('channel')) : null;

        $verified = $codeService->verify((string) $request->input('challenge'), $channel, (string) $request->input('code'), $actingUser);

        $result = match ($verified->purpose) {
            VerificationPurpose::LOGIN, VerificationPurpose::REGISTER => $loginService->verified($verified, (string) ($request->input('device_name') ?: 'app')),
            VerificationPurpose::CHANGE_EMAIL => $emailChangeService->complete($verified),
            VerificationPurpose::CONFIRM_EMAIL_CHANGE => $emailChangeService->confirm($verified),
            VerificationPurpose::CHANGE_PHONE => $phoneChangeService->complete($verified),
            VerificationPurpose::CONFIRM_PHONE_CHANGE => $phoneChangeService->confirm($verified),
            VerificationPurpose::ADD_PHONE => $userPhoneService->complete($verified),
            VerificationPurpose::RESET_PASSWORD => $passwordResetService->confirm($verified),
            VerificationPurpose::VERIFY_EMAIL, VerificationPurpose::VERIFY_PHONE => $contactVerificationService->complete($verified),
            VerificationPurpose::DELETE_ACCOUNT => $accountDeletionService->complete($verified),
            VerificationPurpose::VERIFY_EXTRA_PHONE => $userPhoneService->completeVerification($verified),
            VerificationPurpose::REMOVE_PHONE => $userPhoneService->completeRemoval($verified),
            VerificationPurpose::PERSONAL_DATA => $personalDataService->complete($verified),
        };

        if ($result instanceof User) {
            return new UserResource($result);
        }

        // « Bon retour » : la session ouverte par le code (décision 2026-11-30-connexion-et-inscription-separees).
        if (isset($result['token'], $result['user'])) {
            return (new UserResource($result['user']))->additional(['token' => $result['token']]);
        }

        return response()->json($result);
    }

    /**
     * Renvoyer les codes encore attendus d'un défi (60 secondes au moins après le
     * dernier envoi).
     *
     * @unauthenticated
     */
    public function resend(ResendCodeRequest $request, VerificationCodeService $codeService): Response
    {
        /** @var User|null $actingUser */
        $actingUser = $request->user('sanctum');
        $codeService->resend((string) $request->input('challenge'), $actingUser);

        return response()->noContent();
    }
}
