<?php

namespace Modules\Partner\Tests\Feature\Conversation;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Location\Models\Country;
use Modules\Offer\Models\Offer;
use Modules\Partner\Models\Partner;
use Tests\TestCase;

/** Les participants d'un partenaire et d'une offre (chantier 2026-12-08-conversations, étape 3). */
class SubjectParticipantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_partner_has_a_validation_and_a_subscription_conversation_with_their_own_participants(): void
    {
        $partner = Partner::factory()->for(Country::factory()->create(['code' => 'CM']))->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $partner->users()->attach([$admin->getKey() => ['is_admin' => true], $member->getKey() => ['is_admin' => false]]);
        $partnersTeam = User::factory()->create();
        $subscriptionsTeam = User::factory()->create();
        Setting::current()->update(['partner_notify_user_id' => $partnersTeam->getKey(), 'subscription_notify_user_id' => $subscriptionsTeam->getKey()]);

        $this->assertSame([(int) $admin->getKey() => 'admin', (int) $member->getKey() => 'member', (int) $partnersTeam->getKey() => 'team'], $partner->conversationParticipants(Conversation::TOPIC_VALIDATION));
        // L'abonnement : ses administrateurs, le compte des abonnements, et ses simples membres, qui le lisent.
        $this->assertSame([(int) $admin->getKey() => 'owner', (int) $subscriptionsTeam->getKey() => 'team', (int) $member->getKey() => 'member'], $partner->conversationParticipants(Conversation::TOPIC_SUBSCRIPTION));

        // Deux conversations pour un même partenaire, une par sorte.
        $conversationService = app(ConversationService::class);
        $validation = $conversationService->for($partner, Conversation::TOPIC_VALIDATION);
        $subscription = $conversationService->for($partner, Conversation::TOPIC_SUBSCRIPTION);
        $this->assertFalse($validation->is($subscription));
        $this->assertSame(2, $partner->conversations()->count());
        $this->assertTrue($partner->acceptsMessages(Conversation::TOPIC_VALIDATION));

        // À la corbeille : ses conversations restent ; on n'y écrit plus.
        $partner->delete();
        $this->assertSame(2, Conversation::query()->count());
        $this->assertFalse($partner->acceptsMessages(Conversation::TOPIC_VALIDATION));
    }

    public function test_an_offers_subscription_conversation_has_its_owner_and_the_subscriptions_team(): void
    {
        $offer = Offer::factory()->create();
        $team = User::factory()->create();
        Setting::current()->update(['subscription_notify_user_id' => $team->getKey()]);

        $this->assertSame([(int) $offer->user_id => 'owner', (int) $team->getKey() => 'team'], $offer->conversationParticipants(Conversation::TOPIC_SUBSCRIPTION));
        $this->assertSame([], $offer->conversationParticipants(Conversation::TOPIC_BOOKING));
        $this->assertTrue($offer->acceptsMessages(Conversation::TOPIC_SUBSCRIPTION));
        $this->assertFalse($offer->acceptsMessages(Conversation::TOPIC_VALIDATION));
    }
}
