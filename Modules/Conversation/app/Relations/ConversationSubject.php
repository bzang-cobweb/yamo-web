<?php

namespace Modules\Conversation\Relations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\Conversation\Models\Conversation;

/**
 * Le sujet d'une conversation, son type court résolu par `Conversation` aussi au chargement groupé (`with('subject')`),
 * où Laravel passe sinon par la morph map globale (décision 2026-12-16-types-des-conversations).
 *
 * @extends MorphTo<Model, Conversation>
 */
final class ConversationSubject extends MorphTo
{
    public function createModelByType($type)
    {
        $class = Conversation::getActualClassNameForMorph($type);

        return tap(new $class, function (Model $instance): void {
            if (! $instance->getConnectionName()) {
                $instance->setConnection($this->getConnection()->getName());
            }
        });
    }
}
