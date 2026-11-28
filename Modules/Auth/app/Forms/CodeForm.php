<?php

namespace Modules\Auth\Forms;

use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Enums\VerificationChannel;
use Modules\Auth\Enums\VerificationPurpose;
use Modules\Auth\Models\VerificationCode;
use Modules\Auth\Support\Masks;

/**
 * Saisir le code reçu par e-mail ou SMS. Commun à la connexion, à l'inscription et aux opérations du profil ; l'app y
 * joint le défi (`?challenge=`). Sans bouton ni libellé : le code part seul à six chiffres (décision
 * 2026-11-28-formulaire-sans-bouton). Avec un défi ouvert, le sous-titre dit où le code est parti, et la connexion ou
 * l'inscription est titrée « Confirmez qu'il s'agit bien de vous ».
 */
class CodeForm extends Form
{
    public static function name(): string
    {
        return 'auth.code';
    }

    public function fields(): array
    {
        return [
            Field::code('code')->label(__('auth::form.code.label'))->hideLabel()->required(),
        ];
    }

    public function title(): ?string
    {
        $pending = $this->pending();

        if ($pending === null) {
            return null;
        }

        if (! in_array($pending->purpose, [VerificationPurpose::LOGIN, VerificationPurpose::REGISTER], true)) {
            return null;
        }

        return __('auth::form.code.confirm_title');
    }

    public function titleAlign(): string
    {
        return 'center';
    }

    /**
     * « Nous avons envoyé un code à j•••@example.com. » ou « Nous avons envoyé un SMS au +41 ••• 67. »
     */
    public function subtitle(): ?string
    {
        $pending = $this->pending();

        if ($pending === null) {
            return null;
        }

        $destination = Masks::destination($pending->channel, $pending->destination);

        return $pending->channel === VerificationChannel::EMAIL
            ? __('auth::form.code.sent_email', ['destination' => $destination])
            : __('auth::form.code.sent_sms', ['destination' => $destination]);
    }

    public function submitLabel(): string
    {
        return __('auth::form.code.submit');
    }

    public function hidesSubmit(): bool
    {
        return true;
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return true;
    }

    /**
     * Le prochain code attendu du défi `?challenge=` ; `null` sans défi, défi inconnu ou clos, ou défi d'un compte
     * connecté qui n'est pas celui de la requête (sa destination n'est montrée qu'à lui).
     */
    private function pending(): ?VerificationCode
    {
        $challenge = request()->query('challenge');

        if (! is_string($challenge) || $challenge === '' || strlen($challenge) > 128) {
            return null;
        }

        $pending = VerificationCode::query()->ofChallenge($challenge)->whereNull('verified_at')->orderBy('channel')->first();

        if ($pending === null) {
            return null;
        }

        if ($pending->purpose->needsSignedInUser() && ! $pending->user?->is($this->user)) {
            return null;
        }

        return $pending;
    }
}
