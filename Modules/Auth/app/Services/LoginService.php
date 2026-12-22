<?php

namespace Modules\Auth\Services;

use Bza\Form\Support\DisplayTime;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Enums\VerificationChannel;
use Modules\Auth\Enums\VerificationPurpose;
use Modules\Auth\Models\BlockedIdentifier;
use Modules\Auth\Models\User;
use Modules\Auth\Models\VerificationCode;
use Modules\Auth\Support\Identifiers;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Auth\Support\PhoneOwnership;

/**
 * Se connecter ou s'inscrire depuis l'app : identifiant (e-mail ou téléphone), puis code envoyé à cet identifiant,
 * puis mot de passe (`SessionService`), puis l'inscription pour un nouveau compte (`RegisterService`) — décision
 * 2026-11-28-connexion-panneau, qui remplace en partie 2026-11-27-connexion-sans-mot-de-passe. Le jeton Sanctum
 * n'est créé qu'au bout du parcours.
 */
final class LoginService
{
    /** Le départ du code : l'inscription, ou la connexion par code de « Bon retour ». */
    public const VIA_SIGNUP = 'signup';

    public const VIA_CODE = 'code';

    public function __construct(private readonly VerificationCodeService $codeService) {}

    /**
     * Le code part toujours, compte connu ou non, et la réponse a la même forme : l'existence du compte n'est
     * révélée qu'après le code. Compte connu : défi `LOGIN` ; inconnu : défi `REGISTER`, sans compte, l'identifiant
     * dans son `payload`. Par SMS, seul un numéro principal vérifié trouve son compte (`Identifiers`) : un numéro saisi
     * sans être vérifié mène à l'inscription, qui le retire de ce compte (décision 2026-11-28-numero-non-verifie).
     *
     * `$via` (décision 2026-11-30-connexion-et-inscription-separees) : `signup`, le départ de l'inscription (un compte
     * connu l'apprend après le code) ; `code`, la connexion par code de « Bon retour » (le code ouvre la session).
     *
     * @param  array{channel?: string|null, email?: string|null, phone?: string|null, phone_country?: string|null}  $data
     * @param  'signup'|'code'  $via
     * @return array{challenge: string, channel: string, destination: string}
     */
    public function start(array $data, string $via = self::VIA_SIGNUP): array
    {
        ['channel' => $channel, 'destination' => $destination, 'user' => $user] = Identifiers::resolve($data, withTrashed: true);

        // Numéro recyclé : le code SMS ouvrirait le compte inactif au nouveau titulaire du numéro. Traité comme
        // inconnu, comme pour le mot de passe oublié (décision 2026-11-20-restauration-numero-recycle) ; son
        // inscription libère le numéro.
        if ($user !== null && $channel === VerificationChannel::SMS && PhoneOwnership::isInactive($user)) {
            $user = null;
        }
        // Une inscription avec l'identifiant d'un compte suspendu ou fermé par l'équipe : refusée avant tout code (contrat
        // 2026-12-21-mesures-d-un-signalement).
        if (($user === null || $user->isClosed()) && BlockedIdentifier::isBlocked($channel === VerificationChannel::SMS ? 'phone' : 'email', $destination, $user?->isClosed() ? null : $user?->getKey())) {
            throw ValidationException::withMessages([$channel === VerificationChannel::SMS ? 'phone' : 'email' => Challenges::blockedMessage()]);
        }

        $challenge = $user !== null
            ? $this->codeService->start(VerificationPurpose::LOGIN, $user, [$channel->value => $destination], ['via' => $via])
            : $this->codeService->start(VerificationPurpose::REGISTER, null, [$channel->value => $destination], self::identifier($channel, $destination, $data));

        return Challenges::describe($challenge, $this->codeService);
    }

    /**
     * Se connecter : l'identifiant et le mot de passe, puis un code (décision 2026-11-30-connexion-et-inscription-separees).
     * Un seul refus pour un compte inconnu ou un mot de passe faux, sur `password` : l'existence du compte n'est pas
     * révélée. Bon mot de passe : un code part vers l'identifiant ; validé, il ouvre la session (ou, compte en attente
     * de suppression, propose de le récupérer). La fréquence est limitée par la route (`throttle:auth-login`).
     *
     * @param  array{channel?: string|null, email?: string|null, phone?: string|null, phone_country?: string|null, password: string}  $data
     * @return array{challenge: string, channel: string, destination: string}
     *
     * @throws ValidationException identifiant ou mot de passe incorrect (`password`)
     */
    public function attempt(array $data): array
    {
        ['channel' => $channel, 'destination' => $destination, 'user' => $user] = Identifiers::resolve($data, withTrashed: true);

        if ($user === null || $user->password === null || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => __('auth::form.login.failed')]);
        }
        // Suspendu : refusé dès le mot de passe, sans envoyer de code (contrat 2026-12-20-suspension-et-suite-des-signalements).
        if ($user->isSuspended()) {
            throw ValidationException::withMessages(['password' => __('auth::user.suspended')]);
        }
        // Fermé par l'équipe : refusé de même, sans proposer de le récupérer (contrat 2026-12-21-mesures-d-un-signalement).
        if ($user->isClosed()) {
            throw ValidationException::withMessages(['password' => Challenges::closedMessage()]);
        }

        // Le mot de passe prouve le compte : le code de connexion part, même vers le numéro d'un compte inactif, que
        // `start()` traiterait comme recyclé (le titulaire pourrait sinon ne jamais récupérer son compte).
        $challenge = $this->codeService->start(VerificationPurpose::LOGIN, $user, [$channel->value => $destination], ['via' => self::VIA_CODE]);

        return Challenges::describe($challenge, $this->codeService);
    }

    /**
     * Code validé (décision 2026-11-30-connexion-et-inscription-separees). Pour un compte, l'identifiant prouvé par le
     * code est marqué vérifié, puis :
     * - en attente de suppression : l'app propose de le récupérer (`POST /auth/account/restore`) ;
     * - code de « Bon retour » (`via: code`) : la session s'ouvre ;
     * - départ de l'inscription : `next: exists` s'il a un mot de passe (il se connecte), sinon le mot de passe à créer
     *   (`create`, `POST /auth/session`).
     * Pas de compte : le mot de passe à choisir (`register`), puis l'inscription.
     *
     * @return array{next: 'password', challenge: string, mode: 'create'|'register'}|array{next: 'exists', challenge: string}|array{next: 'restore', challenge: string, deletion_date: string, deletion_date_text: string}|array{user: User, token: string}
     */
    public function verified(VerificationCode $verified, string $deviceName = 'app'): array
    {
        // Le code est validé : ses essais repartent de zéro.
        $verified->forceFill(['attempts' => 0])->save();

        if ($verified->purpose === VerificationPurpose::REGISTER) {
            $this->ensureFree($verified);

            return ['next' => 'password', 'challenge' => $verified->challenge, 'mode' => 'register'];
        }

        $user = $verified->user;

        // Fermé par l'équipe : il ne le récupère pas lui-même (contrat 2026-12-21-mesures-d-un-signalement).
        if ($user->isClosed()) {
            $this->codeService->close($verified->challenge);

            throw ValidationException::withMessages(['code' => Challenges::closedMessage()]);
        }

        if ($user->trashed()) {
            return [
                'next' => 'restore',
                'challenge' => $verified->challenge,
                'deletion_date' => AccountDeletionService::emptyingDate($user)->toDateString(),
                // La date formatée (« 12 avril 2027 », décision 2026-11-25-dates-formatees-serveur).
                'deletion_date_text' => DisplayTime::day(AccountDeletionService::emptyingDate($user)),
            ];
        }

        // Le code reçu par SMS prouve le numéro (demande du 2026-11-27) : seulement si sa vérification a été retirée
        // pendant que le code attendait, `start` ne trouvant que des numéros vérifiés.
        if ($verified->channel === VerificationChannel::SMS && $user->phone_verified_at === null && $user->phone === $verified->destination) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }

        // De même, le code reçu par e-mail prouve l'adresse (décision 2026-11-27-verifier-email-telephone).
        if ($verified->channel === VerificationChannel::EMAIL && $user->email_verified_at === null && $user->email === $verified->destination) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        // « Bon retour » : le code ouvre la session (décision 2026-11-30-connexion-et-inscription-separees).
        if ((((array) $verified->payload)['via'] ?? null) === self::VIA_CODE) {
            $this->codeService->close($verified->challenge);

            return ['user' => $user, 'token' => Challenges::token($user, $deviceName)];
        }

        // Le départ de l'inscription, pour un compte qui a déjà un mot de passe : il se connecte (`next: exists`). Sans
        // mot de passe (compte d'avant), il en choisit un (`create`).
        if ($user->password !== null) {
            $this->codeService->close($verified->challenge);

            return ['next' => 'exists', 'challenge' => $verified->challenge];
        }

        return ['next' => 'password', 'challenge' => $verified->challenge, 'mode' => 'create'];
    }

    /**
     * L'identifiant d'une inscription a pu être pris entre l'envoi et la validation du code (autre inscription, numéro
     * ajouté à un compte) : le défi est clos et le refus porte sur `code`.
     *
     * @throws ValidationException identifiant déjà pris
     */
    private function ensureFree(VerificationCode $verified): void
    {
        $phone = $verified->channel === VerificationChannel::SMS;

        try {
            Challenges::ensureFree($phone ? 'phone' : 'email', $verified->destination);

            if ($phone && PhoneOwnership::isTakenAsExtra($verified->destination)) {
                throw ValidationException::withMessages(['code' => __('validation.unique', ['attribute' => __('auth::user.phone')])]);
            }
        } catch (ValidationException $exception) {
            $this->codeService->close($verified->challenge);

            throw $exception;
        }
    }

    /**
     * L'identifiant d'une inscription, gardé avec son défi : l'e-mail, ou le numéro (E.164) et son pays.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function identifier(VerificationChannel $channel, string $destination, array $data): array
    {
        if ($channel === VerificationChannel::EMAIL) {
            return ['email' => $destination];
        }

        return ['phone' => $destination, 'phone_country_id' => PhoneNumbers::country((string) ($data['phone_country'] ?? ''))?->getKey()];
    }
}
