<?php

namespace Modules\Offer\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Auth\Models\User;
use Modules\Conversation\Concerns\HasConversation;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;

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

    /** Tant que l'offre s'ouvre aux autres. */
    public function acceptsMessages(string $topic): bool
    {
        return $topic === Conversation::TOPIC_OFFER_MESSAGE && $this->offer !== null && ! $this->offer->trashed() && $this->offer->isViewableByOthers();
    }
}
