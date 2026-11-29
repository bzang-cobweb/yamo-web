<?php

namespace Modules\Auth\Services;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Enums\VerificationChannel;
use Modules\Auth\Enums\VerificationPurpose;
use Modules\Auth\Models\User;
use Modules\Auth\Models\VerificationCode;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Auth\Support\PhoneOwnership;
use Modules\Location\Models\Country;

/**
 * Ajouter ou changer son téléphone (décision 2026-11-28-numero-enregistre-avant-le-code) : le nouveau numéro est
 * enregistré tout de suite, non vérifié (l'ancien principal est perdu), puis un code part par SMS à ce numéro ; le code
 * juste le marque vérifié (défi `verify_phone`, `ContactVerificationService`) et le retire des comptes qui le portaient
 * sans l'avoir vérifié (décision 2026-11-28-numero-non-verifie).
 *
 * Seule exception : un autre compte le porte comme numéro principal (non vérifié, ou compte inactif). L'index unique de
 * `users.phone` empêche alors de l'enregistrer ici avant qu'il le perde, ce qui n'arrive qu'à la preuve par code :
 * le numéro n'est enregistré qu'une fois le code validé, comme avant (défi `change_phone`).
 *
 * Avant tout cela, le titulaire prouve qui il est (décision 2026-11-29-changement-numero-securise) : un premier code
 * (`confirm_phone_change`) part par SMS au numéro actuel s'il est vérifié, sinon à l'adresse e-mail vérifiée ; sans
 * l'un ni l'autre (rien à protéger), ou en renvoyant son propre numéro, cette étape est sautée.
 */
final class PhoneChangeService
{
    public function __construct(private readonly VerificationCodeService $codeService) {}

    /**
     * @param  array{phone: string, phone_country: string}  $data
     * @return array{challenge: string, channel: string, destination: string}
     *
     * @throws ValidationException numéro supplémentaire vérifié d'un autre compte, ou pris entre-temps (erreur sur `phone`)
     */
    public function start(User $user, array $data): array
    {
        $country = PhoneNumbers::country($data['phone_country']);
        $phone = PhoneNumbers::toE164($data['phone'], (string) $country?->code);

        // Tenu, vérifié, comme numéro supplémentaire d'un autre compte : refusé tout de suite, avant tout code.
        if (PhoneOwnership::isTakenAsExtra($phone, $user->getKey())) {
            throw ValidationException::withMessages(['phone' => self::taken()]);
        }

        $proof = $this->proof($user, $phone);

        if ($proof !== null) {
            $challenge = $this->codeService->start(VerificationPurpose::CONFIRM_PHONE_CHANGE, $user, $proof, ['phone' => $phone, 'phone_country' => $country?->code]);

            return Challenges::describe($challenge, $this->codeService);
        }

        return $this->apply($user, $phone, $country);
    }

    /**
     * Le code du titulaire validé : le changement se fait comme sans preuve (le numéro enregistré non vérifié, un code
     * vers lui) ; l'app demande ce code à la suite (un nouveau défi rendu, `pending` dans l'app).
     *
     * @return array{challenge: string, channel: string, destination: string}
     */
    public function confirm(VerificationCode $verified): array
    {
        $this->codeService->close($verified->challenge);
        $payload = (array) $verified->payload;
        $phone = (string) ($payload['phone'] ?? '');

        if (PhoneOwnership::isTakenAsExtra($phone, $verified->user->getKey())) {
            throw ValidationException::withMessages(['code' => self::taken()]);
        }

        try {
            return $this->apply($verified->user, $phone, PhoneNumbers::country(isset($payload['phone_country']) ? (string) $payload['phone_country'] : null));
        } catch (ValidationException $exception) {
            // Sur la page du code, l'erreur va au champ du code (le numéro pris entre-temps).
            throw ValidationException::withMessages(['code' => $exception->validator->errors()->first() ?: self::taken()]);
        }
    }

    /**
     * La preuve demandée au titulaire : le numéro actuel vérifié, sinon l'adresse e-mail vérifiée ; `null` sans l'un ni
     * l'autre, ou quand le numéro saisi est le numéro actuel (il reçoit le code qui le vérifie).
     *
     * @return array<string, string>|null canal => destination
     */
    private function proof(User $user, string $phone): ?array
    {
        if ($user->phone === $phone) {
            return null;
        }

        return self::holderProof($user);
    }

    /**
     * Où part le premier code d'un changement de numéro : le numéro actuel vérifié, sinon l'adresse e-mail vérifiée ;
     * `null` sans l'un ni l'autre. Le formulaire l'annonce en sous-titre (décision 2026-11-29-sous-titres-des-codes).
     *
     * @return array<string, string>|null canal => destination
     */
    public static function holderProof(User $user): ?array
    {
        if ($user->phone !== null && $user->phone_verified_at !== null) {
            return [VerificationChannel::SMS->value => $user->phone];
        }

        if ($user->email !== null && $user->email_verified_at !== null) {
            return [VerificationChannel::EMAIL->value => $user->email];
        }

        return null;
    }

    /**
     * Le changement lui-même : enregistré non vérifié puis un code vers lui ; pris comme principal par un autre
     * compte, le défi `change_phone` (rien n'est enregistré avant le code).
     *
     * @return array{challenge: string, channel: string, destination: string}
     */
    private function apply(User $user, string $phone, ?Country $country): array
    {
        if (User::withTrashed()->where('phone', $phone)->whereKeyNot($user->getKey())->exists()) {
            $challenge = $this->codeService->start(
                VerificationPurpose::CHANGE_PHONE,
                $user,
                [VerificationChannel::SMS->value => $phone],
                ['phone_country_id' => $country?->getKey()],
            );

            return Challenges::describe($challenge, $this->codeService);
        }

        try {
            return DB::transaction(function () use ($user, $phone, $country): array {
                // Un nouveau numéro : la page du code le dit (décision 2026-11-29-sous-titres-des-codes).
                $new = $user->phone !== $phone;

                // Le même numéro, renvoyé : il garde son état, le code le vérifie.
                if ($new) {
                    // Un de ses numéros supplémentaires devenu le principal n'y figure plus (décision 2026-11-27-plusieurs-numeros).
                    $user->phones()->where('phone', $phone)->delete();
                    $user->forceFill([
                        'phone' => $phone,
                        'phone_country_id' => $country?->getKey(),
                        'phone_verified_at' => null,
                    ])->save();
                }

                $challenge = $this->codeService->start(VerificationPurpose::VERIFY_PHONE, $user, [VerificationChannel::SMS->value => $phone], $new ? ['new' => true] : null);

                return Challenges::describe($challenge, $this->codeService);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['phone' => self::taken()]);
        }
    }

    /**
     * Le code d'un défi `change_phone` validé : le numéro devient le principal, vérifié.
     */
    public function complete(VerificationCode $verified): User
    {
        $user = $verified->user;

        Challenges::persist('phone', function () use ($user, $verified): void {
            Challenges::ensureFree('phone', $verified->destination, $user->getKey());
            // Numéro prouvé par SMS : retiré du compte qui le portait sans l'avoir vérifié, ou du compte inactif.
            PhoneOwnership::release($verified->destination, $user->getKey());
            // Un de ses numéros supplémentaires devenu le principal n'y figure plus (décision 2026-11-27-plusieurs-numeros).
            $user->phones()->where('phone', $verified->destination)->delete();
            $user->forceFill([
                'phone' => $verified->destination,
                'phone_country_id' => ((array) $verified->payload)['phone_country_id'] ?? null,
                'phone_verified_at' => now(),
            ])->save();
            $this->codeService->close($verified->challenge);
        });

        return $user->unsetRelation('phoneCountry');
    }

    private static function taken(): string
    {
        return __('validation.unique', ['attribute' => __('auth::user.phone')]);
    }
}
