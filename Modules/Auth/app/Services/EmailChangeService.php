<?php

namespace Modules\Auth\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Auth\Enums\VerificationChannel;
use Modules\Auth\Enums\VerificationPurpose;
use Modules\Auth\Mail\EmailChangedMail;
use Modules\Auth\Models\User;
use Modules\Auth\Models\VerificationCode;
use Modules\Auth\Support\Masks;

/**
 * Ajouter ou changer son e-mail (décision 2026-11-29-changement-email-securise) :
 * - d'abord, prouver qu'on est le titulaire du compte : un code à l'adresse actuelle si elle est vérifiée, sinon au
 *   numéro principal s'il est vérifié ; sans l'un ni l'autre (rien à protéger), cette étape est sautée ;
 * - puis un code part vers la nouvelle adresse, qui n'est enregistrée qu'une fois ce code validé ;
 * - enfin, l'ancienne adresse est prévenue du changement.
 * L'adresse actuelle non vérifiée, renvoyée telle quelle, reçoit directement le code qui la vérifie.
 */
final class EmailChangeService
{
    public function __construct(private readonly VerificationCodeService $codeService) {}

    /**
     * @param  array{email: string}  $data
     * @return array{challenge: string, channel: string, destination: string}
     */
    public function start(User $user, array $data): array
    {
        $proof = $this->proof($user, $data['email']);

        if ($proof === null) {
            return $this->sendToNewAddress($user, $data['email']);
        }

        $challenge = $this->codeService->start(VerificationPurpose::CONFIRM_EMAIL_CHANGE, $user, $proof, ['email' => $data['email']]);

        return Challenges::describe($challenge, $this->codeService);
    }

    /**
     * Le code du titulaire validé : le code part vers la nouvelle adresse ; l'app le demande à la suite (un nouveau
     * défi rendu, `pending` dans l'app).
     *
     * @return array{challenge: string, channel: string, destination: string}
     */
    public function confirm(VerificationCode $verified): array
    {
        $this->codeService->close($verified->challenge);

        return $this->sendToNewAddress($verified->user, (string) (((array) $verified->payload)['email'] ?? ''));
    }

    /**
     * Le code de la nouvelle adresse validé : elle est enregistrée, vérifiée ; l'ancienne est prévenue.
     */
    public function complete(VerificationCode $verified): User
    {
        $user = $verified->user;
        $previous = $user->email;

        Challenges::persist('email', function () use ($user, $verified): void {
            Challenges::ensureFree('email', $verified->destination, $user->getKey());
            $user->forceFill(['email' => $verified->destination, 'email_verified_at' => now()])->save();
            $this->codeService->close($verified->challenge);
        });

        $this->notifyPrevious($user, $previous, $verified->destination);

        return $user;
    }

    /**
     * La preuve demandée au titulaire : l'adresse actuelle vérifiée, sinon le numéro principal vérifié ; `null` sans
     * l'un ni l'autre, ou quand l'adresse saisie est l'adresse actuelle (elle reçoit le code qui la vérifie).
     *
     * @return array<string, string>|null canal => destination
     */
    private function proof(User $user, string $email): ?array
    {
        if ($user->email !== null && strcasecmp($user->email, $email) === 0) {
            return null;
        }

        return self::holderProof($user);
    }

    /**
     * Où part le premier code d'un changement d'e-mail : l'adresse actuelle vérifiée, sinon le numéro principal vérifié ;
     * `null` sans l'un ni l'autre. Le formulaire l'annonce en sous-titre (décision 2026-11-29-sous-titres-des-codes).
     *
     * @return array<string, string>|null canal => destination
     */
    public static function holderProof(User $user): ?array
    {
        if ($user->email !== null && $user->email_verified_at !== null) {
            return [VerificationChannel::EMAIL->value => $user->email];
        }

        if ($user->phone !== null && $user->phone_verified_at !== null) {
            return [VerificationChannel::SMS->value => $user->phone];
        }

        return null;
    }

    /**
     * @return array{challenge: string, channel: string, destination: string}
     */
    private function sendToNewAddress(User $user, string $email): array
    {
        $challenge = $this->codeService->start(VerificationPurpose::CHANGE_EMAIL, $user, [VerificationChannel::EMAIL->value => $email]);

        return Challenges::describe($challenge, $this->codeService);
    }

    /**
     * Prévient l'ancienne adresse, s'il y en avait une autre, dans la langue du compte, une fois le changement
     * enregistré.
     */
    private function notifyPrevious(User $user, ?string $previous, string $current): void
    {
        if ($previous === null || strcasecmp($previous, $current) === 0) {
            return;
        }

        $masked = (string) Masks::email($current);

        DB::afterCommit(fn () => Mail::to($previous)->locale($user->locale ?? app()->getLocale())->send(new EmailChangedMail($masked)));
    }
}
