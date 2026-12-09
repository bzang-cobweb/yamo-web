<?php

namespace Modules\Auth\Http\Controllers\Api;

use Illuminate\Http\Request;
use Modules\Auth\Http\Requests\UpdateAvatarRequest;
use Modules\Auth\Http\Resources\UserResource;
use Modules\Auth\Models\User;
use Modules\Auth\Services\ProfileService;

/**
 * Profil de l'utilisateur connecté.
 */
class ProfileController
{
    /**
     * Utilisateur connecté.
     */
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * Remplacer sa photo de profil (multipart, champ `avatar` : JPEG, PNG ou WebP,
     * 5 Mo au plus). L'image est optimisée avant d'être enregistrée.
     */
    public function updateAvatar(UpdateAvatarRequest $request, ProfileService $profileService): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        return new UserResource($profileService->updateAvatar($user, $request->file('avatar')));
    }

    /**
     * Retirer sa photo de profil.
     */
    public function destroyAvatar(Request $request, ProfileService $profileService): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        return new UserResource($profileService->removeAvatar($user));
    }
}
