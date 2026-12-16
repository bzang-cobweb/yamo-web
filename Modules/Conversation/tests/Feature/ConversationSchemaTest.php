<?php

namespace Modules\Conversation\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Services\ConversationService;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;
use Tests\TestCase;

/** Le schéma des conversations (chantier 2026-12-08-conversations, étape 1). */
class ConversationSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_conversation_has_a_uuid_its_participants_and_its_messages_and_events(): void
    {
        $booking = Booking::factory()->create();
        $conversation = Conversation::factory()->create(['subject_type' => Conversation::typeOf(Booking::class), 'subject_id' => $booking->getKey()]);
        $conversation->participants()->attach([$booking->user_id => ['role' => 'member'], $booking->offer->user_id => ['role' => 'owner']]);
        ConversationMessage::factory()->for($conversation)->event('accepted', 'À bientôt !')->create(['user_id' => $booking->offer->user_id]);
        ConversationMessage::factory()->for($conversation)->create(['user_id' => $booking->user_id, 'body' => 'Merci.']);

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $conversation->uuid);
        $this->assertSame('/conversations/'.$conversation->uuid, $conversation->appLink());
        $this->assertTrue($conversation->subject->is($booking));
        $this->assertSame(['member', 'owner'], $conversation->participants()->orderBy('role')->pluck('role')->all());
        $this->assertSame([[true, 'À bientôt !'], [false, 'Merci.']], $conversation->messages->map(fn (ConversationMessage $message): array => [$message->isEvent(), $message->body])->all());
    }

    public function test_a_subject_is_stored_by_its_short_type_and_resolved_back(): void
    {
        $booking = Booking::factory()->create();
        $conversation = app(ConversationService::class)->for($booking, Conversation::TOPIC_BOOKING);

        // Son type court, pas le nom de sa classe (décision 2026-12-16-types-des-conversations).
        $this->assertSame('booking', $conversation->fresh()->subject_type);
        $this->assertTrue($booking->conversations()->sole()->is($conversation));
        $this->assertTrue($conversation->fresh()->subject->is($booking));
        // Au chargement groupé aussi.
        $this->assertTrue(Conversation::query()->with('subject')->whereKey($conversation->getKey())->sole()->subject->is($booking));
        // Les autres tables morph gardent la classe : la morph map globale n'est pas touchée.
        $this->assertSame(Booking::class, $booking->getMorphClass());
    }

    public function test_one_conversation_per_topic_and_subject(): void
    {
        $booking = Booking::factory()->create();
        Conversation::factory()->create(['subject_type' => Conversation::typeOf(Booking::class), 'subject_id' => $booking->getKey()]);

        $this->expectException(QueryException::class);
        Conversation::factory()->create(['subject_type' => Conversation::typeOf(Booking::class), 'subject_id' => $booking->getKey()]);
    }

    public function test_an_offer_question_is_one_per_offer_and_visitor_and_names_its_participants(): void
    {
        $offer = Offer::factory()->create(['status' => 'published']);
        $visitor = User::factory()->create();
        $exchange = OfferQuestion::query()->create(['offer_id' => $offer->getKey(), 'user_id' => $visitor->getKey()]);

        $this->assertSame([(int) $visitor->getKey() => 'member', (int) $offer->user_id => 'owner'], $exchange->conversationParticipants(Conversation::TOPIC_QUESTION));
        $this->assertNull($exchange->conversation(Conversation::TOPIC_QUESTION));

        $this->expectException(QueryException::class);
        OfferQuestion::query()->create(['offer_id' => $offer->getKey(), 'user_id' => $visitor->getKey()]);
    }
}
