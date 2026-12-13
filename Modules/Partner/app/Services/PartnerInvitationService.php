<?php

namespace Modules\Partner\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Enums\VerificationChannel;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\Channels\SmsChannel;
use Modules\Auth\Support\Identifiers;
use Modules\Partner\Enums\PartnerInvitationStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Partner\Notifications\PartnerInvitationReceived;
use Modules\Partner\Notifications\PartnerInvitationSent;

/**
 * Les invitations à rejoindre un partenaire (décision 2026-12-05-invitations-partenaire) :
 * - un administrateur invite un e-mail ou un téléphone ; rien ne dit à l'appelant si un compte existe ;
 * - un compte dont ce contact est vérifié reçoit l'invitation dans le fil du partenaire ; sinon, le contact reçoit un
 *   e-mail ou un SMS, et l'invitation se rattache au compte qui vérifie ce contact (`claimFor()`) ;
 * - l'invité accepte (il devient membre, pas administrateur) ou refuse ; un administrateur annule.
 */
final class PartnerInvitationService
{
    public function __construct(private readonly PartnerNotifierService $partnerNotifierService) {}

    /**
     * Invite le contact saisi (`email`, ou `phone` et `phone_country`). Déjà membre : rien. Déjà invité : l'expiration
     * repart, sans nouveau message. Sinon, une invitation et son message.
     *
     * @param  array{email?: string|null, phone?: string|null, phone_country?: string|null}  $data
     *
     * @throws ValidationException un numéro qui n'en est pas un (erreur sur `phone`)
     */
    public function invite(Partner $partner, array $data, User $actor): void
    {
        ['channel' => $channel, 'destination' => $contact] = Identifiers::resolve($data);
        $byPhone = $channel === VerificationChannel::SMS;
        if ($byPhone && ! str_starts_with($contact, '+')) {
            throw ValidationException::withMessages(['phone' => __('partner::partner.invitation.invalid_phone')]);
        }

        $user = $this->verifiedAccount($byPhone ? PartnerInvitation::PHONE : PartnerInvitation::EMAIL, $contact);
        if ($user !== null && $partner->isAdministeredBy($user->getKey())) {
            return;
        }

        $open = PartnerInvitation::query()->open()->where('partner_id', $partner->getKey())->where('contact', $contact)->first();
        if ($open !== null) {
            $open->forceFill(['expires_at' => now()->addDays(PartnerInvitation::days())])->save();

            return;
        }

        $invitation = PartnerInvitation::query()->create([
            'partner_id' => $partner->getKey(),
            'invited_by' => $actor->getKey(),
            'channel' => $byPhone ? PartnerInvitation::PHONE : PartnerInvitation::EMAIL,
            'contact' => $contact,
            'user_id' => $user?->getKey(),
            'status' => PartnerInvitationStatusEnum::PENDING,
            'expires_at' => now()->addDays(PartnerInvitation::days()),
        ]);

        if ($user !== null) {
            $user->notify(new PartnerInvitationReceived($invitation));

            return;
        }

        Notification::route($byPhone ? 'sms' : 'mail', $contact)->notify((new PartnerInvitationSent($partner, $byPhone ? SmsChannel::class : 'mail'))->locale(app()->getLocale()));
    }

    /**
     * Rattache au compte les invitations ouvertes de ses contacts vérifiés, faites avant qu'il les vérifie (inscription,
     * vérification d'un e-mail ou d'un téléphone) ; chacune lui arrive dans le fil de son partenaire.
     */
    public function claimFor(User $user): void
    {
        $contacts = array_values(array_filter([
            $user->email !== null && $user->email_verified_at !== null ? $user->email : null,
            $user->phone !== null && $user->phone_verified_at !== null ? $user->phone : null,
        ]));
        if ($contacts === []) {
            return;
        }

        $invitations = PartnerInvitation::query()->open()->with('partner')->whereNull('user_id')->whereIn('contact', $contacts)->get();
        foreach ($invitations as $invitation) {
            if ($invitation->partner === null || $invitation->partner->isAdministeredBy($user->getKey())) {
                continue;
            }
            $invitation->forceFill(['user_id' => $user->getKey()])->save();
            $user->notify(new PartnerInvitationReceived($invitation));
        }
    }

    /**
     * La réponse de l'invité : accepter le rattache au partenaire (pas administrateur), refuser ne change rien d'autre.
     * Une invitation d'un autre compte : 404 ; traitée, annulée ou expirée : erreur de validation.
     */
    public function answer(PartnerInvitation $invitation, User $user, bool $accept): void
    {
        abort_unless($invitation->user_id === $user->getKey(), 404);

        // Relue sous verrou : deux réponses simultanées ne passent pas toutes les deux.
        $joined = DB::transaction(function () use ($invitation, $user, $accept): bool {
            $locked = PartnerInvitation::query()->with('partner')->whereKey($invitation->getKey())->lockForUpdate()->firstOrFail();
            if (! $locked->isOpen()) {
                throw ValidationException::withMessages(['answer' => __('partner::partner.invitation.closed')]);
            }
            // Répondue, elle n'a plus d'utilité : supprimée (décision 2026-12-13-invitations-supprimees) ; la réponse
            // reste dans le fil du partenaire.
            $locked->delete();
            // Déjà rattaché entre-temps (back-office) : son rôle reste.
            if ($accept && ! $locked->partner->isAdministeredBy($user->getKey())) {
                $locked->partner->users()->attach($user->getKey(), ['is_admin' => false]);

                return true;
            }

            return false;
        });

        // Ses administrateurs sont prévenus (décision 2026-12-05-invitation-acceptee-administrateurs), d'un refus aussi
        // (décision 2026-12-13-invitation-refusee-signalee).
        if ($joined) {
            $this->partnerNotifierService->memberJoined($invitation->partner, $user, $invitation->invited_by);
        }
        if (! $accept) {
            $this->partnerNotifierService->memberDeclined($invitation->partner, $user, $invitation->invited_by);
        }
    }

    /** Annule une invitation de `$partner` qui attend encore (404 sinon) : elle est supprimée. */
    public function cancel(Partner $partner, PartnerInvitation $invitation): void
    {
        abort_unless($invitation->partner_id === $partner->getKey() && $invitation->isOpen(), 404);

        // Annulée : supprimée (décision 2026-12-13-invitations-supprimees).
        $invitation->delete();
    }

    /** Le compte dont ce contact est vérifié, s'il y en a un. */
    private function verifiedAccount(string $channel, string $contact): ?User
    {
        $column = $channel === PartnerInvitation::PHONE ? 'phone' : 'email';

        return User::query()->where($column, $contact)->whereNotNull($column.'_verified_at')->first();
    }
}
