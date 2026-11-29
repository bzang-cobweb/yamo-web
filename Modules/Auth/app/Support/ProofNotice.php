<?php

namespace Modules\Auth\Support;

use Modules\Auth\Enums\VerificationChannel;

/**
 * Le sous-titre d'un formulaire de changement d'e-mail ou de numéro : où part le premier code, celui du titulaire
 * (décision 2026-11-29-sous-titres-des-codes), destination masquée.
 */
final class ProofNotice
{
    /**
     * @param  array<string, string>|null  $proof  canal => destination (`EmailChangeService::holderProof`,
     *                                             `PhoneChangeService::holderProof`)
     */
    public static function for(?array $proof): ?string
    {
        if ($proof === null || $proof === []) {
            return null;
        }

        $channel = VerificationChannel::from((string) array_key_first($proof));
        $destination = Masks::destination($channel, (string) $proof[$channel->value]);

        return $channel === VerificationChannel::EMAIL
            ? __('auth::form.proof.email', ['destination' => $destination])
            : __('auth::form.proof.sms', ['destination' => $destination]);
    }
}
