<?php

namespace Modules\Auth\Listeners;

use Modules\Auth\Models\MemberReport;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Notification\Support\StatusBox;

/**
 * La page du fil d'un signalement (contrat 2026-12-20-suivi-des-signalements) : sous « Signalement », le membre signalé et
 * le motif ; son statut en tête, comme dans les autres fils ; pas de menu « Info », il n'aurait rien à montrer.
 */
final class AddMemberReportToConversation
{
    public function handle(ConversationSerializing $event): void
    {
        $report = $event->conversation->subject;
        if ($event->conversation->topic !== MemberReport::TOPIC || ! $report instanceof MemberReport) {
            return;
        }

        $event->data['type_label'] = implode(' · ', array_filter([$report->reported?->display_name, $report->reason->label()]));
        // Le statut en tête, comme toute conversation qui en a un (décision 2026-12-05-statut-notification-partout).
        $tag = $report->statusTag();
        $event->data['tag'] = $tag;
        $event->data['boxes'] = StatusBox::prepend($tag, $event->data['boxes'] ?? []);
        $event->data['menu'] = [];
        unset($event->data['info_lines']);
    }
}
