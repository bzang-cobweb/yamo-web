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

    /** « Annonce désactivée » : l'annonce signalée passe au statut « Désactivée par l'équipe » et quitte ses packs. */
    public function deactivateReportedOffer(MemberReport $report, ?User $by): void;

    /** « Compte supprimé » : ses annonces désactivées, ses réservations à venir annulées et l'autre membre prévenu. */
    public function closeAccount(User $member, ?User $by): void;

    /** Le nombre de ses annonces désactivées par l'équipe, pour sa fiche au back-office. */
    public function deactivatedOffersCount(User $member): int;
}
