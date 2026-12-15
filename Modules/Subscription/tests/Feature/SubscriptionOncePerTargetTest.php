<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * Une formule « une seule fois par offre ou partenaire » (décision 2026-12-13-formule-une-seule-fois) : déjà prise et
 * validée pour une cible, elle ne lui est plus proposée et le serveur la refuse ; décochée, elle reste proposée.
 */
class SubscriptionOncePerTargetTest extends TestCase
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

    /** @return list<int> les formules que le compte `$owner` peut acheter (contrat 2026-12-14-acheter-un-pack) */
    private function offeredIds(User $owner): array
    {
        return app(SubscriptionService::class)->plansForHolder((int) $owner->getKey(), 'offer', (int) $this->cameroon->getKey())->modelKeys();
    }

    public function test_a_once_only_plan_is_no_longer_offered_nor_accepted_once_taken_by_the_account(): void
    {
        $owner = $this->member();
        $free = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'price' => 0, 'once_per_target' => true]);
        // Une formule d'offre dure un mois ; la payante se distingue par son nombre d'offres (décision
        // 2026-12-14-packs-mensuels).
        $paid = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'max_items' => 2, 'price' => 15000]);
        $this->assertSame([$free->getKey(), $paid->getKey()], $this->offeredIds($owner));
        $buy = fn (string $token) => $this->withToken($owner->createToken($token)->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->postJson('/api/v1/subscription-plans/'.$free->getKey().'/packs', ['name' => 'Essai']);

        // Prise une fois (gratuite : validée aussitôt).
        $buy('t')->assertNoContent();

        // Plus proposée à ce compte, une seconde fois refusée ; la payante reste proposée (contrat
        // 2026-12-14-abonnements-packs : une fois par compte).
        $this->assertSame([$paid->getKey()], $this->offeredIds($owner));
        $buy('t2')->assertUnprocessable()->assertJsonValidationErrors(['subscription']);
        $this->assertSame(1, UserSubscription::query()->count());
        // Un autre compte, si.
        $this->assertSame([$free->getKey(), $paid->getKey()], $this->offeredIds($this->member()));
    }

    public function test_an_unchecked_plan_stays_offered_after_being_taken(): void
    {
        $owner = $this->member();
        // Un pack gratuit aussi : seule la case « Une seule fois » le limite (décision 2026-12-14-pack-gratuit-en-mois).
        $free = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 2, 'price' => 0]);
        $this->assertFalse($free->fresh()->once_per_target);

        app(SubscriptionService::class)->buyPack((int) $owner->getKey(), $free, $owner);

        $this->assertSame([$free->getKey()], $this->offeredIds($owner));
    }
}
