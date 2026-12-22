<?php

namespace Modules\Auth\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Auth\Mail\PhoneReleasedMail;
use Modules\Auth\Models\User;
use Modules\Auth\Models\UserPhone;

/**
 * À qui appartient un numéro, face aux numéros recyclés par les opérateurs
 * (décision 2026-11-20-restauration-numero-recycle) :
 * - un compte inactif depuis plus de `config('auth.phone.inactive_days')` jours
 *   ne peut plus réinitialiser son mot de passe par SMS ;
 * - son numéro revient au nouveau titulaire qui le prouve par un code SMS, et
 *   l'ancien titulaire en est prévenu par e-mail ;
 * - un compte en attente de suppression garde son numéro jusqu'à ce qu'il soit vidé.
 * Les numéros supplémentaires (`user_phones`, décision 2026-11-27-plusieurs-numeros) suivent la même règle quand on
 * en ajoute un : tenu ailleurs, il est refusé ; tenu par un compte inactif, il lui est retiré une fois prouvé.
 * Seul un numéro prouvé par code tient (décision 2026-11-28-numero-non-verifie) : un numéro saisi sans être vérifié
 * (autre contact d'une inscription, back-office) ne retient rien, comme celui d'un compte inactif, et il est retiré
 * du compte qui le portait dès qu'un autre le prouve, sans e-mail.
 */
final class PhoneOwnership
{
    /**
     * Dernière activité (à défaut la création) plus vieille que le délai réglé.
     */
    public static function isInactive(User $user): bool
    {
        $lastActivity = $user->last_seen_at ?? $user->created_at;

        return $lastActivity instanceof Carbon
            && $lastActivity->lt(now()->subDays((int) config('auth.phone.inactive_days')));
    }

    /**
     * Le numéro (E.164) est-il tenu par un autre compte ? Un compte actif, ou en
     * attente de suppression, le tient s'il l'a vérifié ; un compte inactif, ou
     * qui ne l'a jamais vérifié, le cède à qui le prouve.
     */
    public static function isTaken(string $phone, ?int $ignoreUserId = null): bool
    {
        $holder = self::holder($phone, $ignoreUserId);

        return $holder !== null && $holder->phone_verified_at !== null && ($holder->trashed() || ! self::isInactive($holder));
    }

    /**
     * Le numéro est-il porté par un autre compte, vérifié ou non, ou tenu comme numéro supplémentaire ? Pour un numéro
     * saisi sans preuve (l'autre contact d'une inscription) : il ne peut retirer le numéro à personne, et l'index
     * unique de `users.phone` le refuserait.
     */
    public static function isHeld(string $phone, ?int $ignoreUserId = null): bool
    {
        return self::holder($phone, $ignoreUserId) !== null || self::isTakenAsExtra($phone, $ignoreUserId);
    }

    /**
     * Le numéro vient d'être prouvé par un code SMS : il est retiré du compte qui le
     * portait encore sans l'avoir vérifié, ou du compte inactif (celui-ci prévenu
     * par e-mail).
     */
    public static function release(string $phone, ?int $ignoreUserId = null): void
    {
        $holder = self::holder($phone, $ignoreUserId);

        if ($holder !== null && $holder->phone_verified_at === null) {
            $holder->forceFill(['phone' => null, 'phone_country_id' => null])->saveQuietly();
        } elseif ($holder !== null && ! $holder->trashed() && self::isInactive($holder)) {
            $holder->forceFill(['phone' => null, 'phone_country_id' => null, 'phone_verified_at' => null])->saveQuietly();
            self::notify($holder, $phone);
        }

        // Numéro supplémentaire non vérifié, ou d'un compte inactif : retiré de même, sans e-mail (ce n'est pas son
        // numéro de connexion).
        self::extras($phone, $ignoreUserId)
            ->reject(fn (UserPhone $extra): bool => self::holds($extra))
            ->each(fn (UserPhone $extra) => $extra->delete());
    }

    /**
     * Le numéro (E.164) est-il un numéro supplémentaire vérifié d'un autre compte, actif ou en attente de suppression ?
     * Un compte inactif le cède, comme son numéro principal ; un numéro supplémentaire non vérifié ne tient rien.
     */
    public static function isTakenAsExtra(string $phone, ?int $ignoreUserId = null): bool
    {
        return self::extras($phone, $ignoreUserId)->contains(fn (UserPhone $extra): bool => self::holds($extra));
    }

    private static function holds(UserPhone $extra): bool
    {
        return $extra->verified_at !== null && ($extra->user->trashed() || ! self::isInactive($extra->user));
    }

    /**
     * @return Collection<int, UserPhone>
     */
    private static function extras(string $phone, ?int $ignoreUserId): Collection
    {
        return UserPhone::query()->where('phone', $phone)
            ->when($ignoreUserId !== null, fn ($query) => $query->where('user_id', '!=', $ignoreUserId))
            ->with(['user' => fn ($query) => $query->withTrashed()])
            ->get()
            ->filter(fn (UserPhone $extra): bool => $extra->user !== null)
            ->values();
    }

    /**
     * Prévient l'ancien titulaire par e-mail, s'il en a un, dans sa langue. Seulement
     * une fois l'attribution du numéro enregistrée : rien ne part si elle échoue.
     */
    private static function notify(User $holder, string $phone): void
    {
        if ($holder->email === null) {
            return;
        }

        $masked = Masks::phone($phone);

        DB::afterCommit(fn () => Mail::to($holder)->send(new PhoneReleasedMail($masked)));
    }

    private static function holder(string $phone, ?int $ignoreUserId): ?User
    {
        return User::withTrashed()->where('phone', $phone)
            ->when($ignoreUserId !== null, fn ($query) => $query->whereKeyNot($ignoreUserId))
            ->first();
    }
}
