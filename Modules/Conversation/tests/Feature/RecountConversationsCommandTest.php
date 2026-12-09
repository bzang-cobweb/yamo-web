<?php

namespace Modules\Conversation\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferMessage;
use Tests\TestCase;

/** `conversations:recount` : les non lues recalculées (décision 2026-12-08-conversations-nettoyage). */
class RecountConversationsCommandTest extends TestCase
{
    use RefreshDatabase;

    private function unread(Conversation $conversation, User $user): int
    {
        return (int) $conversation->participants()->newPivotQuery()->where('user_id', $user->getKey())->value('unread_count');
    }

    public function test_it_puts_back_the_unread_counts_of_the_live_service_recipients_included(): void
    {
        Notification::fake();
        $offer = Offer::factory()->create(['status' => 'published']);
        $exchange = OfferMessage::query()->create(['offer_id' => $offer->getKey(), 'user_id' => User::factory()->create()->getKey()]);
        $visitor = $exchange->user;
        $owner = $offer->user;
        $conversation = app(ConversationService::class)->for($exchange, Conversation::TOPIC_OFFER_MESSAGE);
        $messageService = app(MessageService::class);

        $messageService->send($conversation, $visitor, 'Bonjour');
        $this->travel(1)->minutes();
        $messageService->markRead($conversation, $owner);
        $this->travel(1)->minutes();
        $messageService->send($conversation, $visitor, 'Encore libre ?');
        // Une étape du propriétaire pour le visiteur seul (le propriétaire a lu jusque-là), puis une du système pour tous.
        $this->travel(1)->minutes();
        $messageService->record($conversation, $owner, 'noted', recipients: [$visitor]);
        $this->travel(1)->minutes();
        $messageService->record($conversation, null, 'closed');
        $live = [$this->unread($conversation, $visitor), $this->unread($conversation, $owner)];
        $this->assertSame([2, 1], $live);

        // Des compteurs abîmés.
        $conversation->participants()->newPivotQuery()->update(['unread_count' => 9]);
        $this->artisan('conversations:recount', ['--dry-run' => true])->expectsOutputToContain('2 compteurs faux')->assertSuccessful();
        $this->assertSame(9, $this->unread($conversation, $owner));

        $this->artisan('conversations:recount')->expectsOutputToContain('2 compteurs corrigés')->assertSuccessful();
        $this->assertSame($live, [$this->unread($conversation, $visitor), $this->unread($conversation, $owner)]);
        $this->artisan('conversations:recount')->expectsOutputToContain('0 compteurs corrigés')->assertSuccessful();
    }
}
