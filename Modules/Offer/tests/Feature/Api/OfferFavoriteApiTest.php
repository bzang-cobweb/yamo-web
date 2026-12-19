<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Factories\OfferFactory;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\Wishlist;
use Modules\Offer\Models\WishlistItem;
use Modules\Offer\Services\WishlistService;
use Tests\TestCase;

/**
 * Offres en vedette et favoris (décision 2026-11-19-contrat-vedette-favoris).
 */
class OfferFavoriteApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function api(?User $user, string $method, string $uri, array $data = []): TestResponse
    {
        app('auth')->forgetGuards();
        $this->flushHeaders();
        $request = $this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);

        if ($user !== null) {
            $request = $request->withToken($user->createToken('iPhone')->plainTextToken);
        }

        return $request->json($method, $uri, $data);
    }

    public function test_featured_offers_come_first_until_their_date_without_badge(): void
    {
        $old = Offer::factory()->create(['status' => 'published']);
        $featured = Offer::factory()->featuredUntil(now()->addDays(3))->create(['status' => 'published']);
        $recent = Offer::factory()->create(['status' => 'published']);
        $expired = Offer::factory()->featuredUntil(now()->subDay())->create(['status' => 'published']);

        $items = $this->api(null, 'GET', '/api/v1/lists/offer.browse')->assertOk()->json('data.items');
        $this->assertSame(array_map('strval', [$featured->getKey(), $expired->getKey(), $recent->getKey(), $old->getKey()]), array_column($items, 'id'));
        $this->assertArrayNotHasKey('badge', $items[0]);

        // La date passée, elle reprend sa place.
        $this->travel(4)->days();
        $this->assertSame(array_map('strval', [$expired->getKey(), $recent->getKey(), $featured->getKey(), $old->getKey()]), array_column($this->api(null, 'GET', '/api/v1/lists/offer.browse')->json('data.items'), 'id'));
    }

    public function test_a_featured_offer_is_listed_once_across_pages_and_follows_the_search(): void
    {
        Offer::factory()->count(25)->create(['status' => 'published']);
        $featured = Offer::factory()->featuredUntil(now()->addDay())->create(['status' => 'published', 'title' => ['fr' => 'Villa en vedette']]);

        $first = $this->api(null, 'GET', '/api/v1/lists/offer.browse')->json('data');
        $second = $this->api(null, 'GET', '/api/v1/lists/offer.browse?cursor='.urlencode($first['next_cursor']))->json('data');
        $ids = [...array_column($first['items'], 'id'), ...array_column($second['items'], 'id')];

        $this->assertSame((string) $featured->getKey(), $ids[0]);
        $this->assertCount(26, $ids);
        $this->assertCount(26, array_unique($ids));
        $this->assertSame([(string) $featured->getKey()], array_column($this->api(null, 'GET', '/api/v1/lists/offer.browse?search=vedette')->json('data.items'), 'id'));
    }

    public function test_an_offer_is_featured_until_its_day_included(): void
    {
        // Décision 2026-11-25-vedette-en-dates : une date, sans heure.
        $today = Offer::factory()->featuredUntil(today())->create(['status' => 'published']);
        $yesterday = Offer::factory()->featuredUntil(today()->subDay())->create(['status' => 'published']);

        $this->assertTrue($today->fresh()->isFeatured());
        $this->assertFalse($yesterday->fresh()->isFeatured());
        $this->assertSame([(string) $today->getKey()], array_column(array_slice($this->api(null, 'GET', '/api/v1/lists/offer.browse')->json('data.items'), 0, 1), 'id'));
        $this->assertSame([(int) $today->getKey()], Offer::query()->featured()->pluck('id')->all());
    }

    public function test_every_featured_offer_comes_first_without_limit(): void
    {
        // Décision 2026-11-25-vedettes-d-abord : plus de limite de 20.
        $featured = Offer::factory()->count(22)->create(['status' => 'published'])->each(fn (Offer $offer, int $index) => OfferFactory::promote($offer, Offer::FEATURED, now()->addDays(30 - $index)));
        Offer::factory()->count(5)->create(['status' => 'published']);

        $first = $this->api(null, 'GET', '/api/v1/lists/offer.browse')->json('data');
        $ids = array_column($first['items'], 'id');
        $cursor = $first['next_cursor'];
        while ($cursor !== null) {
            $page = $this->api(null, 'GET', '/api/v1/lists/offer.browse?cursor='.urlencode($cursor))->json('data');
            $ids = [...$ids, ...array_column($page['items'], 'id')];
            $cursor = $page['next_cursor'];
        }

        // Les 22 vedettes en tête, la date la plus lointaine d'abord, puis le reste, chacune une fois.
        $this->assertSame($featured->map(fn (Offer $offer): string => (string) $offer->getKey())->all(), array_slice($ids, 0, 22));
        $this->assertCount(27, $ids);
        $this->assertCount(27, array_unique($ids));
    }

    public function test_a_member_adds_and_removes_a_favorite_from_the_list_and_the_detail(): void
    {
        $offer = Offer::factory()->create(['status' => 'published']);
        $member = $this->member();

        $item = $this->api($member, 'GET', '/api/v1/lists/offer.browse')->json('data.items.0');
        // Le cœur plein envoie son retrait, servi (décision 2026-12-01-coeur-retrait-servi) ; le cœur vide ouvre
        // « Enregistrer dans une liste » pour cette offre (décision 2026-12-01-panneau-favoris-servi).
        $this->assertSame([
            'active' => false,
            'remove' => ['method' => 'DELETE', 'endpoint' => "/v1/offers/{$offer->getKey()}/favorite", 'destructive' => false, 'success' => ['action' => 'stay', 'message' => '']],
            'list' => 'offer.wishlist-picker',
            'filter' => ['offer' => (string) $offer->getKey()],
        ], $item['favorite']);
        $this->assertSame("/offers/{$offer->getKey()}", $item['link']);

        // Sans liste choisie (une app d'avant les listes) : dans sa liste « Favoris », créée au besoin (décision
        // 2026-11-27-listes-de-favoris).
        $this->api($member, 'PUT', "/api/v1/offers/{$offer->getKey()}/favorite")->assertNoContent();
        $this->api($member, 'PUT', "/api/v1/offers/{$offer->getKey()}/favorite")->assertNoContent();
        $this->assertSame(1, WishlistItem::query()->count());
        $list = Wishlist::query()->sole();
        $this->assertSame('Favoris', $list->name);

        $this->assertTrue($this->api($member, 'GET', '/api/v1/lists/offer.browse')->json('data.items.0.favorite.active'));
        $this->assertTrue($this->api($member, 'GET', "/api/v1/offers/{$offer->getKey()}")->json('data.favorite.active'));
        $favorites = $this->api($member, 'GET', '/api/v1/lists/offer.wishlist?filter[wishlist]='.$list->getKey())->assertOk()->json('data');
        $this->assertSame('Favoris', $favorites['title']);
        $this->assertSame([(string) $offer->getKey()], array_column($favorites['items'], 'id'));
        $this->assertTrue($favorites['items'][0]['favorite']['active']);
        // Les étoiles ouvrent ses avis en panneau, comme « Mes réservations » ; pas d'œil ni de lien sur le titre (décision
        // 2026-11-27-favoris-etoiles-avis).
        $this->assertArrayNotHasKey('view_link', $favorites['items'][0]);
        $this->assertSame(['label' => 'Avis', 'panel' => ['name' => 'offer.reviews', 'record' => (string) $offer->getKey()]], $favorites['items'][0]['rating_panel']);
        $this->assertArrayNotHasKey('title_link', $favorites['items'][0]);
        $this->assertArrayNotHasKey('subtitle_link', $favorites['items'][0]);
        // Le nombre, sous les filtres (décision 2026-11-22-listes-nombre-en-tete).
        $this->assertSame('1 annonce', $favorites['heading']['title']);
        // Comme à l'accueil : en titre, la ligne du type ; dessous, le titre saisi (décision 2026-11-21-cartes-titre-compose-en-tete).
        $this->assertSame(['Location', $offer->getTranslation('title', 'fr')], [$favorites['items'][0]['title'], $favorites['items'][0]['subtitle']]);

        // Le cœur plein : retirée de toutes ses listes.
        $this->api($member, 'DELETE', "/api/v1/offers/{$offer->getKey()}/favorite")->assertNoContent();
        $this->assertSame([], $this->api($member, 'GET', '/api/v1/lists/offer.wishlist?filter[wishlist]='.$list->getKey())->json('data.items'));
        $this->assertFalse($this->api($member, 'GET', "/api/v1/offers/{$offer->getKey()}")->json('data.favorite.active'));
    }

    public function test_no_heart_for_a_visitor_but_one_on_ones_own_offer(): void
    {
        $owner = $this->member();
        $offer = Offer::factory()->for($owner)->create(['status' => 'published']);

        $this->assertNull($this->api(null, 'GET', '/api/v1/lists/offer.browse')->json('data.items.0.favorite'));
        $this->assertNull($this->api(null, 'GET', "/api/v1/offers/{$offer->getKey()}")->json('data.favorite'));
        // Ses propres annonces aussi (« on peut mettre en favoris ses propres annonces », décision
        // 2026-12-19-favoris-ses-propres-annonces).
        $this->assertNotNull($this->api($owner, 'GET', '/api/v1/lists/offer.browse')->json('data.items.0.favorite'));
        $this->assertNotNull($this->api($owner, 'GET', "/api/v1/offers/{$offer->getKey()}")->json('data.favorite'));
        $this->assertNull($this->api($owner, 'GET', '/api/v1/lists/offer.mine')->json('data.items.0.favorite'));
    }

    public function test_the_api_refuses_what_the_app_hides(): void
    {
        $owner = $this->member();
        $own = Offer::factory()->for($owner)->create(['status' => 'published']);
        $draft = Offer::factory()->create(['status' => 'draft']);
        $elsewhere = Offer::factory()->create(['status' => 'published', 'country_id' => Country::factory()->create(['code' => 'SN'])->getKey()]);

        // Sa propre annonce, oui (décision 2026-12-19-favoris-ses-propres-annonces).
        $this->api($owner, 'PUT', "/api/v1/offers/{$own->getKey()}/favorite")->assertNoContent();
        $this->api($owner, 'PUT', "/api/v1/offers/{$draft->getKey()}/favorite")->assertNotFound();
        $this->api($owner, 'PUT', "/api/v1/offers/{$elsewhere->getKey()}/favorite")->assertNotFound();
        $this->api(null, 'PUT', "/api/v1/offers/{$draft->getKey()}/favorite")->assertUnauthorized();
        $this->api(null, 'GET', '/api/v1/lists/offer.wishlists')->assertUnauthorized();
        $this->api(null, 'GET', '/api/v1/lists/offer.wishlist')->assertUnauthorized();
        $this->assertSame([$own->getKey()], WishlistItem::query()->pluck('offer_id')->all());
    }

    public function test_an_archived_offer_leaves_my_favorites_and_comes_back_when_republished(): void
    {
        $offer = Offer::factory()->create(['status' => 'published']);
        $member = $this->member();
        $this->api($member, 'PUT', "/api/v1/offers/{$offer->getKey()}/favorite")->assertNoContent();

        $uri = '/api/v1/lists/offer.wishlist?filter[wishlist]='.Wishlist::query()->sole()->getKey();

        $offer->update(['status' => 'archived']);
        $this->assertSame([], $this->api($member, 'GET', $uri)->json('data.items'));

        $offer->update(['status' => 'published']);
        $this->assertSame([(string) $offer->getKey()], array_column($this->api($member, 'GET', $uri)->json('data.items'), 'id'));
    }

    public function test_an_open_favorites_list_has_no_search_no_filters_and_no_button(): void
    {
        // Ni recherche ni filtres : une liste tient en quelques offres (décision 2026-12-01-favoris-sans-recherche-ni-filtres).
        $user = $this->member();
        $offers = Offer::factory()->count(2)->create(['status' => 'published']);
        $notMine = Offer::factory()->create(['status' => 'published']);
        foreach ($offers as $offer) {
            $list = app(WishlistService::class)->add($user, $offer);
        }
        $base = '/api/v1/lists/offer.wishlist?filter[wishlist]='.$list->getKey();

        $data = $this->api($user, 'GET', $base)->json('data');
        $this->assertNull($data['search']);
        $this->assertSame([['wishlist', 'hidden']], array_map(fn (array $field): array => [$field['name'], $field['type']], $data['filters']));
        // Pas de bouton « Rechercher un logement » en bas d'une liste de favoris ouverte, ni de « Mes favoris » (décision
        // 2026-11-30-favoris-sans-recherche).
        $this->assertNull($data['footer']);
        $this->assertNull($this->api($user, 'GET', '/api/v1/lists/offer.wishlists')->json('data.footer'));

        // Une recherche ou un filtre envoyés quand même sont ignorés : toutes ses offres, rien d'autre.
        $ids = array_column($this->api($user, 'GET', $base.'&search=introuvable&filter[rental_type][]=long_term')->json('data.items'), 'id');
        $this->assertEqualsCanonicalizing($offers->map(fn (Offer $offer): string => (string) $offer->getKey())->all(), $ids);
        $this->assertNotContains((string) $notMine->getKey(), $ids);
    }
}
