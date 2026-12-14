<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Location\Models\Country;
use Modules\Subscription\Database\Seeders\PartnerPlanSeeder;
use Modules\Subscription\Models\Subscription;
use Tests\TestCase;

/** Les abonnements de partenaires de départ du Cameroun (décision 2026-12-14-seeder-partenaires). */
class PartnerPlanSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_a_free_trial_and_paid_plans_of_the_same_duration(): void
    {
        $cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        // Une formule payante existante de même durée est remise à ses valeurs ; l'essai de même durée s'y ajoute.
        Subscription::factory()->create(['type' => 'partner', 'country_id' => $cameroon->getKey(), 'months' => 6, 'price' => 50000]);
        $this->seed(PartnerPlanSeeder::class);
        $this->seed(PartnerPlanSeeder::class);

        $this->assertSame(
            [[6, 0, true], [1, 2000, false], [3, 5000, false], [6, 7500, false], [12, 10000, false]],
            Subscription::query()->where('type', 'partner')->orderBy('price')->get()->map(fn (Subscription $plan): array => [$plan->months, $plan->price, $plan->once_per_target])->all(),
        );
        $this->assertSame(0, Subscription::query()->whereNull('starts_at')->count());
    }
}
