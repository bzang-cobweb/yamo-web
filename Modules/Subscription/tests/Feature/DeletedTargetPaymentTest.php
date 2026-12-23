<?php

namespace Modules\Subscription\Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * Une annonce ou un partenaire supprimé : ses paiements en attente sont refusés au même moment (décision
 * 2026-12-23-suppression-refuse-le-paiement).
 */
class DeletedTargetPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    private User $team;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
        app()->setLocale('fr');
        $this->country = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->team = User::factory()->create();
        $this->team->assignRole(Role::findOrCreate(RoleEnum::SUPER_ADMIN->value, 'web'));
    }

    private function member(string $locale = 'fr'): User
    {
        $user = User::factory()->create(['locale' => $locale]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function api(User $user, string $method, string $uri): TestResponse
    {
        Filament::setServingStatus(false);
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->json($method, '/api/v1/'.$uri);
    }

    private function plan(string $type, int $items = 1): Subscription
    {
        return Subscription::factory()->create(['type' => $type, 'country_id' => $this->country->getKey(), 'months' => 1, 'price' => 5000, 'max_items' => $items]);
    }

    /** Une demande en attente dans un pack à lui, en cours, du type `$type`. */
    private function pending(Offer|Partner $target, string $type, string $column, ?User $holder, User $buyer): UserSubscription
    {
        $plan = $this->plan($type);
        $pack = SubscriptionPack::query()->create([
            'type' => $type, 'name' => null, 'user_id' => $holder?->getKey(), 'country_id' => $this->country->getKey(), 'max_items' => 1,
            'subscription_id' => $plan->getKey(), 'starts_at' => today()->subMonth(), 'expires_at' => today()->addDays(2),
        ]);
        $target->forceFill([$column => $pack->getKey()])->saveQuietly();

        return UserSubscription::factory()->for($pack, 'pack')->create([
            'user_id' => $buyer->getKey(), 'subscription_id' => $plan->getKey(), 'status' => SubscriptionStatusEnum::PENDING, 'months' => 1,
        ]);
    }

    private function offer(User $owner): Offer
    {
        return Offer::factory()->for($owner, 'user')->create(['status' => 'published', 'country_id' => $this->country->getKey()]);
    }

    public function test_a_deleted_offer_has_its_pending_promotions_refused(): void
    {
        $owner = $this->member();
        $offer = $this->offer($owner);
        $title = $offer->subscriptionTitle('fr');
        $featured = $this->pending($offer, Offer::FEATURED, 'featured_pack_id', $owner, $owner);
        $boosted = $this->pending($offer, Offer::BOOSTED, 'boosted_pack_id', $owner, $owner);
        $ends = $featured->pack->expires_at;

        $this->api($owner, 'DELETE', 'offers/'.$offer->getKey())->assertSuccessful();
        $this->assertSoftDeleted($offer);

        foreach ([$featured, $boosted] as $subscription) {
            $subscription->refresh();
            $this->assertSame([SubscriptionStatusEnum::REFUSED, "L'annonce a été supprimée. Si vous aviez déjà payé, contactez-nous.", null], [$subscription->status, $subscription->refusal_reason, $subscription->processed_by]);
        }
        Notification::assertSentToTimes($owner, SubscriptionNotification::class, 2);
        Notification::assertNotSentTo($this->team, SubscriptionNotification::class);
        // Envoyée par la file, une fois l'annonce supprimée et sortie du pack : son titre y est encore.
        $notice = unserialize(serialize(Notification::sent($owner, SubscriptionNotification::class)->first()));
        $this->assertStringContainsString("Le paiement de « {$title} » (référence {$notice->subscription->reference}) n'a pas été validé : L'annonce a été supprimée.", $notice->toSms($owner));

        // L'équipe ne peut plus le valider : la fin du pack ne bouge pas.
        app(SubscriptionService::class)->validate($featured, $this->team);
        $this->assertSame(SubscriptionStatusEnum::REFUSED, $featured->refresh()->status);
        $this->assertTrue($ends->equalTo($featured->pack()->first()->expires_at));
        // Il le lit encore dans son fil.
        $thread = $featured->pack->conversation(Conversation::TOPIC_SUBSCRIPTION);
        $this->assertSame([SubscriptionNotification::REFUSED], $thread->messages()->pluck('event')->all());
        $this->api($owner, 'GET', 'conversations/'.$thread->uuid)->assertOk();
    }

    public function test_a_shared_pack_keeps_its_pending_payment(): void
    {
        $owner = $this->member();
        $offer = $this->offer($owner);
        $subscription = $this->pending($offer, 'offer', 'subscription_pack_id', $owner, $owner);

        $offer->delete();

        $this->assertSame(SubscriptionStatusEnum::PENDING, $subscription->refresh()->status);
        Notification::assertNothingSent();
    }

    public function test_a_deleted_partner_has_its_pending_payments_refused_and_every_member_told(): void
    {
        [$admin, $simple] = [$this->member(), $this->member()];
        $partner = Partner::factory()->create(['country_id' => $this->country->getKey(), 'status' => 'published']);
        $partner->users()->attach([$admin->getKey() => ['is_admin' => true], $simple->getKey() => ['is_admin' => false]]);
        $own = $this->pending($partner, 'partner', 'subscription_pack_id', null, $admin);
        $featured = $this->pending($partner, Partner::FEATURED, 'featured_pack_id', null, $admin);

        $this->api($admin, 'DELETE', 'partners/'.$partner->getKey())->assertNoContent();
        $this->assertSoftDeleted($partner);

        foreach ([$own, $featured] as $subscription) {
            $this->assertSame([SubscriptionStatusEnum::REFUSED, 'Le partenaire a été supprimé. Si vous aviez déjà payé, contactez-nous.'], [$subscription->refresh()->status, $subscription->refusal_reason]);
        }
        foreach ([$admin, $simple] as $reader) {
            Notification::assertSentToTimes($reader, SubscriptionNotification::class, 2);
            $notice = unserialize(serialize(Notification::sent($reader, SubscriptionNotification::class)->first()));
            $this->assertStringContainsString('« '.$partner->getTranslation('name', 'fr').' »', $notice->toSms($reader));
        }
        // Restauré : ses packs sont là, le paiement refusé le reste, il peut en reprendre un.
        Partner::query()->withTrashed()->find($partner->getKey())->restore();
        $this->assertSame(SubscriptionStatusEnum::REFUSED, $own->refresh()->status);
        $this->assertNull(Partner::query()->find($partner->getKey())->pendingSubscription());
    }

    public function test_the_reason_is_in_the_members_language_when_the_team_deletes(): void
    {
        $owner = $this->member('en');
        $offer = $this->offer($owner);
        $subscription = $this->pending($offer, Offer::FEATURED, 'featured_pack_id', $owner, $owner);

        $offer->delete();

        $this->assertSame('The listing has been deleted. If you had already paid, contact us.', $subscription->refresh()->refusal_reason);
    }
}
