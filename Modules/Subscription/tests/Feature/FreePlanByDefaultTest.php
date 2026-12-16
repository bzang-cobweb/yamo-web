<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerService;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * L'abonnement gratuit d'office (décision 2026-12-13-abonnement-gratuit-d-office) : publier une offre, ou accepter un
 * partenaire, sans aucun abonnement encore, prend la formule gratuite de son type et de son pays (la plus longue) ; sans
 * formule gratuite, rien.
 */
class FreePlanByDefaultTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function plan(string $type, int $months, int $price, ?Country $country = null, bool $active = true, int $maxItems = 1): Subscription
    {
        return Subscription::factory()->create(['type' => $type, 'country_id' => ($country ?? $this->cameroon)->getKey(), 'months' => $months, 'price' => $price, 'active' => $active, 'max_items' => $maxItems]);
    }

    private function draft(User $owner): Offer
    {
        return Offer::factory()->for($owner)->create(['status' => 'draft', 'country_id' => $this->cameroon->getKey(), 'starts_at' => null, 'expires_at' => null]);
    }

    private function publish(User $owner, Offer $offer): void
    {
        $this->withToken($owner->createToken('t')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->postJson("/api/v1/offers/{$offer->getKey()}/publish")->assertNoContent();
    }

    public function test_publishing_an_offer_takes_the_free_plan_of_its_country(): void
    {
        Notification::fake();
        // Une formule d'offre dure un mois (décision 2026-12-14-packs-mensuels) : plus de « plus longue gratuite », la
        // gratuite proposée ; les autres se distinguent par leur nombre d'offres.
        $free = $this->plan('offer', 1, 0);
        // Ni payante, ni d'un autre pays, ni plus proposée, ni d'un partenaire.
        $this->plan('offer', 1, 45000, maxItems: 2);
        $this->plan('offer', 1, 0, Country::factory()->create(['code' => 'GA']));
        $this->plan('offer', 1, 0, active: false, maxItems: 3);
        $this->plan('partner', 4, 0);
        $owner = $this->member();
        $offer = $this->draft($owner);
        // En brouillon : rien.
        $this->assertSame(0, UserSubscription::query()->count());

        $this->publish($owner, $offer);

        $taken = UserSubscription::query()->sole();
        $this->assertSame([SubscriptionStatusEnum::VALIDATED, $free->getKey(), 1, 0, null], [$taken->status, $taken->subscription_id, $taken->months, $taken->amount, $taken->user_id]);
        // Le pack gratuit acheté d'office pour son compte ; l'offre y entre (contrat 2026-12-14-acheter-un-pack).
        $pack = SubscriptionPack::query()->sole();
        $this->assertSame([(int) $pack->getKey(), (int) $owner->getKey(), (int) $pack->getKey()], [(int) $taken->subscription_pack_id, (int) $pack->user_id, (int) $offer->fresh()->subscription_pack_id]);
        // Affichée dès aujourd'hui, pour la durée de la formule.
        $offer->refresh();
        $this->assertSame([today()->toDateString(), today()->addMonthsNoOverflow(1)->subDay()->toDateString()], [$offer->starts_at->toDateString(), $offer->expires_at->toDateString()]);
        Notification::assertNothingSent();

        // Dépubliée puis republiée : pas une seconde fois.
        $this->withToken($owner->createToken('t2')->plainTextToken)->postJson("/api/v1/offers/{$offer->getKey()}/unpublish")->assertNoContent();
        $this->publish($owner, $offer->fresh());
        $this->assertSame(1, UserSubscription::query()->count());
    }

    public function test_without_a_free_plan_nothing_is_taken(): void
    {
        $this->plan('offer', 1, 15000);
        $owner = $this->member();
        $offer = $this->draft($owner);

        $this->publish($owner, $offer);

        $this->assertSame(0, UserSubscription::query()->count());
        $this->assertNull($offer->fresh()->expires_at);
    }

    public function test_an_account_that_already_had_a_pack_does_not_take_it(): void
    {
        $owner = $this->member();
        $offer = $this->draft($owner);
        // Un pack acheté puis refusé : il en a eu un (une fois par compte, contrat 2026-12-14-abonnements-packs).
        $service = app(SubscriptionService::class);
        $service->refuse($service->buyPack((int) $owner->getKey(), $this->plan('offer', 1, 5000, maxItems: 2), $owner), null, 'Aucun paiement.');
        $this->plan('offer', 1, 0);

        $this->publish($owner, $offer);

        $this->assertSame(1, UserSubscription::query()->count());
        $this->assertNull($offer->fresh()->subscription_pack_id);
    }

    public function test_an_offer_created_published_takes_it(): void
    {
        $this->plan('offer', 1, 0);

        $offer = Offer::factory()->for($this->member())->create(['status' => 'published', 'country_id' => $this->cameroon->getKey(), 'starts_at' => null, 'expires_at' => null]);

        $this->assertSame(SubscriptionStatusEnum::VALIDATED, $offer->fresh()->subscriptionPack->subscriptions()->sole()->status);
        $this->assertNotNull($offer->fresh()->expires_at);
    }

    public function test_accepting_a_partner_takes_the_free_partner_plan(): void
    {
        $plan = $this->plan('partner', 6, 0);
        $this->plan('offer', 1, 0);
        $partner = Partner::factory()->for($this->cameroon)->create(['status' => PartnerStatusEnum::PENDING, 'starts_at' => null, 'expires_at' => null]);
        $admin = User::factory()->create();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        // En examen : rien.
        $this->assertSame(0, UserSubscription::query()->count());

        app(PartnerService::class)->accept($partner);

        // Par son pack d'une place, détenu par son administrateur (décision 2026-12-16-pack-partenaire).
        $taken = $partner->fresh()->subscriptions()->sole();
        $this->assertSame(['partner', 1, (int) $admin->getKey()], [$taken->pack->type, $taken->pack->max_items, (int) $taken->pack->user_id]);
        $this->assertSame([SubscriptionStatusEnum::VALIDATED, $plan->getKey()], [$taken->status, $taken->subscription_id]);
        $this->assertSame(today()->addMonthsNoOverflow(6)->subDay()->toDateString(), $partner->fresh()->expires_at->toDateString());
    }
}
