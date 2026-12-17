<?php

namespace Tests\Feature\Models;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Models\Offer;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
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

    public function test_publishing_leaves_the_period_empty_and_keeps_an_existing_one(): void
    {
        // Décision 2026-12-05-sans-abonnement-gratuit : plus de période posée à la publication, seul un abonnement validé
        // pose ou prolonge les dates.
        $country = Country::factory()->create();

        // Créé publié, sans dates : elles restent vides, il n'est pas affiché, et « Prolonger » s'offre à lui.
        $created = Partner::factory()->for($country)->create(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => null, 'expires_at' => null]);
        $this->assertSame([null, null], [$created->fresh()->starts_at, $created->fresh()->expires_at]);
        $this->assertFalse($created->fresh()->isInDisplayPeriod());
        $this->assertNotContains($created->getKey(), Partner::query()->inDisplayPeriod()->pluck('id')->all());
        $this->assertTrue($created->fresh()->canExtendDisplay());

        // Validé après validation : de même ; un début seul, sans fin, n'est pas une période : sans pack, il n'est pas gardé
        // (décision 2026-12-17-periode-lue-sur-le-pack).
        $pending = Partner::factory()->for($country)->create(['status' => PartnerStatusEnum::PENDING, 'starts_at' => today()->addWeek(), 'expires_at' => null]);
        // En validation, pas de « Prolonger ».
        $this->assertFalse($pending->canExtendDisplay());
        $pending->update(['status' => PartnerStatusEnum::PUBLISHED]);
        $pending = $pending->fresh();
        $this->assertSame([null, null], [$pending->starts_at, $pending->expires_at]);
        $this->assertFalse($pending->isInDisplayPeriod());
        $this->assertTrue($pending->canExtendDisplay());

        // Ses deux dates posées, même finies : gardées, pas de nouvelle période en validant.
        $ended = Partner::factory()->for($country)->create(['status' => PartnerStatusEnum::PENDING, 'starts_at' => today()->subMonth(), 'expires_at' => today()->subDay()]);
        $ended->update(['status' => PartnerStatusEnum::PUBLISHED]);
        $this->assertSame(today()->subDay()->toDateString(), $ended->fresh()->expires_at->toDateString());
        $this->assertFalse($ended->isInDisplayPeriod());
        $this->assertTrue($ended->canExtendDisplay());

        // Seul un abonnement validé l'affiche : d'aujourd'hui pour ses mois, la veille du même jour comprise.
        $created->fresh()->extendDisplay(3);
        $this->assertSame([today()->toDateString(), today()->addMonthsNoOverflow(3)->subDay()->toDateString()], [$created->fresh()->starts_at->toDateString(), $created->fresh()->expires_at->toDateString()]);
        $this->assertTrue($created->fresh()->isInDisplayPeriod());
    }

    public function test_extend_appears_and_the_countdown_starts_the_set_days_before_the_end_by_type(): void
    {
        // Décision 2026-12-04-delai-prolonger-par-type : sans réglage, 7 jours ; un réglage par type.
        $country = Country::factory()->create();
        // Déjà abonné : le délai s'applique (sans abonnement encore, le premier se choisit à tout moment, décision
        // 2026-12-05-premier-abonnement-a-tout-moment).
        $partner = function (int $days) use ($country): Partner {
            $partner = Partner::factory()->for($country)->create(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => today()->subMonth(), 'expires_at' => today()->addDays($days)]);
            // Son abonnement est celui de son pack (décision 2026-12-16-pack-partenaire).
            $pack = SubscriptionPack::query()->create(['type' => 'partner', 'user_id' => User::factory()->create()->getKey(), 'country_id' => $country->getKey(), 'max_items' => 1, 'starts_at' => $partner->starts_at, 'expires_at' => $partner->expires_at]);
            $partner->forceFill(['subscription_pack_id' => $pack->getKey()])->saveQuietly();
            UserSubscription::factory()->for($pack, 'pack')->create(['status' => SubscriptionStatusEnum::VALIDATED]);

            return $partner;
        };
        $this->assertTrue(Partner::factory()->for($country)->create(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => today()->subMonth(), 'expires_at' => today()->addMonths(3)])->canExtendDisplay());
        $this->assertSame(7, Partner::extendDays());
        $this->assertTrue($partner(7)->canExtendDisplay());
        $this->assertFalse($partner(8)->canExtendDisplay());

        Setting::current()->update(['partner_extend_days' => 2]);
        $three = $partner(3);
        $this->assertFalse($three->canExtendDisplay());
        $this->assertSame("Affiché jusqu'au ".today()->addDays(3)->locale('fr')->isoFormat('ll'), $three->displayUntilLabel('fr'));
        $two = $partner(2);
        $this->assertTrue($two->canExtendDisplay());
        $this->assertSame('Affiché, expire dans 2 jours', $two->displayUntilLabel('fr'));

        // Les offres gardent le leur.
        Setting::current()->update(['offer_extend_days' => 10]);
        $this->assertSame([2, 10], [Partner::extendDays(), Offer::extendDays()]);
    }
}
