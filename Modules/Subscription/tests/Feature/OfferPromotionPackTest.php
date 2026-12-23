<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Number;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * La mise en avant d'une annonce, par packs (contrat 2026-12-18-mise-en-avant-par-packs) : un pack « À la une »
 * (`offer_featured`) ou « En vedette dans la région » (`offer_boosted`) s'achète, se paie et se valide comme un pack ;
 * une annonce publiée y entre depuis sa page, sur sa colonne à elle, sans toucher à son pack de publication ; elle est
 * mise en avant tant que le pack court.
 */
class OfferPromotionPackTest extends TestCase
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

    /** @param  array<string, mixed>  $data */
    private function api(?User $user, string $method, string $uri, array $data = []): TestResponse
    {
        app('auth')->forgetGuards();
        $this->flushHeaders();
        $request = $this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
        if ($user !== null) {
            $request = $request->withToken($user->createToken('t'.uniqid())->plainTextToken);
        }

        return $request->json($method, $uri, $data);
    }

    private function plan(string $type, int $items, int $price): Subscription
    {
        return Subscription::factory()->create(['type' => $type, 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'max_items' => $items, 'price' => $price]);
    }

    /** Une annonce publiée et affichée : dans son pack de publication (les dates de la fabrique). */
    private function offer(User $owner, string $status = 'published'): Offer
    {
        return Offer::factory()->for($owner)->at(Address::factory()->for($this->cameroon)->create(['city' => 'Douala']))->create(['status' => $status]);
    }

    /** @return array<string, mixed> sa page « Abonnement » d'une mise en avant */
    private function promotionPage(User $owner, Offer $offer, string $type): array
    {
        return $this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$offer->getKey().'.'.$type)->assertOk()->json();
    }

    /** @return array<string, array<string, mixed>> les lignes de sa page, par clé */
    private function links(User $owner, Offer $offer): array
    {
        return collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$offer->getKey())->assertOk()->json('data'))->keyBy('key')->all();
    }

    public function test_an_offer_is_featured_from_its_page_like_a_partner_subscription_until_its_pack_ends(): void
    {
        Notification::fake();
        $owner = $this->member();
        $offer = $this->offer($owner);
        $publication = (int) $offer->subscription_pack_id;
        $until = $offer->expires_at->toDateString();
        $plan = $this->plan(Offer::FEATURED, 1, 10000);
        $this->plan('offer', 1, 500);

        // Sur sa page, après « Pack » : « À la une », « Mettre à la une », qui ouvre directement ses formules en panneau, sans
        // abonnement encore (décision 2026-12-19-mise-en-avant-directe) ; sans formule « En vedette dans la région », pas de ligne.
        $links = $this->links($owner, $offer);
        $record = Offer::FEATURED.'.'.$offer->getKey();
        $this->assertSame(['À la une', 'Mettre à la une', 'subscription.extend', $record, 'sheet', null], [$links['offer_featured']['label'], $links['offer_featured']['description'], $links['offer_featured']['form'], $links['offer_featured']['record'], $links['offer_featured']['opens_in'], $links['offer_featured']['menu'] ?? null]);
        $this->assertArrayNotHasKey('offer_boosted', $links);
        // Sa page « Abonnement », sans abonnement encore : à quoi il sert, « Mettre à la une » en bas, ses formules en panneau.
        $page = $this->promotionPage($owner, $offer, Offer::FEATURED);
        $this->assertSame(['À la une', $offer->subscriptionTitle('fr'), ['none'], 'Mettre à la une', 'subscription.extend', $record, 'sheet'], [$page['title'], $page['subtitle'], array_column($page['data'], 'key'), $page['footer']['label'], $page['footer']['form'], $page['footer']['record'], $page['footer']['opens_in']]);
        // Sans abonnement : à quoi il sert, en détail, sans icône (décision 2026-12-19-mise-en-avant-explication).
        $none = $page['data'][0];
        $this->assertSame(["Aucun abonnement pour l'instant", null], [$none['label'], $none['icon'] ?? null]);
        $this->assertStringContainsString("bloc « À la une », en haut de l'accueil", $none['description']);
        $this->assertStringContainsString('pack en cours', $none['description']);
        // Le tirage au hasard du bloc, quand elles sont plus nombreuses que les places (« il faut aussi dire qu'elle est
        // tirée de façon aléatoire »).
        $this->assertStringContainsString('tirées au hasard', $none['description']);

        // Ses formules, comme celles d'un partenaire : sa durée et son prix ; envoyé à sa route, puis la confirmation.
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record='.$record)->assertOk()->json('data');
        $this->assertSame(['Mettre à la une', 'Choisir cette formule', '/v1/offers/'.$offer->getKey().'/promote/offer_featured', 'next'], [$form['navigation_title'], $form['submit']['label'], $form['submit']['endpoint'], $form['submit']['success']['action']]);
        // La première : l'explication détaillée en tête, celle qu'on lisait sur la page (décision 2026-12-19-mise-en-avant-directe).
        $this->assertSame((string) __('subscription::subscription.promotion.offer_featured.details'), $form['description']);
        $this->assertSame([[(string) $plan->getKey(), '1 mois']], array_map(fn (array $option): array => [$option['value'], $option['label']], $form['fields'][0]['options']));

        // Choisie : son pack à elle, d'une place, en attente de paiement ; son pack de publication et son affichage ne
        // changent pas ; ensuite la confirmation, sa référence et comment payer.
        $next = $this->api($owner, 'POST', '/api/v1/offers/'.$offer->getKey().'/promote/offer_featured', ['subscription' => [(string) $plan->getKey()]])->assertOk()->json('next');
        $pack = SubscriptionPack::query()->where('type', Offer::FEATURED)->sole();
        $purchase = $pack->pendingSubscription();
        $this->assertSame('/forms/subscription.confirmation?record='.$purchase->getKey(), $next);
        $confirmation = $this->api($owner, 'GET', '/api/v1/forms/subscription.confirmation?record='.$purchase->getKey())->assertOk()->json('data');
        // « Abonnement » et non « pack » ; le titre de l'annonce sous le titre du panneau.
        $this->assertSame(['Mettre à la une', $offer->subscriptionTitle('fr')], [$confirmation['navigation_title'], $confirmation['navigation_subtitle']]);
        $payment = $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.payment?record='.$pack->getKey())->assertOk()->json('data');
        $this->assertSame(['À la une', '1 mois · '.Number::currency(10000, 'XAF', 'fr'), $offer->subscriptionTitle('fr')], [$payment['fields'][0]['label'], $payment['fields'][0]['default'], $payment['navigation_subtitle']]);
        $this->assertSame('Abonnement À la une', $pack->titleLabel('fr'));
        // Son fil : le titre de l'annonce en titre, « À la une · 1 mois » dessous (décision 2026-12-18-mise-en-avant-fil-titre).
        $thread = $this->api($owner, 'GET', '/api/v1'.$pack->conversationLinkFor('subscription', $owner))->assertOk()->json('data');
        $this->assertSame([$offer->subscriptionTitle('fr'), 'À la une · 1 mois'], [$thread['title'], $thread['type_label']]);
        // Dans le contenu, son en-tête : le titre de l'annonce, sa sorte dessous.
        $this->assertSame([$offer->subscriptionTitle('fr'), 'À la une'], [$thread['heading']['title'], $thread['heading']['subtitle']]);
        // Sa carte dans « Messages » : « Abonnement » seul, sa sorte dessous.
        $card = $pack->conversationCard('subscription', $owner);
        $this->assertSame('Abonnement', $card['name']);
        $this->assertStringStartsWith("Abonnement\nÀ la une · 1 mois", $card['context']);
        $this->assertStringStartsWith('Votre demande est enregistrée', $confirmation['description']);
        $this->assertSame(['À la une', '1 mois · '.Number::currency(10000, 'XAF', 'fr')], [collect($confirmation['fields'])->firstWhere('name', 'plan')['label'], collect($confirmation['fields'])->firstWhere('name', 'plan')['default']]);
        $offer->refresh();
        $this->assertSame([(int) $pack->getKey(), 1, $publication, $until], [(int) $offer->featured_pack_id, (int) $pack->max_items, (int) $offer->subscription_pack_id, $offer->expires_at->toDateString()]);
        $this->assertFalse($offer->isFeatured());
        // En attente : « Paiement en attente » ; sa page : la pastille, « Paiement » qui ouvre son panneau, « Messages »,
        // et pas de « Prolonger » ; pas dans « Mes packs ».
        $this->assertSame('Paiement en attente', $this->links($owner, $offer)['offer_featured']['description']);
        $page = $this->promotionPage($owner, $offer, Offer::FEATURED);
        $this->assertSame(['Paiement en attente'], array_column($page['header']['tags'], 'label'));
        $payment = collect($page['data'])->firstWhere('key', 'payment');
        $this->assertSame(['Paiement', '1 mois · '.Number::currency(10000, 'XAF', 'fr'), 'subscription.pack.payment', (string) $pack->getKey()], [$payment['label'], $payment['description'], $payment['form'], $payment['record']]);
        $this->assertNull($page['footer']);
        $this->assertNotContains((string) $pack->getKey(), array_column($this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->json('data.items'), 'id'));

        // Validé : à la une, en tête de la recherche et dans « À la une » ; la ligne dit jusqu'à quand et propose de prolonger.
        app(SubscriptionService::class)->validate($purchase, null, PaymentMethodEnum::ORANGE_MONEY);
        $offer = $offer->fresh();
        $this->assertTrue($offer->isFeatured());
        $this->offer($this->member());
        $this->assertSame((string) $offer->getKey(), $this->api(null, 'GET', '/api/v1/lists/offer.browse')->json('data.items.0.id'));
        $this->assertContains((string) $offer->getKey(), array_column($this->api(null, 'GET', '/api/v1/home')->json('data.featured'), 'id'));
        // Sa deuxième ligne : ses pastilles, « Expire le … » (décision 2026-12-20-mise-en-avant-ligne-expire).
        $this->assertStringStartsWith('Expire', $this->links($owner, $offer)['offer_featured']['description']);
        // Sa page : sa période, et « Prolonger l'abonnement » en bas.
        $page = $this->promotionPage($owner, $offer, Offer::FEATURED);
        // Puis ses apparitions et ouvertures dans le bloc, sur 30 jours (décision 2026-12-20-statistiques-zones-mises-en-avant).
        $this->assertSame(['period', 'payment', 'messages', 'featured_stats'], array_column($page['data'], 'key'));
        $this->assertSame(["Prolonger l'abonnement", $record], [$page['footer']['label'], $page['footer']['record']]);
        $this->assertSame($until, $offer->expires_at->toDateString());

        // Prolongée : le même pack, un mois de plus.
        $end = $pack->fresh()->expires_at->copy();
        $this->api($owner, 'POST', '/api/v1/offers/'.$offer->getKey().'/promote/offer_featured', ['subscription' => [(string) $plan->getKey()]])->assertOk();
        app(SubscriptionService::class)->validate($pack->fresh()->pendingSubscription(), null);
        $this->assertSame(1, SubscriptionPack::query()->where('type', Offer::FEATURED)->count());
        $this->assertTrue($pack->fresh()->expires_at->gt($end));

        // « Mes annonces » : le filtre « Mise en avant ».
        $mine = fn (array $types): array => array_column($this->api($owner, 'GET', '/api/v1/lists/offer.mine?'.http_build_query(['filter' => ['promotion' => $types]]))->json('data.items'), 'id');
        $this->assertSame([(string) $offer->getKey()], $mine([Offer::FEATURED]));
        $this->assertSame([], $mine([Offer::BOOSTED]));
        $this->assertSame([(string) $offer->getKey()], $mine([Offer::FEATURED, Offer::BOOSTED]));

        // Le pack fini : plus à la une.
        $this->travelTo($pack->fresh()->expires_at->copy()->addDay());
        $this->assertFalse($offer->fresh()->isFeatured());
        $this->assertSame([], $mine([Offer::FEATURED]));
    }

    public function test_a_free_promotion_starts_at_once_and_a_draft_keeps_its_pack_but_is_not_shown(): void
    {
        $owner = $this->member();
        $offer = $this->offer($owner);
        $draft = $this->offer($owner, 'draft');
        $free = $this->plan(Offer::BOOSTED, 1, 0);

        // Un brouillon sans pack : pas de ligne de mise en avant.
        $this->assertArrayNotHasKey('offer_boosted', $this->links($owner, $draft));
        // L'annonce d'un autre compte : introuvable.
        $this->api($this->member(), 'POST', '/api/v1/offers/'.$offer->getKey().'/promote/offer_boosted', ['subscription' => [(string) $free->getKey()]])->assertNotFound();

        // Gratuite : validée aussitôt, en tête du carrousel de sa région.
        $this->api($owner, 'POST', '/api/v1/offers/'.$offer->getKey().'/promote/offer_boosted', ['subscription' => [(string) $free->getKey()]])->assertOk();
        $offer = $offer->fresh();
        $this->assertTrue($offer->isBoosted());
        Offer::factory()->count(3)->for($this->member())->at(Address::factory()->for($this->cameroon)->create(['city' => 'Douala']))->create(['status' => 'published']);
        $this->assertSame((string) $offer->getKey(), $this->api(null, 'GET', '/api/v1/home')->json('data.carousels.0.items.0.id'));

        // Repassée en brouillon : elle garde ses packs, mais n'est plus montrée.
        $offer->update(['status' => 'draft']);
        $this->assertNotNull($offer->fresh()->boosted_pack_id);
        $this->assertNotContains((string) $offer->getKey(), array_column($this->api(null, 'GET', '/api/v1/home')->json('data.carousels.0.items'), 'id'));
        // Archivée ou désactivée : de même ; republiée, elle reprend tout (décision
        // 2026-12-22-statut-sans-effet-sur-les-packs).
        $packs = [$offer->fresh()->boosted_pack_id, $offer->fresh()->subscription_pack_id];
        foreach (['archived', 'deactivated'] as $status) {
            $offer->fresh()->forceFill(['status' => $status])->save();
            $this->assertSame($packs, [$offer->fresh()->boosted_pack_id, $offer->fresh()->subscription_pack_id]);
            $this->assertNotContains((string) $offer->getKey(), array_column($this->api(null, 'GET', '/api/v1/home')->json('data.carousels.0.items'), 'id'));
            // Sa page : sa mise en avant et sa fin, sans rien à prolonger ; son pack, d'où la retirer.
            $links = $this->links($owner, $offer);
            $this->assertStringStartsWith('Expire', $links['offer_boosted']['description']);
            $this->assertSame('pack.'.$packs[1], $links['subscription']['menu']);
            $this->assertNull($this->promotionPage($owner, $offer, Offer::BOOSTED)['footer']);
            $this->api($owner, 'POST', '/api/v1/offers/'.$offer->getKey().'/promote/offer_boosted', ['subscription' => [(string) $free->getKey()]])->assertForbidden();
        }
        $offer->fresh()->forceFill(['status' => 'published'])->save();
        $this->assertSame((string) $offer->getKey(), $this->api(null, 'GET', '/api/v1/home')->json('data.carousels.0.items.0.id'));
        // Supprimée : elle les quitte tous.
        $offer->fresh()->delete();
        $gone = Offer::withTrashed()->find($offer->getKey());
        $this->assertSame([null, null], [$gone->boosted_pack_id, $gone->subscription_pack_id]);
    }

    public function test_a_promotion_never_moves_to_another_offer(): void
    {
        Notification::fake();
        $owner = $this->member();
        [$offer, $other] = [$this->offer($owner), $this->offer($owner)];
        $plan = $this->plan(Offer::FEATURED, 1, 0);

        // Le formulaire le dit, à l'achat comme à la prolongation, dans les trois langues.
        $only = 'Cet abonnement vaut uniquement pour cette annonce : il ne peut pas être passé à une autre.';
        $form = fn (): string => (string) $this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer_featured.'.$offer->getKey())->assertOk()->json('data.description');
        $this->assertStringContainsString($only, $form());
        // Les formules sont juste dessous : plus de « Choisissez une formule avec … », reste de l'ancienne page.
        $this->assertStringNotContainsString('Choisissez une formule', $form());
        $this->api($owner, 'POST', '/api/v1/offers/'.$offer->getKey().'/promote/offer_featured', ['subscription' => [(string) $plan->getKey()]])->assertOk();
        $pack = SubscriptionPack::query()->where('type', Offer::FEATURED)->sole();
        $this->travelTo($pack->expires_at->copy()->subDay());
        $this->assertStringContainsString($only, $form());
        // À la prolongation aussi : elle n'est mise en avant que publiée et dans un pack en cours ; un partenaire, affiché.
        $this->assertStringContainsString('Votre annonce doit être publiée et affichée (dans un pack en cours)', $form());
        foreach (['fr' => ['publiée et affichée', 'Il doit être affiché'], 'en' => ['published and displayed', 'It must be displayed'], 'de' => ['veröffentlicht und angezeigt', 'Er muss angezeigt sein']] as $locale => [$offerText, $partnerText]) {
            foreach ([Offer::FEATURED => $offerText, Offer::BOOSTED => $offerText, 'partner_featured' => $partnerText] as $type => $text) {
                $this->assertStringContainsString($text, __("subscription::subscription.promotion.$type.intro", [], $locale));
            }
        }
        foreach (['en' => 'for this listing only', 'de' => 'nur für dieses Inserat'] as $locale => $text) {
            foreach (Offer::PROMOTION_TYPES as $type) {
                $this->assertStringContainsString($text, __("subscription::subscription.promotion.$type.details", [], $locale));
                $this->assertStringContainsString($text, __("subscription::subscription.promotion.$type.intro", [], $locale));
            }
        }

        // Par un appel direct : ni la retirer, ni en mettre une autre, ni choisir son pack, ni en prendre un seul.
        $url = '/api/v1/subscription-packs/'.$pack->getKey().'/offers';
        $this->api($owner, 'DELETE', $url.'/'.$offer->getKey())->assertUnprocessable();
        $this->api($owner, 'POST', $url, ['offers' => [$other->getKey()]])->assertUnprocessable();
        $this->api($owner, 'POST', '/api/v1/subscription-packs/take/offer_featured/'.$other->getKey(), ['plan' => [(string) $plan->getKey()], 'name' => 'X'])->assertUnprocessable();
        $this->api($owner, 'POST', '/api/v1/subscription-packs', ['plan' => [(string) $plan->getKey()], 'name' => 'X'])->assertUnprocessable();
        $this->assertSame([(int) $pack->getKey(), null], [(int) $offer->fresh()->featured_pack_id, $other->fresh()->featured_pack_id]);
        // Vide après une suppression : toujours pas.
        $offer->fresh()->delete();
        $this->api($owner, 'POST', $url, ['offers' => [$other->getKey()]])->assertUnprocessable();
        $this->assertSame(1, SubscriptionPack::query()->where('type', Offer::FEATURED)->count());
    }

    public function test_the_status_field_says_what_the_offer_keeps(): void
    {
        $owner = $this->member();
        $offer = $this->offer($owner);
        $help = fn (): ?string => collect($this->api($owner, 'GET', '/api/v1/forms/offer.offer?record='.$offer->getKey())->assertOk()->json('data.fields'))->firstWhere('name', 'status')['help'] ?? null;

        $this->assertSame(__('offer::offer.status_keeps.pack', [], 'fr'), $help());
        $free = $this->plan(Offer::BOOSTED, 1, 0);
        $this->api($owner, 'POST', '/api/v1/offers/'.$offer->getKey().'/promote/offer_boosted', ['subscription' => [(string) $free->getKey()]])->assertOk();
        $this->assertSame(__('offer::offer.status_keeps.both', [], 'fr'), $help());
        $offer->fresh()->leavePack();
        $this->assertSame(__('offer::offer.status_keeps.promotion', [], 'fr'), $help());
        $offer->fresh()->leaveAllPacks();
        $this->assertNull($help());
    }

    /**
     * Un abonnement « En vedette dans la région » se supprime quand il ne court pas (décision
     * 2026-12-18-supprimer-abonnement-partout) : le lien rouge sur sa page, le formulaire sous le titre de l'annonce ;
     * l'annonce en sort et garde son pack de publication.
     */
    public function test_a_promotion_not_running_can_be_deleted_from_its_page(): void
    {
        Notification::fake();
        $owner = $this->member();
        $offer = $this->offer($owner);
        $publication = (int) $offer->subscription_pack_id;
        $plan = $this->plan(Offer::BOOSTED, 1, 5000);
        $this->api($owner, 'POST', '/api/v1/offers/'.$offer->getKey().'/promote/offer_boosted', ['subscription' => [(string) $plan->getKey()]])->assertOk();
        $pack = SubscriptionPack::query()->where('type', Offer::BOOSTED)->sole();

        $remove = collect($this->promotionPage($owner, $offer, Offer::BOOSTED)['data'])->last();
        $this->assertSame(['remove', 'subscription.pack.delete', (string) $pack->getKey(), true], [$remove['key'], $remove['form'], $remove['record'], $remove['destructive']]);
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.delete?record='.$pack->getKey())->assertOk()->json('data');
        $this->assertSame(["Supprimer l'abonnement", $offer->subscriptionTitle('fr'), 'En vedette dans la région'], [$form['navigation_title'], $form['navigation_subtitle'], $form['title']]);

        $this->api($owner, 'DELETE', '/api/v1/subscription-packs/'.$pack->getKey())->assertNoContent();
        $offer->refresh();
        $this->assertSame([null, $publication], [$offer->boosted_pack_id, (int) $offer->subscription_pack_id]);
        $this->assertSame(['none'], array_column($this->promotionPage($owner, $offer, Offer::BOOSTED)['data'], 'key'));
    }
}
