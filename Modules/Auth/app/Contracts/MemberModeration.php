<?php

namespace Modules\Auth\Contracts;

use Carbon\CarbonInterface;
use Modules\Auth\Enums\MemberReportReasonEnum;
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

    /** L'avis signalé, ou la réponse, est encore en place et `$by` peut le retirer (contrat 2027-01-01-signaler-un-avis). */
    public function canRemoveReportedReview(MemberReport $report, ?User $by): bool;

    /** « Avis retiré » ou « Réponse retirée » : comme « Retirer » sur la page « Avis », son auteur prévenu ; `$note`, le mot de l'équipe. */
    public function removeReportedReview(MemberReport $report, MemberReportReasonEnum $reason, ?string $note, ?User $by): void;

    /**
     * Les réservations ouvertes de cette annonce (contrat 2026-12-25-reservations-d-une-annonce-desactivee) : acceptées pas
     * commencées, en attente, et commencées (le jour même compte).
     *
     * @return array{accepted: int, pending: int, started: int}
     */
    public function offerBookings(int $offerId): array;

    /**
     * Les réservations de cette annonce qui n'ont pas commencé, annulées par l'équipe ; chaque client prévenu.
     *
     * @return int le nombre de réservations annulées
     */
    public function cancelOfferBookings(int $offerId): int;

    /** Désactivée, l'annonce occupe-t-elle encore une place d'un pack en cours ou à payer ? Pour le dire à son annonceur. */
    public function keepsPackPlace(int $offerId): bool;

    /**
     * Le compte supprimé, par lui-même ou par l'équipe (contrat 2026-12-22-compte-vide-au-lieu-d-efface) : ses réservations en
     * attente ou acceptées pas commencées annulées ; l'autre membre de chacune prévenu, comme celui d'un séjour commencé, qui
     * continue.
     */
    public function cancelForDeletion(User $member): void;

    /** Le dernier jour de son dernier séjour accepté pas terminé, client ou annonceur ; `null` sans séjour. */
    public function lastStayDay(User $member): ?CarbonInterface;

    /** « Compte supprimé » par l'équipe : ses annonces désactivées. */
    public function closeAccount(User $member, ?User $by): void;

    /**
     * « Compte suspendu » (contrat 2026-12-22-suspension-et-reservations) : ses réservations en attente ou acceptées pas
     * commencées annulées ; l'autre membre de chacune prévenu, comme celui d'un séjour commencé, qui continue.
     */
    public function suspendAccount(User $member): void;

    /** Compte réactivé ou récupéré : l'autre membre de ses séjours encore en cours, prévenu qu'il n'était plus joignable, l'apprend. */
    public function reactivateAccount(User $member): void;

    /**
     * Ce que sa suspension ou sa suppression fera à ses réservations, pour l'annoncer avant.
     *
     * `visits` : parmi les gardées (`kept`), les visites d'aujourd'hui ; le reste, des séjours commencés.
     *
     * @return array{cancelled: int, kept: int, visits: int}
     */
    public function suspensionEffects(User $member): array;

    /** Le nombre de ses annonces désactivées par l'équipe, pour sa fiche au back-office. */
    public function deactivatedOffersCount(User $member): int;

    /**
     * Combien de fois il n'est pas venu (`absent`), et combien de fois un client n'a pas pu séjourner chez lui, ou visiter
     * (`no_access`) : séjours et visites à part, `total` hors réservations rétablies par l'équipe (contrat
     * 2026-12-25-sejour-qui-n-a-pas-eu-lieu), `shown` le nombre que lisent les autres membres, 0 s'ils ne lisent rien (contrat
     * 2026-12-26-absences-visibles).
     *
     * @return array<'absent'|'no_access', array<'stays'|'visits', array{total: int, shown: int}>>
     */
    public function noStayCounts(User $member): array;
}
