<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * « Mes packs » (décision 2026-12-14-mes-packs) : la liste des packs du compte dans « Espace annonceur », les offres
 * d'un pack en cartes, « Ajouter des offres » (plusieurs d'un coup, dans la limite des places) et la croix qui en retire une.
 */
class MyPacksTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function offer(User $owner, string $status = 'published'): Offer
    {
        return Offer::factory()->for($owner)->create(['status' => $status, 'country_id' => $this->cameroon->getKey(), 'starts_at' => null, 'expires_at' => null]);
    }

    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('t'.uniqid())->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->json($method, $uri, $data);
    }

    /** Un pack de `$items` offres pris et validé depuis `$offer`. */
    private function pack(Offer $offer, int $items): SubscriptionPack
    {
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'max_items' => $items, 'price' => 1000 * $items]);
        $service = app(SubscriptionService::class);
        $service->validate($service->request($offer, $plan, $offer->user), null);

        return SubscriptionPack::query()->latest('id')->firstOrFail();
    }

    public function test_the_advertiser_space_lists_my_packs_and_a_pack_shows_its_offers_as_cards(): void
    {
        $owner = $this->member();
        $first = $this->offer($owner);
        $menu = fn (): array => $this->api($owner, 'GET', '/api/v1/auth/me/menu/space')->assertOk()->json('data');
        // Sans pack : pas de lien.
        $this->assertNull(collect($menu())->firstWhere('key', 'my_packs'));

        $pack = $this->pack($first, 3);
        $ended = $this->pack($this->offer($owner), 1);
        $ended->update(['starts_at' => today()->subMonths(2), 'expires_at' => today()->subMonth()]);
        $this->pack($this->offer($this->member()), 5);

        // Sous « Tarifs », dans « Espace annonceur » : « 1 pack en cours ».
        $keys = array_column($menu(), 'key');
        $this->assertSame(array_search('offer_pricing', $keys, true) + 1, array_search('my_packs', $keys, true));
        $link = collect($menu())->firstWhere('key', 'my_packs');
        $this->assertSame(['Mes packs', 'subscription.packs.mine', 'Espace annonceur', '1 pack en cours'], [$link['label'], $link['list'], $link['group']['label'], $link['description']]);

        // Les siens seulement, en cours d'abord ; une carte ouvre ses offres.
        $items = $this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->assertOk()->json('data.items');
        $this->assertSame([(string) $pack->getKey(), (string) $ended->getKey()], array_column($items, 'id'));
        $until = $pack->fresh()->expires_at->locale('fr')->isoFormat('ll');
        $this->assertSame(['Pack 3 offres', '1/3 offres', "Jusqu'au {$until}", 'En cours'], [$items[0]['title'], $items[0]['subtitle'], $items[0]['detail'], $items[0]['tag']['label']]);
        $this->assertSame(['offer.pack', ['pack' => (string) $pack->getKey()]], [$items[0]['tap']['list'], $items[0]['tap']['filter']]);
        $this->assertSame(['Pack 1 offre', 'Terminé'], [str_replace("'", '’', $items[1]['title']), $items[1]['tag']['label']]);

        // Ses offres : en tête les informations du pack ; des cartes comme les favoris, vers leur page, une croix pour
        // retirer ; « Ajouter des offres » dans le menu ⋮ et en bas.
        $this->offer($owner);
        $offers = $this->api($owner, 'GET', '/api/v1/lists/offer.pack?'.http_build_query(['filter' => ['pack' => $pack->getKey()]]))->assertOk()->json('data');
        $this->assertSame(['Pack', 'Pack 3 offres', "1/3 offres\nJusqu'au {$until}", 'title', 'center'], [$offers['title'], $offers['heading']['title'], $offers['heading']['subtitle'], $offers['heading']['title_style'], $offers['heading']['align']]);
        $this->assertSame([(string) $first->getKey()], array_column($offers['items'], 'id'));
        // Deux petites cartes par ligne, comme les favoris.
        $this->assertSame(2, $offers['columns']);
        $card = $offers['items'][0];
        $this->assertSame('/profile/menu/offer.'.$first->getKey(), $card['link']);
        $this->assertArrayHasKey('image', $card);
        // La croix sur la photo, après confirmation.
        $this->assertSame(['Retirer du pack', "Retirer cette offre du pack ? Elle ne sera plus affichée tant qu'elle n'entre pas dans un pack.", true, true], [$card['delete']['label'], $card['delete']['confirm'], $card['delete']['on_image'], $card['delete']['confirm_on_image']]);
        $this->assertSame(['Ajouter des offres', 'subscription.pack.add', (string) $pack->getKey()], [$offers['footer']['label'], $offers['footer']['form'], $offers['footer']['record']]);
        $this->assertSame('Ajouter des offres', $offers['header_actions'][0]['label']);
        // Pas le sien : aucune carte.
        $this->assertSame([], $this->api($this->member(), 'GET', '/api/v1/lists/offer.pack?'.http_build_query(['filter' => ['pack' => $pack->getKey()]]))->json('data.items'));
    }

    public function test_offers_are_added_several_at_once_within_the_free_places_and_removed(): void
    {
        $owner = $this->member();
        $pack = $this->pack($this->offer($owner), 3);
        [$b, $c, $d] = [$this->offer($owner), $this->offer($owner), $this->offer($owner)];
        $draft = $this->offer($owner, 'draft');
        $stranger = $this->offer($this->member());

        // Le formulaire : ses offres publiées sans pack ; « 2 places libres ».
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.add?record='.$pack->getKey())->assertOk()->json('data');
        $field = collect($form['steps'][0]['fields'] ?? $form['fields'])->firstWhere('name', 'offers');
        $this->assertSame('multiselect', $field['type']);
        $this->assertEqualsCanonicalizing([(string) $b->getKey(), (string) $c->getKey(), (string) $d->getKey()], array_map(fn (array $option): string => (string) $option['value'], $field['options']));
        $this->assertSame('Pack 3 offres · 2 places libres', $form['subtitle']);
        $this->api($this->member(), 'GET', '/api/v1/forms/subscription.pack.add?record='.$pack->getKey())->assertNotFound();

        $url = '/api/v1/subscription-packs/'.$pack->getKey().'/offers';
        // Trois pour deux places, un brouillon, celle d'un autre : refusés, rien n'entre.
        $this->api($owner, 'POST', $url, ['offers' => [$b->getKey(), $c->getKey(), $d->getKey()]])->assertUnprocessable()->assertJsonValidationErrors(['offers']);
        $this->api($owner, 'POST', $url, ['offers' => [$draft->getKey()]])->assertUnprocessable();
        $this->api($owner, 'POST', $url, ['offers' => [$stranger->getKey()]])->assertUnprocessable();
        $this->api($this->member(), 'POST', $url, ['offers' => [$b->getKey()]])->assertNotFound();
        $this->assertSame(1, $pack->fresh()->usedPlaces());

        // Deux d'un coup : les dates du pack.
        $this->api($owner, 'POST', $url, ['offers' => [$b->getKey(), $c->getKey()]])->assertNoContent();
        $this->assertSame(3, $pack->fresh()->usedPlaces());
        $this->assertSame($pack->fresh()->expires_at->toDateString(), $b->fresh()->expires_at->toDateString());
        // Plein : plus de « Ajouter des offres ».
        $this->assertNull($this->api($owner, 'GET', '/api/v1/lists/offer.pack?'.http_build_query(['filter' => ['pack' => $pack->getKey()]]))->json('data.footer'));

        // La croix d'une carte : sa place libérée, ses dates effacées ; une offre hors du pack, refusée ; un autre compte,
        // introuvable.
        $this->api($this->member(), 'DELETE', $url.'/'.$c->getKey())->assertNotFound();
        $this->api($owner, 'DELETE', $url.'/'.$c->getKey())->assertNoContent();
        $this->assertSame([null, null], [$c->fresh()->subscription_pack_id, $c->fresh()->expires_at]);
        $this->api($owner, 'DELETE', $url.'/'.$d->getKey())->assertUnprocessable();
        $this->assertSame(2, $pack->fresh()->usedPlaces());

        // Un pack fini : plus rien à ajouter.
        $pack->update(['expires_at' => today()->subDay()]);
        $this->api($owner, 'POST', $url, ['offers' => [$d->getKey()]])->assertUnprocessable();
    }
}
