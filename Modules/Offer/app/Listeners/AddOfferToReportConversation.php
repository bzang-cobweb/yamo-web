<?php

namespace Modules\Offer\Listeners;

use Modules\Auth\Models\MemberReport;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Offer\Forms\ReviewReadForm;
use Modules\Offer\Models\Offer;
use Modules\Offer\Support\OfferInfoLine;

/**
 * Sur le fil du signalement d'une annonce, dans le menu ⋮ : « Voir l'annonce », sa fiche, comme dans une discussion
 * (décision 2026-12-22-fil-signalement-voir-l-annonce). Pas de menu quand l'auteur ne peut plus l'ouvrir (désactivée,
 * dépubliée, supprimée) ni pour le signalement d'un membre. Sur celui d'un avis ou d'une réponse : « Voir l'avis ». Passe après `AddMemberReportToConversation` (module Auth), qui
 * vide le menu.
 */
final class AddOfferToReportConversation
{
    public function handle(ConversationSerializing $event): void
    {
        $report = $event->conversation->subject;
        if ($event->conversation->topic !== MemberReport::TOPIC || ! $report instanceof MemberReport) {
            return;
        }
        if ($report->isAboutReview()) {
            $this->addReview($event, $report);

            return;
        }
        if (! $report->isAboutOffer()) {
            return;
        }

        $offer = $report->getRelationValue('offer');
        $line = OfferInfoLine::of($offer instanceof Offer ? $offer : null, $event->reader);
        if ($line === null) {
            return;
        }
        $event->data['menu'] = [['key' => 'offer', 'label' => (string) __('offer::message.notify.view_offer'), 'link' => $line['link'], 'record' => null, 'empty' => null]];
    }

    /**
     * « Voir l'avis », dans un panneau par-dessus le fil (décision 2027-01-01-fil-signalement-voir-l-avis) ; une réponse s'y lit
     * sous son avis. Rien quand il ne se lit plus (retiré, supprimé).
     */
    private function addReview(ConversationSerializing $event, MemberReport $report): void
    {
        $link = ReviewReadForm::link($event->reader, $report->isReviewGone() ? null : $report->getRelationValue('review'));
        if ($link !== null) {
            $event->data['menu'] = [['key' => 'review', 'label' => (string) __('offer::report.review.read'), 'link' => $link, 'record' => null, 'empty' => null]];
        }
    }
}
