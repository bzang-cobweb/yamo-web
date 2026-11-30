<?php

namespace Modules\Auth\Services;

use Bza\Form\Support\Form;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Enums\VerificationPurpose;
use Modules\Auth\Forms\SessionNewPasswordForm;
use Modules\Auth\Models\User;

/**
 * Le mot de passe choisi après le code de l'inscription (décisions 2026-11-28-connexion-panneau,
 * 2026-11-30-connexion-et-inscription-separees) :
 * - `create` : le compte n'en a pas encore (inscrit sans, le 2026-11-27) : il le choisit, et la session s'ouvre ;
 * - `register` : pas de compte, le mot de passe choisi est gardé haché avec le défi jusqu'à l'inscription.
 * La connexion avec un mot de passe passe par `POST /auth/login` (`LoginService::attempt`).
 */
final class SessionService
{
    public function __construct(private readonly VerificationCodeService $codeService) {}

    /**
     * @param  array{challenge: string, password?: mixed, password_confirmation?: mixed}  $data
     * @return array{user: User, token: string}|array{next: 'register', challenge: string}
     *
     * @throws ValidationException défi inutilisable (`code`), mot de passe refusé (`password`)
     */
    public function open(array $data, string $deviceName): array
    {
        $verified = Challenges::verified($data['challenge'], [VerificationPurpose::LOGIN, VerificationPurpose::REGISTER], $this->codeService);

        if ($verified->purpose === VerificationPurpose::REGISTER) {
            $password = $this->validated(new SessionNewPasswordForm, $data);
            $verified->forceFill(['payload' => [...(array) $verified->payload, 'password' => Hash::make($password)]])->save();

            return ['next' => 'register', 'challenge' => $verified->challenge];
        }

        $user = $verified->user;

        // Un compte en attente de suppression se récupère (`POST /auth/account/restore`) ; un compte qui a déjà un mot de
        // passe se connecte avec lui (`POST /auth/login`) : ni l'un ni l'autre ne passe ici.
        if ($user === null || $user->trashed() || $user->password !== null) {
            throw ValidationException::withMessages(['code' => __('auth::verification.errors.unknown')]);
        }

        $user->forceFill(['password' => $this->validated(new SessionNewPasswordForm, $data)])->save();

        $this->codeService->close($verified->challenge);

        return ['user' => $user, 'token' => Challenges::token($user, $deviceName)];
    }

    /**
     * Le mot de passe saisi, validé par les règles de ses champs dans le formulaire de l'étape.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function validated(Form $form, array $data): string
    {
        return (string) Validator::make($data, Arr::only($form->rules(), ['password', 'password_confirmation']), [], $form->attributes())->validate()['password'];
    }
}
