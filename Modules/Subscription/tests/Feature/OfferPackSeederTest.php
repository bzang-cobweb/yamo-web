<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Location\Models\Country;
use Modules\Subscription\Database\Seeders\OfferPackSeeder;
use Modules\Subscription\Models\Subscription;
use Tests\TestCase;

/** Les packs d'offres de départ du Cameroun (décision 2026-12-14-seeder-packs). */
class OfferPackSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_the_cameroon_offer_packs_and_can_be_replayed(): void
    {
        // Sans le Cameroun : rien.
        $this->seed(OfferPackSeeder::class);
        $this->assertSame(0, Subscription::query()->count());

        $cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        // Un pack existant de même taille est remis à ses valeurs.
        Subscription::factory()->create(['type' => 'offer', 'country_id' => $cameroon->getKey(), 'months' => 1, 'max_items' => 1, 'price' => 5000, 'active' => false]);
        $this->seed(OfferPackSeeder::class);
        $this->seed(OfferPackSeeder::class);

        $this->assertSame(
            [[6, 10, 0, true, true], [1, 1, 500, false, true], [1, 5, 1500, false, true], [1, 10, 2000, false, true], [1, 20, 3000, false, true]],
            Subscription::query()->where('type', 'offer')->orderBy('price')->get()->map(fn (Subscription $plan): array => [$plan->months, $plan->max_items, $plan->price, $plan->once_per_target, $plan->active])->all(),
        );
    }
}
