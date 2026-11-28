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

/**
 * Ajouter ou changer son téléphone (décision 2026-11-28-numero-enregistre-avant-le-code) : le nouveau numéro est
 * enregistré tout de suite, non vérifié (l'ancien principal est perdu), puis un code part par SMS à ce numéro ; le code
 * juste le marque vérifié (défi `verify_phone`, `ContactVerificationService`) et le retire des comptes qui le portaient
 * sans l'avoir vérifié (décision 2026-11-28-numero-non-verifie).
 *
 * Seule exception : un autre compte le porte comme numéro principal (non vérifié, ou compte inactif). L'index unique de
 * `users.phone` empêche alors de l'enregistrer ici avant qu'il le perde, ce qui n'arrive qu'à la preuve par code :
 * le numéro n'est enregistré qu'une fois le code validé, comme avant (défi `change_phone`).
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

        // Tenu, vérifié, comme numéro supplémentaire d'un autre compte : refusé comme à l'ajout.
        if (PhoneOwnership::isTakenAsExtra($phone, $user->getKey())) {
            throw ValidationException::withMessages(['phone' => self::taken()]);
        }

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
                // Le même numéro, renvoyé : il garde son état, le code le vérifie.
                if ($user->phone !== $phone) {
                    // Un de ses numéros supplémentaires devenu le principal n'y figure plus (décision 2026-11-27-plusieurs-numeros).
                    $user->phones()->where('phone', $phone)->delete();
                    $user->forceFill([
                        'phone' => $phone,
                        'phone_country_id' => $country?->getKey(),
                        'phone_verified_at' => null,
                    ])->save();
                }

                $challenge = $this->codeService->start(VerificationPurpose::VERIFY_PHONE, $user, [VerificationChannel::SMS->value => $phone]);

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
