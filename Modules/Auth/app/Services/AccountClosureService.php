<?php

namespace Modules\Auth\Services;

use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\BlockedIdentifier;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;

/**
 * Fermer un compte, comme Airbnb (contrat 2026-12-21-mesures-d-un-signalement) : supprimé comme par lui-même
 * (`AccountDeletionService::delete`), avec ce qui est propre à une mesure de l'équipe : ses annonces désactivées ; son e-mail et son numéro
 * bloqués pour une réinscription ; il est prévenu par e-mail (SMS sans e-mail vérifié), quelles que soient ses
 * préférences. Supprimé comme un compte qu'on supprime soi-même, il reste restaurable par l'équipe pendant le délai de
 * grâce, jamais par lui-même.
 */
final class AccountClosureService
{
    public function __construct(
        private readonly AccountDeletionService $deletions,
        private readonly MemberMeasureService $measures,
    ) {}

    /** `$rule` : la règle enfreinte rappelée au membre, sans signalement (facultative). */
    public function close(User $member, ?User $by, ?MemberReport $report = null, ?MemberReportReasonEnum $rule = null): void
    {
        $locale = $member->preferredLocale();
        $text = $this->measures->closedText($member, $report, $rule);

        DB::transaction(function () use ($member, $by, $report, $rule): void {
            $this->measures->closed($member, $report, $by, $rule);
            if (app()->bound(MemberModeration::class)) {
                app(MemberModeration::class)->closeAccount($member, $by);
            }
            $member->forceFill(['closed_at' => now(), 'closed_by' => $by?->getKey()])->save();
            BlockedIdentifier::block($member);
            $this->deletions->delete($member);
        });

        $member->notify(new MemberNotice((string) __('auth::measure.closed.subject', [], $locale), $text, forced: true));
    }

    /** Restauré par l'équipe (`User::restored`) : il retrouve ses identifiants, et son fil le dit. */
    public function restored(User $member): void
    {
        DB::transaction(function () use ($member): void {
            $member->forceFill(['closed_at' => null, 'closed_by' => null])->saveQuietly();
            BlockedIdentifier::release($member);
            $this->measures->restored($member);
        });
    }
}
