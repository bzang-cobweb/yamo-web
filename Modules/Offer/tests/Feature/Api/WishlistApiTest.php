<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\WishlistKindEnum;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\Wishlist;
use Modules\Offer\Models\WishlistItem;
use Modules\Offer\Services\WishlistService;
use Tests\TestCase;

/**
 * Les listes de favoris nommées et « Récemment consultés » (décision 2026-11-27-listes-de-favoris).
 */
class WishlistApiTest extends TestCase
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

    private function list(User $user, Wishlist $list): TestResponse
    {
        return $this->api($user, 'GET', '/api/v1/lists/offer.wishlist?filter[wishlist]='.$list->getKey());
    }

    /** « Enregistrer dans une liste », la liste servie du panneau du cœur vide, pour `$offer`. */
    private function picker(User $user, Offer $offer): TestResponse
    {
        return $this->api($user, 'GET', '/api/v1/lists/offer.wishlist-picker?filter[offer]='.$offer->getKey());
    }

    public function test_the_heart_panel_is_a_served_list_whose_cards_save_and_whose_footer_creates(): void
    {
        $offer = Offer::factory()->create(['status' => 'published']);
        $other = Offer::factory()->create(['status' => 'published']);
        $member = $this->member();
        $summer = app(WishlistService::class)->add($member, $other, name: 'Été');
        // « Récemment consultés » n'apparaît pas dans le panneau (décision 2026-12-01-panneau-favoris-servi).
        app(WishlistService::class)->recordView($member, $other);

        // Le cœur sait quelle liste ouvrir, et pour quelle offre.
        $this->assertSame(
            ['list' => 'offer.wishlist-picker', 'filter' => ['offer' => (string) $offer->getKey()]],
            array_intersect_key((array) $this->api($member, 'GET', "/api/v1/offers/{$offer->getKey()}")->json('data.favorite'), ['list' => true, 'filter' => true]),
        );

        $panel = $this->picker($member, $offer)->assertOk()->json('data');
        // Le titre de l'annonce dessous (décision 2026-12-18-enregistrer-liste-sous-titre).
        $this->assertSame(['Enregistrer dans une liste', OfferCardTitle::of($offer, 'fr')[0]], [$panel['title'], $panel['subtitle']]);
        $this->assertSame(['label' => 'Créer une liste', 'form' => 'offer.wishlist.create', 'link' => null, 'record' => (string) $offer->getKey(), 'opens_in' => 'sheet'], $panel['footer']);
        $this->assertSame([['Été', '1 annonce']], array_map(fn (array $item): array => [$item['title'], $item['subtitle']], $panel['items']));
        // Comme « Mes favoris » : la photo en haut, deux par ligne (décision 2026-12-01-panneau-favoris-cartes-accueil).
        $this->assertSame(2, $panel['columns']);
        $this->assertArrayNotHasKey('image_layout', $panel['items'][0]);
        // Toucher la carte range l'offre dans cette liste, puis le panneau se ferme.
        $tap = $panel['items'][0]['tap'];
        $this->assertSame([
            'method' => 'PUT',
            'endpoint' => "/v1/offers/{$offer->getKey()}/wishlists/{$summer->getKey()}",
            'destructive' => false,
            'success' => ['action' => 'close', 'message' => 'Enregistrée dans « Été ».'],
        ], $tap['submission']);

        $this->api($member, 'PUT', '/api'.$tap['submission']['endpoint'])->assertNoContent();
        $this->assertSame([(string) $offer->getKey(), (string) $other->getKey()], array_column($this->list($member, $summer)->json('data.items'), 'id'));

        // « Créer une liste » : son formulaire, lié à l'offre, crée la liste et l'y range, puis le panneau se ferme.
        $form = $this->api($member, 'GET', "/api/v1/forms/offer.wishlist.create?record={$offer->getKey()}")->assertOk()->json('data');
        $this->assertSame('Créer une liste', $form['navigation_title']);
        // Dans le panneau : la liste à sa hauteur maximale, le formulaire à sa hauteur (décisions
        // 2026-12-01-panneau-hauteur-servie et 2026-12-01-creer-liste-hauteur-contenu).
        $this->assertTrue($form['fit_content']);
        $this->assertSame([true, 'Nom de la liste'], [$form['fields'][0]['label_hidden'], $form['fields'][0]['placeholder']]);
        $this->assertFalse($panel['fit_content']);
        // La croix, par défaut (décision 2026-12-01-sans-croix-servi).
        $this->assertTrue($form['closable']);
        $this->assertTrue($panel['closable']);
        $this->assertSame(['name'], array_column($form['fields'], 'name'));
        // « Nom de la liste » dans le champ, sans libellé affiché, 50 caractères au plus (décision
        // 2026-12-01-creer-liste-placeholder-50).
        $this->assertSame(['Nom de la liste', true, 'Nom de la liste', 50], [$form['fields'][0]['label'], $form['fields'][0]['label_hidden'], $form['fields'][0]['placeholder'], $form['fields'][0]['max_length']]);
        $this->assertSame(['PUT', "/v1/offers/{$offer->getKey()}/favorite", 'close'], [$form['submit']['method'], $form['submit']['endpoint'], $form['submit']['success']['action']]);
        $this->api($member, 'PUT', "/api/v1/offers/{$offer->getKey()}/favorite", ['name' => '  Week-end  '])->assertNoContent();
        $weekend = Wishlist::query()->where('name', 'Week-end')->sole();
        $this->assertSame([(string) $offer->getKey()], array_column($this->list($member, $weekend)->json('data.items'), 'id'));
        $this->assertSame(['Week-end', 'Été'], array_column($this->picker($member, $offer)->json('data.items'), 'title'));

        // Le cœur plein la retire de toutes ses listes nommées ; « Récemment consultés » garde les siennes.
        $this->api($member, 'DELETE', "/api/v1/offers/{$offer->getKey()}/favorite")->assertNoContent();
        $this->assertSame(0, WishlistItem::query()->where('offer_id', $offer->getKey())->count());
        $this->assertSame(1, app(WishlistService::class)->recentList($member)?->items()->count());
    }

    public function test_the_panel_works_on_ones_own_offer_too(): void
    {
        $member = $this->member();
        $own = Offer::factory()->create(['status' => 'published', 'user_id' => $member->getKey()]);
        app(WishlistService::class)->add($member, Offer::factory()->create(['status' => 'published']), name: 'Été');

        // Sa propre offre : ses listes et le bouton, comme pour une autre (« on peut mettre en favoris ses propres
        // annonces », décision 2026-12-19-favoris-ses-propres-annonces).
        $panel = $this->picker($member, $own)->assertOk()->json('data');
        $this->assertNotSame([], $panel['items']);
        $this->assertNotNull($panel['footer']);
        $this->api($member, 'GET', "/api/v1/forms/offer.wishlist.create?record={$own->getKey()}")->assertOk();
        $this->api(null, 'GET', '/api/v1/lists/offer.wishlist-picker')->assertUnauthorized();
    }

    public function test_ten_named_lists_at_most_no_create_button_and_an_eleventh_refused(): void
    {
        $offer = Offer::factory()->create(['status' => 'published']);
        $member = $this->member();
        foreach (range(1, 9) as $number) {
            app(WishlistService::class)->add($member, Offer::factory()->create(['status' => 'published']), name: 'Liste '.$number);
        }
        // « Récemment consultés » ne compte pas (décisions 2026-12-01-cinq-listes-au-plus et 2026-12-01-dix-listes-au-plus).
        app(WishlistService::class)->ensureRecentList($member);

        // Neuf : le bouton est là, la dixième se crée.
        // Sans réglage, 10 (décision 2026-12-01-limite-listes-reglage).
        $this->assertSame(10, Setting::maxWishlists());
        $this->assertNotNull($this->picker($member, $offer)->json('data.footer'));
        $this->api($member, 'PUT', "/api/v1/offers/{$offer->getKey()}/favorite", ['name' => 'Liste 10'])->assertNoContent();

        // Dix : plus de bouton, une onzième est refusée ; ranger dans une existante reste possible.
        $this->assertNull($this->picker($member, $offer)->json('data.footer'));
        $this->api($member, 'PUT', "/api/v1/offers/{$offer->getKey()}/favorite", ['name' => 'Liste 11'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => "Vous avez déjà 10 listes : rangez l'annonce dans l'une d'elles."]);
        $this->assertSame(10, Wishlist::query()->ownedBy($member->getKey())->custom()->count());
        $first = Wishlist::query()->ownedBy($member->getKey())->where('name', 'Liste 1')->sole();
        $this->api($member, 'PUT', "/api/v1/offers/{$offer->getKey()}/wishlists/{$first->getKey()}")->assertNoContent();
    }

    public function test_the_limit_comes_from_the_back_office_setting(): void
    {
        // Réglée dans le back-office, page Application (décision 2026-12-01-limite-listes-reglage).
        Setting::current()->update(['max_wishlists' => 2]);
        $offer = Offer::factory()->create(['status' => 'published']);
        $member = $this->member();
        app(WishlistService::class)->add($member, Offer::factory()->create(['status' => 'published']), name: 'Une');
        $this->assertNotNull($this->picker($member, $offer)->json('data.footer'));

        app(WishlistService::class)->add($member, Offer::factory()->create(['status' => 'published']), name: 'Deux');
        $this->assertNull($this->picker($member, $offer)->json('data.footer'));
        $this->api($member, 'PUT', "/api/v1/offers/{$offer->getKey()}/favorite", ['name' => 'Trois'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => "Vous avez déjà 2 listes : rangez l'annonce dans l'une d'elles."]);
    }

    public function test_saving_refuses_another_members_list_the_recent_list_and_a_too_long_name(): void
    {
        $offer = Offer::factory()->create(['status' => 'published']);
        $member = $this->member();
        $stranger = $this->member();
        $theirs = app(WishlistService::class)->add($stranger, Offer::factory()->create(['status' => 'published']), name: 'À moi');
        $recent = app(WishlistService::class)->ensureRecentList($member);
        $endpoint = "/api/v1/offers/{$offer->getKey()}";

        $this->api($member, 'PUT', "{$endpoint}/wishlists/{$theirs->getKey()}")->assertNotFound();
        $this->api($member, 'PUT', "{$endpoint}/wishlists/{$recent->getKey()}")->assertNotFound();
        $this->api($member, 'PUT', "{$endpoint}/favorite", ['name' => str_repeat('a', 51)])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->api(null, 'PUT', "{$endpoint}/wishlists/{$recent->getKey()}")->assertUnauthorized();
        $this->assertSame(0, WishlistItem::query()->where('offer_id', $offer->getKey())->count());
    }

    public function test_my_favorites_lists_recent_first_then_named_lists_with_count_photo_and_link(): void
    {
        $member = $this->member();
        $wishlistService = app(WishlistService::class);
        $first = $wishlistService->add($member, Offer::factory()->create(['status' => 'published']));
        $second = $wishlistService->add($member, Offer::factory()->create(['status' => 'published']), name: 'Vacances');
        $wishlistService->add($member, Offer::factory()->create(['status' => 'published']), $second->getKey());

        $data = $this->api($member, 'GET', '/api/v1/lists/offer.wishlists')->assertOk()->json('data');
        $this->assertSame('Mes favoris', $data['title']);
        // « Récemment consultés », toujours là, puis la liste la plus récente.
        $recent = $wishlistService->recentList($member);
        $this->assertNotNull($recent);
        $this->assertSame(
            [[(string) $recent->getKey(), 'Récemment consultés', 'Aucune annonce'], [(string) $second->getKey(), 'Vacances', '2 annonces'], [(string) $first->getKey(), 'Favoris', '1 annonce']],
            array_map(fn (array $item): array => [$item['id'], $item['title'], $item['subtitle']], $data['items']),
        );
        $this->assertSame('/wishlists/'.$second->getKey(), $data['items'][1]['link']);
        // Comme les cartes de l'accueil : la photo en haut, deux par ligne (décision 2026-12-01-mes-favoris-cartes-accueil).
        $this->assertArrayNotHasKey('image_layout', $data['items'][1]);
        $this->assertSame(2, $data['columns']);
        // Rejouée, la liste ne crée pas un second « Récemment consultés ».
        $this->api($member, 'GET', '/api/v1/lists/offer.wishlists')->assertOk();
        $this->assertSame(1, Wishlist::query()->where('kind', WishlistKindEnum::RECENT->value)->count());
    }

    public function test_an_open_named_list_has_rename_and_delete_in_its_top_bar_menu(): void
    {
        $member = $this->member();
        $list = app(WishlistService::class)->add($member, Offer::factory()->create(['status' => 'published']), name: 'Été');

        $data = $this->list($member, $list)->assertOk()->json('data');
        $this->assertSame('Été', $data['title']);
        // « Mes favoris » dessous (décision 2026-12-18-liste-favoris-sous-titre).
        $this->assertSame('Mes favoris', $data['subtitle']);
        $this->assertArrayNotHasKey('columns', $data);
        $this->assertSame([
            ['label' => 'Renommer', 'style' => 'default', 'confirm' => null, 'submission' => null, 'form' => ['form' => 'offer.wishlist', 'record' => (string) $list->getKey()], 'link' => null, 'opens_in' => 'sheet'],
            // Son formulaire en panneau (décision 2026-12-18-favoris-supprimer-en-panneau).
            ['label' => 'Supprimer', 'style' => 'destructive', 'confirm' => null, 'submission' => null, 'form' => ['form' => 'offer.wishlist.delete', 'record' => (string) $list->getKey()], 'link' => null, 'opens_in' => 'sheet'],
        ], $data['header_actions']);
        // « Supprimer la liste », son nom dessous, à la hauteur du contenu ; « Supprimer » en rouge, puis retour.
        $delete = $this->api($member, 'GET', '/api/v1/forms/offer.wishlist.delete?record='.$list->getKey())->assertOk()->json('data');
        $this->assertSame(['Supprimer la liste', 'Été', true, 'Supprimer', 'DELETE', '/v1/wishlists/'.$list->getKey(), true, 'back'], [$delete['navigation_title'], $delete['navigation_subtitle'], $delete['fit_content'], $delete['submit']['label'], $delete['submit']['method'], $delete['submit']['endpoint'], $delete['submit']['destructive'], $delete['submit']['success']['action']]);
        $this->api($this->member(), 'GET', '/api/v1/forms/offer.wishlist.delete?record='.$list->getKey())->assertNotFound();

        // « Renommer » : le formulaire servi, son nom rempli, puis l'envoi.
        $form = $this->api($member, 'GET', '/api/v1/forms/offer.wishlist?record='.$list->getKey())->assertOk()->json('data');
        // « Renommer » dans un panneau à la hauteur du formulaire (décision 2026-12-01-renommer-en-panneau).
        $this->assertTrue($form['fit_content']);
        $this->assertSame('Renommer la liste', $form['navigation_title']);
        $this->assertSame('Été', $form['fields'][0]['default']);
        $this->assertSame(['PATCH', '/v1/wishlists/'.$list->getKey()], [$form['submit']['method'], $form['submit']['endpoint']]);
        $this->api($member, 'PATCH', '/api/v1/wishlists/'.$list->getKey(), ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->api($member, 'PATCH', '/api/v1/wishlists/'.$list->getKey(), ['name' => 'Hiver'])->assertNoContent();
        $this->assertSame('Hiver', $list->fresh()?->name);

        // « Supprimer » : la liste et ses rangements partent, les offres restent.
        $this->api($member, 'DELETE', '/api/v1/wishlists/'.$list->getKey())->assertNoContent();
        $this->assertNull($list->fresh());
        $this->assertSame(0, WishlistItem::query()->count());
        $this->assertSame(1, Offer::query()->count());
    }

    public function test_nobody_else_sees_renames_or_deletes_my_list_and_the_recent_list_is_kept(): void
    {
        $member = $this->member();
        $stranger = $this->member();
        $list = app(WishlistService::class)->add($member, Offer::factory()->create(['status' => 'published']), name: 'Été');
        $recent = app(WishlistService::class)->ensureRecentList($member);

        $this->assertSame([], $this->list($stranger, $list)->assertOk()->json('data.items'));
        $this->api($stranger, 'PATCH', '/api/v1/wishlists/'.$list->getKey(), ['name' => 'Pirate'])->assertNotFound();
        $this->api($stranger, 'DELETE', '/api/v1/wishlists/'.$list->getKey())->assertNotFound();
        $this->api($stranger, 'GET', '/api/v1/forms/offer.wishlist?record='.$list->getKey())->assertNotFound();
        $this->api($member, 'PATCH', '/api/v1/wishlists/'.$recent->getKey(), ['name' => 'Autre'])->assertForbidden();
        $this->api($member, 'DELETE', '/api/v1/wishlists/'.$recent->getKey())->assertForbidden();
        $this->assertSame('Été', $list->fresh()?->name);
        $this->assertNotNull($recent->fresh());
    }

    public function test_an_opened_offer_enters_recently_viewed_first_and_its_cross_removes_it(): void
    {
        $member = $this->member();
        $own = Offer::factory()->for($member)->create(['status' => 'published']);
        $first = Offer::factory()->create(['status' => 'published']);
        $second = Offer::factory()->create(['status' => 'published']);

        $this->api(null, 'POST', "/api/v1/offers/{$first->getKey()}/click")->assertNoContent();
        $this->assertSame(0, Wishlist::query()->count());

        $this->api($member, 'POST', "/api/v1/offers/{$own->getKey()}/click")->assertNoContent();
        $this->api($member, 'POST', "/api/v1/offers/{$first->getKey()}/click")->assertNoContent();
        $this->travel(1)->minutes();
        $this->api($member, 'POST', "/api/v1/offers/{$second->getKey()}/click")->assertNoContent();
        $this->travel(1)->minutes();
        // Rouverte : elle repasse en tête, une seule fois.
        $this->api($member, 'POST', "/api/v1/offers/{$first->getKey()}/click")->assertNoContent();

        $recent = app(WishlistService::class)->recentList($member);
        $this->assertNotNull($recent);
        $data = $this->list($member, $recent)->assertOk()->json('data');
        $this->assertSame('Récemment consultés', $data['title']);
        $this->assertSame([(string) $first->getKey(), (string) $second->getKey()], array_column($data['items'], 'id'));
        // Deux cartes par ligne, une croix sur la photo et le cœur des favoris (décision 2026-12-18-recents-croix-et-coeur),
        // sans menu.
        $this->assertSame(2, $data['columns']);
        $this->assertArrayNotHasKey('header_actions', $data);
        $this->assertFalse($data['items'][0]['favorite']['active']);
        $delete = $data['items'][0]['delete'];
        $this->assertTrue($delete['on_image']);
        $this->assertSame(['DELETE', "/v1/wishlists/{$recent->getKey()}/offers/{$first->getKey()}"], [$delete['method'], $delete['endpoint']]);

        $this->api($this->member(), 'DELETE', '/api'.$delete['endpoint'])->assertNotFound();
        $this->api($member, 'DELETE', '/api'.$delete['endpoint'])->assertNoContent();
        $this->assertSame([(string) $second->getKey()], array_column($this->list($member, $recent)->json('data.items'), 'id'));
    }

    public function test_recently_viewed_keeps_the_latest_fifty(): void
    {
        $member = $this->member();
        $offers = Offer::factory()->count(Wishlist::RECENT_LIMIT + 2)->create(['status' => 'published']);
        foreach ($offers as $index => $offer) {
            $this->travelTo(now()->addSeconds($index + 1));
            app(WishlistService::class)->recordView($member, $offer);
        }

        $recent = app(WishlistService::class)->recentList($member);
        $this->assertSame(Wishlist::RECENT_LIMIT, $recent?->items()->count());
        $this->assertFalse($recent->items()->whereIn('offer_id', $offers->take(2)->modelKeys())->exists());
    }

    public function test_the_home_block_shows_the_latest_viewed_offers_and_links_to_the_list(): void
    {
        $member = $this->member();
        $this->api($member, 'GET', '/api/v1/wishlists/recent')->assertOk()->assertExactJson(['data' => null]);
        $this->api(null, 'GET', '/api/v1/wishlists/recent')->assertUnauthorized();

        $offers = Offer::factory()->count(12)->create(['status' => 'published']);
        foreach ($offers as $index => $offer) {
            $this->travelTo(now()->addSeconds($index + 1));
            app(WishlistService::class)->recordView($member, $offer);
        }
        $offers->first()?->update(['status' => 'archived']);

        $data = $this->api($member, 'GET', '/api/v1/wishlists/recent')->assertOk()->json('data');
        $recent = app(WishlistService::class)->recentList($member);
        $this->assertSame('Récemment consultés', $data['title']);
        $this->assertSame('/wishlists/'.$recent?->getKey(), $data['link']);
        // Les dix dernières, la dernière ouverte d'abord.
        $this->assertSame($offers->reverse()->take(10)->map(fn (Offer $offer): string => (string) $offer->getKey())->values()->all(), array_column($data['items'], 'id'));
        $this->assertSame('/offers/'.$offers->last()?->getKey(), $data['items'][0]['link']);
    }

    public function test_old_favorites_are_copied_into_a_favorites_list_per_member(): void
    {
        $member = $this->member();
        $english = User::factory()->create(['locale' => 'en']);
        [$one, $two] = Offer::factory()->count(2)->create(['status' => 'published'])->all();
        foreach ([[$member, $one], [$member, $two], [$english, $one]] as [$user, $offer]) {
            DB::table('offer_favorites')->insert(['user_id' => $user->getKey(), 'offer_id' => $offer->getKey(), 'created_at' => now(), 'updated_at' => now()]);
        }

        $migration = require base_path('Modules/Offer/database/migrations/2026_12_12_110000_copy_offer_favorites_to_wishlists.php');
        $migration->up();
        // Rejouable.
        $migration->up();

        $this->assertSame(['Favoris'], Wishlist::query()->ownedBy($member->getKey())->pluck('name')->all());
        $this->assertSame(['Favorites'], Wishlist::query()->ownedBy($english->getKey())->pluck('name')->all());
        $this->assertSame(3, WishlistItem::query()->count());
        $this->assertTrue($this->api($member, 'GET', "/api/v1/offers/{$two->getKey()}")->json('data.favorite.active'));
        // La table d'avant reste.
        $this->assertSame(3, DB::table('offer_favorites')->count());
    }
}
