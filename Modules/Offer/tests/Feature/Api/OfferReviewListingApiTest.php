<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Tests\TestCase;

/**
 * Tous les avis d'une offre en liste, avec la recherche (décision 2026-11-25-liste-avis-generique).
 */
class OfferReviewListingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
    }

    private function list(Offer $offer, string $query = ''): TestResponse
    {
        return $this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->getJson('/api/v1/lists/offer.reviews?filter[offer]='.$offer->getKey().$query);
    }

    private function offer(): Offer
    {
        $country = Country::query()->where('code', 'CM')->first() ?? Country::factory()->create(['code' => 'CM']);
        $offer = Offer::factory()->for($country)->create(['status' => 'published']);
        foreach ([['Awa', 5, 'Accueil chaleureux.'], ['Paul', 4, 'Bon rapport qualité-prix.'], ['Jean', 5, 'Très propre.']] as [$name, $rating, $comment]) {
            OfferReview::factory()->forOffer($offer)->for(User::factory()->create(['name' => $name, 'first_name' => $name]))->create(['rating' => $rating, 'comment' => $comment]);
        }

        return $offer;
    }

    public function test_the_reviews_follow_the_date_they_show(): void
    {
        // Décision 2027-01-01-avis-tries-par-leur-date : chez l'annonce comme chez ses deux membres.
        $offer = $this->offer();
        $guest = User::factory()->create();
        foreach (['Très propre.' => 1, 'Accueil chaleureux.' => 2, 'Bon rapport qualité-prix.' => 3] as $comment => $days) {
            $review = OfferReview::query()->where('comment', $comment)->sole();
            $dates = ['created_at' => now()->subDays($days), 'updated_at' => now()->subDays(4 - $days)];
            OfferReview::query()->whereKey($review->getKey())->toBase()->update($dates);
            $review->booking()->toBase()->update(['user_id' => $guest->getKey()]);
            GuestReview::query()->insert(['user_id' => $offer->user_id, 'booking_id' => $review->booking_id, 'rating' => 4, 'comment' => $comment, ...$dates]);
        }
        $expected = ['Très propre.', 'Accueil chaleureux.', 'Bon rapport qualité-prix.'];
        $this->assertSame($expected, array_column($this->list($offer)->json('data.items'), 'quote'));
        $this->assertSame('Très propre.', $this->getJson('/api/v1/offers/'.$offer->getKey())->assertOk()->json('data.reviews.latest.0.comment'));

        Sanctum::actingAs(User::factory()->create());
        foreach (['advertiser' => $offer->user_id, 'client' => $guest->getKey()] as $role => $member) {
            $items = $this->getJson("/api/v1/lists/offer.member.{$role}_reviews?filter[member]={$member}")->assertOk()->json('data.items');
            $this->assertSame($expected, array_column($items, 'quote'), $role);
        }
    }

    public function test_a_visitor_sees_the_reviews_with_the_rating_title_and_the_count(): void
    {
        $offer = $this->offer();
        $data = $this->list($offer)->assertOk()->json('data');

        // « Avis » en titre ; la note et le nombre en tête de la liste (décision 2026-11-25-liste-avis-note-en-tete).
        $this->assertSame('Avis', $data['title']);
        $this->assertSame(['title' => '4,7 (3)', 'subtitle' => null, 'title_style' => 'title'], $data['heading']);
        $this->assertNotNull($data['search']);
        $this->assertCount(3, $data['items']);
        $item = collect($data['items'])->firstWhere('title', 'Paul');
        $this->assertEquals(['average' => 4, 'count' => 1, 'show_value' => true], $item['rating']);
        // Comme sur la page d'un membre : la personne et la date, le commentaire en citation (décision
        // 2026-12-29-avis-d-une-annonce-comme-le-profil).
        $this->assertSame('Bon rapport qualité-prix.', $item['quote']);
        // En entier, pas sur une ligne (décision 2026-12-29-avis-en-entier).
        $this->assertTrue($item['quote_full']);
        $this->assertSame('avatar_inline', $item['image_layout']);
        $this->assertNotNull($item['date']);
        $this->assertNull($item['subtitle'] ?? null);
        $this->assertNull($item['detail'] ?? null);
        $this->assertSame('review', $item['layout']);
    }

    public function test_a_large_number_of_reviews_is_shortened(): void
    {
        // « 4,7 (1,2 K) » en tête (décision 2026-12-29-nombres-en-k).
        $offer = $this->offer();
        Offer::query()->whereKey($offer->getKey())->update(['reviews_count' => 1240]);

        $this->assertSame("4,7 (1,2\u{a0}K)", $this->list($offer)->json('data.heading.title'));
    }

    public function test_the_reviews_come_by_pages_of_twenty(): void
    {
        // Défilement infini, comme toute liste : 20 par page, la suite par son curseur.
        $offer = $this->offer();
        OfferReview::factory()->count(20)->forOffer($offer)->create();

        $first = $this->list($offer)->assertOk()->json('data');
        $this->assertCount(20, $first['items']);
        $this->assertNotNull($first['next_cursor']);
        $second = $this->list($offer, '&cursor='.urlencode($first['next_cursor']))->assertOk()->json('data');
        $this->assertCount(3, $second['items']);
        $this->assertNull($second['next_cursor']);
        $this->assertSame([], array_intersect(array_column($first['items'], 'id'), array_column($second['items'], 'id')));
    }

    public function test_the_number_of_queries_does_not_follow_the_number_of_reviews(): void
    {
        $offer = $this->offer();
        $count = function () use ($offer): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->list($offer)->assertOk();

            return count(DB::getQueryLog());
        };
        $count();
        $three = $count();
        OfferReview::factory()->count(5)->forOffer($offer)->create();

        $this->assertSame($three, $count());
    }

    public function test_the_search_looks_in_the_comment_and_the_username_never_the_first_name(): void
    {
        $offer = $this->offer();

        $this->assertSame(['Paul'], array_column($this->list($offer, '&search=qualité')->json('data.items'), 'title'));
        $this->assertSame(['Jean'], array_column($this->list($offer, '&search=jea')->json('data.items'), 'title'));
        // Le prénom ne s'affiche pas : il ne se cherche pas (décision 2026-12-29-recherche-des-avis-sans-prenom).
        User::query()->where('name', 'Jean')->update(['first_name' => 'Barnabé']);
        $this->assertSame([], $this->list($offer, '&search=barnab')->json('data.items'));
        // La note et le nombre sont ceux de l'annonce, recherche ou non.
        $this->assertSame('4,7 (3)', $this->list($offer, '&search=jea')->json('data.heading.title'));
    }

    public function test_no_offer_or_an_unpublished_one_shows_nothing(): void
    {
        $offer = $this->offer();
        $offer->update(['status' => 'draft']);

        $this->assertSame([], $this->list($offer)->assertOk()->json('data.items'));
        $this->withHeaders(['X-Country' => 'CM'])->getJson('/api/v1/lists/offer.reviews')->assertOk()->assertJsonPath('data.items', []);
    }
}
