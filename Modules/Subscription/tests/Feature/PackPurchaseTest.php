<?php

namespace Modules\Subscription\Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Number;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Permission;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * Acheter un pack (contrat 2026-12-14-acheter-un-pack) : depuis « Tarifs », sans offre ; il attend le paiement dans
 * « Mes packs », avec sa référence ; l'équipe le valide ou le refuse ; validé, il démarre et reçoit des offres ; il se
 * prolonge depuis sa page ; sa conversation d'abonnement est la sienne. Depuis une offre, on choisit seulement un pack.
 */
class PackPurchaseTest extends TestCase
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

    private function admin(): User
    {
        $admin = User::factory()->create(['first_name' => '', 'last_name' => '']);
        $admin->givePermissionTo(Permission::findOrCreate(PermissionEnum::ACCESS_ADMIN->value, 'web'));

        return $admin;
    }

    /** @param  array<string, mixed>  $data */
    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        app('auth')->forgetGuards();
        $this->flushHeaders();

        return $this->withToken($user->createToken('t'.uniqid())->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->json($method, $uri, $data);
    }

    private function plan(int $items, int $price, int $months = 1, bool $once = false): Subscription
    {
        return Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => $months, 'max_items' => $items, 'price' => $price, 'once_per_target' => $once]);
    }

    private function offer(User $owner, string $status = 'published'): Offer
    {
        return Offer::factory()->for($owner)->create(['status' => $status, 'country_id' => $this->cameroon->getKey(), 'starts_at' => null, 'expires_at' => null]);
    }

    /** @return array<string, mixed> sa page : la liste de ses offres (décision 2026-12-14-page-pack-liste) */
    private function packPage(User $user, SubscriptionPack $pack): array
    {
        return $this->api($user, 'GET', '/api/v1/lists/offer.pack?'.http_build_query(['filter' => ['pack' => $pack->getKey()]]))->assertOk()->json('data');
    }

    /** Sa page (pas la liste de ses offres) : « Prolonger ce pack » en bas (décision 2026-12-17-page-pack-prolonger). */
    private function packMenu(User $user, SubscriptionPack $pack): array
    {
        return $this->api($user, 'GET', '/api/v1/auth/me/menu/pack.'.$pack->getKey())->assertOk()->json();
    }

    /** @return list<string> les actions de sa page : le bouton du bas, puis le menu ⋮ */
    private function actions(array $page): array
    {
        return array_values(array_filter([$page['footer']['label'] ?? null, ...array_column($page['header_actions'] ?? [], 'label')]));
    }

    public function test_an_advertiser_without_offers_buys_a_pack_from_pricing_and_it_starts_once_validated(): void
    {
        Notification::fake();
        Setting::current()->update(['country_payment_instructions' => [['country_id' => $this->cameroon->getKey(), 'text' => ['fr' => 'Orange Money : 6 99 00 00 00.']]]]);
        $owner = $this->member();
        $five = $this->plan(5, 1500);
        $this->plan(1, 500);

        // « Mes packs » toujours dans « Espace annonceur », même sans pack : « Aucun pack », et il ouvre « Les packs » dans un
        // panneau (décision 2026-12-16-mes-packs-sans-pack-ouvre-les-packs).
        $link = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/space')->assertOk()->json('data'))->firstWhere('key', 'my_packs');
        $this->assertSame(['Mes packs', 'subscription.pack.choose_plan', 'Aucun pack'], [$link['label'], $link['form'], $link['description']]);
        // « Voir les packs » en bas, toujours visible : « Les packs » dans un panneau (décision
        // 2026-12-16-les-packs-en-panneau) ; plus dans le menu ⋮.
        $mine = $this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->assertOk()->json('data');
        // Le « + » de la barre, plus en bas (décision 2026-12-19-mes-packs-icone-plus).
        $this->assertSame(['Voir les packs', 'subscription.pack.choose_plan', 'sheet', null], [$mine['bar_action']['label'], $mine['bar_action']['form']['form'], $mine['bar_action']['opens_in'], $mine['footer']]);
        $this->assertSame([], $mine['header_actions'] ?? []);
        $this->assertSame([], $mine['items']);

        // « Tarifs » : chaque formule se touche, après confirmation, pour être achetée.
        $card = collect($this->api($owner, 'GET', '/api/v1/lists/subscription.pricing.offer')->assertOk()->json('data.items'))->firstWhere('id', (string) $five->getKey());
        $perMonth = Number::currency(1500, 'XAF', 'fr').' par mois';
        // « Prendre ce pack » dans un panneau à la hauteur de son contenu, pas une alerte.
        $this->assertSame(['Prendre ce pack', ['form' => 'subscription.pack.buy', 'record' => (string) $five->getKey()], 'sheet'], [$card['tap']['label'], $card['tap']['form'], $card['tap']['opens_in']]);
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.buy?record='.$five->getKey())->assertOk()->json('data');
        $this->assertSame(['Pack 5 annonces', $perMonth, 'Prendre ce pack', '/v1/subscription-plans/'.$five->getKey().'/packs', 'close'], [$form['title'], $form['subtitle'], $form['submit']['label'], $form['submit']['endpoint'], $form['submit']['success']['action']]);
        $this->assertStringStartsWith('Vous recevrez la référence', $form['description']);
        $this->assertTrue($form['fit_content']);

        // Son nom, obligatoire, 50 caractères au plus (décision 2026-12-15-nom-du-pack).
        $name = collect($form['fields'])->firstWhere('name', 'name');
        $this->assertSame(['text', true, 50, 'Pack 5 annonces'], [$name['type'], $name['required'], $name['max_length'], $name['placeholder']]);
        $this->api($owner, 'POST', '/api/v1/subscription-plans/'.$five->getKey().'/packs')->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->api($owner, 'POST', '/api/v1/subscription-plans/'.$five->getKey().'/packs', ['name' => str_repeat('a', 51)])->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->assertSame(0, SubscriptionPack::query()->count());
        $this->api($owner, 'POST', '/api/v1/subscription-plans/'.$five->getKey().'/packs', ['name' => 'Studios de Douala'])->assertNoContent();
        $this->assertSame('Studios de Douala', SubscriptionPack::query()->sole()->name);

        // Un pack sans dates, à payer : son abonnement, sa référence « PK », les instructions par message.
        $pack = SubscriptionPack::query()->sole();
        $taken = UserSubscription::query()->sole();
        $this->assertSame([(int) $owner->getKey(), 5, null, null], [(int) $pack->user_id, $pack->max_items, $pack->starts_at, $pack->expires_at]);
        $this->assertSame([SubscriptionStatusEnum::PENDING, (int) $pack->getKey()], [$taken->status, (int) $taken->subscription_pack_id]);
        $this->assertMatchesRegularExpression('/^STAY-CMPKSB-[A-HJ-NP-Z2-9]{6}$/', $taken->reference);
        $sms = Notification::sent($owner, SubscriptionNotification::class)->sole()->toSms($owner);
        $this->assertStringContainsString('Pour activer « Pack 5 annonces » pendant 1 mois, payez '.Number::currency(1500, 'XAF', 'fr')." avec la référence {$taken->reference}", $sms);
        $this->assertStringEndsWith('Orange Money : 6 99 00 00 00.', $sms);

        // « Mes packs » : en attente de paiement, sans sa référence (décision 2026-12-18-cartes-packs-sans-reference) ; sa page le dit, sans offre à ajouter, avec sa conversation.
        $item = $this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->json('data.items.0');
        $this->assertSame(['Studios de Douala', '0/5 annonces', null, 'Paiement en attente', 'warning'], [$item['title'], $item['subtitle'], $item['detail'] ?? null, $item['tag']['label'], $item['tag']['tone']]);
        $page = $this->packPage($owner, $pack);
        // « Pack » dans la barre ; avant la recherche son nom, « Pack 5 offres », ses places, son prix, sa pastille (décision
        // 2026-12-15-page-pack-infos-en-tete) ; sans offre à y mettre, pas de bouton en bas ; « Messages » dans
        // le menu ⋮.
        $this->assertSame(['Annonces du pack', 'Studios de Douala', null, null, null], [$page['title'], $page['subtitle'], $page['intro'] ?? null, $page['heading'], $page['footer']]);
        $conversation = $pack->conversation(Conversation::TOPIC_SUBSCRIPTION);
        // Plus de menu ⋮ ; « Offres du pack » en titre, le nom du pack dessous (« pages offres pack […] enlever le menu »,
        // « mets "Offres du pack" ») : « Renommer », « Paiement » et « Supprimer » sont sur la page du pack.
        $this->assertSame([[], 'Annonces du pack', 'Studios de Douala'], [$page['header_actions'] ?? [], $page['title'], $page['subtitle'] ?? null]);
        $packLinks = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/pack.'.$pack->getKey())->json('data'))->keyBy('key');
        $this->assertSame(['name', 'payment', 'offers', 'messages', 'remove'], $packLinks->keys()->all());
        // Plus de « Messages » sous la recherche (« Oui, le retirer ») : il est sur la page du pack, vers sa conversation,
        // ses non lus en deuxième ligne.
        $this->assertNull($page['top_link'] ?? null);
        $this->assertSame(['Messages', $conversation->appLink(), null], [$packLinks['messages']['label'], $packLinks['messages']['link'], $packLinks['messages']['description']]);
        app(SubscriptionService::class)->message($taken, $this->admin(), 'Paiement reçu ?', fromTeam: true);
        $this->assertSame('1 message non lu', collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/pack.'.$pack->getKey())->json('data'))->firstWhere('key', 'messages')['description']);
        // « Paiement » sur la page du pack : un panneau en lecture seule, le pack, sa référence, son statut, les indications.
        $info = $packLinks['payment'];
        $this->assertSame(['subscription.pack.payment', (string) $pack->getKey()], [$info['form'], $info['record']]);
        $panel = $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.payment?record='.$pack->getKey())->assertOk()->json('data');
        $this->assertSame(['Paiement', 'Orange Money : 6 99 00 00 00.', true], [$panel['navigation_title'], $panel['description'], $panel['submit']['hidden']]);
        // Son nom sous « Paiement », la date de la demande après son statut (décision 2026-12-18-paiement-sous-titre-et-date).
        $this->assertSame(['5 annonces · '.Number::currency(1500, 'XAF', 'fr').' / mois', $taken->reference, 'Paiement en attente', $taken->created_at->copy()->locale('fr')->isoFormat('ll')], array_column($panel['fields'], 'default'));
        $this->assertSame(['Demandé le', $pack->displayLabel('fr')], [$panel['fields'][3]['label'], $panel['navigation_subtitle']]);
        $this->api($this->member(), 'GET', '/api/v1/forms/subscription.pack.payment?record='.$pack->getKey())->assertNotFound();
        // Avant le paiement, une offre y entre (décision 2026-12-14-offres-avant-paiement) : « Ajouter des offres » en bas ;
        // elle y a sa place, sans dates : pas affichée avant la validation.
        $offer = $this->offer($owner);
        $this->assertSame('Ajouter des annonces', $this->packPage($owner, $pack)['bar_action']['label']);
        $this->api($owner, 'POST', '/api/v1/subscription-packs/'.$pack->getKey().'/offers', ['offers' => [$offer->getKey()]])->assertNoContent();
        $this->assertSame([(int) $pack->getKey(), null], [(int) $offer->fresh()->subscription_pack_id, $offer->fresh()->expires_at]);
        $this->assertFalse($offer->fresh()->isVisibleToOthers());

        // Sa conversation : « Pack 5 offres », l'abonnement et sa référence, les indications de paiement.
        $thread = $this->api($owner, 'GET', '/api/v1/conversations/'.$conversation->uuid)->assertOk();
        $this->assertSame('Studios de Douala', $thread->json('data.heading.title'));
        $this->assertSame(['subscription', 'reference'], array_column($thread->json('data.info_lines'), 'key'));
        // « Pack : 5 offres · 1 500 FCFA / mois » ; sous son nom, ses places sans « Paiement en attente », déjà dans la pastille.
        $this->assertSame(['Pack', '5 annonces · '.Number::currency(1500, 'XAF', 'fr').' / mois'], [$thread->json('data.info_lines.0.label'), $thread->json('data.info_lines.0.value')]);
        $this->assertSame(['1/5 annonces', 'title'], [$thread->json('data.heading.subtitle'), $thread->json('data.heading.title_style')]);
        // Dans le menu ⋮, d'abord « Voir le pack », vers sa page ; puis « Paiement » (« fil message pour pack mettre un lien
        // vers le pack dans le menu »).
        $this->assertSame(['pack', 'Voir le pack', '/pages/pack.'.$pack->getKey()], [$thread->json('data.menu.0.key'), $thread->json('data.menu.0.label'), $thread->json('data.menu.0.link')]);
        // « Paiement » ouvre le même panneau que sur sa page (décision 2026-12-18-fil-paiement-comme-la-page).
        $this->assertSame(['Paiement', '/forms/subscription.pack.payment?record='.$pack->getKey()], [collect($thread->json('data.menu'))->firstWhere('key', 'info')['label'], collect($thread->json('data.menu'))->firstWhere('key', 'info')['link']]);
        // « Écrire » ouvre un panneau titré du nom de l'app, pas « Écrire à l'équipe ».
        $this->assertSame(config('app.name'), $this->api($owner, 'GET', '/api/v1/forms/subscription.message?record='.$taken->getKey())->assertOk()->json('data.title'));
        $this->assertSame('Orange Money : 6 99 00 00 00.', $thread->json('data.summary'));
        // Un autre compte : ni sa page, ni son achat à sa place.
        $this->assertSame([], $this->packPage($this->member(), $pack)['items']);

        // Validé : il démarre aujourd'hui pour un mois, l'offre déjà là avec lui ; d'autres, brouillons compris, y entrent.
        app(SubscriptionService::class)->validate($taken, $this->admin(), PaymentMethodEnum::ORANGE_MONEY);
        $pack->refresh();
        $this->assertSame([today()->toDateString(), today()->addMonthNoOverflow()->subDay()->toDateString()], [$pack->starts_at->toDateString(), $pack->expires_at->toDateString()]);
        // Dans « Info » de son fil, sous son nom, ses places sans date : elle est dans la pastille.
        $this->assertSame('1/5 annonces', $this->api($owner, 'GET', '/api/v1/conversations/'.$conversation->uuid)->json('data.heading.subtitle'));
        $this->assertStringContainsString("« Pack 5 annonces » court jusqu'au", Notification::sent($owner, SubscriptionNotification::class)->last()->toSms($owner));
        $draft = $this->offer($owner, 'draft');
        // L'offre ajoutée avant le paiement prend ses dates et s'affiche.
        $this->assertSame($pack->expires_at->toDateString(), $offer->fresh()->expires_at->toDateString());
        $this->assertTrue($offer->fresh()->isVisibleToOthers());
        $this->api($owner, 'POST', '/api/v1/subscription-packs/'.$pack->getKey().'/offers', ['offers' => [$draft->getKey()]])->assertNoContent();
        $this->assertSame($pack->expires_at->toDateString(), $draft->fresh()->expires_at->toDateString());
        $tag = $this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->json('data.items.0.tag');
        // Comme un partenaire (décision 2026-12-17-pastilles-des-packs).
        $this->assertSame(['Expire le '.$pack->expires_at->locale('fr')->isoFormat('ll'), 'success'], [$tag['label'], $tag['tone']]);
    }

    public function test_a_free_pack_from_pricing_starts_at_once_and_only_once_per_account(): void
    {
        Notification::fake();
        $owner = $this->member();
        $free = $this->plan(10, 0, months: 6, once: true);

        $card = collect($this->api($owner, 'GET', '/api/v1/lists/subscription.pricing.offer')->json('data.items'))->firstWhere('id', (string) $free->getKey());
        $this->assertSame('subscription.pack.buy', $card['tap']['form']['form']);
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.buy?record='.$free->getKey())->assertOk()->json('data');
        $this->assertSame(['Pack 10 annonces', 'Essai gratuit pendant 6 mois', "Il démarre aujourd'hui.", "Activer l'essai gratuit"], [$form['title'], $form['subtitle'], $form['description'], $form['submit']['label']]);
        $this->api($owner, 'POST', '/api/v1/subscription-plans/'.$free->getKey().'/packs', ['name' => 'Essai'])->assertNoContent();

        $pack = SubscriptionPack::query()->sole();
        $this->assertSame([today()->toDateString(), today()->addMonthsNoOverflow(6)->subDay()->toDateString()], [$pack->starts_at->toDateString(), $pack->expires_at->toDateString()]);
        Notification::assertNothingSentTo($owner);

        // Une seule fois : plus touchable, et refusé.
        $card = collect($this->api($owner, 'GET', '/api/v1/lists/subscription.pricing.offer')->json('data.items'))->firstWhere('id', (string) $free->getKey());
        $this->assertArrayNotHasKey('tap', array_filter($card));
        $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.buy?record='.$free->getKey())->assertNotFound();
        $this->api($owner, 'POST', '/api/v1/subscription-plans/'.$free->getKey().'/packs', ['name' => 'Essai'])->assertUnprocessable()->assertJsonValidationErrors(['subscription']);
        $this->assertSame(1, SubscriptionPack::query()->count());
        // Pas une formule de partenaire.
        $partnerPlan = Subscription::factory()->create(['type' => 'partner', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'price' => 1000]);
        $this->api($owner, 'POST', '/api/v1/subscription-plans/'.$partnerPlan->getKey().'/packs', ['name' => 'Essai'])->assertForbidden();
    }

    public function test_the_packs_panel_of_my_packs_takes_a_chosen_pack_with_a_name(): void
    {
        Notification::fake();
        $owner = $this->member();
        $five = $this->plan(5, 1500);
        $free = $this->plan(1, 0, months: 2, once: true);

        // « Packs » : les formules sous le texte de « Packs », rien de coché, « Prendre ce pack » une fois une formule
        // choisie ; puis le nom, à quoi il sert, « Enregistrer ».
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.choose_plan')->assertOk()->json('data');
        // « Packs » dans la barre, sans titre dans le contenu (« enlever le titre x packs disponibles et renommer titre du
        // panel par packs »).
        $this->assertSame(['Packs', null, false, 'Enregistrer'], [$form['navigation_title'], $form['title'], $form['step_progress'], $form['submit']['label']]);
        $this->assertSame([['plan'], ['name']], array_column($form['steps'], 'fields'));
        $this->assertSame([(string) __('subscription::subscription.pricing.offer_intro'), (string) __('subscription::subscription.pack.name_help')], array_column($form['steps'], 'subtitle'));
        $this->assertSame(['Prendre ce pack', 'plan'], [$form['steps'][0]['next_label'], $form['steps'][0]['submit_when_filled']]);
        $plan = collect($form['fields'])->firstWhere('name', 'plan');
        $this->assertSame([[(string) $free->getKey(), (string) $five->getKey()], null, 1], [array_column($plan['options'], 'value'), $plan['default'], $plan['max_selected']]);

        // Enregistrer : le pack pris, nommé, sans offre ; gratuit, il démarre.
        $this->api($owner, 'POST', '/api/v1/subscription-packs', ['plan' => [(string) $free->getKey()]])->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->api($owner, 'POST', '/api/v1/subscription-packs', ['plan' => [(string) $free->getKey()], 'name' => 'Essai'])->assertNoContent();
        $pack = SubscriptionPack::query()->sole();
        $this->assertSame(['Essai', 0, true], [$pack->name, $pack->usedPlaces(), $pack->isRunning()]);
        // L'essai, une fois par compte : plus proposé ni accepté.
        $this->assertSame([(string) $five->getKey()], array_column(collect($this->api($owner, 'GET', '/api/v1/forms/subscription.pack.choose_plan')->json('data.fields'))->firstWhere('name', 'plan')['options'], 'value'));
        $this->api($owner, 'POST', '/api/v1/subscription-packs', ['plan' => [(string) $free->getKey()], 'name' => 'Encore'])->assertUnprocessable()->assertJsonValidationErrors(['plan']);
        // Payant : il attend son paiement.
        $this->api($owner, 'POST', '/api/v1/subscription-packs', ['plan' => [(string) $five->getKey()], 'name' => 'Cinq'])->assertNoContent();
        $this->assertTrue(SubscriptionPack::query()->latest('id')->firstOrFail()->awaitsPayment());
    }

    /** @return array<string, mixed> le formulaire « Prendre un pack » de `$offer` */
    private function takeForm(User $owner, Offer $offer): array
    {
        return $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.take?record=offer.'.$offer->getKey())->assertOk()->json('data');
    }

    public function test_from_an_offer_without_any_pack_one_takes_a_pack_and_the_offer_enters_it(): void
    {
        Notification::fake();
        $owner = $this->member();
        $offer = $this->offer($owner);
        $five = $this->plan(5, 15000);
        $free = $this->plan(1, 0, months: 2, once: true);

        // Le lien « Pack » : « Prendre un pack » dans un panneau.
        $link = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$offer->getKey())->json('data'))->firstWhere('key', 'subscription');
        $this->assertSame(['subscription.pack.take', 'offer.'.$offer->getKey(), 'sheet'], [$link['form'], $link['record'], $link['opens_in']]);

        // Le texte de « Packs » en tête ; deux étapes : la formule, puis le nom.
        $form = $this->takeForm($owner, $offer);
        // Le nom de l'offre sous le titre du panneau (« déplacer le titre de l'offre dans le sous-titre du panel »).
        $this->assertSame(['Prendre un pack', $offer->subscriptionTitle('fr'), null, null, null, 'Enregistrer'], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'], $form['subtitle'], $form['description'], $form['submit']['label']]);
        $this->assertSame([['plan'], ['name']], array_column($form['steps'], 'fields'));
        // Au-dessus des formules, le texte de « Packs » ; au-dessus du nom, à quoi il sert (« mettre plutôt un texte qui
        // explique l'utilité de donner un nom à son pack »).
        $this->assertSame([(string) __('subscription::subscription.pricing.offer_intro'), (string) __('subscription::subscription.pack.name_help')], array_column($form['steps'], 'subtitle'));
        // Sans « Étape 1 sur 2 », les textes à gauche (« ne pas afficher l'étape x/y », « ne pas centrer les textes »).
        $this->assertSame([false, 'start'], [$form['step_progress'], $form['title_align']]);
        // « Prendre ce pack » pour aller au nom.
        $this->assertSame('Prendre ce pack', $form['steps'][0]['next_label']);
        // Les formules, sans recherche, la gratuite cochée d'office.
        $plan = collect($form['fields'])->firstWhere('name', 'plan');
        $this->assertSame(['list', 1, false, [(string) $free->getKey()]], [$plan['display'], $plan['max_selected'], $plan['searchable'] ?? false, $plan['default']]);
        $this->assertSame([(string) $free->getKey(), (string) $five->getKey()], array_column($plan['options'], 'value'));
        $this->assertSame(['1 annonce', 'Essai gratuit pendant 2 mois'], [$plan['options'][0]['label'], $plan['options'][0]['hint']]);

        // Le nom est obligatoire.
        $this->api($owner, 'POST', "/api/v1/subscription-packs/take/offer/{$offer->getKey()}", ['plan' => [(string) $free->getKey()]])->assertUnprocessable()->assertJsonValidationErrors(['name']);
        // Enregistrer : le pack gratuit pris, nommé, il démarre ; l'offre y est, avec ses dates.
        $this->api($owner, 'POST', "/api/v1/subscription-packs/take/offer/{$offer->getKey()}", ['plan' => [(string) $free->getKey()], 'name' => 'Mes studios'])->assertNoContent();
        $pack = SubscriptionPack::query()->sole();
        $this->assertSame(['Mes studios', (int) $pack->getKey()], [$pack->name, (int) $offer->fresh()->subscription_pack_id]);
        $this->assertTrue($pack->isRunning());
        $this->assertSame($pack->expires_at->toDateString(), $offer->fresh()->expires_at?->toDateString());

        // Pas pour un autre compte : introuvable, comme son offre.
        $this->api($this->member(), 'GET', '/api/v1/forms/subscription.pack.take?record=offer.'.$offer->getKey())->assertNotFound();
        $this->api($this->member(), 'POST', "/api/v1/subscription-packs/take/offer/{$offer->getKey()}", ['plan' => [(string) $five->getKey()], 'name' => 'X'])->assertNotFound();
    }

    public function test_from_an_offer_when_every_pack_is_full_one_sees_them_then_takes_a_new_one(): void
    {
        Notification::fake();
        $owner = $this->member();
        [$first, $offer] = [$this->offer($owner), $this->offer($owner)];
        $one = $this->plan(1, 5000);
        $service = app(SubscriptionService::class);
        $service->validate($service->buyPack((int) $owner->getKey(), $one, $owner, 'Plein'), null);
        $full = SubscriptionPack::query()->sole();
        $service->join($first, $full->getKey());

        // Aucun pack avec une place, l'offre dans aucun : « Prendre un pack », en trois étapes.
        $link = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$offer->getKey())->json('data'))->firstWhere('key', 'subscription');
        $this->assertSame('subscription.pack.take', $link['form']);
        $form = $this->takeForm($owner, $offer);
        $this->assertSame([[], ['plan'], ['name']], array_column($form['steps'], 'fields'));
        // D'abord un texte seul : pas de place, prendre un nouveau pack ; plus la liste des packs (« enlever le champ qui
        // affiche les packs existants ») ; « Prendre un nouveau pack ».
        // Combien il a de packs en sous-titre du formulaire, qu'ils n'ont pas de place en description (« x packs disponibles
        // […] utiliser plutôt le sous-titre et le texte dans la description du formulaire ») ; l'étape, son bouton seul.
        $this->assertSame(['1 pack disponible', "Aucun de vos packs n'a de place pour cette annonce.", null, null, 'Prendre un nouveau pack'], [$form['subtitle'], str_replace('’', "'", (string) $form['description']), $form['steps'][0]['title'], $form['steps'][0]['subtitle'], $form['steps'][0]['next_label']]);
        $this->assertNull(collect($form['fields'])->firstWhere('name', 'packs'));
        // Son bouton dans le contenu ; les autres étapes gardent la barre du bas.
        $this->assertSame([true, false, false], array_map(fn (array $step): bool => $step['inline_submit'] ?? false, $form['steps']));
        // Sans formule gratuite proposée, rien de coché.
        $this->assertSame([], collect($form['fields'])->firstWhere('name', 'plan')['default']);
        // Le texte de « Packs » au-dessus des formules seulement (« à chaque étape où on affiche les packs de base il faut
        // mettre le texte qui est dans packs »).
        $this->assertSame((string) __('subscription::subscription.pricing.offer_intro'), $form['steps'][1]['subtitle']);
        // À la première étape seulement (« seulement la première »).
        $this->assertTrue($form['intro_first_step']);
        $this->assertSame((string) __('subscription::subscription.pack.name_help'), $form['steps'][2]['subtitle']);

        // Un pack payant : il attend son paiement ; l'offre y a sa place, sans dates. L'étape suivante : la confirmation, sa
        // référence et comment payer (décision 2026-12-18-prendre-un-pack-confirmation).
        $this->assertSame('next', $form['submit']['success']['action']);
        $next = $this->api($owner, 'POST', "/api/v1/subscription-packs/take/offer/{$offer->getKey()}", ['plan' => [(string) $one->getKey()], 'name' => 'Nouveau'])->assertOk()->json('next');
        $pack = SubscriptionPack::query()->latest('id')->firstOrFail();
        $purchase = $pack->pendingSubscription();
        $this->assertSame('/forms/subscription.confirmation?record='.$purchase->getKey(), $next);
        $confirmation = $this->api($owner, 'GET', '/api/v1/forms/subscription.confirmation?record='.$purchase->getKey())->assertOk()->json('data');
        // Le titre de l'annonce reste sous le titre du panneau (décision 2026-12-18-confirmation-sous-titre-annonce).
        $this->assertSame(['Prendre un pack', $offer->subscriptionTitle('fr')], [$confirmation['navigation_title'], $confirmation['navigation_subtitle']]);
        $this->assertStringStartsWith('Votre pack est enregistré', $confirmation['description']);
        $fields = collect($confirmation['fields'])->keyBy('name');
        $this->assertSame([$purchase->reference, 'Paiement en attente'], [$fields['reference']['default'], $fields['status']['default']]);
        $this->assertStringStartsWith('Pack 1 annonce · ', $fields['plan']['default']);
        $this->assertTrue($pack->awaitsPayment());
        $this->assertSame([(int) $pack->getKey(), null], [(int) $offer->fresh()->subscription_pack_id, $offer->fresh()->expires_at]);
        // Une formule qui n'est pas proposée : refusée.
        $this->api($owner, 'POST', "/api/v1/subscription-packs/take/offer/{$first->getKey()}", ['plan' => ['999999'], 'name' => 'X'])->assertUnprocessable()->assertJsonValidationErrors(['plan']);
    }

    public function test_from_an_offer_one_only_chooses_a_running_or_awaiting_pack_with_a_free_place(): void
    {
        Notification::fake();
        $owner = $this->member();
        $two = $this->plan(2, 1000);
        $offer = $this->offer($owner);
        $entry = fn (Offer $offer): ?array => collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$offer->getKey())->json('data'))->firstWhere('key', 'subscription');
        $footer = fn (Offer $offer): ?array => $this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$offer->getKey())->json('footer');

        // Aucun pack : « Prendre un pack » ; le lien ouvre son formulaire dans un panneau (décision
        // 2026-12-16-prendre-un-pack-depuis-une-offre), le bouton du bas « Tarifs ».
        $this->assertSame(['Pack', 'Prendre un pack', 'subscription.pack.take', 'sheet'], [$entry($offer)['label'], $entry($offer)['description'], $entry($offer)['form'], $entry($offer)['opens_in']]);
        $this->assertSame(['Prendre un pack', '/lists/subscription.pricing.offer'], [$footer($offer)['label'], $footer($offer)['link']]);

        // Un pack en attente de paiement est proposé aussi (« proposer aussi les packs en attente de paiement », décision
        // 2026-12-15-choisir-un-pack-en-attente-de-paiement) : « Choisir un pack ».
        $service = app(SubscriptionService::class);
        $pending = $service->buyPack((int) $owner->getKey(), $two, $owner);
        $this->assertSame('Choisir un pack', $footer($offer)['label']);

        // Payé : « Choisir un pack » ; seulement des packs, pas de formule à acheter.
        $service->validate($pending, null);
        $pack = SubscriptionPack::query()->sole();
        $this->assertSame(['Choisir un pack', 'subscription.extend', 'offer.'.$offer->getKey()], [$footer($offer)['label'], $footer($offer)['form'], $footer($offer)['record']]);
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$offer->getKey())->assertOk()->json('data');
        $field = collect($form['steps'][0]['fields'] ?? $form['fields'])->firstWhere('name', 'subscription');
        $this->assertSame(['pack.'.$pack->getKey()], array_map(fn (array $option): string => (string) $option['value'], $field['options']));
        $this->assertSame(['Ajouter au pack', null], [$form['submit']['label'], $form['description']]);
        // « Choisir un pack » dans la barre, le nom de l'offre dessous ; dans le contenu, ni titre, ni adresse, ni note
        // (« enlever l'adresse et déplacer le titre de l'offre comme sous-titre du panel »).
        $this->assertSame(['Choisir un pack', $offer->subscriptionTitle('fr'), null, null, null], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'], $form['subtitle'], $form['notice']]);
        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => $two->getKey()])->assertUnprocessable()->assertJsonValidationErrors(['subscription']);
        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertNoContent();

        // Dans un pack, aucun autre avec une place : sa ligne ouvre toujours « Choisir un pack », son pack coché (« si l'offre
        // a déjà un pack on affiche toujours choisir un pack même s'il n'y plus de place ») ; plus de bouton en bas. Son
        // pack, renvoyé, ne change rien.
        $this->assertSame(['subscription.extend', 'offer.'.$offer->getKey()], [$entry($offer)['form'], $entry($offer)['record']]);
        // Sa deuxième ligne : le nom de son pack seul.
        $this->assertSame($pack->fresh()->displayLabel('fr'), $entry($offer)['description']);
        $this->assertNull($footer($offer));
        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => 'pack.'.$pack->getKey()])->assertNoContent();
        $this->assertSame((int) $pack->getKey(), (int) $offer->fresh()->subscription_pack_id);
        $this->assertSame(1, UserSubscription::query()->count());

        // Un autre pack avec une place : sa ligne ouvre « Choisir un pack » dans un panneau, son pack actuel en premier et
        // coché, l'autre ensuite ; toujours rien en bas.
        $other = $service->buyPack((int) $owner->getKey(), $two, $owner);
        $service->validate($other, null);
        $second = SubscriptionPack::query()->whereKeyNot($pack->getKey())->sole();
        $this->assertSame(['subscription.extend', 'offer.'.$offer->getKey(), 'sheet'], [$entry($offer)['form'], $entry($offer)['record'], $entry($offer)['opens_in']]);
        $this->assertNull($footer($offer));
        $field = collect($this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$offer->getKey())->json('data.fields'))->firstWhere('name', 'subscription');
        $this->assertSame(['pack.'.$pack->getKey(), 'pack.'.$second->getKey()], array_column($field['options'], 'value'));
        // Une liste à cocher, comme « Ajouter des offres », un seul pack (« utiliser ce genre de formulaire pour choisir un
        // pack »).
        $this->assertSame(['multiselect', 'list', 1, true, ['pack.'.$pack->getKey()]], [$field['type'], $field['display'], $field['max_selected'], $field['searchable'], $field['default']]);
        // Sa recherche à partir de 10 packs, par défaut (« la recherche ne s'affiche qu'à partir d'un certain nombre
        // d'options passé en paramètre par défaut 10 »).
        $this->assertSame(10, $field['search_from']);
        // À la hauteur maximale du panneau ; la fin de chaque pack dans sa ligne (« indiquer la date dans les options »).
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$offer->getKey())->json('data');
        $this->assertFalse($form['fit_content']);
        $this->assertStringEndsWith($second->fresh()->expires_at->copy()->locale('fr')->isoFormat('ll'), $field['options'][1]['hint']);
        // Cocher l'autre : elle y passe, aux dates de ce pack ; sa place dans le premier se libère.
        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => ['pack.'.$second->getKey()]])->assertNoContent();
        $this->assertSame([(int) $second->getKey(), $second->fresh()->expires_at->toDateString()], [(int) $offer->fresh()->subscription_pack_id, $offer->fresh()->expires_at->toDateString()]);
        $this->assertSame([0, 1], [$pack->fresh()->usedPlaces(), $second->fresh()->usedPlaces()]);
    }

    public function test_a_pack_is_extended_from_its_page_and_refused_purchases_tell_the_reason(): void
    {
        Notification::fake();
        $owner = $this->member();
        $three = $this->plan(3, 2000);
        $this->plan(5, 3000);
        $service = app(SubscriptionService::class);
        $service->validate($service->buyPack((int) $owner->getKey(), $three, $owner), null);
        $pack = SubscriptionPack::query()->sole();
        $offer = $this->offer($owner);
        $service->addToPack($pack, [$offer->getKey()], $owner);

        // Loin de sa fin : pas de « Prolonger ce pack ».
        $this->assertNotContains('Prolonger ce pack', $this->actions($this->packMenu($owner, $pack)));
        $this->api($owner, 'POST', '/api/v1/subscription-packs/'.$pack->getKey().'/extend', ['subscription' => $three->getKey()])->assertForbidden();

        // Dans ses derniers jours : « Prolonger ce pack », les formules de sa taille seulement.
        $pack->update(['expires_at' => today()->addDays(3)]);
        $pack->syncMembers();
        // En bas de sa page, plus de la liste de ses offres (décision 2026-12-17-page-pack-prolonger).
        $footer = $this->packMenu($owner, $pack)['footer'];
        $this->assertSame(['Prolonger ce pack', 'subscription.extend', 'pack.'.$pack->getKey(), 'sheet'], [$footer['label'], $footer['form'], $footer['record'], $footer['opens_in']]);
        $this->assertNotContains('Prolonger ce pack', $this->actions($this->packPage($owner, $pack)));
        $field = collect($this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=pack.'.$pack->getKey())->assertOk()->json('data.fields') ?? [])->firstWhere('name', 'subscription')
            ?? collect($this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=pack.'.$pack->getKey())->json('data.steps.0.fields'))->firstWhere('name', 'subscription');
        $this->assertSame([(string) $three->getKey()], array_map(fn (array $option): string => (string) $option['value'], $field['options']));
        // Son nom sous « Prolonger ce pack », sans note, à gauche (décision 2026-12-18-prolonger-pack-sous-titre).
        $extend = $this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=pack.'.$pack->getKey())->json('data');
        $this->assertSame(['Prolonger ce pack', $pack->displayLabel('fr'), null, null, 'start'], [$extend['navigation_title'], $extend['navigation_subtitle'], $extend['title'] ?? null, $extend['notice'] ?? null, $extend['title_align']]);
        $this->api($this->member(), 'POST', '/api/v1/subscription-packs/'.$pack->getKey().'/extend', ['subscription' => $three->getKey()])->assertNotFound();
        $this->api($owner, 'POST', '/api/v1/subscription-packs/'.$pack->getKey().'/extend', ['subscription' => $three->getKey()])->assertNoContent();

        // Validé : le pack et son offre s'allongent d'un mois après sa fin.
        $service->validate(UserSubscription::query()->latest('id')->firstOrFail(), null);
        $end = today()->addDays(3)->addMonthNoOverflow()->toDateString();
        $this->assertSame([$end, $end], [$pack->fresh()->expires_at->toDateString(), $offer->fresh()->expires_at->toDateString()]);
        // Ses étapes dans sa conversation, une par pack.
        $this->assertSame(['requested', 'validated', 'requested', 'validated'], $pack->conversation(Conversation::TOPIC_SUBSCRIPTION)->messages()->where('type', 'event')->pluck('event')->all());

        // Un achat refusé : « Refusé » et son motif ; il se reprend depuis sa page.
        $other = $service->buyPack((int) $owner->getKey(), $three, $owner);
        $service->refuse($other, $this->admin(), 'Aucun paiement reçu.');
        $refused = SubscriptionPack::query()->latest('id')->firstOrFail();
        $this->assertSame(['Refusé', 'danger'], array_values($refused->statusTag('fr')));
        $this->assertStringContainsString('Aucun paiement reçu.', Notification::sent($owner, SubscriptionNotification::class)->last()->toSms($owner));
        $this->assertContains('Prolonger ce pack', $this->actions($this->packMenu($owner, $refused)));
    }

    public function test_a_pack_that_is_not_running_is_deleted_with_its_history(): void
    {
        // Décision 2026-12-14-supprimer-un-pack : paiement en attente, refusé ou terminé ; pas en cours.
        Notification::fake();
        $owner = $this->member();
        $service = app(SubscriptionService::class);
        $plan = $this->plan(2, 1000);
        $pending = $service->buyPack((int) $owner->getKey(), $plan, $owner)->pack;
        $service->validate($service->buyPack((int) $owner->getKey(), $plan, $owner), null);
        $running = SubscriptionPack::query()->latest('id')->firstOrFail();
        $offer = $this->offer($owner);
        $service->addToPack($running, [$offer->getKey()], $owner);
        $card = fn (SubscriptionPack $pack): array => collect($this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->json('data.items'))->firstWhere('id', (string) $pack->getKey());

        // Jamais sur sa carte de « Mes packs » ; en cours, ni sur sa page, ni par l'API.
        $this->assertNull($card($running)['delete'] ?? null);
        $this->assertNull($card($pending)['delete'] ?? null);
        $this->assertNotContains('Supprimer', $this->actions($this->packPage($owner, $running)));
        $this->api($owner, 'DELETE', '/api/v1/subscription-packs/'.$running->getKey())->assertForbidden();

        // En attente : plus dans un menu de « Offres » (« enlever le menu ») ; pas par un autre compte.
        $this->assertNotContains('Supprimer', $this->actions($this->packPage($owner, $pending)));
        // Sur la page du pack, un lien « Supprimer » dans son contenu, la même confirmation et le même envoi (« ajouter un
        // lien supprimer dans page pack ») ; en cours, aucun.
        $remove = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/pack.'.$pending->getKey())->json('data'))->firstWhere('key', 'remove');
        $this->assertSame(['Supprimer', 'subscription.pack.delete', 'sheet', true], [$remove['label'], $remove['form'], $remove['opens_in'], $remove['destructive']]);
        // Son formulaire : le texte de la confirmation, « Supprimer » en rouge, l'envoi qui supprime puis revient.
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.delete?record='.$pending->getKey())->assertOk()->json('data');
        // Son nom sous « Supprimer le pack » ; dans le contenu, le sous-titre de sa page (décision
        // 2026-12-18-supprimer-pack-sous-titre).
        $header = $this->api($owner, 'GET', '/api/v1/auth/me/menu/pack.'.$pending->getKey())->json('header');
        $this->assertSame(['Supprimer le pack', $header['title'], $header['subtitle'], null], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'], $form['subtitle']]);
        $this->assertStringStartsWith('Supprimer ce pack ?', $form['description']);
        $this->assertSame(['Supprimer', 'DELETE', true, 'back'], [$form['submit']['label'], $form['submit']['method'], $form['submit']['destructive'], $form['submit']['success']['action']]);
        $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.delete?record='.$running->getKey())->assertForbidden();
        $this->assertNull(collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/pack.'.$running->getKey())->json('data'))->firstWhere('key', 'remove'));
        $this->api($this->member(), 'DELETE', '/api/v1/subscription-packs/'.$pending->getKey())->assertNotFound();
        $conversation = $pending->conversation(Conversation::TOPIC_SUBSCRIPTION);
        $this->api($owner, 'DELETE', '/api/v1/subscription-packs/'.$pending->getKey())->assertNoContent();
        $this->assertModelMissing($pending);
        $this->assertModelMissing($conversation);
        $this->assertSame(0, UserSubscription::query()->where('subscription_pack_id', $pending->getKey())->count());

        // Terminé : ses offres en sortent, son historique part avec lui.
        $running->forceFill(['expires_at' => today()->subDay()])->save();
        $this->api($owner, 'DELETE', '/api/v1/subscription-packs/'.$running->getKey())->assertNoContent();
        $this->assertSame([null, null], [$offer->fresh()->subscription_pack_id, $offer->fresh()->expires_at]);
        $this->assertSame(0, UserSubscription::query()->count());
        $this->assertSame([], $this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->json('data.items'));
    }

    public function test_the_back_office_shows_the_pack_and_its_account(): void
    {
        $owner = $this->member();
        $owner->update(['first_name' => 'Awa', 'last_name' => 'Ngono']);
        $taken = app(SubscriptionService::class)->buyPack((int) $owner->getKey(), $this->plan(5, 1500), $owner);

        $this->assertSame('Pack 5 annonces', $taken->target()->subscriptionTitle('fr'));
        $this->assertSame([$owner->getKey()], $taken->target()->subscriptionOwners()->map->getKey()->all());
    }
}
