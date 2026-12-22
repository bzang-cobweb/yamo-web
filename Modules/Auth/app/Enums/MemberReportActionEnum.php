<?php

namespace Modules\Auth\Enums;

/**
 * La mesure prise sur un signalement traité (contrat 2026-12-20-suspension-et-suite-des-signalements) : aucune, un
 * avertissement, l'annonce désactivée (pour une annonce signalée), le compte suspendu, le compte supprimé ; chacune agit
 * (contrat 2026-12-21-mesures-d-un-signalement). « Contenu retiré » n'est plus proposé : il reste pour l'historique.
 */
enum MemberReportActionEnum: string
{
    case NONE = 'none';
    case WARNING = 'warning';
    case CONTENT_REMOVED = 'content_removed';
    case OFFER_DEACTIVATED = 'offer_deactivated';
    case SUSPENDED = 'suspended';
    case DELETED = 'deleted';

    public function label(?string $locale = null): string
    {
        return (string) __('auth::report.actions.'.$this->value, [], $locale);
    }

    /**
     * Les mesures proposées pour ce signalement : « Annonce désactivée » pour une annonce signalée qui peut l'être ;
     * « Compte supprimé » pour un membre seulement (il reste possible depuis la fiche du compte, décision
     * 2026-12-22-mesures-pour-une-annonce) ; jamais « Contenu retiré ».
     *
     * @return array<string, string>
     */
    public static function optionsFor(bool $aboutOffer, bool $offerDeactivatable): array
    {
        $actions = [self::NONE, self::WARNING, ...($offerDeactivatable ? [self::OFFER_DEACTIVATED] : []), self::SUSPENDED, ...($aboutOffer ? [] : [self::DELETED])];

        return collect($actions)->mapWithKeys(fn (self $action): array => [$action->value => $action->label()])->all();
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $action): array => [$action->value => $action->label()])->all();
    }
}
