<?php

namespace Modules\Subscription\Tests\Feature\Conversation;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Notifications\MessageReceived;
use Modules\Conversation\Services\ConversationService;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerNotifierService;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/** Les étapes et les messages d'un abonnement et d'un partenaire dans leur conversation (chantier 2026-12-08-conversations, étape 4). */
class SubscriptionConversationTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
    }

    private function unread(Conversation $conversation, int|string $userId): int
    {
        return (int) $conversation->participants()->newPivotQuery()->where('user_id', $userId)->value('unread_count');
    }

    public function test_a_paid_subscription_writes_its_steps_and_messages_in_the_offers_subscription_conversation(): void
    {
        $team = User::factory()->create();
        Setting::current()->update(['subscription_notify_user_id' => $team->getKey()]);
        $offer = Offer::factory()->create(['status' => 'published', 'country_id' => $this->cameroon->getKey()]);
        $owner = $offer->user;
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 6, 'price' => 25000]);
        $subscriptionService = app(SubscriptionService::class);

        $subscription = $subscriptionService->request($offer, $plan, $owner);
        $conversation = $offer->conversation(Conversation::TOPIC_SUBSCRIPTION);
        $this->assertNotNull($conversation);
        $requested = $conversation->messages()->sole();
        $this->assertSame(['requested', (int) $owner->getKey(), ['subscription_id' => (int) $subscription->getKey(), 'months' => 6]], [$requested->event, (int) $requested->user_id, $requested->data]);
        // Une non lue chez l'équipe seulement.
        $this->assertSame([1, 0], [$this->unread($conversation, $team->getKey()), $this->unread($conversation, $owner->getKey())]);

        $subscriptionService->message($subscription, $owner, 'Paiement envoyé.', fromTeam: false);
        $subscriptionService->validate($subscription->refresh(), $team);

        $this->assertSame([['requested', null], ['message', 'Paiement envoyé.'], ['validated', null]], $conversation->messages()->get()->map(fn (ConversationMessage $row): array => [$row->event ?? $row->type, $row->event === null ? $row->body : null])->all());
        $this->assertSame(1, $this->unread($conversation, $owner->getKey()));
    }

    public function test_a_free_subscription_validated_without_notice_writes_no_step(): void
    {
        $offer = Offer::factory()->create(['status' => 'published', 'country_id' => $this->cameroon->getKey()]);
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 3, 'price' => 0]);

        app(SubscriptionService::class)->request($offer, $plan, $offer->user);

        $this->assertSame(0, ConversationMessage::query()->count());
    }

    public function test_a_partners_messages_and_status_go_in_its_validation_conversation(): void
    {
        $partner = Partner::factory()->for($this->cameroon)->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $partner->users()->attach([$admin->getKey() => ['is_admin' => true], $member->getKey() => ['is_admin' => false]]);
        $partnerNotifierService = app(PartnerNotifierService::class);

        $partnerNotifierService->message($partner, $member, 'Le logo est prêt.');

        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        $this->assertSame('Le logo est prêt.', $conversation->messages()->sole()->body);
        // Une non lue chez le destinataire d'aujourd'hui seulement : un membre (les administrateurs d'abord).
        $this->assertSame([1, 0], [$this->unread($conversation, $admin->getKey()), $this->unread($conversation, $member->getKey())]);

        // Refusé au back-office : l'étape, une fois, avec son statut.
        $partner->update(['status' => PartnerStatusEnum::REJECTED]);
        $this->assertSame('rejected', $conversation->messages()->get()->last()->event);
        $this->assertSame(1, $conversation->messages()->where('event', 'rejected')->count());
    }

    public function test_a_partners_steps_from_the_app_and_the_team_are_recorded_once_without_the_new_alert(): void
    {
        $team = User::factory()->create();
        Setting::current()->update(['partner_notify_user_id' => $team->getKey()]);
        $partner = Partner::factory()->for($this->cameroon)->create();
        $admin = User::factory()->create();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partnerNotifierService = app(PartnerNotifierService::class);

        $partnerNotifierService->submitted($partner, $admin->getKey(), created: false, changes: [['field' => 'name', 'old' => 'A', 'new' => 'B']]);
        $partnerNotifierService->edited($partner, $team->getKey(), created: false);
        $newcomer = User::factory()->create();
        $partner->users()->attach($newcomer->getKey(), ['is_admin' => false]);
        $partnerNotifierService->memberJoined($partner, $newcomer, $admin->getKey());
        $partnerNotifierService->message($partner, $admin, 'Bienvenue.');

        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        $this->assertSame(['submitted_updated', 'team_updated', 'member_joined', null], $conversation->messages()->pluck('event')->all());
        $this->assertSame(['changes' => [['field' => 'name', 'old' => 'A', 'new' => 'B']]], $conversation->messages()->first()->data);
        // Le message prévient le destinataire d'aujourd'hui seul (un membre, pas l'auteur) ; les étapes gardent leurs alertes.
        Notification::assertNotSentTo($admin, MessageReceived::class);
        Notification::assertSentToTimes($newcomer, MessageReceived::class, 1);
    }

    public function test_resetting_partners_empties_their_validation_conversations_and_keeps_their_subscription_ones(): void
    {
        $partner = Partner::factory()->for($this->cameroon)->create();
        $admin = User::factory()->create();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        app(PartnerNotifierService::class)->message($partner, $admin, 'Bonjour.');
        app(ConversationService::class)->for($partner, Conversation::TOPIC_SUBSCRIPTION);

        $this->artisan('partner:reset', ['--force' => true])->assertSuccessful();
        $this->artisan('partner:reset', ['--force' => true])->assertSuccessful();

        // Celle d'abonnement gardée ; celle de validation rouverte par son statut seul (`startThread`), une fois.
        $this->assertEqualsCanonicalizing([Conversation::TOPIC_SUBSCRIPTION, Conversation::TOPIC_VALIDATION], Conversation::query()->pluck('topic')->all());
        $this->assertSame([$partner->status->value], $partner->conversation(Conversation::TOPIC_VALIDATION)->messages()->pluck('event')->all());
    }
}
