<?php

namespace Modules\Conversation\Lists;

use Bza\Form\Support\Field;
use Bza\Form\Support\Listing;
use Bza\Form\Support\ListItem;
use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Conversation\Contracts\Conversable;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;

/**
 * L'onglet « Messages » (chantier 2026-12-08-conversations, décision 2026-12-08-onglets-messages-notifications) : une
 * carte par conversation du lecteur, la plus active en tête ; l'autre partie ou le sujet, sa dernière ligne, ses non
 * lues ; elle ouvre `/conversations/{uuid}`. Filtre par sorte : demandes, messages sur une offre, abonnements, validation.
 */
class ConversationListing extends Listing
{
    public const TOPIC = 'topic';

    /** @var array<string, Closure(Builder<Conversation>, string): void> les filtres cachés des modules (`offer` : ses demandes et messages) */
    private static array $hidden = [];

    /**
     * Un filtre caché, posé par un lien (« Messages » de la page d'une offre) : son module dit quelles conversations il garde.
     *
     * @param  Closure(Builder<Conversation>, string): void  $apply
     */
    public static function filterUsing(string $name, Closure $apply): void
    {
        self::$hidden[$name] = $apply;
    }

    public static function name(): string
    {
        return 'conversations';
    }

    public function canBeViewedBy(?Authenticatable $user): bool
    {
        return $user instanceof User;
    }

    public function title(): string
    {
        return (string) __('conversation::list.title');
    }

    public function emptyText(): string
    {
        return (string) __('conversation::list.empty');
    }

    /** @return list<Field> */
    public function filters(): array
    {
        return [
            Field::chips(self::TOPIC)
                ->label((string) __('conversation::list.topic'))
                ->options(collect([Conversation::TOPIC_BOOKING, Conversation::TOPIC_OFFER_MESSAGE, Conversation::TOPIC_SUBSCRIPTION, Conversation::TOPIC_VALIDATION])
                    ->mapWithKeys(fn (string $topic): array => [$topic => (string) __('conversation::list.topics.'.$topic)])
                    ->all()),
            ...array_map(fn (string $name): Field => Field::hidden($name), array_keys(self::$hidden)),
        ];
    }

    /**
     * Ses conversations, avec ses non lues ; seulement celles qui ont une ligne.
     *
     * @return Builder<Conversation>
     */
    public function query(): Builder
    {
        return Conversation::query()
            ->join('conversation_participants as reader', fn ($join) => $join->on('reader.conversation_id', '=', 'conversations.id')
                ->where('reader.user_id', (int) $this->user?->getAuthIdentifier()))
            ->select(['conversations.*', 'reader.unread_count as reader_unread'])
            ->whereNotNull('conversations.last_message_at')
            ->orderByDesc('conversations.last_message_at')
            ->orderByDesc('conversations.id');
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        $topics = array_values(array_filter(array_map('strval', (array) ($filters[self::TOPIC] ?? [])), fn (string $topic): bool => $topic !== ''));
        if ($topics !== []) {
            $query->whereIn('conversations.topic', $topics);
        }
        foreach (self::$hidden as $name => $apply) {
            if (isset($filters[$name]) && is_scalar($filters[$name]) && (string) $filters[$name] !== '') {
                $apply($query, (string) $filters[$name]);
            }
        }
    }

    public function item(Model $record): ListItem
    {
        /** @var Conversation $record */
        $reader = $this->user instanceof User ? $this->user : null;
        $subject = $record->subject;
        $card = $subject instanceof Conversable && $reader !== null ? $subject->conversationCard($record->topic, $reader) : ['title' => '', 'subtitle' => null, 'image' => null];
        /** @var ConversationMessage|null $last */
        $last = $record->messages()->reorder()->latest('created_at')->latest('id')->first();
        // Sa dernière ligne : le message, ou l'étape (« Demande de séjour acceptée »).
        $quote = $last === null ? null : ($last->isEvent() && $subject instanceof Conversable ? $subject->conversationStepLabel($last) : (string) $last->body);

        return ListItem::make($record->uuid, $card['title'], $card['subtitle'])
            ->image($card['image'])
            ->quote($quote === null ? null : Str::of($quote)->before("\n")->squish()->value())
            ->date($record->last_message_at?->toIso8601String())
            ->unreadCount((int) $record->getAttribute('reader_unread'))
            ->link($record->appLink());
    }
}
