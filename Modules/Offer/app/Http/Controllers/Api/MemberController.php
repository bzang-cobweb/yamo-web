<?php

namespace Modules\Offer\Http\Controllers\Api;

use Bza\Form\Support\AppScreen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Forms\MemberBlockForm;
use Modules\Auth\Forms\MemberReportForm;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\MemberProfile;

/**
 * La page publique d'un membre, pour un compte connecté (décision 2026-11-19-page-membre).
 */
class MemberController
{
    public function __construct(private readonly MemberProfile $profile) {}

    /**
     * Sa photo, son nom, « Membre depuis », sa présentation, sa ville, ses séjours et ses biens. `?panel=1` : la fiche du
     * panneau d'un membre, sans sa présentation (« réservation page hote et client ne pas afficher la description du
     * membre », décision 2026-12-19-panneau-membre-sans-description).
     */
    public function show(Request $request, User $member): JsonResponse
    {
        $viewer = $request->user();
        // Suspendu : sa page ne s'ouvre plus pour les autres (contrat 2026-12-20-suspension-et-suite-des-signalements).
        // Sauf depuis une réservation acceptée entre eux encore en cours, pour son téléphone (contrat
        // 2026-12-22-suspension-et-reservations) : un séjour commencé continue.
        $booking = self::booking($request, $viewer, $member);
        $staying = $booking?->status === BookingStatusEnum::ACCEPTED && ! $booking->isCompleted();
        abort_if($member->isSuspended() && ! $staying && ! ($viewer instanceof User && $viewer->is($member)), 404);
        $locale = $viewer instanceof User ? $viewer->preferredLocale() : app()->getLocale();
        // Un blocage (contrat 2026-12-20-bloquer-un-membre), sauf ouvert depuis une réservation entre eux encore en cours (en
        // attente, ou acceptée et pas terminée : son fil est ouvert), qui continue ; terminée, refusée, annulée ou expirée, le
        // blocage s'applique (« dans une réservation terminée ou refusée on affiche toujours le membre bloqué »). Bloqué par
        // ce membre, sa page ne s'ouvre plus, comme un compte suspendu ; l'ayant bloqué, le minimum.
        $ongoing = $booking !== null && $booking->acceptsMessages(Conversation::TOPIC_BOOKING);
        $blocks = $viewer instanceof User && ! $ongoing && ! $viewer->is($member);
        abort_if($blocks && MemberBlock::has((int) $member->getKey(), (int) $viewer->getKey()), 404);
        // Bloqué par ce compte : depuis une réservation entre eux aussi, le lien du bas dit « Débloquer ».
        $hasBlocked = $viewer instanceof User && ! $viewer->is($member) && MemberBlock::has((int) $viewer->getKey(), (int) $member->getKey());
        $blocked = $blocks && $hasBlocked;

        // Caché à ce compte (sa « Visibilité du profil ») : le minimum plutôt qu'une erreur (décision
        // 2026-12-19-profil-minimal).
        $profile = ! $blocked && $viewer instanceof User && Gate::forUser($viewer)->allows('viewMember', $member)
            ? $this->profile->show($member, $locale, $viewer, $booking)
            // Bloqué : le minimum, sans le téléphone d'une réservation qui ne continue plus.
            : $this->profile->minimal($member, $locale, $viewer instanceof User ? $viewer : null, $blocked ? null : $booking);
        if ($blocked) {
            $profile['description'] = (string) __('auth::block.you_blocked');
        }
        // « Signaler », en bas de sa page et de son panneau, pour un autre compte connecté (décision
        // 2026-12-20-signaler-un-membre).
        // Déjà signalé par ce compte : « Voir mon signalement », qui ouvre son fil (contrat 2026-12-20-suivi-des-signalements).
        $profile['report'] = $viewer instanceof User && ! $viewer->is($member) ? self::report($viewer, $member) : null;
        // Les liens du bas, dans l'ordre : « Signaler » (ou « Voir mon signalement »), « Bloquer » (ou « Débloquer ») ;
        // l'app les affiche sans les connaître (contrat 2026-12-20-bloquer-un-membre).
        $profile['links'] = $viewer instanceof User && ! $viewer->is($member) ? array_values(array_filter([
            $hasBlocked ? null : $profile['report'],
            ['label' => (string) __($hasBlocked ? 'auth::block.unblock' : 'auth::block.block'), 'form' => MemberBlockForm::name(), 'record' => (string) $member->getKey(), 'opens_in' => AppScreen::SHEET],
        ])) : [];
        if ($request->boolean('panel')) {
            // Ni « Signaler » ni « Bloquer » dans son panneau (« enlever les liens signaler et bloquer dans le panneau membre ») :
            // « Voir le profil » ouvre sa page, où ils sont (« ajoute le lien voir le profil dans le panneau »), pour un autre
            // compte connecté qui peut la voir ; rien entre deux membres en blocage, dans un sens ou dans l'autre (« enlever le
            // lien voir profil si on a bloqué le membre »).
            $profile['report'] = null;
            $profile['links'] = $viewer instanceof User && ! $viewer->is($member) && ! $member->isSuspended() && ! MemberBlock::between((int) $viewer->getKey(), (int) $member->getKey())
                ? [['label' => (string) __('offer::member.view_profile'), 'link' => '/members/'.$member->getKey(), 'opens_in' => AppScreen::PAGE]]
                : [];
        }
        if ($request->boolean('panel') && ! $blocked) {
            $profile['description'] = null;
            // Ses notes en texte, pas en lien (« quand on clique sur client ou annonceur : on affiche les 2 notes comme
            // texte pas comme lien », décision 2026-12-19-telephone-sans-email) ; le téléphone garde son lien d'appel.
            $profile['facts'] = array_map(
                fn (array $fact): array => str_starts_with((string) ($fact['link'] ?? ''), 'tel:') ? $fact : array_diff_key($fact, array_flip(['link', 'list', 'filter', 'opens_in'])),
                $profile['facts'],
            );
        }

        return response()->json(['data' => AppScreen::withFormOpenings($profile)]);
    }

    /**
     * « Signaler », ou « Voir mon signalement » s'il l'a déjà signalé.
     *
     * @return array<string, string>
     */
    private static function report(User $viewer, User $member): array
    {
        $report = MemberReport::query()->where('reporter_id', $viewer->getKey())->where('reported_id', $member->getKey())->whereNull('offer_id')->latest('id')->first();
        if ($report !== null) {
            return ['label' => (string) __('auth::report.see'), 'link' => $report->threadLink(), 'opens_in' => AppScreen::PAGE];
        }

        return ['label' => (string) __('auth::report.link'), 'form' => MemberReportForm::name(), 'record' => (string) $member->getKey(), 'opens_in' => AppScreen::SHEET];
    }

    /**
     * La réservation d'où il est ouvert (`?booking={id}`, « Client » ou « Annonceur » de sa page), entre ces deux comptes
     * seulement : elle donne son rôle (la seule note de ce rôle) et, acceptée, son téléphone (décisions
     * 2026-12-19-panneau-membre-note-du-role et 2026-12-19-telephone-de-cette-reservation) ; sinon `null`.
     */
    private static function booking(Request $request, mixed $viewer, User $member): ?Booking
    {
        $id = $request->query('booking');
        if (! $viewer instanceof User || ! is_string($id) || ! ctype_digit($id)) {
            return null;
        }
        $booking = Booking::query()->with('offer')->find((int) $id);
        $client = (int) $booking?->user_id;
        $owner = (int) $booking?->offer?->user_id;
        $parties = [$client, $owner];
        sort($parties);
        $asked = [(int) $viewer->getKey(), (int) $member->getKey()];
        sort($asked);

        return $booking !== null && $client !== $owner && $parties === $asked ? $booking : null;
    }
}
