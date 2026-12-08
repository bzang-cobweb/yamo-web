<?php

namespace Modules\Conversation\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Notifications\MessageReceived;

/**
 * Écrire dans une conversation (chantier 2026-12-08-conversations) : un message ou une étape, une seule ligne pour tous ;
 * sa date de dernière activité ; les non lues des autres, en +1 atomique ; l'auteur a lu. Un message prévient les autres
 * par e-mail ou SMS (`MessageReceived`, sans ligne dans `notifications`) ; une étape garde son alerte à elle.
 */
final class MessageService
{
    public function send(Conversation $conversation, User $author, string $body): ConversationMessage
    {
        $body = trim($body);
        if ($body === '') {
            throw ValidationException::withMessages(['body' => __('conversation::message.empty')]);
        }

        $message = $this->write($conversation, $author, [
            'type' => ConversationMessage::TYPE_MESSAGE,
            'body' => $body,
        ]);

        // Après la transaction : jamais d'alerte pour un message annulé.
        $conversation->participants()->whereKeyNot($author->getKey())->get()
            ->each(fn (User $recipient) => $recipient->notify(new MessageReceived($message)));

        return $message;
    }

    /**
     * Une étape (« Acceptée », « Modifiée », un statut de partenaire…), avec son mot et ses détails à son moment.
     *
     * @param  array<string, mixed>|null  $data
     */
    public function record(Conversation $conversation, ?User $actor, string $event, ?string $body = null, ?array $data = null): ConversationMessage
    {
        $body = $body === null ? null : (trim($body) === '' ? null : trim($body));

        return $this->write($conversation, $actor, [
            'type' => ConversationMessage::TYPE_EVENT,
            'event' => $event,
            'body' => $body,
            'data' => $data,
        ]);
    }

    /** Ouvrir la conversation : tout est lu. */
    public function markRead(Conversation $conversation, User $reader): void
    {
        $conversation->participants()->newPivotQuery()
            ->where('user_id', $reader->getKey())
            ->update(['last_read_at' => now(), 'unread_count' => 0]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function write(Conversation $conversation, ?User $author, array $attributes): ConversationMessage
    {
        return DB::transaction(function () use ($conversation, $author, $attributes): ConversationMessage {
            $message = $conversation->messages()->create([...$attributes, 'user_id' => $author?->getKey()]);
            /** @var Carbon $at */
            $at = $message->created_at;

            Conversation::query()->whereKey($conversation->getKey())->update(['last_message_at' => $at]);
            $conversation->last_message_at = $at;

            // Les non lues des autres : +1 atomique, deux envois simultanés comptent deux.
            $others = $conversation->participants()->newPivotQuery();
            if ($author !== null) {
                $others->where('user_id', '!=', $author->getKey());
            }
            $others->increment('unread_count');

            // L'auteur a lu jusqu'à ce qu'il écrit.
            if ($author !== null) {
                $conversation->participants()->newPivotQuery()
                    ->where('user_id', $author->getKey())
                    ->update(['last_read_at' => $at, 'unread_count' => 0]);
            }

            return $message;
        });
    }
}
