<?php

namespace Modules\Conversation\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferMessage;
use Tests\TestCase;

/**
 * Deux écritures au même instant (contrat 2026-12-08-conversations, critères de concurrence) : l'autre écriture est
 * glissée au milieu de la première, entre sa lecture et son insertion, comme le ferait une seconde requête.
 */
class ConversationConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private function exchange(): OfferMessage
    {
        $offer = Offer::factory()->create(['status' => 'published']);

        return OfferMessage::query()->create(['offer_id' => $offer->getKey(), 'user_id' => User::factory()->create()->getKey()]);
    }

    public function test_two_first_messages_at_once_on_one_subject_make_one_conversation(): void
    {
        Notification::fake();
        $exchange = $this->exchange();
        // L'autre requête a créé la conversation entre notre lecture et notre insertion : notre insertion est refusée par
        // l'index unique, et `createOrFirst` relit la sienne (une insertion glissée dans notre propre point de sauvegarde
        // serait annulée avec lui, d'où une ligne posée avant).
        $theirs = DB::table('conversations')->insertGetId([
            'uuid' => (string) Str::uuid(), 'topic' => Conversation::TOPIC_OFFER_MESSAGE, 'subject_type' => $exchange->getMorphClass(),
            'subject_id' => $exchange->getKey(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $conversation = app(ConversationService::class)->for($exchange, Conversation::TOPIC_OFFER_MESSAGE);
        app(MessageService::class)->send($conversation, $exchange->user, 'Bonjour');

        $this->assertSame($theirs, $conversation->getKey());
        $this->assertSame(1, Conversation::query()->count());
        $this->assertSame(1, $conversation->messages()->count());
        // Ses participants sont bien ceux de la conversation retrouvée.
        $this->assertSame(2, $conversation->participants()->count());
    }

    public function test_two_messages_sent_at_once_count_two_unread_for_the_reader(): void
    {
        Notification::fake();
        $exchange = $this->exchange();
        $visitor = $exchange->user;
        $owner = $exchange->offer->user;
        $conversation = app(ConversationService::class)->for($exchange, Conversation::TOPIC_OFFER_MESSAGE);
        $messageService = app(MessageService::class);
        $raced = false;
        // L'autre message part pendant l'insertion du premier.
        ConversationMessage::creating(function () use (&$raced, $messageService, $visitor): void {
            if ($raced) {
                return;
            }
            $raced = true;
            $messageService->send(Conversation::query()->sole(), $visitor, 'Encore libre ?');
        });

        $messageService->send($conversation, $visitor, 'Bonjour');

        $this->assertTrue($raced);
        $this->assertSame(2, $conversation->messages()->count());
        $this->assertSame(2, (int) $conversation->participants()->newPivotQuery()->where('user_id', $owner->getKey())->value('unread_count'));
        $this->artisan('conversations:recount', ['--dry-run' => true])->expectsOutputToContain('0 compteurs faux')->assertSuccessful();
    }
}
