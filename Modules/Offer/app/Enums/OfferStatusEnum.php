<?php

namespace Modules\Offer\Enums;

/**
 * Cycle de vie d'une offre : brouillon, publiée (visible), archivée ; « Désactivée par l'équipe », posé et levé par
 * l'équipe seule (contrat 2026-12-21-mesures-d-un-signalement).
 */
enum OfferStatusEnum: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
    case ARCHIVED = 'archived';
    case DEACTIVATED = 'deactivated';

    public function label(): string
    {
        return __('offer::offer.statuses.'.$this->value);
    }

    /**
     * Ton de la pastille dans « Mes logements » (décision 2026-11-19-statut-carte-logement) :
     * publiée verte, brouillon orange, archivée grise.
     */
    public function tone(): string
    {
        return match ($this) {
            self::PUBLISHED => 'success',
            self::DRAFT => 'warning',
            self::ARCHIVED => 'neutral',
            self::DEACTIVATED => 'danger',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return self::labelled(self::cases());
    }

    /**
     * Les statuts qu'un membre choisit : jamais « Désactivée par l'équipe ».
     *
     * @return array<string, string>
     */
    public static function memberOptions(): array
    {
        return self::labelled([self::DRAFT, self::PUBLISHED, self::ARCHIVED]);
    }

    /**
     * @param  list<self>  $statuses
     * @return array<string, string>
     */
    private static function labelled(array $statuses): array
    {
        return collect($statuses)->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])->all();
    }
}
