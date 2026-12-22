<?php

namespace Modules\Auth\Listeners;

use Modules\Auth\Models\MemberMeasure;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Notification\Support\StatusBox;

/**
 * La page du fil d'une mesure (contrat 2026-12-21-mesures-d-un-signalement) : sous son titre, l'annonce (le motif est
 * au titre) ou le motif ; sa pastille en tête ; pas de menu « Info ».
 */
final class AddMemberMeasureToConversation
{
    public function handle(ConversationSerializing $event): void
    {
        $measure = $event->conversation->subject;
        if ($event->conversation->topic !== MemberMeasure::TOPIC || ! $measure instanceof MemberMeasure) {
            return;
        }

        $event->data['type_label'] = $measure->pageSubtitle();
        $tag = $measure->statusTag();
        $event->data['tag'] = $tag;
        $event->data['boxes'] = StatusBox::prepend($tag, $event->data['boxes'] ?? []);
        $event->data['menu'] = [];
        unset($event->data['info_lines']);
    }
}
