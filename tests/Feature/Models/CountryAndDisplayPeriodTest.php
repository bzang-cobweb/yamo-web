<?php

namespace Tests\Feature\Models;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Location\Models\Country;
use Modules\Partner\Models\Partner;
use Tests\TestCase;

/**
 * Les traits `HasCountry` et `HasDisplayPeriod` (décisions 2026-11-24-visibilite-pays-paiement et
 * 2026-12-03-periode-affichage-toujours), essayés sur les partenaires.
 */
class CountryAndDisplayPeriodTest extends TestCase
{
    use RefreshDatabase;

    public function test_visible_country_takes_the_given_country_or_else_the_current_one(): void
    {
        $cameroon = Country::factory()->create(['code' => 'CM']);
        $gabon = Country::factory()->create(['code' => 'GA']);
        $douala = Partner::factory()->for($cameroon)->create();
        $libreville = Partner::factory()->for($gabon)->create();
        request()->headers->set('X-Country', 'CM');

        $this->assertSame([$douala->getKey()], Partner::query()->visibleCountry()->pluck('id')->all());
        $this->assertSame([$libreville->getKey()], Partner::query()->visibleCountry($gabon)->pluck('id')->all());
        $this->assertSame([$libreville->getKey()], Partner::query()->visibleCountry((int) $gabon->getKey())->pluck('id')->all());
        $this->assertTrue($douala->isInCountry());
        $this->assertFalse($libreville->isInCountry());
        $this->assertTrue($libreville->isInCountry($gabon));
    }

    public function test_the_display_period_starts_and_ends_on_its_dates(): void
    {
        $country = Country::factory()->create();
        $running = Partner::factory()->for($country)->create(['starts_at' => now()->subDay(), 'expires_at' => now()->addMonth()]);
        $expired = Partner::factory()->for($country)->create(['starts_at' => null, 'expires_at' => now()->subDay()]);
        $later = Partner::factory()->for($country)->create(['starts_at' => now()->addDay(), 'expires_at' => now()->addMonth()]);
        $undated = Partner::factory()->for($country)->create(['starts_at' => null, 'expires_at' => null]);

        // Commencée et pas terminée ; sans date de fin, sans limite.
        $this->assertEqualsCanonicalizing([$running->getKey(), $undated->getKey()], Partner::query()->inDisplayPeriod()->pluck('id')->all());
        $this->assertSame([true, false, false, true], [$running->isInDisplayPeriod(), $expired->isInDisplayPeriod(), $later->isInDisplayPeriod(), $undated->isInDisplayPeriod()]);

        // En jours (décision 2026-11-24-periode-payee-en-jours) : son dernier jour, aujourd'hui, encore affiché ; commencée
        // le jour de son début.
        $today = Partner::factory()->for($country)->create(['starts_at' => today(), 'expires_at' => today()]);
        $this->assertTrue($today->isInDisplayPeriod());
        $this->assertContains($today->getKey(), Partner::query()->inDisplayPeriod()->pluck('id')->all());

        // Commencée : sans début, ou début passé.
        $this->assertEqualsCanonicalizing([$running->getKey(), $expired->getKey(), $undated->getKey(), $today->getKey()], Partner::query()->displayStarted()->pluck('id')->all());
        $this->assertFalse($later->isDisplayStarted());
    }
}
