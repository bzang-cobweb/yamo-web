<?php

namespace Modules\Auth\Forms\Concerns;

use Modules\Auth\Models\VerificationCode;

/**
 * Le défi joint par l'app au formulaire (`?challenge=`) : le code encore attendu (formulaire du code), ou le défi
 * lui-même quel que soit son état (étape du mot de passe, où le code est déjà validé). Ignoré s'il n'est pas une chaîne
 * non vide d'au plus 128 caractères, s'il est inconnu, ou s'il appartient à un compte connecté qui n'est pas celui de
 * la requête (sa destination n'est montrée qu'à lui). À utiliser dans un `Form` (il lit `$this->user`).
 */
trait ReadsChallenge
{
    /**
     * Le prochain code attendu du défi ; `null` sans défi lisible ou si le défi est clos.
     */
    protected function pendingCode(): ?VerificationCode
    {
        return $this->readChallenge(pendingOnly: true);
    }

    /**
     * Le défi, son code validé ou non ; `null` sans défi lisible.
     */
    protected function challenge(): ?VerificationCode
    {
        return $this->readChallenge(pendingOnly: false);
    }

    private function readChallenge(bool $pendingOnly): ?VerificationCode
    {
        $challenge = request()->query('challenge');

        if (! is_string($challenge) || $challenge === '' || strlen($challenge) > 128) {
            return null;
        }

        $code = VerificationCode::query()->ofChallenge($challenge)
            ->when($pendingOnly, fn ($query) => $query->whereNull('verified_at'))
            ->orderBy('channel')
            ->first();

        if ($code === null) {
            return null;
        }

        if ($code->purpose->needsSignedInUser() && ! $code->user?->is($this->user)) {
            return null;
        }

        return $code;
    }
}
