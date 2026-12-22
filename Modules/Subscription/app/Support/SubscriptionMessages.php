<?php

namespace Modules\Subscription\Support;

use App\Filament\TeamMessages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Subscription\Models\SubscriptionPack;

/**
 * Les messages d'un pack avec l'équipe, lus dans sa conversation d'abonnement (chantier 2026-12-08-conversations) : une
 * seule par pack, quel que soit le nombre de ses abonnements (contrat 2026-12-22-page-packs-back-office). Chaque message
 * garde l'abonnement dont il parle et son côté (`data.subscription_id`, `data.from_team`).
 */
final class SubscriptionMessages
{
    /** Les messages du pack que l'équipe n'a pas lus (décision 2026-12-22-messages-non-lus-par-l-equipe). */
    public static function unread(SubscriptionPack $pack): int
    {
        $conversation = $pack->conversation(Conversation::TOPIC_SUBSCRIPTION);

        return $conversation === null ? 0 : TeamMessages::unread(
            $conversation->messages()->where('type', ConversationMessage::TYPE_MESSAGE)->get(['id', 'data', 'created_at']),
            fn (ConversationMessage $message): bool => self::isFromTeam($message),
            fn (ConversationMessage $message): bool => true,
            TeamMessages::readAt($conversation),
        );
    }

    /**
     * Les packs qui ont des messages non lus par l'équipe.
     *
     * @return list<int>
     */
    public static function unreadPackIds(): array
    {
        // Ceux venus après sa dernière lecture ; une réponse de l'équipe, venue après eux, y est aussi.
        return self::endingWithOwner(self::messages()->whereNotExists(fn ($query) => $query->select(DB::raw(1))
            ->from('conversation_participants')
            ->whereColumn('conversation_participants.conversation_id', 'conversation_messages.conversation_id')
            ->where('conversation_participants.role', 'team')
            ->whereColumn('conversation_participants.last_read_at', '>=', 'conversation_messages.created_at')));
    }

    /**
     * Les packs dont le dernier message, lu ou non, vient de leur détenteur : sans réponse (décision
     * 2026-12-04-messages-sans-reponse).
     *
     * @return list<int>
     */
    public static function unansweredPackIds(): array
    {
        return self::endingWithOwner(self::messages());
    }

    public static function isFromTeam(ConversationMessage $message): bool
    {
        return (((array) $message->data)['from_team'] ?? false) === true;
    }

    /**
     * Les packs dont le dernier de ces messages ne vient pas de l'équipe.
     *
     * @param  Builder<ConversationMessage>  $messages
     * @return list<int>
     */
    private static function endingWithOwner(Builder $messages): array
    {
        $waiting = [];
        foreach ($messages->orderBy('created_at')->orderBy('id')->get(['id', 'conversation_id', 'data', 'created_at']) as $message) {
            $waiting[(int) $message->conversation_id] = ! self::isFromTeam($message);
        }

        return Conversation::query()->whereKey(array_keys(array_filter($waiting)))->pluck('subject_id')->map(fn (mixed $id): int => (int) $id)->values()->all();
    }

    /** @return Builder<ConversationMessage> */
    private static function messages(): Builder
    {
        return ConversationMessage::query()
            ->where('type', ConversationMessage::TYPE_MESSAGE)
            ->whereHas('conversation', fn (Builder $conversation) => $conversation
                ->where('topic', Conversation::TOPIC_SUBSCRIPTION)
                ->where('subject_type', Conversation::typeOf(SubscriptionPack::class)));
    }
}
