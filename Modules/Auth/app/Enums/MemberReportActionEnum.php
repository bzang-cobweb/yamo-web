<?php

namespace Modules\Auth\Enums;

/**
 * La mesure prise sur un signalement traité (contrat 2026-12-20-suspension-et-suite-des-signalements) : aucune, un
 * avertissement, un contenu retiré, le compte suspendu (le formulaire le suspend aussi), le compte supprimé.
 */
enum MemberReportActionEnum: string
{
    case NONE = 'none';
    case WARNING = 'warning';
    case CONTENT_REMOVED = 'content_removed';
    case SUSPENDED = 'suspended';
    case DELETED = 'deleted';

    public function label(?string $locale = null): string
    {
        return (string) __('auth::report.actions.'.$this->value, [], $locale);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $action): array => [$action->value => $action->label()])->all();
    }
}
