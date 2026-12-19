<?php

namespace Modules\Auth\Http\Controllers\Api;

use Bza\Form\Support\AppScreen;
use Illuminate\Http\Request;
use Modules\Auth\Models\User;
use Modules\Auth\Services\ProfileMenuService;
use Modules\Auth\Support\ProfileMenuLinks;

/**
 * Menu du profil de l'utilisateur connecté, défini par `ProfileMenuService`.
 */
class ProfileMenuController
{
    /**
     * Liens du menu du profil, dans l'ordre, chacun avec sa clé, son libellé dans
     * la langue du compte, et le nom du formulaire (`form`) ou de la liste
     * (`list`) qu'il ouvre dans l'app, ou son sous-menu (`menu`), et son icône.
     *
     * @response array{data: list<array{key: string, label: string, icon: array{ios: string, android: string}|null, description: string|null, form?: string, list?: string, menu?: string}>}
     */
    public function index(Request $request, ProfileMenuService $profileMenuService): array
    {
        /** @var User $user */
        $user = $request->user();

        // Chaque formulaire dit comment il s'ouvre : sans indication, sa modale, comme avant (décision
        // 2026-12-19-sans-indication-une-page).
        return AppScreen::withFormOpenings(['data' => $profileMenuService->for($user)->all()]);
    }

    /**
     * Ce qui attend le compte dans les liens des modules (« Avis à donner »), servis dans l'onglet de l'espace : l'app y met
     * un point tant que `count` n'est pas nul (contrat 2026-12-09-avis-sans-conversation).
     *
     * @response array{data: array{count: int}}
     */
    public function attention(Request $request, ProfileMenuLinks $links): array
    {
        /** @var User $user */
        $user = $request->user();

        return ['data' => ['count' => $links->attention($user)]];
    }

    /**
     * Un sous-menu du profil (« Informations personnelles », « Confidentialité » ; décision
     * 2026-11-27-menu-profil-icones-sous-menus) : son titre et ses liens, comme le menu.
     *
     * @response array{title: string, data: list<array{key: string, label: string, icon: array{ios: string, android: string}, description: string|null, form?: string, list?: string, menu?: string}>}
     */
    public function show(Request $request, ProfileMenuService $profileMenuService, string $menu): array
    {
        /** @var User $user */
        $user = $request->user();

        return AppScreen::withFormOpenings($profileMenuService->submenu($user, $menu) ?? abort(404));
    }
}
