<?php

namespace Modules\Conversation\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;

/** @extends Factory<ConversationMessage> */
class ConversationMessageFactory extends Factory
{
    protected $model = ConversationMessage::class;

    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'user_id' => User::factory(),
            'type' => ConversationMessage::TYPE_MESSAGE,
            'body' => fake()->sentence(),
        ];
    }

    /** Une étape. */
    public function event(string $event, ?string $body = null, ?array $data = null): static
    {
        return $this->state(['type' => ConversationMessage::TYPE_EVENT, 'event' => $event, 'body' => $body, 'data' => $data]);
    }
}
