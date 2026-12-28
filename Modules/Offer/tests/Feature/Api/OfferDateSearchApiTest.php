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
use Modules\Subscription\Models\SubscriptionPack;
use Tests\TestCase;

/**
 * Chercher une location meublée par dates (contrat 2026-12-28-recherche-par-dates).
 */
class OfferDateSearchApiTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental', 'app.supported_locales' => ['fr', 'en', 'de']]);
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
    }

    /**
     * @param  array<string, mixed>  $details
     * @param  array<string, mixed>  $overrides
     */
    private function furnished(array $details = [], array $overrides = []): Offer
    {
        return Offer::factory()->at(Address::factory()->create(['region_id' => $this->regionOf($this->cameroon)]))->create([
            'status' => 'published', 'price' => '25000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', ...$details],
            ...$overrides,
        ]);
    }

    private function stay(Offer $offer, int $in, int $out, BookingStatusEnum $status = BookingStatusEnum::ACCEPTED): void
    {
        Booking::factory()->for($offer)->create(['type' => 'stay', 'status' => $status, 'check_in' => $this->day($in), 'check_out' => $this->day($out)]);
    }

    private function day(int $days): string
    {
        return $this->cameroon->today()->addDays($days)->toDateString();
    }

    /**
     * Les annonces trouvées du jour `$in` au jour `$out`.
     *
     * @param  list<string>  $types
     * @return list<int>
     */
    private function found(?int $in, ?int $out, array $types = ['furnished']): array
    {
        $filter = array_filter(['rental_type' => $types, 'check_in' => $in === null ? null : $this->day($in), 'check_out' => $out === null ? null : $this->day($out)]);
        $items = $this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->getJson('/api/v1/lists/offer.browse?'.http_build_query(['filter' => $filter]))->assertOk()->json('data.items');

        return collect($items)->pluck('id')->map(fn (mixed $id): int => (int) $id)->sort()->values()->all();
    }

    public function test_the_dates_are_served_for_a_furnished_rental_alone(): void
    {
        $this->furnished();
        foreach (['fr' => ['Arrivée', 'Départ'], 'en' => ['Arrival', 'Departure'], 'de' => ['Anreise', 'Abreise']] as $locale => $labels) {
            $filters = collect($this->withHeaders(['Accept-Language' => $locale, 'X-Country' => 'CM'])->getJson('/api/v1/lists/offer.browse')->json('data.filters'))->keyBy('name');
            $this->assertSame($labels, [$filters['check_in']['label'], $filters['check_out']['label']]);
        }
        foreach (['check_in', 'check_out'] as $name) {
            $this->assertSame('rental_type', $filters[$name]['visible_when']['field']);
            $this->assertSame('furnished', $filters[$name]['visible_when']['value']);
        }
        // De demain à un an ; le départ suit l'arrivée.
        $this->assertSame([$this->day(1), $this->day(Booking::MAX_DAYS)], [$filters['check_in']['range']['min'], $filters['check_in']['range']['max']]);
        $this->assertSame($this->day(2), $filters['check_out']['range']['min']);
        $this->assertSame('check_in', $filters['check_out']['calendar']['after']);
    }

    public function test_a_taken_or_blocked_night_removes_the_offer(): void
    {
        $free = $this->furnished()->getKey();
        $taken = $this->furnished();
        $this->stay($taken, 10, 14);
        $blocked = $this->furnished();
        $blocked->blockedDates()->create(['date' => $this->day(13)]);
        // Ni une demande en attente, ni un séjour annulé ne la retirent.
        $asked = $this->furnished();
        $this->stay($asked, 10, 14, BookingStatusEnum::PENDING);
        $this->stay($asked, 10, 14, BookingStatusEnum::CANCELLED);

        $this->assertSame([$free, $asked->getKey()], $this->found(12, 16));
        // Une seule nuit commune, à chaque bout.
        $this->assertNotContains($taken->getKey(), $this->found(13, 16));
        $this->assertNotContains($taken->getKey(), $this->found(5, 11));
        // Arriver le jour d'un départ, partir le jour d'une arrivée ou d'un jour bloqué.
        $this->assertContains($taken->getKey(), $this->found(14, 16));
        $this->assertContains($taken->getKey(), $this->found(5, 10));
        $this->assertContains($blocked->getKey(), $this->found(11, 13));
        $this->assertNotContains($blocked->getKey(), $this->found(11, 14));
    }

    public function test_the_minimum_stay_is_respected(): void
    {
        $short = $this->furnished()->getKey();
        $empty = $this->furnished(['min_days' => null])->getKey();
        $week = $this->furnished(['min_days' => 7])->getKey();
        // Saisi dans l'app, un nombre peut être gardé en texte ; « 10 » ne vient pas avant « 7 ».
        $ten = $this->furnished(['min_days' => '10'])->getKey();

        $this->assertSame([$short, $empty], $this->found(5, 11));
        $this->assertSame([$short, $empty, $week], $this->found(5, 12));
        $this->assertSame([$short, $empty, $week, $ten], $this->found(5, 15));
    }

    public function test_hidden_taken_dates_and_sponsored_offers_follow_the_same_rule(): void
    {
        $hidden = $this->furnished([], ['show_taken_dates' => false]);
        $sponsored = $this->furnished();
        $pack = SubscriptionPack::query()->forceCreate(['type' => Offer::FEATURED, 'max_items' => 1, 'user_id' => $sponsored->user_id, 'country_id' => $sponsored->country_id, 'starts_at' => now()->subDay(), 'expires_at' => now()->addDays(20)]);
        $sponsored->forceFill(['featured_pack_id' => $pack->getKey()])->save();
        $this->assertTrue($sponsored->refresh()->isFeatured());
        foreach ([$hidden, $sponsored] as $offer) {
            $this->stay($offer, 10, 14);
        }

        $this->assertSame([], $this->found(12, 16));
        $this->assertCount(2, $this->found(20, 22));
    }

    public function test_dates_that_cannot_apply_filter_nothing(): void
    {
        $offer = $this->furnished();
        $this->stay($offer, 1, 300);
        $all = [$offer->getKey()];

        // Une seule date, une arrivée aujourd'hui, un départ avant l'arrivée, un départ trop loin.
        $this->assertSame($all, $this->found(12, null));
        $this->assertSame($all, $this->found(null, 12));
        $this->assertSame($all, $this->found(0, 12));
        $this->assertSame($all, $this->found(12, 11));
        $this->assertSame($all, $this->found(12, 12));
        $this->assertSame($all, $this->found(12, Booking::MAX_DAYS + 1));
        // Un autre type en plus, ou aucun : les dates ne comptent plus.
        $this->assertSame($all, $this->found(12, 16, ['furnished', 'sale']));
        $this->assertSame($all, $this->found(12, 16, []));
        $this->assertSame([], $this->found(12, 16));
    }

    public function test_an_offer_found_can_be_booked_and_an_offer_left_out_cannot(): void
    {
        $offers = [$this->furnished(), $this->furnished(['min_days' => 5]), $this->furnished(), $this->furnished()];
        $this->stay($offers[2], 13, 20);
        $offers[3]->blockedDates()->create(['date' => $this->day(12)]);
        $guest = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now(), 'identified_at' => now()]);
        $guest->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));
        $found = $this->found(12, 16);
        $this->assertSame([$offers[0]->getKey()], $found);

        $this->withToken($guest->createToken('iPhone')->plainTextToken);
        foreach ($offers as $offer) {
            $response = $this->postJson("/api/v1/offers/{$offer->getKey()}/bookings", ['check_in' => $this->day(12), 'check_out' => $this->day(16), 'guests' => '1', 'message' => 'Bonjour !']);
            in_array($offer->getKey(), $found, true) ? $response->assertSuccessful() : $response->assertUnprocessable();
        }
    }

    public function test_the_number_of_queries_does_not_follow_the_number_of_offers(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->found(12, 16);

            return count(DB::getQueryLog());
        };
        $this->furnished();
        $count();
        $one = $count();
        foreach (range(1, 4) as $ignored) {
            $this->furnished();
        }

        $this->assertSame($one, $count());
    }
}
