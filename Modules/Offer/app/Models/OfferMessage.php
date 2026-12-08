<?php

namespace Modules\Offer\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Auth\Models\User;
use Modules\Conversation\Concerns\HasConversation;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Offer\Notifications\OfferMessageReceived;
use Modules\Offer\Notifications\OfferNotificationFilter;

/**
 * L'échange d'un visiteur avec le propriétaire d'une offre (« Envoyer un message ») : une ligne par offre et visiteur,
 * créée au premier message, sujet de sa conversation `offer_message` (chantier 2026-12-08-conversations).
 *
 * @property int $id
 * @property int $offer_id
 * @property int $user_id le visiteur
 * @property-read Offer $offer
 * @property-read User $user
 */
#[Fillable(['offer_id', 'user_id'])]
class OfferMessage extends Model implements Conversable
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
        return $this->belongsTo(User::class);
    }

    /** Le visiteur et le propriétaire. */
    public function conversationParticipants(string $topic): array
    {
        return [(int) $this->user_id => 'member', (int) $this->offer->user_id => 'owner'];
    }

    /** L'autre partie ; dessous le titre de l'offre ; sa photo. */
    public function conversationCard(string $topic, User $reader): array
    {
        $other = (int) $reader->getKey() === (int) $this->user_id ? $this->offer?->user : $this->user;

        return [
            'title' => (string) $other?->display_name,
            'subtitle' => (string) $this->offer?->getTranslation('title', app()->getLocale()) ?: null,
            'image' => MediaUrl::onRequestHost($this->offer?->photoUrl('list')),
        ];
    }

    /** Le fil `offer_message:{offre}:{membre}` ; « Répondre » au visiteur pour l'éditeur, « Écrire » à l'éditeur pour le visiteur. */
    public function conversationThread(string $topic, User $reader): array
    {
        $publisher = (int) $reader->getKey() === (int) $this->offer?->user_id;

        return ['thread' => OfferNotificationFilter::messageThreadPrefix().$this->offer_id.':'.$this->user_id, 'type' => OfferMessageReceived::class, 'data' => [
            'title' => (string) __('offer::message.notify.title'),
            'offer_id' => (int) $this->offer_id,
            'member_id' => (int) $this->user_id,
            'link' => OfferMessageReceived::replyLink((int) $this->offer_id, (int) $this->user_id, $publisher),
            'link_label' => (string) __('offer::message.notify.reply'),
        ]];
    }

    public function conversationStepLabel(ConversationMessage $step): string
    {
        return (string) __('offer::message.notify.title');
    }

    /** Tant que l'offre s'ouvre aux autres. */
    public function acceptsMessages(string $topic): bool
    {
        return $topic === Conversation::TOPIC_OFFER_MESSAGE && $this->offer !== null && ! $this->offer->trashed() && $this->offer->isViewableByOthers();
    }
}
