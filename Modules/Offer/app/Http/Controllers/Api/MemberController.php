<?php

namespace Modules\Offer\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        $profile = $this->profile->show($member, $locale, $viewer instanceof User ? $viewer : null);
        if ($request->boolean('panel')) {
            $profile['description'] = null;
        }

        return response()->json(['data' => $profile]);
    }
}
