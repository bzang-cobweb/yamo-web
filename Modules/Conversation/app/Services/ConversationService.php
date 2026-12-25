<?php

namespace Modules\Conversation\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;

/**
 * La conversation d'un sujet, d'une sorte (chantier 2026-12-08-conversations) : une seule, créée au premier besoin,
 * retrouvée ensuite ; ses participants ajoutés sans toucher à la lecture de ceux qui y sont déjà.
 */
final class ConversationService
{
    public function for(Conversable&Model $subject, string $topic): Conversation
    {
        return DB::transaction(function () use ($subject, $topic): Conversation {
            // Créée ou retrouvée par son unicité : deux appels simultanés donnent la même (createOrFirst insère, et
            // relit en cas de doublon refusé par l'index).
            $conversation = Conversation::query()->createOrFirst([
                'topic' => $topic,
                'subject_type' => Conversation::typeOf($subject),
                'subject_id' => $subject->getKey(),
            ], ['is_group' => $subject->conversationIsGroup($topic)]);

            // Seuls ceux qui manquent, ou dont le rôle a changé, sont écrits : ouvrir une page n'écrit rien, et deux
            // ouvertures au même instant ne se gênent pas (décision 2026-12-25-ouvrir-un-fil-n-ecrit-rien).
            $current = $conversation->participants()->newPivotQuery()->pluck('role', 'user_id');
            $changes = [];
            foreach ($subject->conversationParticipants($topic) as $userId => $role) {
                if ($current->get($userId) !== $role) {
                    $changes[$userId] = ['role' => $role];
                }
            }
            if ($changes !== []) {
                $conversation->participants()->syncWithoutDetaching($changes);
            }

            return $conversation;
        });
    }
}
