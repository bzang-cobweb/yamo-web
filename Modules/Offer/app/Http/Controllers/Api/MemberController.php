<?php

namespace Modules\Offer\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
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
        $locale = $viewer instanceof User ? $viewer->preferredLocale() : app()->getLocale();

        // Caché à ce compte (sa « Visibilité du profil ») : le minimum plutôt qu'une erreur (décision
        // 2026-12-19-profil-minimal).
        $profile = $viewer instanceof User && Gate::forUser($viewer)->allows('viewMember', $member)
            ? $this->profile->show($member, $locale, $viewer, self::role($request))
            : $this->profile->minimal($member, $locale, $viewer instanceof User ? $viewer : null);
        if ($request->boolean('panel')) {
            $profile['description'] = null;
            // Ses notes en texte, pas en lien (« quand on clique sur client ou annonceur : on affiche les 2 notes comme
            // texte pas comme lien », décision 2026-12-19-telephone-sans-email) ; le téléphone garde son lien d'appel.
            $profile['facts'] = array_map(
                fn (array $fact): array => str_starts_with((string) ($fact['link'] ?? ''), 'tel:') ? $fact : array_diff_key($fact, array_flip(['link', 'list', 'filter', 'opens_in'])),
                $profile['facts'],
            );
        }

        return response()->json(['data' => $profile]);
    }

    /**
     * Son rôle pour celui qui l'ouvre (`?role=client|advertiser`, « Client » ou « Annonceur » d'une réservation) : la
     * seule note de ce rôle (décision 2026-12-19-panneau-membre-note-du-role) ; sinon `null`, ses deux notes.
     */
    private static function role(Request $request): ?string
    {
        $role = $request->query('role');

        return in_array($role, [MemberProfile::ROLE_CLIENT, MemberProfile::ROLE_ADVERTISER], true) ? $role : null;
    }
}
