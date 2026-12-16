<?php

namespace Modules\Conversation\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Models\Booking;

/** @extends Factory<Conversation> */
class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    public function definition(): array
    {
        return [
            'topic' => Conversation::TOPIC_BOOKING,
            'subject_type' => Conversation::typeOf(Booking::class),
            'subject_id' => Booking::factory(),
        ];
    }
}
