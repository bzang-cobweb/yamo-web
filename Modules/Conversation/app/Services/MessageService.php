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
    /**
     * @param  iterable<User>|null  $recipients  ceux qui ont une non lue et l'alerte : les destinataires d'aujourd'hui
     *                                           (amendement D) ; `null` : tous les autres participants
     * @param  bool  $alert  `false` : pas d'alerte (une démonstration, une reprise)
     * @param  iterable<User>|null  $alerted  parmi eux, ceux qui ont aussi l'alerte ; `null` : tous
     * @param  array<string, mixed>|null  $data  des détails gardés avec le message (l'abonnement dont il parle)
     */
    public function send(Conversation $conversation, User $author, string $body, ?iterable $recipients = null, bool $alert = true, ?array $data = null, ?iterable $alerted = null): ConversationMessage
    {
        $body = trim($body);
        if ($body === '') {
            throw ValidationException::withMessages(['body' => __('conversation::message.empty')]);
        }

        $ids = $this->ids($recipients);
        $message = $this->write($conversation, $author, [
            'type' => ConversationMessage::TYPE_MESSAGE,
            'body' => $body,
            'data' => $data,
        ], $ids);

        // Après la transaction : jamais d'alerte pour un message annulé.
        if ($alert) {
            $alertedIds = $this->ids($alerted);
            $conversation->participants()->whereKeyNot($author->getKey())
                ->when($ids !== null, fn ($query) => $query->whereKey($ids))
                ->when($alertedIds !== null, fn ($query) => $query->whereKey($alertedIds))
                ->get()
                ->each(fn (User $recipient) => $recipient->notify(new MessageReceived($message)));
        }

        return $message;
    }

    /**
     * Une étape (« Acceptée », « Modifiée », un statut de partenaire…), avec son mot et ses détails à son moment.
     *
     * @param  array<string, mixed>|null  $data
     * @param  iterable<User>|null  $recipients  ceux qui ont une non lue ; `null` : tous les autres participants
     */
    public function record(Conversation $conversation, ?User $actor, string $event, ?string $body = null, ?array $data = null, ?iterable $recipients = null): ConversationMessage
    {
        $body = $body === null ? null : (trim($body) === '' ? null : trim($body));

        return $this->write($conversation, $actor, [
            'type' => ConversationMessage::TYPE_EVENT,
            'event' => $event,
            'body' => $body,
            'data' => $data,
        ], $this->ids($recipients));
    }

    /** Ouvrir la conversation : tout est lu. */
    public function markRead(Conversation $conversation, User $reader): void
    {
        $conversation->participants()->newPivotQuery()
            ->where('user_id', $reader->getKey())
            ->update(['last_read_at' => now(), 'unread_count' => 0]);
    }

    /**
     * Lue au back-office, par n'importe quel membre de l'équipe : tout est lu pour le compte de l'équipe (rôle `team`), et
     * les messages du membre passent à « lu » dans son fil (décision 2026-12-22-lu-par-l-equipe).
     */
    public function markReadByTeam(Conversation $conversation): void
    {
        $conversation->participants()->newPivotQuery()
            ->where('role', 'team')
            ->update(['last_read_at' => now(), 'unread_count' => 0]);
    }

    /**
     * @param  iterable<User>|null  $recipients
     * @return list<int>|null
     */
    private function ids(?iterable $recipients): ?array
    {
        if ($recipients === null) {
            return null;
        }
        $ids = [];
        foreach ($recipients as $recipient) {
            $ids[] = (int) $recipient->getKey();
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>|null  $recipients
     */
    private function write(Conversation $conversation, ?User $author, array $attributes, ?array $recipients = null): ConversationMessage
    {
        return DB::transaction(function () use ($conversation, $author, $attributes, $recipients): ConversationMessage {
            // Les destinataires, gardés pour `conversations:recount` ; vides : tous les autres.
            $message = $conversation->messages()->create([...$attributes, 'user_id' => $author?->getKey(), 'recipients' => $recipients]);
            /** @var Carbon $at */
            $at = $message->created_at;

            Conversation::query()->whereKey($conversation->getKey())->update(['last_message_at' => $at]);
            $conversation->last_message_at = $at;

            // Les non lues des autres : +1 atomique, deux envois simultanés comptent deux.
            $others = $conversation->participants()->newPivotQuery();
            if ($author !== null) {
                $others->where('user_id', '!=', $author->getKey());
            }
            // Seulement les destinataires d'aujourd'hui, s'ils sont donnés (amendement D).
            if ($recipients !== null) {
                $others->whereIn('user_id', $recipients);
            }
            if ($recipients !== []) {
                $others->increment('unread_count');
            }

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
