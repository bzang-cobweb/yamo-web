<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\OfferCounterService;
use Modules\Offer\Services\OfferStatistics;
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
        $this->assertSame('8 au total · 8 sur 30 jours', $stats['views']['description']);
        $this->assertSame('4 au total · 4 sur 30 jours', $stats['clicks']['description']);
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

        // Deux accueils : deux fois choisie dans « À la une », deux vues comptées par le serveur (décision
        // 2026-12-20-vues-a-la-une-au-tirage) ; la carte dit sa zone.
        $home();
        $featured = collect($home()['featured'])->firstWhere('id', (string) $offer->getKey());
        $this->assertSame('/offers/'.$offer->getKey().'?from=featured', $featured['link']);
        // Vue dans un carrousel de région, sans y être en vedette : pas une vue de cette zone-là.
        $this->postJson('/api/v1/offers/views', ['zone' => 'region', 'ids' => [$offer->getKey()]])->assertNoContent();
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
        $this->assertSame(['Bloc « À la une » sur 30 jours', '2 vues · 1 clic'], [$stats['featured_stats']['label'], $stats['featured_stats']['description']]);
        $this->assertArrayNotHasKey('boosted_stats', $stats);
        // Sur sa page « À la une ».
        $this->app['auth']->forgetGuards();
        $page = $menu(Offer::FEATURED);
        $this->assertSame('2 vues · 1 clic', $page['featured_stats']['description']);
    }

    public function test_a_card_seen_in_a_region_carousel_counts_there_and_as_boosted_only_when_boosted(): void
    {
        // Décision 2026-12-20-vues-reelles : vue dans le carrousel de sa région, en vedette là, une vue de cette zone.
        $boosted = Offer::factory()->boostedUntil(today()->addWeek())->create(['status' => 'published', 'details' => ['property_type' => 'studio', 'rental_type' => 'long_term']]);
        // Avec une adresse au Cameroun : dans le carrousel de sa région à l'accueil.
        $plain = Offer::factory()->at(Address::factory()->for(Country::query()->where('code', 'CM')->firstOrFail())->create(['city' => 'Douala']))->create(['status' => 'published', 'details' => ['property_type' => 'studio', 'rental_type' => 'long_term']]);

        $this->withHeaders(['X-Country' => 'CM'])->postJson('/api/v1/offers/views', ['zone' => 'region', 'ids' => [$boosted->getKey(), $plain->getKey()]])->assertNoContent();

        $row = fn (Offer $offer): ?object => DB::table(OfferStatistics::TABLE)->where('offer_id', $offer->getKey())->first();
        $this->assertSame([1, 1], [(int) $row($boosted)->views, (int) $row($boosted)->boosted_views]);
        $this->assertSame([1, 0], [(int) $row($plain)->views, (int) $row($plain)->boosted_views]);
        // Toutes, en vedette ou non : une vue dans le carrousel de leur région (décision 2026-12-20-vues-carrousel-region).
        $this->assertSame([1, 1], [(int) $row($boosted)->region_views, (int) $row($plain)->region_views]);
        // Vue ailleurs (la recherche) : pas une vue du carrousel.
        $this->withHeaders(['X-Country' => 'CM'])->postJson('/api/v1/offers/views', ['zone' => 'search', 'ids' => [$plain->getKey()]])->assertNoContent();
        $this->assertSame([2, 1], [(int) $row($plain)->views, (int) $row($plain)->region_views]);

        // Tirées dans le carrousel de leur région à l'accueil : une apparition, vue ou non (décision
        // 2026-12-20-apparitions-et-vues) ; pas une vue.
        $this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->getJson('/api/v1/home')->assertOk();
        // Le bloc « À la une », complété par les autres annonces, la choisit aussi : une vue comptée au choix (décision
        // 2026-12-20-vues-a-la-une-au-tirage), pas une vue du carrousel.
        $this->assertSame([1, 3, 1], [(int) $row($plain)->region_appearances, (int) $row($plain)->views, (int) $row($plain)->region_views]);

        // Ouvertes depuis le carrousel de leur région, en vedette ou non ; ouverte d'ailleurs, rien pour ce carrousel
        // (décision 2026-12-20-clics-carrousel-region).
        $this->withHeaders(['X-Country' => 'CM'])->postJson('/api/v1/offers/'.$plain->getKey().'/click', ['from' => 'region'])->assertNoContent();
        $this->withHeaders(['X-Country' => 'CM'])->postJson('/api/v1/offers/'.$plain->getKey().'/click')->assertNoContent();
        $this->withHeaders(['X-Country' => 'CM'])->postJson('/api/v1/offers/'.$boosted->getKey().'/click', ['from' => 'boosted'])->assertNoContent();
        $this->assertSame([2, 1], [(int) $row($plain)->clicks, (int) $row($plain)->region_clicks]);
        $this->assertSame([1, 1], [(int) $row($boosted)->boosted_clicks, (int) $row($boosted)->region_clicks]);

        // Dans « Statistiques » de son propriétaire, sur 30 jours.
        $plain->user->update(['locale' => 'fr']);
        $this->app['auth']->forgetGuards();
        $stats = collect($this->withToken($plain->user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->getJson("/api/v1/auth/me/menu/offer.{$plain->getKey()}.stats")->assertOk()->json('data'))->keyBy('key');
        $this->assertSame(['Carrousel de sa région sur 30 jours', '1 apparition · 1 vue · 1 clic'], [$stats['region_stats']['label'], $stats['region_stats']['description']]);
        $this->assertSame([2, 3], [(int) $boosted->fresh()->views_count, (int) $plain->fresh()->views_count]);
    }

    public function test_an_offer_without_subscription_in_the_featured_block_counts_there(): void
    {
        // « même s'il n'y a pas d'abonnement les vues et les clics à l'accueil doivent aller dans les bonnes colonnes »
        // (décision 2026-12-20-zones-sans-abonnement) : choisie en complément du bloc « À la une ».
        $owner = $this->member();
        $offer = Offer::factory()->for($owner, 'user')->create(['status' => 'published', 'details' => ['property_type' => 'studio', 'rental_type' => 'long_term']]);

        $featured = collect($this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->getJson('/api/v1/home')->assertOk()->json('data.featured'))->firstWhere('id', (string) $offer->getKey());
        $this->assertSame('/offers/'.$offer->getKey().'?from=featured', $featured['link']);
        $this->postJson('/api/v1/offers/'.$offer->getKey().'/click', ['from' => 'featured'])->assertNoContent();

        $row = DB::table(OfferStatistics::TABLE)->where('offer_id', $offer->getKey())->first();
        $this->assertSame([1, 1, 1, 1], [(int) $row->views, (int) $row->featured_views, (int) $row->clicks, (int) $row->featured_clicks]);
        // Dans « Statistiques », sans abonnement : la ligne du bloc.
        $stats = collect($this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}.stats")->assertOk()->json('data'))->keyBy('key');
        $this->assertSame('1 vue · 1 clic', $stats['featured_stats']['description']);
        $this->assertArrayNotHasKey('boosted_stats', $stats);
    }
}
