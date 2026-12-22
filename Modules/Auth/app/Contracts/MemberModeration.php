<?php

namespace Modules\Auth\Contracts;

use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;

/**
 * Ce que les mesures d'un signalement font aux annonces et aux réservations (contrat 2026-12-21-mesures-d-un-signalement),
 * fourni par le module Offer : le module Auth ne connaît pas les annonces.
 */
interface MemberModeration
{
    /** L'annonce signalée peut être désactivée : elle existe encore et ne l'est pas déjà. */
    public function canDeactivateReportedOffer(MemberReport $report): bool;

    /** « Annonce désactivée » : l'annonce signalée passe au statut « Désactivée par l'équipe » ; elle garde ses packs. */
    public function deactivateReportedOffer(MemberReport $report, ?User $by): void;

    /** Désactivée, l'annonce occupe-t-elle encore une place d'un pack en cours ou à payer ? Pour le dire à son annonceur. */
    public function keepsPackPlace(int $offerId): bool;

    /** « Compte supprimé » : ses annonces désactivées, ses réservations à venir annulées et l'autre membre prévenu. */
    public function closeAccount(User $member, ?User $by): void;

    /**
     * « Compte suspendu » (contrat 2026-12-22-suspension-et-reservations) : ses réservations en attente ou acceptées pas
     * commencées annulées ; l'autre membre de chacune prévenu, comme celui d'un séjour commencé, qui continue.
     */
    public function suspendAccount(User $member): void;

    /** « Compte réactivé » : l'autre membre de ses séjours encore en cours, prévenu à la suspension, l'apprend. */
    public function reactivateAccount(User $member): void;

    /**
     * Ce que sa suspension fera à ses réservations, pour l'annoncer au back-office.
     *
     * @return array{cancelled: int, kept: int}
     */
    public function suspensionEffects(User $member): array;

    /** Le nombre de ses annonces désactivées par l'équipe, pour sa fiche au back-office. */
    public function deactivatedOffersCount(User $member): int;
}
