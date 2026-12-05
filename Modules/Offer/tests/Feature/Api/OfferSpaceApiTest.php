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
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Tests\TestCase;

/**
 * La page d'une offre, ouverte par sa carte de « Mes offres », sur le modèle de la page d'un partenaire (décision
 * 2026-12-05-page-offre) : pour son propriétaire seul ; en tête sa photo, son titre, sa ligne de type ; « Informations »,
 * « Calendrier », « Abonnement », « Statistiques » ; un menu ⋮ et « Prolonger » en bas quand c'est proposé.
 */
class OfferSpaceApiTest extends TestCase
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
        $user = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now()]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    private function home(User $owner, string $status = 'published'): Offer
    {
        return Offer::factory()->for($owner, 'user')->create([
            'status' => $status, 'price' => '45000', 'views_count' => 12, 'clicks_count' => 3,
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished'],
        ]);
    }

    public function test_the_card_opens_the_page_served_to_its_owner_only(): void
    {
        $owner = $this->member();
        $offer = $this->home($owner);
        Booking::factory()->for($offer)->for($this->member())->status(BookingStatusEnum::PENDING)->create(['check_in' => today()->addDays(3), 'check_out' => today()->addDays(5)]);

        // La carte ouvre la page, sans menu.
        $card = collect($this->asUser($owner)->getJson('/api/v1/lists/offer.mine')->assertOk()->json('data.items'))->firstWhere('id', (string) $offer->getKey());
        $this->assertSame("/profile/menu/offer.{$offer->getKey()}", $card['link']);
        $this->assertSame([], $card['actions']);
        // Ses compteurs restent : une demande en attente.
        $this->assertSame('1 demande en attente', collect($card['counters'])->first()['label']);

        // Un autre compte : introuvable.
        $this->asUser($this->member())->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->assertNotFound();
        $this->asUser($owner)->getJson('/api/v1/auth/me/menu/offer.999999')->assertNotFound();

        $page = $this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->assertOk()->json();
        [$title, $line] = OfferCardTitle::composedFirst($offer->fresh(), 'fr');
        $this->assertSame([$title, $title, $line, 1, true], [$page['title'], $page['header']['title'], $page['header']['subtitle'], $page['header']['subtitle_lines'], $page['header']['image_placeholder']]);

        $links = collect($page['data'])->keyBy('key');
        $this->assertSame(['information', 'calendar', 'subscription', 'statistics'], $links->keys()->all());
        // « Informations » : le formulaire de l'offre, entier.
        $this->assertSame(['offer.offer', (string) $offer->getKey()], [$links['information']['form'], $links['information']['record']]);
        // « Calendrier » : ses demandes en attente, ouvert sur la première à traiter.
        $this->assertSame('1 demande en attente', $links['calendar']['description']);
        $this->assertStringStartsWith("/offers/{$offer->getKey()}/calendar?day=", $links['calendar']['link']);
        // « Statistiques » : ses vues et ses favoris, puis la sous-page.
        $this->assertSame('12 vues · Aucun favori', $links['statistics']['description']);
        $stats = collect($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}.stats")->assertOk()->json('data'))->keyBy('key');
        $this->assertSame(['12', '3', '0', 'Aucun avis'], [$stats['views']['description'], $stats['clicks']['description'], $stats['saves']['description'], $stats['rating']['description']]);
        $this->assertTrue($stats['views']['info']);
        // Une note : la moyenne et le nombre d'avis ; une offre qui ne montre pas ses avis (brouillon) : pas de note.
        $offer->forceFill(['reviews_avg_rating' => 4.5, 'reviews_count' => 3])->save();
        $rating = collect($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}.stats")->json('data'))->firstWhere('key', 'rating');
        $this->assertSame('4,5 · 3 avis', $rating['description']);
        $draft = $this->home($owner, 'draft');
        $this->assertNotContains('rating', array_column($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$draft->getKey()}.stats")->json('data'), 'key'));
        // Sans domaine actif : pas de page.
        config(['offer.domain' => null]);
        $this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->assertNotFound();
        config(['offer.domain' => 'rental']);

        // Le menu ⋮ : sa fiche, « Dépublier » non (une demande en cours), « Supprimer » non (une demande en cours).
        $this->assertSame(['public'], array_column($page['menu'], 'key'));
    }

    public function test_a_draft_offers_publish_and_delete_and_no_subscription(): void
    {
        $owner = $this->member();
        $draft = $this->home($owner, 'draft');

        $page = $this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$draft->getKey()}")->assertOk()->json();
        // Un brouillon : pas d'« Abonnement » ni de « Prolonger ».
        $this->assertNotContains('subscription', array_column($page['data'], 'key'));
        $this->assertNull($page['footer']);
        $menu = collect($page['menu'])->keyBy('key');
        $this->assertSame(['public', 'publish', 'remove'], $menu->keys()->all());
        $this->assertSame(['POST', "/v1/offers/{$draft->getKey()}/publish", 'reload'], [$menu['publish']['method'], $menu['publish']['endpoint'], $menu['publish']['success']['action']]);
        $this->assertSame(['Retirer', 'Retirer cette offre ?', true, 'back'], [$menu['remove']['label'], $menu['remove']['confirm'], $menu['remove']['destructive'], $menu['remove']['success']['action']]);

        // Publiée, sans demande : « Dépublier ».
        $this->asUser($owner)->postJson("/api/v1/offers/{$draft->getKey()}/publish")->assertNoContent();
        $this->assertContains('unpublish', array_column($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$draft->getKey()}")->json('menu'), 'key'));
    }
}
