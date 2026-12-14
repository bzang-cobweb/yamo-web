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
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * Les abonnements d'offres en packs (contrat 2026-12-14-abonnements-packs) : une formule de N offres ouvre un pack du
 * compte ; ses autres offres y entrent à la main, jusqu'à N, aux mêmes dates ; le prolonger les prolonge toutes ;
 * dépubliée ou supprimée, une offre libère sa place. Les partenaires ne changent pas.
 */
class SubscriptionPackTest extends TestCase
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

    /** Une offre publiée, jamais affichée. */
    private function offer(User $owner): Offer
    {
        return Offer::factory()->for($owner)->create(['status' => 'published', 'country_id' => $this->cameroon->getKey(), 'starts_at' => null, 'expires_at' => null]);
    }

    /** Un pack d'un mois de `$items` offres (décision 2026-12-14-packs-mensuels). */
    private function plan(int $items, int $price = 30000): Subscription
    {
        return Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'max_items' => $items, 'price' => $price]);
    }

    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        // Le compte de la requête précédente oublié : chaque appel par son jeton.
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('t'.uniqid())->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->json($method, $uri, $data);
    }

    /** @return list<string> les choix du formulaire « Prolonger » de `$offer` */
    private function choices(User $owner, Offer $offer): array
    {
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$offer->getKey())->assertOk()->json('data');
        $field = collect($form['steps'][0]['fields'] ?? $form['fields'])->firstWhere('name', 'subscription');

        return array_map(fn (array $option): string => (string) $option['value'], $field['options']);
    }

    /** @return array{0: string|null, 1: string|null} */
    private function dates(Offer $offer): array
    {
        $offer = $offer->fresh();

        return [$offer->starts_at?->toDateString(), $offer->expires_at?->toDateString()];
    }

    public function test_a_pack_holds_up_to_its_number_of_offers_added_by_hand(): void
    {
        $owner = $this->member();
        [$a, $b, $c, $d] = [$this->offer($owner), $this->offer($owner), $this->offer($owner), $this->offer($owner)];
        $three = $this->plan(3);
        $single = $this->plan(1, 12000);
        $service = app(SubscriptionService::class);

        // La première prend le pack de 3 ; payé, l'équipe le valide : un pack du compte, qui la contient.
        $this->api($owner, 'POST', "/api/v1/offers/{$a->getKey()}/extend", ['subscription' => $three->getKey()])->assertNoContent();
        $subscription = UserSubscription::query()->sole();
        $this->assertNull($subscription->subscription_pack_id);
        $service->validate($subscription, null);
        $pack = SubscriptionPack::query()->sole();
        $this->assertSame([(int) $owner->getKey(), 3, (int) $pack->getKey()], [$pack->user_id, $pack->max_items, (int) $subscription->fresh()->subscription_pack_id]);
        $end = today()->addMonthsNoOverflow(1)->subDay()->toDateString();
        $this->assertSame([today()->toDateString(), $end], $this->dates($a));

        // Un pack dure un mois : une formule d'offre de plusieurs mois n'est pas proposée.
        Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 3, 'max_items' => 3, 'price' => 80000]);

        // Rien n'entre d'office : la deuxième, publiée, n'a ni pack ni dates.
        $this->assertSame([null, null], $this->dates($b));
        // Son formulaire propose d'abord le pack, puis les formules.
        $this->assertSame(['pack.'.$pack->getKey(), (string) $single->getKey(), (string) $three->getKey()], $this->choices($owner, $b));
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$b->getKey())->json('data');
        $option = collect($form['steps'][0]['fields'] ?? $form['fields'])->firstWhere('name', 'subscription')['options'][0];
        $this->assertSame('Ajouter à mon pack de 3 offres', $option['label']);
        $this->assertStringStartsWith('2 places libres · jusqu’au', str_replace("'", '’', $option['hint']));

        // Ajoutée à la main : les dates du pack, sans nouvel abonnement.
        $this->api($owner, 'POST', "/api/v1/offers/{$b->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertNoContent();
        $this->api($owner, 'POST', "/api/v1/offers/{$c->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertNoContent();
        $this->assertSame([today()->toDateString(), $end], $this->dates($b));
        $this->assertSame([today()->toDateString(), $end], $this->dates($c));
        $this->assertSame(1, UserSubscription::query()->count());
        // Sa page : « Pack · 3 sur 3 offres ».
        $line = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$b->getKey())->json('data'))->firstWhere('key', 'subscription')['description'];
        $this->assertStringEndsWith('Pack · 3 sur 3 offres', $line);

        // Plein : la quatrième ne se voit plus proposer le pack, et le serveur le refuse.
        $this->assertSame([(string) $single->getKey(), (string) $three->getKey()], $this->choices($owner, $d));
        $this->api($owner, 'POST', "/api/v1/offers/{$d->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertUnprocessable()->assertJsonValidationErrors(['subscription']);
        // Pas d'un autre compte.
        $stranger = $this->offer($this->member());
        $this->api($stranger->user, 'POST', "/api/v1/offers/{$stranger->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertUnprocessable();

        // Dépubliée, une offre libère sa place et perd ses dates ; la quatrième la prend.
        $c->update(['status' => 'draft']);
        $this->assertSame([null, null, null], [$c->fresh()->subscription_pack_id, ...$this->dates($c)]);
        $this->api($owner, 'POST', "/api/v1/offers/{$d->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertNoContent();
        $this->assertSame((int) $pack->getKey(), (int) $d->fresh()->subscription_pack_id);
        // Supprimée aussi.
        $b->delete();
        $this->assertNull(Offer::withTrashed()->find($b->getKey())->subscription_pack_id);
        $this->assertSame(1, $pack->fresh()->freePlaces());

        // Passée à un autre compte au back-office : plus dans le pack de l'ancien ; un autre pays aussi.
        $d->fresh()->update(['user_id' => $this->member()->getKey()]);
        $this->assertSame([null, null, null], [$d->fresh()->subscription_pack_id, ...$this->dates($d)]);
        $a->fresh()->update(['country_id' => Country::factory()->create(['code' => 'GA'])->getKey()]);
        $this->assertNull($a->fresh()->subscription_pack_id);
    }

    public function test_extending_from_one_offer_extends_its_whole_pack(): void
    {
        $owner = $this->member();
        [$a, $b] = [$this->offer($owner), $this->offer($owner)];
        $three = $this->plan(3);
        $bigger = $this->plan(5, 45000);
        $service = app(SubscriptionService::class);
        $service->validate($service->request($a, $three, $owner), null);
        $pack = SubscriptionPack::query()->sole();
        $service->join($b, $pack->getKey());

        // Dans ses derniers jours.
        $pack->update(['expires_at' => today()->addDays(2)]);
        $pack->syncMembers();
        // Depuis la deuxième : seulement les formules de sa taille, pas de passage à un plus grand pack.
        $this->assertSame([(string) $three->getKey()], $this->choices($owner, $b));
        $this->api($owner, 'POST', "/api/v1/offers/{$b->getKey()}/extend", ['subscription' => $bigger->getKey()])->assertUnprocessable();
        $this->api($owner, 'POST', "/api/v1/offers/{$b->getKey()}/extend", ['subscription' => $three->getKey()])->assertNoContent();
        $extension = UserSubscription::query()->latest('id')->first();
        $this->assertSame((int) $pack->getKey(), (int) $extension->subscription_pack_id);
        // En attente pour le pack : ni l'une ni l'autre ne peut reprendre.
        $this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$a->getKey())->assertForbidden();

        $service->validate($extension, null);
        $end = today()->addDays(2)->addMonthsNoOverflow(1)->toDateString();
        $this->assertSame($end, $this->dates($a)[1]);
        $this->assertSame($end, $this->dates($b)[1]);
        $this->assertSame(1, SubscriptionPack::query()->count());

        // À sa fin, aucune n'est plus affichée.
        $pack->fresh()->forceFill(['expires_at' => today()->subDay()])->save();
        $pack->fresh()->syncMembers();
        $this->assertSame(0, Offer::query()->inDisplayPeriod()->whereKey([$a->getKey(), $b->getKey()])->count());
    }

    public function test_an_unoffered_plan_is_hidden_but_running_subscriptions_still_show(): void
    {
        $owner = $this->member();
        $offer = $this->offer($owner);
        $plan = $this->plan(3);
        $service = app(SubscriptionService::class);
        $service->validate($service->request($offer, $plan, $owner), null);

        // Décochée « Proposé » : plus dans « Tarifs » ni dans « Prolonger » (décision 2026-12-14-formule-cachee-en-cours).
        $plan->update(['active' => false]);
        $this->assertSame([], array_column($this->api($owner, 'GET', '/api/v1/lists/subscription.pricing.offer')->json('data.items'), 'id'));
        $this->assertSame([], $service->plansFor($offer->fresh())->modelKeys());
        // Mais l'abonnement en cours se voit toujours : la page de l'offre, son pack, son historique.
        $line = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$offer->getKey())->json('data'))->firstWhere('key', 'subscription')['description'];
        $this->assertStringEndsWith('Pack · 1 sur 3 offres', $line);
        $history = $this->api($owner, 'GET', '/api/v1/lists/subscription.history?'.http_build_query(['filter' => ['target' => 'offer.'.$offer->getKey()]]))->assertOk()->json('data.items');
        $this->assertCount(1, $history);
    }

    public function test_a_plan_is_offered_only_within_its_period(): void
    {
        $owner = $this->member();
        $offer = $this->offer($owner);
        $service = app(SubscriptionService::class);
        // Décision 2026-12-14-formule-periode : vides, sans limite ; sinon de son début à sa fin comprise.
        $always = $this->plan(1);
        $now = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'max_items' => 5, 'price' => 1500, 'starts_at' => today(), 'expires_at' => today()]);
        Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'max_items' => 10, 'price' => 2000, 'starts_at' => today()->addDay()]);
        Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'max_items' => 20, 'price' => 3000, 'expires_at' => today()->subDay()]);

        $this->assertSame([$now->getKey(), $always->getKey()], $service->plansFor($offer)->modelKeys());
        $this->assertSame([(string) $now->getKey(), (string) $always->getKey()], array_column($this->api($owner, 'GET', '/api/v1/lists/subscription.pricing.offer')->json('data.items'), 'id'));
        // Pris dans sa période, son pack reste après sa fin.
        $service->validate($service->request($offer, $now, $owner), null);
        $this->travel(1)->days();
        $this->assertNotContains($now->getKey(), $service->plansFor($offer->fresh())->modelKeys());
        $this->assertNotNull($offer->fresh()->subscription_pack_id);
        $this->assertSame("Du {$now->starts_at->locale('fr')->isoFormat('ll')} au {$now->expires_at->locale('fr')->isoFormat('ll')}", $now->periodLabel('fr'));
    }

    public function test_partners_keep_their_own_subscriptions(): void
    {
        $partner = Partner::factory()->for($this->cameroon)->create(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => null, 'expires_at' => null]);
        $plan = Subscription::factory()->create(['type' => 'partner', 'country_id' => $this->cameroon->getKey(), 'months' => 3, 'price' => 27000]);
        $service = app(SubscriptionService::class);

        $service->validate($service->request($partner, $plan, null), null);

        $this->assertSame(0, SubscriptionPack::query()->count());
        $this->assertNull(UserSubscription::query()->sole()->subscription_pack_id);
        $this->assertSame(today()->addMonthsNoOverflow(3)->subDay()->toDateString(), $partner->fresh()->expires_at->toDateString());
        $this->assertSame([], $service->packsFor($partner)->all());
    }
}
