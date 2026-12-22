<?php

namespace Modules\Auth\Services;

use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Contracts\SuspendedTime;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;

/**
 * Suspendre et réactiver un compte depuis le back-office (contrat 2026-12-20-suspension-et-suite-des-signalements) :
 * suspendu, ses sessions se ferment (ses jetons partent) et il ne peut plus se connecter (`Challenges::token`) ; ses
 * annonces et sa page sont masquées aux autres ; son e-mail et son numéro ne servent à aucun autre compte
 * (`BlockedIdentifier`). Il est prévenu, et son fil le dit (contrat 2026-12-21-mesures-d-un-signalement). Ses
 * réservations pas commencées sont annulées, et l'autre membre prévenu (contrat 2026-12-22-suspension-et-reservations).
 * Ses packs courent toujours ; l'équipe peut lui en rendre les jours à la réactivation (contrat
 * 2026-12-22-suspension-et-packs). Rien n'est supprimé : réactivé, le reste revient.
 */
final class SuspensionService
{
    public function __construct(private readonly MemberMeasureService $measures) {}

    /** `$rule` : la règle enfreinte montrée au membre (sans signalement, facultative) ; `$reason` reste interne. */
    public function suspend(User $user, string $reason, ?User $by, ?MemberReport $report = null, ?MemberReportReasonEnum $rule = null): User
    {
        return DB::transaction(function () use ($user, $reason, $by, $report, $rule): User {
            $user->forceFill(['suspended_at' => now(), 'suspension_reason' => trim($reason), 'suspended_by' => $by?->getKey()])->save();
            $user->tokens()->delete();
            $this->measures->suspended($user, $report, $by, $rule, self::memberNote($user));
            if (app()->bound(MemberModeration::class)) {
                app(MemberModeration::class)->suspendAccount($user);
            }

            return $user;
        });
    }

    /** Ce que la suspension fera à ses réservations : « 3 réservations seront annulées, 1 séjour commencé est gardé. » */
    public static function effects(?User $user): string
    {
        if ($user === null || ! app()->bound(MemberModeration::class)) {
            return '';
        }
        ['cancelled' => $cancelled, 'kept' => $kept] = app(MemberModeration::class)->suspensionEffects($user);

        return implode(' ', array_filter([
            $cancelled === 0 ? null : trans_choice('auth::user.suspend_cancelled', $cancelled, ['count' => $cancelled]),
            $kept === 0 ? null : trans_choice('auth::user.suspend_kept', $kept, ['count' => $kept]),
        ]));
    }

    /** Ce que deviennent ses réservations, dit au membre suspendu, dans sa langue ; aucune : rien. */
    private static function memberNote(User $user): string
    {
        if (! app()->bound(MemberModeration::class)) {
            return '';
        }
        $effects = app(MemberModeration::class)->suspensionEffects($user);
        $locale = $user->preferredLocale();

        return implode(' ', array_filter([
            $effects['cancelled'] === 0 ? null : (string) __('auth::measure.suspended.cancelled', [], $locale),
            $effects['kept'] === 0 ? null : (string) __('auth::measure.suspended.kept', [], $locale),
        ]));
    }

    /** « 2 packs seront prolongés de 20 jours. » ; `null` : aucun jour à rendre à la réactivation. */
    public static function lostTime(User $user): ?string
    {
        if (! app()->bound(SuspendedTime::class)) {
            return null;
        }
        ['packs' => $packs, 'days' => $days, 'same' => $same] = app(SuspendedTime::class)->lost($user);

        return $packs === 0 ? null : trans_choice('auth::user.reactivate_packs_help', $packs, [
            'count' => $packs,
            'days' => trans_choice($same ? 'auth::measure.days' : 'auth::measure.days_most', $days, ['count' => $days]),
        ]);
    }

    /** `$restoreTime` : rendre à ses packs les jours de suspension, au choix de l'équipe. */
    public function reactivate(User $user, bool $restoreTime = false): User
    {
        return DB::transaction(function () use ($user, $restoreTime): User {
            // Avant d'effacer la date de suspension, qui donne les jours.
            $restored = $restoreTime && app()->bound(SuspendedTime::class) ? app(SuspendedTime::class)->restore($user) : null;
            $user->forceFill(['suspended_at' => null, 'suspension_reason' => null, 'suspended_by' => null])->save();
            $this->measures->reactivated($user, $restored);
            if (app()->bound(MemberModeration::class)) {
                app(MemberModeration::class)->reactivateAccount($user);
            }

            return $user;
        });
    }
}
