<?php

namespace Modules\Auth\Enums;

/**
 * Le motif d'un signalement de membre (décision 2026-12-20-signaler-un-membre ; pas de « faux profil », « enlever le motif
 * faux profil »).
 */
enum MemberReportReasonEnum: string
{
    case BEHAVIOR = 'behavior';
    case FRAUD = 'fraud';
    case INAPPROPRIATE = 'inappropriate';
    case OTHER = 'other';

    public function label(?string $locale = null): string
    {
        return (string) __('auth::report.reasons.'.$this->value, [], $locale);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $reason): array => [$reason->value => $reason->label()])->all();
    }
}
