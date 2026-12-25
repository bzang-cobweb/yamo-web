<?php

namespace Modules\Conversation\Tests\Feature;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Notifications\MessageReceived;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;
use Tests\TestCase;

/** Créer, écrire, lire une conversation (chantier 2026-12-08-conversations, étape 2). */
class MessageServiceTest extends TestCase
{
    use RefreshDatabase;

    private function exchange(): OfferQuestion
    {
        $offer = Offer::factory()->create(['status' => 'published']);

        return OfferQuestion::query()->create(['offer_id' => $offer->getKey(), 'user_id' => User::factory()->create()->getKey()]);
    }

    private function unread(Conversation $conversation, User $user): int
    {
        return (int) $conversation->participants()->newPivotQuery()->where('user_id', $user->getKey())->value('unread_count');
    }

    public function test_a_subject_gets_one_conversation_per_topic_with_its_participants(): void
    {
        $exchange = $this->exchange();
        $conversationService = app(ConversationService::class);

        $first = $conversationService->for($exchange, Conversation::TOPIC_QUESTION);
        $again = $conversationService->for($exchange, Conversation::TOPIC_QUESTION);

        $this->assertTrue($first->is($again));
        $this->assertSame(1, Conversation::query()->count());
        $this->assertEqualsCanonicalizing(['member', 'owner'], $first->participants()->pluck('role')->all());
        $this->assertTrue($exchange->conversation(Conversation::TOPIC_QUESTION)->is($first));
    }

    public function test_finding_a_conversation_again_writes_nothing_but_a_missing_or_changed_participant(): void
    {
        // Décision 2026-12-25-ouvrir-un-fil-n-ecrit-rien : deux ouvertures au même instant se refusaient l'une l'autre.
        $exchange = $this->exchange();
        $conversationService = app(ConversationService::class);
        $conversation = $conversationService->for($exchange, Conversation::TOPIC_QUESTION);
        $visitor = $conversation->participants()->newPivotQuery()->where('user_id', $exchange->user_id);
        $owner = $conversation->participants()->newPivotQuery()->where('user_id', $exchange->offer->user_id);
        $visitor->clone()->update(['unread_count' => 3]);

        $writes = [];
        DB::listen(function (QueryExecuted $query) use (&$writes): void {
            if (str_contains($query->sql, 'conversation_participants') && ! str_starts_with($query->sql, 'select')) {
                $writes[] = $query->sql;
            }
        });
        $conversationService->for($exchange, Conversation::TOPIC_QUESTION);
        $this->assertSame([], $writes);

        // Un rôle changé, un participant manquant : rétablis, sans toucher aux non lues de l'autre.
        $visitor->clone()->update(['role' => 'admin']);
        $owner->clone()->delete();
        $conversationService->for($exchange, Conversation::TOPIC_QUESTION);
        $this->assertSame(['member', 'owner'], [$visitor->clone()->value('role'), $owner->clone()->value('role')]);
        $this->assertSame(3, (int) $visitor->clone()->value('unread_count'));
    }

    public function test_sending_writes_one_row_counts_unread_for_the_others_and_alerts_them_without_a_notification_row(): void
    {
        Notification::fake();
        $exchange = $this->exchange();
        $visitor = $exchange->user;
        $owner = $exchange->offer->user;
        $conversation = app(ConversationService::class)->for($exchange, Conversation::TOPIC_QUESTION);
        $messageService = app(MessageService::class);

        $messageService->send($conversation, $visitor, '  Bonjour, encore libre ?  ');
        $messageService->send($conversation, $visitor, 'Pour trois nuits.');

        $this->assertSame(['Bonjour, encore libre ?', 'Pour trois nuits.'], $conversation->messages()->pluck('body')->all());
        $this->assertSame([2, 0], [$this->unread($conversation, $owner), $this->unread($conversation, $visitor)]);
        $this->assertNotNull($conversation->fresh()->last_message_at);
        Notification::assertSentTo($owner, MessageReceived::class);
        Notification::assertNotSentTo($visitor, MessageReceived::class);
        // E-mail ou SMS seulement : plus de canal `database`, la table `notifications` n'existe plus (contrat
        // 2026-12-09-sans-notifications).
        $this->assertNotContains('database', (new MessageReceived($conversation->messages()->first()))->via($owner));
        $this->assertFalse(Schema::hasTable('notifications'));

        // Il répond : ses non lues à zéro, celles du visiteur à un.
        $messageService->send($conversation, $owner, 'Oui.');
        $this->assertSame([0, 1], [$this->unread($conversation, $owner), $this->unread($conversation, $visitor)]);

        // Ouvrir : tout est lu.
        $messageService->markRead($conversation, $visitor);
        $this->assertSame(0, $this->unread($conversation, $visitor));
    }

    public function test_finding_the_conversation_again_keeps_each_participants_reading(): void
    {
        $exchange = $this->exchange();
        $conversationService = app(ConversationService::class);
        $conversation = $conversationService->for($exchange, Conversation::TOPIC_QUESTION);
        app(MessageService::class)->send($conversation, $exchange->user, 'Bonjour.');

        $conversationService->for($exchange, Conversation::TOPIC_QUESTION);

        $this->assertSame(1, $this->unread($conversation, $exchange->offer->user));
        $this->assertNotNull($conversation->participants()->newPivotQuery()->where('user_id', $exchange->user_id)->value('last_read_at'));
    }

    public function test_an_event_is_written_once_with_its_word_and_details(): void
    {
        $exchange = $this->exchange();
        $conversation = app(ConversationService::class)->for($exchange, Conversation::TOPIC_QUESTION);

        $event = app(MessageService::class)->record($conversation, $exchange->offer->user, 'accepted', 'À bientôt !', ['guests' => 2]);

        $this->assertSame([true, 'accepted', 'À bientôt !', ['guests' => 2]], [$event->isEvent(), $event->event, $event->body, $event->data]);
        $this->assertSame(1, $this->unread($conversation, $exchange->user));
    }

    public function test_an_empty_message_is_refused(): void
    {
        $exchange = $this->exchange();
        $conversation = app(ConversationService::class)->for($exchange, Conversation::TOPIC_QUESTION);

        $this->expectException(ValidationException::class);
        app(MessageService::class)->send($conversation, $exchange->user, '   ');
    }

    public function test_only_participants_read_and_write_while_the_subject_accepts_messages(): void
    {
        $exchange = $this->exchange();
        $conversation = app(ConversationService::class)->for($exchange, Conversation::TOPIC_QUESTION);
        $stranger = User::factory()->create();

        $this->assertTrue(Gate::forUser($exchange->user)->allows('view', $conversation));
        $this->assertTrue(Gate::forUser($exchange->user)->allows('write', $conversation));
        $this->assertTrue(Gate::forUser($stranger)->inspect('view', $conversation)->status() === 404);

        // L'offre retirée : on la lit encore, on n'y écrit plus.
        $exchange->offer->update(['status' => 'draft']);
        $conversation->refresh();
        $this->assertTrue(Gate::forUser($exchange->user)->allows('view', $conversation));
        $this->assertFalse(Gate::forUser($exchange->user)->allows('write', $conversation));
    }

    public function test_the_alert_is_queued_with_spaced_retries(): void
    {
        Queue::fake();
        $exchange = $this->exchange();
        $conversation = app(ConversationService::class)->for($exchange, Conversation::TOPIC_QUESTION);

        app(MessageService::class)->send($conversation, $exchange->user, 'Bonjour');

        // Un essai, puis trois relances à 1, 5 et 15 minutes (décision 2026-12-09-alerte-message-relances), quel que soit
        // le `--tries` du worker.
        Queue::assertPushed(SendQueuedNotifications::class, fn (SendQueuedNotifications $job): bool => $job->notification instanceof MessageReceived
            && $job->tries === 4
            && $job->backoff() === [60, 300, 900]);
    }
}
