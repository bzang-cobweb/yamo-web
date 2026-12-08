<?php

namespace Modules\Conversation\Policies;

use Illuminate\Auth\Access\Response;
use Modules\Auth\Models\User;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;

/**
 * Lire une conversation : y participer (sinon 404, comme une conversation qui n'existe pas). Y écrire : y participer,
 * et son sujet l'accepte encore (une demande close : non, décision 2026-12-08-contrat-conversations).
 */
class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): Response
    {
        return $this->participates($user, $conversation) ? Response::allow() : Response::denyAsNotFound();
    }

    public function write(User $user, Conversation $conversation): Response
    {
        if (! $this->participates($user, $conversation)) {
            return Response::denyAsNotFound();
        }
        $subject = $conversation->subject;

        return $subject instanceof Conversable && $subject->acceptsMessages($conversation->topic)
            ? Response::allow()
            : Response::deny(__('conversation::message.closed'));
    }

    /**
     * Y participer ; ou être l'un de ceux que son sujet compte (un membre ajouté à un partenaire depuis) : il y est alors
     * ajouté, ses non lues à zéro.
     */
    private function participates(User $user, Conversation $conversation): bool
    {
        if ($conversation->participants()->whereKey($user->getKey())->exists()) {
            return true;
        }
        $subject = $conversation->subject;
        $roles = $subject instanceof Conversable ? $subject->conversationParticipants($conversation->topic) : [];
        if (! isset($roles[(int) $user->getKey()])) {
            return false;
        }
        $conversation->participants()->syncWithoutDetaching([(int) $user->getKey() => ['role' => $roles[(int) $user->getKey()]]]);

        return true;
    }
}
