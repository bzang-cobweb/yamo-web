<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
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
 * Les abonnements d'offres en packs (contrats 2026-12-14-abonnements-packs et 2026-12-14-acheter-un-pack) : le compte
 * achète un pack de N offres ; ses offres y entrent à la main, jusqu'à N, aux mêmes dates ; le prolonger les prolonge
 * toutes ; archivée ou supprimée, une offre libère sa place. Les partenaires ne changent pas.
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

    /** Un pack de la formule `$plan` acheté par `$owner`, payé et validé. */
    private function bought(User $owner, Subscription $plan): SubscriptionPack
    {
        $service = app(SubscriptionService::class);
        $service->validate($service->buyPack((int) $owner->getKey(), $plan, $owner), null);

        return SubscriptionPack::query()->latest('id')->firstOrFail();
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
        $this->plan(1, 12000);

        // Le compte achète un pack de 3 ; payé, l'équipe le valide : il démarre, vide.
        $pack = $this->bought($owner, $three);
        $this->assertSame([(int) $owner->getKey(), 3, 0], [$pack->user_id, $pack->max_items, $pack->usedPlaces()]);
        $end = today()->addMonthsNoOverflow(1)->subDay()->toDateString();

        // Rien n'entre d'office : une offre publiée n'a ni pack ni dates.
        $this->assertSame([null, null], $this->dates($a));
        // Son formulaire propose seulement le pack (contrat 2026-12-14-acheter-un-pack).
        $this->assertSame(['pack.'.$pack->getKey()], $this->choices($owner, $b));
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$b->getKey())->json('data');
        $option = collect($form['steps'][0]['fields'] ?? $form['fields'])->firstWhere('name', 'subscription')['options'][0];
        // Sans nom, « Pack 3 offres » ; nommé, son nom, sa taille en deuxième ligne (« choisir un pack, ajouter le nom du
        // pack dans la radio button »).
        $this->assertSame('Pack 3 annonces', $option['label']);
        // Ses offres sur ses places (« x/y offres »), puis sa fin ; sans son prix (« oui, retirer le prix »).
        $this->assertStringStartsWith('0/3 annonces · jusqu’au ', str_replace("'", '’', $option['hint']));
        $pack->update(['name' => 'Les stars']);
        $option = collect($this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$b->getKey())->json('data.fields'))->firstWhere('name', 'subscription')['options'][0];
        $this->assertSame('Les stars', $option['label']);
        // Nommé : plus de « Pack 3 offres », « 0/3 offres » le dit (« remplace pack x offres »).
        $this->assertSame('0/3 annonces · jusqu’au '.$pack->expires_at->copy()->locale('fr')->isoFormat('ll'), str_replace("'", '’', $option['hint']));

        // Ajoutée à la main : les dates du pack, sans nouvel abonnement.
        $this->api($owner, 'POST', "/api/v1/offers/{$a->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertNoContent();
        $this->api($owner, 'POST', "/api/v1/offers/{$b->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertNoContent();
        $this->api($owner, 'POST', "/api/v1/offers/{$c->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertNoContent();
        $this->assertSame([today()->toDateString(), $end], $this->dates($a));
        $this->assertSame([today()->toDateString(), $end], $this->dates($b));
        $this->assertSame([today()->toDateString(), $end], $this->dates($c));
        $this->assertSame(1, UserSubscription::query()->count());
        // Sa page : le nom de son pack seul (« page offre lien pack mettre juste le nom du pack dans la 2eme ligne »).
        $line = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$b->getKey())->json('data'))->firstWhere('key', 'subscription')['description'];
        $this->assertSame($pack->fresh()->displayLabel('fr'), $line);

        // Plein : la quatrième ne se voit plus proposer de « Choisir un pack », mais « Prendre un pack », et le serveur
        // refuse d'y entrer.
        $this->assertSame('Prendre un pack', $this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$d->getKey())->json('footer.label'));
        $this->api($owner, 'POST', "/api/v1/offers/{$d->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertUnprocessable()->assertJsonValidationErrors(['subscription']);
        // Pas d'un autre compte.
        $stranger = $this->offer($this->member());
        $this->api($stranger->user, 'POST', "/api/v1/offers/{$stranger->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertUnprocessable();

        // Repassée en brouillon, une offre garde sa place et ses dates (décision 2026-12-14-brouillon-dans-un-pack) ;
        // archivée, de même (décision 2026-12-22-statut-sans-effet-sur-les-packs) ; retirée à la main, la quatrième la prend.
        $c->update(['status' => 'draft']);
        $this->assertSame([(int) $pack->getKey(), today()->toDateString(), $end], [(int) $c->fresh()->subscription_pack_id, ...$this->dates($c)]);
        $this->assertSame(0, $pack->fresh()->freePlaces());
        $c->fresh()->update(['status' => 'archived']);
        $this->assertSame([(int) $pack->getKey(), 0], [(int) $c->fresh()->subscription_pack_id, $pack->fresh()->freePlaces()]);
        $this->api($owner, 'DELETE', "/api/v1/subscription-packs/{$pack->getKey()}/offers/{$c->getKey()}")->assertNoContent();
        $this->assertSame([null, null, null], [$c->fresh()->subscription_pack_id, ...$this->dates($c)]);
        // Archivée, aucun pack ne lui est proposé.
        $this->api($owner, 'POST', "/api/v1/offers/{$c->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertStatus(403);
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

    public function test_a_pack_awaiting_payment_is_offered_too(): void
    {
        $owner = $this->member();
        [$a, $b] = [$this->offer($owner), $this->offer($owner)];
        $running = $this->bought($owner, $this->plan(3));
        $this->api($owner, 'POST', "/api/v1/offers/{$a->getKey()}/extend", ['subscription' => 'pack.'.$running->getKey()])->assertNoContent();
        // Un pack pris, pas encore payé : comme dans « Mes packs », on peut y mettre une offre (décision
        // 2026-12-14-offres-avant-paiement) ; « Choisir un pack » le propose aussi (« proposer aussi les packs en attente de
        // paiement »).
        $service = app(SubscriptionService::class);
        $service->buyPack((int) $owner->getKey(), $this->plan(1, 12000), $owner);
        $awaiting = SubscriptionPack::query()->latest('id')->firstOrFail();
        $this->assertTrue($awaiting->awaitsPayment());

        // Dans le pack en cours, l'offre se voit proposer le pack en attente : le lien « Pack » ouvre « Choisir un pack ».
        $this->assertSame(['pack.'.$running->getKey(), 'pack.'.$awaiting->getKey()], $this->choices($owner, $a));
        // Un autre pack où passer : le bouton « Ajouter au pack ».
        $this->assertFalse($this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$a->getKey())->json('data.submit.hidden') ?? false);
        $link = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$a->getKey())->json('data'))->firstWhere('key', 'subscription');
        $this->assertSame('subscription.extend', $link['form'] ?? null);
        // Sa deuxième ligne : « Paiement en attente » à la place de sa fin.
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$b->getKey())->json('data');
        $hints = collect(collect($form['steps'][0]['fields'] ?? $form['fields'])->firstWhere('name', 'subscription')['options'])->pluck('hint', 'value');
        $this->assertSame('0/1 annonce · Paiement en attente', $hints['pack.'.$awaiting->getKey()]);

        // Elle y entre : sans dates jusqu'à la validation du paiement.
        $this->api($owner, 'POST', "/api/v1/offers/{$b->getKey()}/extend", ['subscription' => 'pack.'.$awaiting->getKey()])->assertNoContent();
        $this->assertSame([(int) $awaiting->getKey(), null, null], [(int) $b->fresh()->subscription_pack_id, ...$this->dates($b)]);
        // Plein, il n'est plus proposé.
        $this->assertSame([], $service->packsFor($a->fresh())->all());
        // Sans autre pack avec une place, une offre dans un pack ouvre toujours « Choisir un pack », son pack seul et coché
        // (« si l'offre a déjà un pack on affiche toujours choisir un pack même s'il n'y plus de place »).
        $link = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$a->getKey())->json('data'))->firstWhere('key', 'subscription');
        $this->assertSame(['subscription.extend', 'offer.'.$a->getKey(), 'sheet'], [$link['form'] ?? null, $link['record'] ?? null, $link['opens_in'] ?? null]);
        $this->assertSame(['pack.'.$running->getKey()], $this->choices($owner, $a));
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$a->getKey())->json('data');
        $this->assertSame(['pack.'.$running->getKey()], collect($form['steps'][0]['fields'] ?? $form['fields'])->firstWhere('name', 'subscription')['default']);
        // Sans autre pack où passer, pas de bouton : l'envoyer ne changerait rien (« on ne l'envoie pas […] si on est
        // capable de savoir s'il est possible de choisir un autre pack »).
        $this->assertTrue($form['submit']['hidden'] ?? false);
        // Le laisser coché ne change rien.
        $this->api($owner, 'POST', "/api/v1/offers/{$a->getKey()}/extend", ['subscription' => 'pack.'.$running->getKey()])->assertNoContent();
        $this->assertSame((int) $running->getKey(), (int) $a->fresh()->subscription_pack_id);
    }

    public function test_extending_a_pack_extends_all_its_offers(): void
    {
        $owner = $this->member();
        [$a, $b] = [$this->offer($owner), $this->offer($owner)];
        $three = $this->plan(3);
        $bigger = $this->plan(5, 45000);
        $service = app(SubscriptionService::class);
        $pack = $this->bought($owner, $three);
        $service->join($a, $pack->getKey());
        $service->join($b, $pack->getKey());

        // Dans ses derniers jours : seulement les formules de sa taille, pas de passage à un plus grand pack.
        $pack->update(['expires_at' => today()->addDays(2)]);
        $pack->syncMembers();
        $this->assertSame([$three->getKey()], $service->plansFor($pack->fresh())->modelKeys());
        $this->api($owner, 'POST', '/api/v1/subscription-packs/'.$pack->getKey().'/extend', ['subscription' => $bigger->getKey()])->assertUnprocessable();
        $this->api($owner, 'POST', '/api/v1/subscription-packs/'.$pack->getKey().'/extend', ['subscription' => $three->getKey()])->assertNoContent();
        $extension = UserSubscription::query()->latest('id')->first();
        $this->assertSame((int) $pack->getKey(), (int) $extension->subscription_pack_id);
        // En attente : pas de deuxième demande.
        $this->api($owner, 'POST', '/api/v1/subscription-packs/'.$pack->getKey().'/extend', ['subscription' => $three->getKey()])->assertForbidden();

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

    public function test_a_pack_follows_its_last_validated_plan(): void
    {
        $owner = $this->member();
        $monthly = $this->plan(3, 30000);
        $yearly = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 12, 'max_items' => 3, 'price' => 240000]);
        $service = app(SubscriptionService::class);
        $pack = $this->bought($owner, $monthly);
        // Les montants avec leurs espaces insécables : comparés après normalisation.
        $price = fn (SubscriptionPack $pack): string => preg_replace('/\s/u', ' ', (string) $pack->priceLabel('fr'));
        $this->assertSame(['30 000 FCFA / mois', (int) $monthly->getKey()], [$price($pack), (int) $pack->subscription_id]);

        // Dans ses derniers jours, prolongé d'une autre formule de sa taille : en attente, il garde la sienne.
        $pack->update(['expires_at' => today()->addDays(2)]);
        $extension = $service->request($pack->fresh(), $yearly, $owner);
        $this->assertSame(['30 000 FCFA / mois', (int) $monthly->getKey()], [$price($pack->fresh()), (int) $pack->fresh()->subscription_id]);

        // Validé avant sa fin : il la suit aussitôt, sa période continuée (décision 2026-12-16-pack-suit-sa-derniere-formule).
        $service->validate($extension, null);
        $pack = $pack->fresh();
        $this->assertSame(['20 000 FCFA / mois', (int) $yearly->getKey()], [$price($pack), (int) $pack->subscription_id]);
        $this->assertSame(today()->addDays(2)->addMonthsNoOverflow(12)->toDateString(), $pack->expires_at->toDateString());
        // Son paiement reste celui de son achat.
        $this->assertSame((int) $monthly->getKey(), (int) $pack->purchase()->subscription_id);
    }

    public function test_an_unoffered_plan_is_hidden_but_running_subscriptions_still_show(): void
    {
        $owner = $this->member();
        $offer = $this->offer($owner);
        $plan = $this->plan(3);
        $service = app(SubscriptionService::class);
        $pack = $this->bought($owner, $plan);
        $service->join($offer, $pack->getKey());

        // Décochée « Proposé » : plus dans « Tarifs » ni dans « Prolonger ce pack » (décision 2026-12-14-formule-cachee-en-cours).
        $plan->update(['active' => false]);
        $this->assertSame([], array_column($this->api($owner, 'GET', '/api/v1/lists/subscription.pricing.offer')->json('data.items'), 'id'));
        $this->assertSame([], $service->plansFor($pack->fresh())->modelKeys());
        // Mais le pack en cours se voit toujours : la page de l'offre, son pack, son historique.
        $line = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$offer->getKey())->json('data'))->firstWhere('key', 'subscription')['description'];
        $this->assertSame($pack->fresh()->displayLabel('fr'), $line);
        $history = $this->api($owner, 'GET', '/api/v1/lists/subscription.history?'.http_build_query(['filter' => ['target' => 'pack.'.$pack->getKey()]]))->assertOk()->json('data.items');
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

        $this->assertSame([$now->getKey(), $always->getKey()], $service->plansForHolder((int) $owner->getKey(), 'offer', (int) $this->cameroon->getKey())->modelKeys());
        $this->assertSame([(string) $now->getKey(), (string) $always->getKey()], array_column($this->api($owner, 'GET', '/api/v1/lists/subscription.pricing.offer')->json('data.items'), 'id'));
        // Pris dans sa période, son pack reste après sa fin.
        $pack = $this->bought($owner, $now);
        $service->join($offer, $pack->getKey());
        $this->travel(1)->days();
        $this->assertNotContains($now->getKey(), $service->plansForHolder((int) $owner->getKey(), 'offer', (int) $this->cameroon->getKey())->modelKeys());
        $this->assertNotNull($offer->fresh()->subscription_pack_id);
        $this->assertSame("Du {$now->starts_at->locale('fr')->isoFormat('ll')} au {$now->expires_at->locale('fr')->isoFormat('ll')}", $now->periodLabel('fr'));
    }

    public function test_a_partner_subscribes_through_its_own_one_place_pack_and_keeps_it(): void
    {
        $partner = Partner::factory()->for($this->cameroon)->create(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => null, 'expires_at' => null]);
        $admin = $this->member();
        $other = $this->member();
        $partner->users()->attach([$admin->getKey() => ['is_admin' => true], $other->getKey() => ['is_admin' => true]]);
        $three = Subscription::factory()->create(['type' => 'partner', 'country_id' => $this->cameroon->getKey(), 'months' => 3, 'price' => 27000]);
        $twelve = Subscription::factory()->create(['type' => 'partner', 'country_id' => $this->cameroon->getKey(), 'months' => 12, 'price' => 90000]);
        $service = app(SubscriptionService::class);

        // Son premier abonnement crée son pack, d'une place, de son type, détenu par celui qui le prend (décision
        // 2026-12-16-pack-partenaire) ; la référence reste celle d'un partenaire.
        $first = $service->request($partner, $three, $other);
        $pack = SubscriptionPack::query()->sole();
        $this->assertSame(['partner', 1, (int) $other->getKey(), (int) $pack->getKey()], [$pack->type, $pack->max_items, (int) $pack->user_id, (int) $partner->fresh()->subscription_pack_id]);
        $this->assertTrue($first->pack->is($pack));
        $this->assertStringContainsString('PASB', $first->reference);
        $this->assertTrue($first->is($partner->fresh()->pendingSubscription()));
        $service->validate($first, null);
        $this->assertSame(today()->addMonthsNoOverflow(3)->subDay()->toDateString(), $partner->fresh()->expires_at->toDateString());

        // Une autre formule ensuite : le même pack, prolongé ; il en prend la formule.
        $this->travelTo($partner->fresh()->expires_at->copy()->subDays(2));
        $service->validate($service->request($partner->fresh(), $twelve, $admin), null);
        $this->assertSame(1, SubscriptionPack::query()->count());
        $this->assertSame((int) $twelve->getKey(), (int) $pack->fresh()->subscription_id);
        $this->assertSame($pack->fresh()->expires_at->toDateString(), $partner->fresh()->expires_at->toDateString());
        $this->assertSame(2, $partner->fresh()->subscriptions()->count());
        // Pas de place à prendre pour une offre, pas dans « Mes packs », pas supprimable tant qu'il court ; ses
        // administrateurs le gèrent.
        $this->assertSame([], $service->packsFor($partner)->all());
        $this->assertTrue(Gate::forUser($admin)->allows('manage', $pack->fresh()));
        $this->assertTrue(Gate::forUser($admin)->denies('delete', $pack->fresh()));
        $this->assertTrue($pack->fresh()->owner()?->is($partner));
    }

    /**
     * L'abonnement d'un partenaire se supprime comme un pack, quand il ne court pas (décision
     * 2026-12-18-supprimer-abonnement-partout) : un lien rouge sur sa page « Abonnement », le formulaire sous le mot
     * « abonnement » ; supprimé, le partenaire n'a plus d'abonnement et en reprend un nouveau ensuite.
     */
    public function test_a_partner_subscription_not_running_can_be_deleted_from_its_page(): void
    {
        $partner = Partner::factory()->for($this->cameroon)->create(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => null, 'expires_at' => null]);
        $admin = $this->member();
        $partner->users()->attach([$admin->getKey() => ['is_admin' => true]]);
        $plan = Subscription::factory()->create(['type' => 'partner', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'price' => 5000]);
        $service = app(SubscriptionService::class);
        $service->request($partner, $plan, $admin);
        $pack = SubscriptionPack::query()->sole();
        $page = '/api/v1/auth/me/menu/partner.'.$partner->getKey().'.subscription';

        // En attente de paiement : « Supprimer » en lien rouge, en dernier, son formulaire en panneau.
        $remove = collect($this->api($admin, 'GET', $page)->assertOk()->json('data'))->last();
        $this->assertSame(['remove', 'Supprimer', 'subscription.pack.delete', (string) $pack->getKey(), 'sheet', true], [$remove['key'], $remove['label'], $remove['form'], $remove['record'], $remove['opens_in'], $remove['destructive']]);
        $form = $this->api($admin, 'GET', '/api/v1/forms/subscription.pack.delete?record='.$pack->getKey())->assertOk()->json('data');
        $this->assertSame(["Supprimer l'abonnement", $partner->getTranslation('name', 'fr'), null], [$form['navigation_title'], $form['navigation_subtitle'], $form['title']]);
        $this->assertStringStartsWith('Supprimer cet abonnement ?', $form['description']);
        $this->assertSame('Abonnement supprimé.', $form['submit']['success']['message']);

        $this->api($admin, 'DELETE', '/api/v1/subscription-packs/'.$pack->getKey())->assertNoContent();
        $this->assertNull($partner->fresh()->subscription_pack_id);
        $this->assertSame(0, SubscriptionPack::query()->count());
        $this->assertSame(['none'], array_column($this->api($admin, 'GET', $page)->assertOk()->json('data'), 'key'));

        // Un nouvel abonnement ensuite : un nouveau pack ; validé, il court et ne se supprime plus.
        $service->validate($service->request($partner->fresh(), $plan, $admin), null);
        $running = SubscriptionPack::query()->sole();
        $this->assertNull(collect($this->api($admin, 'GET', $page)->json('data'))->firstWhere('key', 'remove'));
        $this->api($admin, 'DELETE', '/api/v1/subscription-packs/'.$running->getKey())->assertForbidden();
    }
}
