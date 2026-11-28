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

    public function titleAlign(): string
    {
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
     * Dans le panneau de connexion, l'en-tête dit « Code de confirmation » quand un code est attendu ; sans défi ouvert,
     * pas de titre de panneau.
     */
    public function navigationTitle(): ?string
    {
        if ($this->pendingCode() === null) {
            return null;
        }

        return __('auth::mobile.auth.confirmationCode');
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
