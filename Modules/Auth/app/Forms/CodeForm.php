<?php

namespace Modules\Auth\Forms;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\Field;
use Bza\Form\Support\Form;
use Bza\Form\Support\FormAction;
use Bza\Form\Support\Submission;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Auth\Enums\VerificationChannel;
use Modules\Auth\Enums\VerificationPurpose;
use Modules\Auth\Forms\Concerns\ReadsChallenge;
use Modules\Auth\Support\Masks;
use Modules\Auth\Support\PhoneNumbers;

/**
 * Saisir le code reçu par e-mail ou SMS. Commun à la connexion, à l'inscription et aux opérations du profil ; l'app y
 * joint le défi (`?challenge=`). Sans bouton ni libellé : le code part seul à six chiffres (décision
 * 2026-11-28-formulaire-sans-bouton). Avec un défi ouvert, le sous-titre dit où le code est parti, et la connexion ou
 * l'inscription est titrée « Confirmez qu'il s'agit bien de vous ».
 */
class CodeForm extends Form
{
    use ReadsChallenge;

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
        $pending = $this->pendingCode();

        if ($pending === null) {
            return null;
        }

        if (! in_array($pending->purpose, [VerificationPurpose::LOGIN, VerificationPurpose::REGISTER], true)) {
            return null;
        }

        return __('auth::form.code.confirm_title');
    }

    /**
     * Centré à la connexion et à l'inscription, comme tout le panneau (décision 2026-11-28-formulaire-sans-bouton) ;
     * à gauche ailleurs, dans les modales du profil (décision 2026-11-29-code-retour-et-alignement).
     */
    public function titleAlign(): string
    {
        $pending = $this->pendingCode();

        if ($pending !== null && ! in_array($pending->purpose, [VerificationPurpose::LOGIN, VerificationPurpose::REGISTER], true)) {
            return 'start';
        }

        return 'center';
    }

    /**
     * « Nous avons envoyé un code à j•••@example.com. » ou « Nous avons envoyé un SMS au +41 ••• 67. »
     */
    public function subtitle(): ?string
    {
        $pending = $this->pendingCode();

        if ($pending === null) {
            return null;
        }

        $destination = Masks::destination($pending->channel, $pending->destination);

        // Les deux codes d'un changement d'e-mail ou de numéro (décision 2026-11-29-sous-titres-des-codes) : le premier,
        // au moyen actuel (masqué) ; le second, au nouveau (en clair : c'est celui que la personne vient de saisir).
        if (in_array($pending->purpose, [VerificationPurpose::CONFIRM_EMAIL_CHANGE, VerificationPurpose::CONFIRM_PHONE_CHANGE], true)) {
            return $pending->channel === VerificationChannel::EMAIL
                ? __('auth::form.code.current_email', ['destination' => $destination])
                : __('auth::form.code.current_sms', ['destination' => $destination]);
        }

        if ($pending->purpose === VerificationPurpose::CHANGE_EMAIL) {
            return __('auth::form.code.new_email', ['destination' => $pending->destination]);
        }

        if ($pending->purpose === VerificationPurpose::CHANGE_PHONE
            || ($pending->purpose === VerificationPurpose::VERIFY_PHONE && (((array) $pending->payload)['new'] ?? false))) {
            return __('auth::form.code.new_phone', ['destination' => PhoneNumbers::international($pending->destination)]);
        }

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

    /**
     * Sous le code (décision 2026-11-28-actions-sous-formulaire) : « Vous ne l'avez pas reçu ? Envoyer un nouveau
     * code » (renvoi au même défi). Sans défi ouvert, rien.
     */
    public function afterSubmit(): array
    {
        $pending = $this->pendingCode();

        if ($pending === null) {
            return [];
        }

        return [
            FormAction::link(__('auth::mobile.auth.sendNewCode'))->key('resend')
                ->prefix(__('auth::mobile.auth.didntGetIt'))
                ->submission(Submission::toRoute('api.v1.auth.codes.resend', SuccessAction::STAY, __('auth::mobile.auth.resent')))
                ->body(['challenge' => $pending->challenge]),
        ];
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return true;
    }
}
