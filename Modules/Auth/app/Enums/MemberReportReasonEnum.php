<?php

namespace Modules\Auth\Enums;

/**
 * Le motif d'un signalement de membre (décision 2026-12-20-signaler-un-membre ; pas de « faux profil », « enlever le motif
 * faux profil »), ou d'une annonce (contrat 2026-12-21-signaler-une-annonce : fraude ou arnaque, informations fausses,
 * contenu inapproprié, autre).
 */
enum MemberReportReasonEnum: string
{
    case BEHAVIOR = 'behavior';
    case FRAUD = 'fraud';
    case INAPPROPRIATE = 'inappropriate';
    case OTHER = 'other';

    /** Une annonce seulement : prix, adresse, caractéristiques ou photos qui ne disent pas vrai. */
    case FALSE_INFO = 'false_info';

    public function label(?string $locale = null): string
    {
        return (string) __('auth::report.reasons.'.$this->value, [], $locale);
    }

    /** @return array<string, string> tous les motifs, pour les filtres du back-office */
    public static function options(): array
    {
        return self::labelled(self::cases());
    }

    /** @return array<string, string> les motifs d'un signalement de membre */
    public static function memberOptions(): array
    {
        return self::labelled([self::BEHAVIOR, self::FRAUD, self::INAPPROPRIATE, self::OTHER]);
    }

    /** @return array<string, string> les motifs d'un signalement d'annonce */
    public static function offerOptions(): array
    {
        return self::labelled([self::FRAUD, self::FALSE_INFO, self::INAPPROPRIATE, self::OTHER]);
    }

    /**
     * @param  list<self>  $reasons
     * @return array<string, string>
     */
    private static function labelled(array $reasons): array
    {
        return collect($reasons)->mapWithKeys(fn (self $reason): array => [$reason->value => $reason->label()])->all();
    }
}
