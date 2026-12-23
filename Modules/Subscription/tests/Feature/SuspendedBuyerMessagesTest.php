<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Models\User;
use Modules\Auth\Services\SuspensionService;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Notifications\MessageReceived;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/** L'acheteur d'un abonnement est suspendu : qui lit les étapes et les réponses de l'équipe. */
class SuspendedBuyerMessagesTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    private User $buyer;

    private User $team;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
        $this->country = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        [$this->buyer, $this->team] = [User::factory()->create(['locale' => 'fr']), User::factory()->create()];
    }

    private function plan(string $type): Subscription
    {
        return Subscription::query()->where('type', $type)->first() ?? Subscription::factory()->create(['type' => $type, 'country_id' => $this->country->getKey(), 'months' => 1, 'price' => 5000]);
    }

    /** L'acheteur suspendu, l'équipe traite sa demande puis lui répond. */
    private function process(UserSubscription $pending, bool $accept): void
    {
        app(SuspensionService::class)->suspend($this->buyer, 'Motif', null);
        Notification::fake();
        $service = app(SubscriptionService::class);
        $accept ? $service->validate($pending->fresh(), $this->team) : $service->refuse($pending->fresh(), $this->team, 'Rien reçu');
        $service->message($pending->fresh(), $this->team, 'Bonjour', fromTeam: true);
    }

    private function unread(UserSubscription $subscription, User $user): int
    {
        return (int) $subscription->pack->conversation(Conversation::TOPIC_SUBSCRIPTION)->participants()->newPivotQuery()->where('user_id', $user->getKey())->value('unread_count');
    }

    public function test_an_active_administrator_of_the_partner_is_told_instead(): void
    {
        foreach ([true, false] as $accept) {
            $this->buyer = User::factory()->create(['locale' => 'fr']);
            $active = User::factory()->create(['locale' => 'fr']);
            $partner = Partner::factory()->for($this->country)->create(['status' => PartnerStatusEnum::PUBLISHED]);
            $partner->users()->attach([$this->buyer->getKey() => ['is_admin' => true], $active->getKey() => ['is_admin' => true]]);
            $pending = app(SubscriptionService::class)->request($partner, $this->plan('partner'), $this->buyer);

            $this->process($pending, $accept);

            Notification::assertSentToTimes($active, SubscriptionNotification::class, 1);
            Notification::assertSentToTimes($active, MessageReceived::class, 1);
            Notification::assertNothingSentTo($this->buyer);
            // La demande de l'autre administrateur, la décision et le message.
            $this->assertSame(3, $this->unread($pending, $active));
        }
    }

    public function test_a_suspended_member_alone_reads_it_in_the_thread_only(): void
    {
        foreach ([true, false] as $accept) {
            $this->buyer = User::factory()->create(['locale' => 'fr']);
            $pending = app(SubscriptionService::class)->buyPack((int) $this->buyer->getKey(), $this->plan('offer'), $this->buyer);

            $this->process($pending, $accept);

            Notification::assertNothingSentTo($this->buyer);
            $this->assertSame($accept ? SubscriptionStatusEnum::VALIDATED : SubscriptionStatusEnum::REFUSED, $pending->fresh()->status);
            $this->assertSame(2, $this->unread($pending, $this->buyer));
        }
    }

    public function test_the_buyer_stays_the_one_told_when_active(): void
    {
        $pending = app(SubscriptionService::class)->buyPack((int) $this->buyer->getKey(), $this->plan('offer'), $this->buyer);
        Notification::fake();
        app(SubscriptionService::class)->validate($pending, $this->team);
        app(SubscriptionService::class)->message($pending->fresh(), $this->team, 'Bonjour', fromTeam: true);

        Notification::assertSentToTimes($this->buyer, SubscriptionNotification::class, 1);
        Notification::assertSentToTimes($this->buyer, MessageReceived::class, 1);
    }
}
