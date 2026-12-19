<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\OfferCounterService;
use Tests\TestCase;

/**
 * Les statistiques d'une offre (décision 2026-12-11-statistiques-offre) : vues et ouvertures de la fiche sur 7 et 30
 * jours, réservations sur 30 jours et taux, occupation et revenus du mois d'un meublé.
 */
class OfferStatisticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now(), 'identified_at' => now()]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    public function test_the_owner_sees_recent_views_bookings_occupancy_and_revenue(): void
    {
        $this->travelTo(today()->startOfMonth()->addDays(14)->setTime(10, 0));
        $owner = $this->member();
        $offer = Offer::factory()->for($owner, 'user')->create(['status' => 'published', 'price' => '10000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        $counter = app(OfferCounterService::class);

        // Il y a 10 jours : 5 vues et 2 ouvertures ; aujourd'hui : 3 vues et 2 ouvertures. Les siennes ne comptent pas.
        $this->travel(-10)->days();
        foreach (range(1, 5) as $ignored) {
            $counter->countViews([$offer], null);
        }
        $counter->click($offer, null);
        $counter->click($offer, null);
        $this->travelBack();
        $this->travelTo(today()->startOfMonth()->addDays(14)->setTime(10, 0));
        foreach (range(1, 3) as $ignored) {
            $counter->countViews([$offer], null);
        }
        $counter->countViews([$offer], $owner);
        $counter->click($offer, null);
        $counter->click($offer, null);

        // Un séjour accepté de 3 jours ce mois-ci (30 000) et une demande en attente.
        Booking::factory()->for($offer)->for($this->member())->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(2), 'check_out' => today()->addDays(5), 'total' => '30000.00', 'currency' => 'XAF']);
        Booking::factory()->for($offer)->for($this->member())->status(BookingStatusEnum::PENDING)->create(['check_in' => today()->addDays(8), 'check_out' => today()->addDays(9)]);

        $this->app['auth']->forgetGuards();
        $stats = collect($this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}.stats")->assertOk()->json('data'))->keyBy('key');

        $month = today()->locale('fr')->isoFormat('MMMM');
        $days = today()->daysInMonth;
        $clean = fn (string $value): string => str_replace(["\u{a0}", "\u{202f}"], ' ', $value);
        $this->assertSame('8 au total · 3 sur 7 jours · 8 sur 30 jours', $stats['views']['description']);
        $this->assertSame('4 au total · 2 sur 7 jours · 4 sur 30 jours', $stats['clicks']['description']);
        $this->assertSame('2 réservations · 50 % des ouvertures de la fiche', $stats['conversion']['description']);
        $this->assertSame(["Occupation en {$month}", round(300 / $days).' % (3 jours sur '.$days.')'], [$stats['occupancy']['label'], $stats['occupancy']['description']]);
        $this->assertSame(["Revenus de {$month}", '30 000 FCFA'], [$stats['revenue']['label'], $clean($stats['revenue']['description'])]);
    }

    public function test_the_two_promotion_zones_of_the_home_count_their_appearances_and_openings_over_30_days(): void
    {
        // « ajouter les statistiques sur ces 2 zones à l'accueil », « rajouter aussi sur les statistiques mais le faire sur
        // 30 jours seulement » (décision 2026-12-20-statistiques-zones-mises-en-avant).
        $owner = $this->member();
        $offer = Offer::factory()->for($owner, 'user')->featuredUntil(today()->addWeek())->create(['status' => 'published', 'details' => ['property_type' => 'studio', 'rental_type' => 'long_term']]);
        $home = fn () => $this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->getJson('/api/v1/home')->assertOk()->json('data');

        // Deux accueils : deux apparitions dans « À la une », la carte dit sa zone.
        $home();
        $featured = collect($home()['featured'])->firstWhere('id', (string) $offer->getKey());
        $this->assertSame('/offers/'.$offer->getKey().'?from=featured', $featured['link']);
        // Une ouverture depuis là, une autre d'ailleurs : une seule pour la zone.
        $this->postJson('/api/v1/offers/'.$offer->getKey().'/click', ['from' => 'featured'])->assertNoContent();
        $this->postJson('/api/v1/offers/'.$offer->getKey().'/click')->assertNoContent();
        // Une zone inconnue : ignorée.
        $this->postJson('/api/v1/offers/'.$offer->getKey().'/click', ['from' => 'ailleurs'])->assertNoContent();

        $this->app['auth']->forgetGuards();
        $menu = fn (string $page): array => collect($this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}.{$page}")->assertOk()->json('data'))->keyBy('key')->all();
        // Dans « Statistiques », sur 30 jours, seulement la zone où elle a un abonnement.
        $stats = $menu('stats');
        $this->assertSame(['Bloc « À la une » sur 30 jours', '2 apparitions · 1 ouverture'], [$stats['featured_stats']['label'], $stats['featured_stats']['description']]);
        $this->assertArrayNotHasKey('boosted_stats', $stats);
        // Sur sa page « À la une ».
        $this->app['auth']->forgetGuards();
        $page = $menu(Offer::FEATURED);
        $this->assertSame('2 apparitions · 1 ouverture', $page['featured_stats']['description']);
    }
}
