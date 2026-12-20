<?php

namespace Modules\Subscription\Support;

use App\Filament\TeamMessages;
use Illuminate\Database\Eloquent\Builder;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Subscription\Models\UserSubscription;

/**
 * Les messages des abonnements, lus dans la conversation d'abonnement de leur cible (chantier 2026-12-08-conversations ;
 * avant, une notification par message, décision 2026-12-04-messages-abonnement) : chaque message garde l'abonnement dont
 * il parle et son côté (`data.subscription_id`, `data.from_team`). Un abonnement attend une réponse de l'équipe quand son
 * dernier message vient de son propriétaire (décision 2026-12-04-messages-sans-reponse).
 */
final class SubscriptionMessages
{
    /**
     * Les messages d'un abonnement, du plus ancien au plus récent.
     *
     * @return Builder<ConversationMessage>
     */
    public static function of(UserSubscription $subscription): Builder
    {
        return self::messages()
            ->where('data->subscription_id', (int) $subscription->getKey())
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * Les abonnements dont le dernier message vient du propriétaire : à répondre.
     *
     * @return list<int>
     */
    public static function awaitingReplyIds(): array
    {
        $latest = [];
        foreach (self::messages()->orderBy('created_at')->orderBy('id')->get(['id', 'data', 'created_at']) as $message) {
            $data = (array) $message->data;
            $latest[(int) ($data['subscription_id'] ?? 0)] = ($data['from_team'] ?? false) === true;
        }

        return array_values(array_keys(array_filter($latest, fn (bool $fromTeam, int $id): bool => $id > 0 && ! $fromTeam, ARRAY_FILTER_USE_BOTH)));
    }

    /** Son dernier message vient-il de son propriétaire ? */
    public static function isAwaitingReply(UserSubscription $subscription): bool
    {
        $last = self::of($subscription)->reorder()->latest('created_at')->latest('id')->first();

        return $last !== null && (((array) $last->data)['from_team'] ?? false) !== true;
    }

    /** Ses messages du propriétaire venus après la dernière réponse de l'équipe. */
    public static function pending(UserSubscription $subscription): int
    {
        return TeamMessages::pending(
            self::of($subscription)->get(['id', 'data', 'created_at']),
            fn (ConversationMessage $message): bool => (((array) $message->data)['from_team'] ?? false) === true,
            fn (ConversationMessage $message): bool => true,
        );
    }

    /** @return Builder<ConversationMessage> */
    private static function messages(): Builder
    {
        return ConversationMessage::query()
            ->where('type', ConversationMessage::TYPE_MESSAGE)
            ->whereHas('conversation', fn (Builder $conversation) => $conversation->where('topic', Conversation::TOPIC_SUBSCRIPTION));
    }
}
