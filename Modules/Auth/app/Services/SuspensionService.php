<?php

namespace Modules\Auth\Services;

use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;

/**
 * Suspendre et réactiver un compte depuis le back-office (contrat 2026-12-20-suspension-et-suite-des-signalements) :
 * suspendu, ses sessions se ferment (ses jetons partent) et il ne peut plus se connecter (`Challenges::token`) ; ses
 * annonces et sa page sont masquées aux autres ; son e-mail et son numéro ne servent à aucun autre compte
 * (`BlockedIdentifier`). Il est prévenu, et son fil le dit (contrat 2026-12-21-mesures-d-un-signalement). Ses
 * réservations pas commencées sont annulées, et l'autre membre prévenu (contrat 2026-12-22-suspension-et-reservations).
 * Rien n'est supprimé : réactivé, le reste revient.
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
            $this->measures->suspended($user, $report, $by, $rule);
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

    public function reactivate(User $user): User
    {
        return DB::transaction(function () use ($user): User {
            $user->forceFill(['suspended_at' => null, 'suspension_reason' => null, 'suspended_by' => null])->save();
            $this->measures->reactivated($user);
            if (app()->bound(MemberModeration::class)) {
                app(MemberModeration::class)->reactivateAccount($user);
            }

            return $user;
        });
    }
}
