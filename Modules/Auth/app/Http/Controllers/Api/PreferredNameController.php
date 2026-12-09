<?php

namespace Modules\Auth\Http\Controllers\Api;

use Modules\Auth\Http\Requests\UpdatePreferredNameRequest;
use Modules\Auth\Http\Resources\UserResource;
use Modules\Auth\Models\User;
use Modules\Auth\Services\PersonalInfoService;

/**
 * Le pseudonyme de l'utilisateur connecté (formulaire `auth.profile.preferred-name`, décision
 * 2026-11-28-menu-profil-ligne).
 */
class PreferredNameController
{
    /**
     * Le changer ; vide, il ne change pas. Déjà pris par un autre compte : 422 sur `name`.
     */
    public function update(UpdatePreferredNameRequest $request, PersonalInfoService $personalInfoService): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        return new UserResource($personalInfoService->rename($user, $request->validated('name')));
    }
}
