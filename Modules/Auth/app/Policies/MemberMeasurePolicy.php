<?php

namespace Modules\Auth\Policies;

use Illuminate\Auth\Access\Response;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\User;

/**
 * Le fil d'une mesure, depuis l'app (contrat 2026-12-21-mesures-d-un-signalement) : seul le membre visé y écrit, et
 * seulement pour un avertissement ou une annonce désactivée ; sinon 404. Pas de passe-droit du super administrateur :
 * écrire au nom d'un membre n'a pas de sens.
 */
class MemberMeasurePolicy
{
    public function message(User $user, MemberMeasure $measure): Response
    {
        return (int) $measure->user_id === (int) $user->getKey() && $measure->acceptsMessages(MemberMeasure::TOPIC)
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
