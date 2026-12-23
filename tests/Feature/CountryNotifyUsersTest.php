<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\MemberMeasureService;
use Modules\Auth\Services\MemberReportThreadService;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Notifications\MessageReceived;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerNotifierService;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/** Dans chaque fil avec l'équipe, le compte prévenu est celui du pays (décision 2026-12-23-comptes-prevenus-par-pays). */
class CountryNotifyUsersTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    private Country $gabon;

    private User $default;

    private User $local;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->gabon = Country::factory()->create(['code' => 'GA', 'currency' => 'XAF']);
        [$this->default, $this->local, $this->member] = User::factory()->count(3)->create(['locale' => 'fr'])->all();
        $row = [['country_id' => $this->cameroon->getKey(), 'user_id' => $this->local->getKey()]];
        Setting::current()->update([
            'subscription_notify_user_id' => $this->default->getKey(), 'country_subscription_notify_users' => $row,
            'partner_notify_user_id' => $this->default->getKey(), 'country_partner_notify_users' => $row,
        ]);
    }

    /** `$told` est averti et participe au fil ; l'autre compte de l'équipe, non. */
    private function assertTold(User $told, string $notification, ?Conversation $conversation): void
    {
        $other = $told->is($this->local) ? $this->default : $this->local;
        Notification::assertSentTo($told, $notification);
        Notification::assertNotSentTo($other, $notification);
        $team = $conversation?->participants()->wherePivot('role', 'team')->pluck('users.id')->all();
        $this->assertEquals([$told->getKey()], $team);
        Notification::fake();
    }

    public function test_a_partner_and_a_pack_tell_the_account_of_their_country(): void
    {
        foreach ([[$this->cameroon, $this->local], [$this->gabon, $this->default]] as [$country, $told]) {
            $partner = Partner::factory()->for($country)->create();
            $partner->users()->attach($this->member, ['is_admin' => true]);
            app(PartnerNotifierService::class)->message($partner, $this->member, 'Bonjour');
            $this->assertTold($told, MessageReceived::class, $partner->conversation(Conversation::TOPIC_VALIDATION));

            $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $country->getKey(), 'months' => 1, 'price' => 5000, 'max_items' => 5]);
            $pack = SubscriptionPack::query()->create(['type' => 'offer', 'name' => 'Maisons', 'user_id' => $this->member->getKey(), 'country_id' => $country->getKey(), 'max_items' => 5, 'subscription_id' => $plan->getKey()]);
            $request = app(SubscriptionService::class)->request($pack, $plan, $this->member);
            $this->assertTold($told, SubscriptionNotification::class, $pack->conversation(Conversation::TOPIC_SUBSCRIPTION));
            app(SubscriptionService::class)->message($request->fresh(), $this->member, 'Payé', false);
            $this->assertTold($told, MessageReceived::class, $pack->conversation(Conversation::TOPIC_SUBSCRIPTION));
        }
    }

    public function test_a_report_and_a_measure_tell_the_account_of_the_offer_or_else_of_the_member(): void
    {
        $threads = app(MemberReportThreadService::class);
        // Une annonce du Cameroun, d'un membre du Gabon : le Cameroun, même l'annonce supprimée ensuite.
        $host = User::factory()->create(['country_id' => $this->gabon->getKey()]);
        $offer = Offer::factory()->for($host, 'user')->create(['country_id' => $this->cameroon->getKey()]);
        $report = MemberReport::query()->create(['reporter_id' => $this->member->getKey(), 'reported_id' => $host->getKey(), 'offer_id' => $offer->getKey(), 'reason' => 'fraud', 'message' => 'Arnaque.']);
        $threads->start($report);
        $this->assertTold($this->local, MessageReceived::class, $report->conversation(MemberReport::TOPIC));
        $offer->delete();
        $threads->write($report->fresh(), $this->member, 'Encore.');
        $this->assertTold($this->local, MessageReceived::class, $report->conversation(MemberReport::TOPIC));

        // Un membre : son pays.
        $report = MemberReport::query()->create(['reporter_id' => $this->member->getKey(), 'reported_id' => $host->getKey(), 'reason' => 'fraud', 'message' => 'Arnaque.']);
        $threads->start($report);
        $this->assertTold($this->default, MessageReceived::class, $report->conversation(MemberReport::TOPIC));

        // Une mesure : le pays du membre ; sa réponse va au même compte.
        $host->update(['country_id' => $this->cameroon->getKey()]);
        $measure = app(MemberMeasureService::class)->warn($host->fresh(), MemberReportReasonEnum::BEHAVIOR, null);
        app(MemberMeasureService::class)->write($measure->fresh(), $host, 'Je m\'explique.');
        $this->assertTold($this->local, MessageReceived::class, $measure->conversation(MemberMeasure::TOPIC));
    }
}
