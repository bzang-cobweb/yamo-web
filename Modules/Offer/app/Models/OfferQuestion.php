<?php

namespace Modules\Offer\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;
use Modules\Conversation\Concerns\HasConversation;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Offer\Forms\OfferMessageForm;

/**
 * L'échange d'un visiteur avec le propriétaire d'une offre (« Envoyer un message ») : une ligne par offre et visiteur,
 * créée au premier message, sujet de sa conversation `question` (décision 2026-12-12-sujet-question) (chantier 2026-12-08-conversations).
 *
 * @property int $id
 * @property int $offer_id
 * @property int $user_id le visiteur
 * @property-read Offer $offer
 * @property-read User $user
 */
#[Fillable(['offer_id', 'user_id'])]
class OfferQuestion extends Model implements Conversable
{
    use HasConversation;

    /** @return BelongsTo<Offer, $this> */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        // Supprimé compris : son nom d'utilisateur reste (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** Le visiteur et le propriétaire. */
    public function conversationParticipants(string $topic): array
    {
        return [(int) $this->user_id => 'member', (int) $this->offer->user_id => 'owner'];
    }

    /** Un échange sur une offre se fait à deux (décision 2026-12-09-conversation-groupe). */
    public function conversationIsGroup(string $topic): bool
    {
        return false;
    }

    /** Le titre de l'offre (décision 2026-12-09-cartes-messages-expediteur). */
    public function conversationCard(string $topic, User $reader): array
    {
        $name = (string) $this->offer?->getTranslation('title', app()->getLocale());

        return ['context' => $name ?: null, 'name' => $name, 'photo' => $this->offer?->photoUrl('list'), 'kind' => (string) __('offer::message.notify.title')];
    }

    /** « Répondre » au visiteur pour l'éditeur, « Écrire » à l'éditeur pour le visiteur. */
    public function conversationPage(string $topic, User $reader): array
    {
        $publisher = (int) $reader->getKey() === (int) $this->offer?->user_id;

        return [
            'title' => (string) __('offer::message.notify.title'),
            'offer_id' => (int) $this->offer_id,
            'member_id' => (int) $this->user_id,
            'link' => OfferMessageForm::replyLink((int) $this->offer_id, (int) $this->user_id, $publisher),
            'link_label' => (string) __('offer::message.notify.reply'),
        ];
    }

    public function conversationStepLabel(ConversationMessage $step): string
    {
        return (string) __('offer::message.notify.title');
    }

    /** Tant que l'offre s'ouvre aux autres, et que ni l'un ni l'autre n'a bloqué l'autre. */
    public function acceptsMessages(string $topic): bool
    {
        if ($topic !== Conversation::TOPIC_QUESTION || $this->offer === null || $this->offer->trashed() || ! $this->offer->isViewableByOthers()) {
            return false;
        }
        // Un des deux a supprimé son compte : plus personne à qui écrire.
        if ($this->user?->trashed() || $this->offer->user?->trashed()) {
            return false;
        }

        // Plus de message entre deux membres en blocage (contrat 2026-12-20-bloquer-un-membre).
        return ! MemberBlock::between((int) $this->user_id, (int) $this->offer->user_id);
    }
}
