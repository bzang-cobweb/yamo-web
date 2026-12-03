<?php

namespace Tests\Feature\Models;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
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

    public function test_the_display_period_starts_and_ends_on_its_dates_and_an_empty_date_hides(): void
    {
        $country = Country::factory()->create();
        $running = Partner::factory()->for($country)->create(['starts_at' => now()->subDay(), 'expires_at' => now()->addMonth()]);
        $expired = Partner::factory()->for($country)->create(['starts_at' => now()->subMonth(), 'expires_at' => now()->subDay()]);
        $later = Partner::factory()->for($country)->create(['starts_at' => now()->addDay(), 'expires_at' => now()->addMonth()]);
        // Une date vide : la période est invalide, pas affiché (décision 2026-12-03-periode-a-la-publication).
        $noEnd = Partner::factory()->for($country)->create(['starts_at' => now()->subDay(), 'expires_at' => now()->addMonth()]);
        $noEnd->update(['expires_at' => null]);
        $noStart = Partner::factory()->for($country)->create(['starts_at' => now()->subDay(), 'expires_at' => now()->addMonth()]);
        $noStart->update(['starts_at' => null]);

        $this->assertSame([$running->getKey()], Partner::query()->inDisplayPeriod()->pluck('id')->all());
        $this->assertSame([true, false, false, false, false], array_map(fn (Partner $p): bool => $p->isInDisplayPeriod(), [$running, $expired, $later, $noEnd->fresh(), $noStart->fresh()]));
        $this->assertFalse($noStart->fresh()->hasDisplayPeriod());

        // En jours (décision 2026-11-24-periode-payee-en-jours) : son dernier jour, aujourd'hui, encore affiché ; commencée
        // le jour de son début.
        $today = Partner::factory()->for($country)->create(['starts_at' => today(), 'expires_at' => today()]);
        $this->assertTrue($today->isInDisplayPeriod());
        $this->assertContains($today->getKey(), Partner::query()->inDisplayPeriod()->pluck('id')->all());

        // Commencée : un début passé ; sans début, jamais.
        $this->assertEqualsCanonicalizing([$running->getKey(), $expired->getKey(), $noEnd->getKey(), $today->getKey()], Partner::query()->displayStarted()->pluck('id')->all());
        $this->assertFalse($later->isDisplayStarted());
    }

    public function test_publishing_sets_a_missing_period_and_keeps_an_existing_one(): void
    {
        // Décision 2026-12-03-periode-a-la-publication : la durée du réglage, 90 jours sans réglage.
        $country = Country::factory()->create();
        Setting::current()->update(['partner_display_days' => 30]);

        // Créé publié, sans dates : d'aujourd'hui pour 30 jours, bornes comprises.
        $created = Partner::factory()->for($country)->create(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => null, 'expires_at' => null]);
        $this->assertSame([today()->toDateString(), today()->addDays(29)->toDateString()], [$created->starts_at->toDateString(), $created->expires_at->toDateString()]);

        // Publié après validation : de même ; un début à venir déjà posé est gardé.
        $pending = Partner::factory()->for($country)->create(['status' => PartnerStatusEnum::PENDING, 'starts_at' => today()->addWeek(), 'expires_at' => null]);
        $this->assertNull($pending->expires_at);
        $pending->update(['status' => PartnerStatusEnum::PUBLISHED]);
        $this->assertSame([today()->addWeek()->toDateString(), today()->addWeek()->addDays(29)->toDateString()], [$pending->starts_at->toDateString(), $pending->expires_at->toDateString()]);

        // Ses deux dates posées, même finies : gardées, pas de nouvelle période en republiant.
        $ended = Partner::factory()->for($country)->create(['status' => PartnerStatusEnum::PENDING, 'starts_at' => today()->subMonth(), 'expires_at' => today()->subDay()]);
        $ended->update(['status' => PartnerStatusEnum::PUBLISHED]);
        $this->assertSame(today()->subDay()->toDateString(), $ended->expires_at->toDateString());
        $this->assertFalse($ended->isInDisplayPeriod());

        // Une autre modification d'un publié ne pose rien.
        $created->update(['expires_at' => null]);
        $created->update(['name' => 'Autre nom']);
        $this->assertNull($created->fresh()->expires_at);
    }
}
