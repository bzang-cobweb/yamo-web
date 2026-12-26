<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Services\OfferService;
use Modules\Offer\Support\OfferRank;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** La note dans l'ordre des annonces (contrat 2026-12-26-ordre-des-annonces-par-note). */
class OfferRankApiTest extends TestCase
{
    use RefreshDatabase;

    private Address $douala;

    protected function setUp(): void
    {
        parent::setUp();
        config(['offer.domain' => 'rental']);
        $this->douala = Address::factory()->for(Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']))->create(['city' => 'Douala']);
    }

    /** Publiée il y a `$days` jours, avec sa note enregistrée. */
    private function offer(int $count = 0, ?float $average = null, int $days = 60, string $type = 'furnished', ?callable $with = null): Offer
    {
        $factory = Offer::factory()->at($this->douala);
        $offer = ($with === null ? $factory : $with($factory))->create(['status' => 'published', 'published_at' => now()->subDays($days), 'details' => ['property_type' => 'studio', 'rental_type' => $type]]);
        $offer->forceFill(['reviews_count' => $count, 'reviews_avg_rating' => $average, 'rank_score' => OfferRank::score($average, $count, $offer->published_at)])->saveQuietly();

        return $offer;
    }

    /** @return array<string, mixed> */
    private function page(string $query = ''): array
    {
        return $this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->getJson('/api/v1/lists/offer.browse?'.$query)->assertOk()->json();
    }

    /** @return list<int> */
    private function ids(string $query = 'filter[rental_type][]=furnished'): array
    {
        return array_map('intval', array_column($this->page($query)['data']['items'], 'id'));
    }

    /** @param  list<Offer>  $offers */
    private function assertOrder(array $offers, array $ids): void
    {
        $this->assertSame(array_map(fn (Offer $offer): int => (int) $offer->getKey(), $offers), $ids);
    }

    #[DataProvider('scores')]
    public function test_the_score_follows_the_contract(int $expected, int $count, ?float $average, int $days): void
    {
        $this->assertSame($expected, OfferRank::score($average, $count, now()->subDays($days)));
    }

    /** @return array<string, array{int, int, float|null, int}> */
    public static function scores(): array
    {
        return [
            '40 avis à 4,8' => [4711, 40, 4.8, 60],
            '10 avis à 5' => [4667, 10, 5.0, 60],
            '3 avis à 5' => [4375, 3, 5.0, 60],
            'nouvelle' => [4300, 0, null, 29],
            'trente jours' => [4000, 0, null, 30],
            '2 avis à 1' => [4000, 2, 1.0, 60],
            '3 avis à 3' => [3625, 3, 3.0, 60],
            '20 avis à 3' => [3200, 20, 3.0, 60],
        ];
    }

    public function test_furnished_homes_are_ranked_by_score_then_newest_first(): void
    {
        $many = $this->offer(40, 4.8);
        $bad = $this->offer(20, 3.0);
        $few = $this->offer(3, 5.0);
        $none = $this->offer();
        $one = $this->offer(1, 1.0);
        $new = $this->offer(days: 3);
        $this->assertOrder([$many, $few, $new, $one, $none, $bad], $this->ids());
        // Avec la recherche et une région en plus, pareil.
        $this->assertOrder([$many, $few, $new, $one, $none, $bad], $this->ids('search=douala&filter[rental_type][]=furnished&filter[region]='.$this->douala->region_id));
    }

    public function test_any_other_search_stays_by_date(): void
    {
        $many = $this->offer(40, 4.8);
        $bad = $this->offer(20, 3.0);
        $rental = $this->offer(type: 'long_term');
        $sale = $this->offer(type: 'sale');
        $this->assertOrder([$sale, $rental, $bad, $many], $this->ids(''));
        $this->assertOrder([$sale, $bad, $many], $this->ids('filter[rental_type][]=furnished&filter[rental_type][]=sale'));
        $this->assertOrder([$rental], $this->ids('filter[rental_type][]=long_term'));
        $this->assertOrder([$rental, $bad, $many], $this->ids('filter[rental_type][]=furnished&filter[rental_type][]=long_term'));
    }

    public function test_promoted_offers_stay_first_whatever_their_reviews(): void
    {
        $many = $this->offer(40, 4.8);
        $boosted = $this->offer(20, 1.0, with: fn ($factory) => $factory->boostedUntil(today()->addWeek()));
        $featured = $this->offer(20, 1.0, with: fn ($factory) => $factory->featuredUntil(today()->addDay()));
        $later = $this->offer(with: fn ($factory) => $factory->featuredUntil(today()->addWeek()));
        $this->assertOrder([$later, $featured, $boosted, $many], $this->ids());
    }

    public function test_scrolling_shows_each_offer_once(): void
    {
        foreach (range(1, 45) as $i) {
            $this->offer($i % 3 === 0 ? $i : 0, $i % 3 === 0 ? 1 + ($i % 5) : null, $i % 4 === 0 ? 5 : 60);
        }
        [$seen, $cursor] = [[], null];
        do {
            $page = $this->page('filter[rental_type][]=furnished'.($cursor === null ? '' : '&cursor='.$cursor))['data'];
            $seen = [...$seen, ...array_map('intval', array_column($page['items'], 'id'))];
            $cursor = $page['next_cursor'] ?? null;
        } while ($cursor !== null && count($seen) < 200);
        $this->assertCount(45, $seen);
        $this->assertSame(Offer::query()->orderByDesc('rank_score')->orderByDesc('id')->pluck('id')->all(), $seen);
    }

    public function test_reviews_and_nights_keep_the_score(): void
    {
        $offer = $this->offer(days: 10);
        $reviews = OfferReview::factory()->count(3)->forOffer($offer)->create(['rating' => 5]);
        $this->assertSame(4675, $offer->refresh()->rank_score);
        $reviews->first()->delete();
        $this->assertSame(4300, $offer->refresh()->rank_score);

        // La nuit après ses trente jours, une nuit manquée comprise, et une seule fois.
        $this->travel(19)->days();
        $this->artisan('review:refresh-summaries')->assertSuccessful();
        $this->assertSame(4300, $offer->refresh()->rank_score);
        $this->travel(3)->days();
        $this->artisan('review:refresh-summaries')->assertSuccessful();
        $this->assertSame(4000, $offer->refresh()->rank_score);

        // Repassée en brouillon puis republiée : toujours plus nouvelle.
        $offer->update(['status' => OfferStatusEnum::DRAFT]);
        $offer->update(['status' => OfferStatusEnum::PUBLISHED]);
        $this->assertSame(4000, $offer->refresh()->rank_score);
    }

    public function test_publishing_makes_it_new_and_all_repairs(): void
    {
        $draft = Offer::factory()->at($this->douala)->create(['status' => 'draft']);
        $this->assertSame(4000, $draft->refresh()->rank_score);
        $draft->update(['status' => OfferStatusEnum::PUBLISHED]);
        $this->assertSame(4300, $draft->refresh()->rank_score);
        DB::table('offers')->update(['rank_score' => 1]);
        $this->artisan('review:refresh-summaries', ['--all' => true])->assertSuccessful();
        $this->assertSame(4300, $draft->refresh()->rank_score);
    }

    public function test_a_copy_starts_without_the_score(): void
    {
        $offer = $this->offer(40, 4.8);
        $copy = app(OfferService::class)->duplicate($offer);
        $this->assertSame(4000, $copy->refresh()->rank_score);
    }

    public function test_ranking_costs_no_extra_query(): void
    {
        $this->offer(40, 4.8);
        $this->offer();
        $count = function (string $query): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->ids($query);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };
        $count('filter[rental_type][]=furnished');
        $this->assertSame($count('filter[rental_type][]=furnished&filter[rental_type][]=sale'), $count('filter[rental_type][]=furnished'));
    }

    public function test_one_perfect_review_does_not_fill_the_home_block(): void
    {
        $single = $this->offer(1, 5.0);
        $many = $this->offer(40, 4.8);
        $featured = $this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->getJson('/api/v1/home')->assertOk()->json('data.featured');
        $this->assertOrder([$many, $single], array_map('intval', array_column($featured, 'id')));
    }
}
