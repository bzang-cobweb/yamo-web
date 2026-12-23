<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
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

    /** Un pack de `$items` offres acheté par le compte de `$offer`, validé, où elle entre (contrat 2026-12-14-acheter-un-pack). */
    private function pack(Offer $offer, int $items): SubscriptionPack
    {
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'max_items' => $items, 'price' => 1000 * $items]);
        $service = app(SubscriptionService::class);
        $service->validate($service->buyPack((int) $offer->user_id, $plan, $offer->user), null);
        $pack = SubscriptionPack::query()->latest('id')->firstOrFail();
        $service->join($offer, $pack->getKey());

        return $pack;
    }

    public function test_the_advertiser_space_lists_my_packs_and_a_pack_shows_its_offers_as_cards(): void
    {
        $owner = $this->member();
        $first = $this->offer($owner);
        $menu = fn (): array => $this->api($owner, 'GET', '/api/v1/auth/me/menu/space')->assertOk()->json('data');
        // Sans pack : « Aucun pack », et le lien ouvre « Les packs » dans un panneau, comme « Voir les packs » (décision
        // 2026-12-16-mes-packs-sans-pack-ouvre-les-packs) ; le bouton du bas, « Voir les packs ».
        $none = collect($menu())->firstWhere('key', 'my_packs');
        $this->assertSame(['Aucun pack', 'subscription.pack.choose_plan', 'sheet', null], [$none['description'], $none['form'] ?? null, $none['opens_in'] ?? null, $none['list'] ?? null]);
        // « + » dans la barre, plus de bouton en bas (décision 2026-12-19-mes-packs-icone-plus).
        $mine = $this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->json('data');
        $this->assertNull($mine['footer']);
        $this->assertSame(['add', 'Voir les packs', ['ios' => 'plus', 'android' => 'add'], ['form' => 'subscription.pack.choose_plan', 'record' => ''], 'sheet'], [$mine['bar_action']['key'], $mine['bar_action']['label'], $mine['bar_action']['icon'], $mine['bar_action']['form'], $mine['bar_action']['opens_in']]);

        $pack = $this->pack($first, 3);
        $ended = $this->pack($this->offer($owner), 1);
        $ended->update(['starts_at' => today()->subMonths(2), 'expires_at' => today()->subMonth()]);
        $this->pack($this->offer($this->member()), 5);

        // Sous « Mes offres », dans « Espace annonceur » : le nombre de ses packs, quels qu'ils soient (« lien mes packs
        // deuxième ligne affiche le nombre de packs ») ; avec des packs, la liste ; son bouton, « Prendre un nouveau pack ».
        $keys = array_column($menu(), 'key');
        $this->assertSame(array_search('offers', $keys, true) + 1, array_search('my_packs', $keys, true));
        $link = collect($menu())->firstWhere('key', 'my_packs');
        $this->assertSame(['Mes packs', 'subscription.packs.mine', 'Espace annonceur', '2 packs', null], [$link['label'], $link['list'], $link['group']['label'], $link['description'], $link['form'] ?? null]);
        $this->assertSame('Prendre un nouveau pack', $this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->json('data.bar_action.label'));

        // Les siens seulement, en cours d'abord ; une carte ouvre ses offres.
        $items = $this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->assertOk()->json('data.items');
        $this->assertSame([(string) $pack->getKey(), (string) $ended->getKey()], array_column($items, 'id'));
        // Avant la liste, leur nombre, comme les autres listes.
        $this->assertSame('2 packs', $this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->json('data.heading.title'));
        // La recherche : son nom, ou sa taille.
        $pack->update(['name' => 'Studios de Douala']);
        $find = fn (string $term): array => array_column($this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine?'.http_build_query(['search' => $term]))->json('data.items'), 'id');
        $this->assertSame([(string) $pack->getKey()], $find('douala'));
        $this->assertSame([(string) $ended->getKey()], $find('1'));
        $this->assertSame([], $find('zzzqqq'));
        // Nommé : son nom en titre, « Pack 3 offres » dessous, sans son prix (décision 2026-12-17-page-pack-sans-prix).
        $this->assertSame(['Studios de Douala', 'Pack 3 annonces'], array_values(array_intersect_key($this->api($owner, 'GET', '/api/v1/auth/me/menu/pack.'.$pack->getKey())->json('header'), array_flip(['title', 'subtitle']))));
        $pack->update(['name' => null]);
        // Un pack en attente de paiement compte aussi : « 3 packs ».
        app(SubscriptionService::class)->buyPack((int) $owner->getKey(), Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'max_items' => 7, 'price' => 7000]), $owner);
        $this->assertSame('3 packs', collect($menu())->firstWhere('key', 'my_packs')['description']);
        // Son prix par mois sur sa carte, comme le prix d'une offre (« mettre prix dans cards mes packs »).
        $bought = collect($this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->json('data.items'))->firstWhere('title', 'Pack 7 annonces');
        $this->assertSame('7 000 FCFA / mois', str_replace(["\u{202F}", "\u{00A0}"], ' ', $bought['highlight']));
        $until = $pack->fresh()->expires_at->locale('fr')->isoFormat('ll');
        // En cours : sa date dans sa pastille, comme un partenaire (décision 2026-12-17-pastilles-des-packs), plus en détail.
        $this->assertSame(['Pack 3 annonces', '1/3 annonces', null, "Expire le {$until}"], [$items[0]['title'], $items[0]['subtitle'], $items[0]['detail'] ?? null, $items[0]['tag']['label']]);
        // Une carte ouvre directement la liste de ses offres (décision 2026-12-14-page-pack-liste).
        $this->assertSame('/pages/pack.'.$pack->getKey(), $items[0]['tap']['link']);
        // Sa page, comme celle d'une offre (« page pack faire une page comme page d'une offre ») : son nom, sa taille et son
        // prix, sa pastille ; « Nom », « Paiement », « Offres » (la liste de ses offres), « Messages ».
        $packPage = $this->api($owner, 'GET', '/api/v1/auth/me/menu/pack.'.$pack->getKey())->assertOk()->json();
        // Pas de menu ⋮ (« page pack enlever le menu »).
        $this->assertSame([], $packPage['menu']);
        $this->assertSame(['Pack', 'Pack 3 annonces'], [$packPage['title'], $packPage['header']['title']]);
        // Sans nom, son titre suffit : pas de sous-titre, ni son prix (décision 2026-12-17-page-pack-sans-prix).
        $this->assertNull($packPage['header']['subtitle'] ?? null);
        $this->assertSame("Expire le {$until}", $packPage['header']['tags'][0]['label']);
        $links = collect($packPage['data'])->keyBy('key');
        $this->assertSame(['name', 'payment', 'offers', 'messages'], array_values(array_intersect(['name', 'payment', 'offers', 'messages'], $links->keys()->all())));
        $this->assertSame(['subscription.pack.rename', (string) $pack->getKey(), 'sheet'], [$links['name']['form'], $links['name']['record'], $links['name']['opens_in']]);
        $this->assertSame(['subscription.pack.payment', 'sheet'], [$links['payment']['form'], $links['payment']['opens_in']]);
        // Gratuit : « Gratuit · 2 mois » sans lien, rien à payer (« page pack pas de lien sur le bloc paiement si pack gratuit »).
        $free = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 2, 'max_items' => 1, 'price' => 0]);
        $service = app(SubscriptionService::class);
        $service->validate($service->buyPack((int) $owner->getKey(), $free, $owner), null);
        $freePack = SubscriptionPack::query()->latest('id')->firstOrFail();
        $payment = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/pack.'.$freePack->getKey())->json('data'))->firstWhere('key', 'payment');
        $this->assertSame(['Gratuit · 2 mois', true, null], [$payment['description'], $payment['info'] ?? null, $payment['form'] ?? null]);
        // Sa carte dans « Mes packs » aussi.
        $prices = array_column($this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->assertOk()->json('data.items'), 'highlight');
        $this->assertContains('Gratuit · 2 mois', $prices);
        // Prolongé par une formule payante : son paiement à faire s'ouvre, puis son prix.
        $paid = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'max_items' => 1, 'price' => 3000]);
        $renewal = $service->request($freePack->fresh(), $paid, $owner);
        $row = fn (): array => collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/pack.'.$freePack->getKey())->json('data'))->firstWhere('key', 'payment');
        $this->assertSame(['Gratuit · 2 mois', 'subscription.pack.payment'], [$row()['description'], $row()['form'] ?? null]);
        $service->validate($renewal, null);
        $this->assertSame(['3 000 FCFA / mois', 'subscription.pack.payment'], [preg_replace('/\s/u', ' ', $row()['description']), $row()['form'] ?? null]);
        $this->assertSame(['offer.pack', ['pack' => (string) $pack->getKey()], '1/3 annonces'], [$links['offers']['list'], $links['offers']['filter'], $links['offers']['description']]);
        // Pas de bouton en bas : « Ajouter des offres » est sur « Offres » (« déplacer le bouton ajouter des offres dans
        // pack -> offres »).
        $this->assertNull($packPage['footer'] ?? null);
        // Un autre compte : pas de page.
        $this->api($this->member(), 'GET', '/api/v1/auth/me/menu/pack.'.$pack->getKey())->assertNotFound();
        // Fini : « Expiré le … », comme un partenaire (décision 2026-12-17-pastilles-des-packs).
        $this->assertSame(['Pack 1 annonce', 'Expiré le '.$ended->fresh()->expires_at->locale('fr')->isoFormat('ll')], [str_replace("'", '’', $items[1]['title']), $items[1]['tag']['label']]);
        // Fini : « Prolonger ce pack » en bas de sa page, ses formules dans un panneau ; en cours loin de sa fin, aucun
        // (décision 2026-12-17-page-pack-prolonger).
        $endedFooter = $this->api($owner, 'GET', '/api/v1/auth/me/menu/pack.'.$ended->getKey())->assertOk()->json('footer');
        $this->assertSame(['Prolonger ce pack', 'subscription.extend', 'sheet'], [$endedFooter['label'], $endedFooter['form'], $endedFooter['opens_in']]);

        // Ses offres : en tête ses places ; des cartes comme les favoris, vers leur page, une croix pour
        // retirer ; « Ajouter des offres » dans le menu ⋮ et en bas.
        $this->offer($owner);
        $offers = $this->api($owner, 'GET', '/api/v1/lists/offer.pack?'.http_build_query(['filter' => ['pack' => $pack->getKey()]]))->assertOk()->json('data');
        // « Pack 3 offres » et son prix par mois dans la barre ; en tête « 1/3 offres », sa période ; sa pastille en dernier.
        // « Pack » dans la barre ; avant la recherche son nom (ici « Pack 3 offres »), ses places, sa période, son prix, sa
        // pastille (décision 2026-12-15-page-pack-infos-en-tete).
        // « Offres du pack », le nom du pack dessous ; plus d'informations avant la recherche, elles sont sur la page du pack
        // (« est-ce qu'on a besoin du contenu avant la recherche dans la page pack offres ? », « oui, fais les trois »).
        $this->assertSame(['Annonces du pack', 'Pack 3 annonces', null], [$offers['title'], $offers['subtitle'], $offers['intro'] ?? null]);
        // Avant la liste, son nombre d'offres, comme les autres listes.
        $this->assertSame('1/3 annonces', $offers['heading']['title']);
        $this->assertSame([(string) $first->getKey()], array_column($offers['items'], 'id'));
        // La recherche, sur le titre de ses offres.
        $this->assertSame(__('form::mobile.form.search', [], 'fr'), $offers['search']);
        $find = fn (string $term): array => array_column($this->api($owner, 'GET', '/api/v1/lists/offer.pack?'.http_build_query(['filter' => ['pack' => $pack->getKey()], 'search' => $term]))->json('data.items'), 'id');
        $this->assertSame([(string) $first->getKey()], $find(mb_substr((string) $first->getTranslation('title', 'fr'), 0, 5)));
        $this->assertSame([], $find('zzzqqq'));
        // Aucun résultat : pas de nombre (règle des listes vides) ; son nom reste sous le titre.
        $empty = $this->api($owner, 'GET', '/api/v1/lists/offer.pack?'.http_build_query(['filter' => ['pack' => $pack->getKey()], 'search' => 'zzzqqq']))->json('data');
        $this->assertSame([null, 'Pack 3 annonces'], [$empty['heading'], $empty['subtitle']]);
        // Une par ligne, la carte de « Mes offres » (« page pack cards offres comme dans mes offres ») : son statut sur la
        // photo.
        $this->assertSame([1, null, 'Publiée', true], [$offers['columns'] ?? 1, $offers['items'][0]['image_layout'] ?? null, $offers['items'][0]['tag']['label'], $offers['items'][0]['tag']['on_image']]);
        // Sans pastille d'abonnement : le pack dit déjà l'affichage.
        $this->assertNull($offers['items'][0]['second_tag'] ?? null);
        $card = $offers['items'][0];
        // Sans la pastille des messages non lus (« pack offres cards enlever la pastille pour le nombre de messages non lus »).
        $this->assertArrayNotHasKey('unread_count', $card);
        // Sans la ligne de la note, des vues et des favoris (« enlever aussi la ligne des favoris, vues, ... »).
        $this->assertSame([null, false, false], [$card['rating'] ?? null, array_key_exists('views', $card), array_key_exists('saves', $card)]);
        // Sans les pastilles des réservations en bas (« pack offres cards enlever les pastilles à la dernière ligne »).
        Booking::factory()->for($first)->for($this->member())->status(BookingStatusEnum::PENDING)->create(['check_in' => today()->addDays(3), 'check_out' => today()->addDays(5)]);
        $again = $this->api($owner, 'GET', '/api/v1/lists/offer.pack?'.http_build_query(['filter' => ['pack' => $pack->getKey()]]))->json('data.items');
        $this->assertSame([], collect($again)->firstWhere('id', (string) $first->getKey())['counters'] ?? []);
        $this->assertSame('/pages/offer.'.$first->getKey(), $card['link']);
        $this->assertArrayHasKey('image', $card);
        // La croix sur la photo, après confirmation.
        $this->assertSame(['Retirer du pack', "Retirer cette annonce du pack ? Elle ne sera plus affichée tant qu'elle n'entre pas dans un pack.", true, true], [$card['delete']['label'], $card['delete']['confirm'], $card['delete']['on_image'], $card['delete']['confirm_on_image']]);
        // La croix ouvre un formulaire dans un panneau (« faire un formulaire pour retirer une offre du pack ») : l'offre en
        // tête, ce que le retrait change, « Retirer du pack » en rouge ; la confirmation reste pour une app qui ne le
        // connaît pas.
        $this->assertSame(['form' => 'subscription.pack.remove_offer', 'record' => $pack->getKey().'.'.$card['id']], $card['delete']['form']);
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.remove_offer?record='.$pack->getKey().'.'.$card['id'])->assertOk()->json('data');
        // Le nom du pack sous la barre (décision 2026-12-18-pack-ajouter-retirer-sous-titre).
        $this->assertSame($pack->displayLabel('fr'), $form['navigation_subtitle']);
        $this->assertSame(['Retirer du pack', 'Retirer du pack', 'DELETE', true, 'back', true], [$form['navigation_title'], $form['submit']['label'], $form['submit']['method'], $form['submit']['destructive'], $form['submit']['success']['action'], $form['fit_content']]);
        $this->assertStringContainsString("Elle ne sera plus affichée tant qu'elle n'entre pas dans un pack.", str_replace('’', "'", $form['description']));
        $this->assertSame("/v1/subscription-packs/{$pack->getKey()}/offers/{$card['id']}", $form['submit']['endpoint']);
        // Pas le sien, ou une offre hors de ce pack : rien.
        $this->api($this->member(), 'GET', '/api/v1/forms/subscription.pack.remove_offer?record='.$pack->getKey().'.'.$card['id'])->assertNotFound();
        $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.remove_offer?record='.$pack->getKey().'.999999')->assertNotFound();
        // Le « + » de la barre (décision 2026-12-19-mes-packs-icone-plus), plus de bouton en bas.
        $this->assertSame(['add', 'Ajouter des annonces', 'subscription.pack.add', (string) $pack->getKey(), 'sheet', null], [$offers['bar_action']['key'], $offers['bar_action']['label'], $offers['bar_action']['form']['form'], $offers['bar_action']['form']['record'], $offers['bar_action']['opens_in'], $offers['footer']]);
        // Pas de menu ⋮ (« enlever le menu »).
        $this->assertSame([], $offers['header_actions'] ?? []);
        // Pas le sien : aucune carte.
        $this->assertSame([], $this->api($this->member(), 'GET', '/api/v1/lists/offer.pack?'.http_build_query(['filter' => ['pack' => $pack->getKey()]]))->json('data.items'));
    }

    public function test_offers_are_added_several_at_once_within_the_free_places_and_removed(): void
    {
        $owner = $this->member();
        $pack = $this->pack($this->offer($owner), 3);
        [$b, $c, $d] = [$this->offer($owner), $this->offer($owner), $this->offer($owner)];
        $draft = $this->offer($owner, 'draft');
        $archived = $this->offer($owner, 'archived');
        $stranger = $this->offer($this->member());

        $b->offerAddress()->create(['address_id' => Address::factory()->create(['street' => 'Rue Joss', 'zip' => '', 'city' => 'Douala'])->getKey()]);
        // Le formulaire : ses offres publiées ou en brouillon, sans pack (décision 2026-12-14-brouillon-dans-un-pack) ;
        // « 2 places libres ».
        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.pack.add?record='.$pack->getKey())->assertOk()->json('data');
        $field = collect($form['steps'][0]['fields'] ?? $form['fields'])->firstWhere('name', 'offers');
        $this->assertSame(['multiselect', true, 'list', 2], [$field['type'], $field['searchable'], $field['display'], $field['max_selected']]);
        // À sa hauteur maximale.
        $this->assertFalse($form['fit_content']);
        // Chaque offre : son titre, son adresse dessous.
        $option = collect($field['options'])->firstWhere('value', (string) $b->getKey());
        $this->assertSame([$b->getTranslation('title', 'fr'), 'Rue Joss, Douala'], [$option['label'], $option['hint']]);
        $this->assertEqualsCanonicalizing([(string) $b->getKey(), (string) $c->getKey(), (string) $d->getKey(), (string) $draft->getKey()], array_map(fn (array $option): string => (string) $option['value'], $field['options']));
        // « Sélectionner des annonces » dans la barre, le nom du pack dessous (décision
        // 2026-12-18-pack-ajouter-retirer-sous-titre) ; ses places dans le contenu.
        $this->assertSame(['Sélectionner des annonces', 'Pack 3 annonces', null, '1/3 places'], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'] ?? null, $form['subtitle']]);
        $this->api($this->member(), 'GET', '/api/v1/forms/subscription.pack.add?record='.$pack->getKey())->assertNotFound();

        $url = '/api/v1/subscription-packs/'.$pack->getKey().'/offers';
        // Trois pour deux places, une archivée, celle d'un autre : refusés, rien n'entre.
        $this->api($owner, 'POST', $url, ['offers' => [$b->getKey(), $c->getKey(), $d->getKey()]])->assertUnprocessable()->assertJsonValidationErrors(['offers']);
        $this->api($owner, 'POST', $url, ['offers' => [$archived->getKey()]])->assertUnprocessable();
        $this->api($owner, 'POST', $url, ['offers' => [$stranger->getKey()]])->assertUnprocessable();
        $this->api($this->member(), 'POST', $url, ['offers' => [$b->getKey()]])->assertNotFound();
        $this->assertSame(1, $pack->fresh()->usedPlaces());

        // Deux d'un coup, dont un brouillon : les dates du pack ; le brouillon porte sa pastille sur sa carte.
        $this->api($owner, 'POST', $url, ['offers' => [$b->getKey(), $draft->getKey()]])->assertNoContent();
        $this->assertSame(3, $pack->fresh()->usedPlaces());
        $this->assertSame($pack->fresh()->expires_at->toDateString(), $draft->fresh()->expires_at->toDateString());
        $cards = collect($this->api($owner, 'GET', '/api/v1/lists/offer.pack?'.http_build_query(['filter' => ['pack' => $pack->getKey()]]))->json('data.items'))->keyBy('id');
        $this->assertSame(['Brouillon', 'warning'], [$cards[(string) $draft->getKey()]['tag']['label'], $cards[(string) $draft->getKey()]['tag']['tone']]);
        $this->assertSame('Publiée', $cards[(string) $b->getKey()]['tag']['label']);
        // Plein : plus de « Ajouter des offres ».
        $this->assertNull($this->api($owner, 'GET', '/api/v1/lists/offer.pack?'.http_build_query(['filter' => ['pack' => $pack->getKey()]]))->json('data.footer'));

        // La croix d'une carte : sa place libérée, ses dates effacées ; une offre hors du pack, refusée ; un autre compte,
        // introuvable.
        $this->api($this->member(), 'DELETE', $url.'/'.$draft->getKey())->assertNotFound();
        $this->api($owner, 'DELETE', $url.'/'.$draft->getKey())->assertNoContent();
        $this->assertSame([null, null], [$draft->fresh()->subscription_pack_id, $draft->fresh()->expires_at]);
        $this->api($owner, 'DELETE', $url.'/'.$d->getKey())->assertUnprocessable();
        $this->assertSame(2, $pack->fresh()->usedPlaces());

        // Une seule, comme l'envoie le sélecteur du formulaire (décision 2026-12-14-selecteur-offres-ouvert).
        $this->api($owner, 'POST', $url, ['offers' => (string) $d->getKey()])->assertNoContent();
        $this->assertSame((int) $pack->getKey(), (int) $d->fresh()->subscription_pack_id);
        $this->api($owner, 'POST', $url, ['offers' => 'abc'])->assertUnprocessable()->assertJsonValidationErrors(['offers']);

        // Un pack fini : plus rien à ajouter.
        $pack->update(['expires_at' => today()->subDay()]);
        $this->api($owner, 'POST', $url, ['offers' => [$d->getKey()]])->assertUnprocessable();
    }

    public function test_the_holder_names_a_pack_of_at_most_fifty_characters(): void
    {
        // Décision 2026-12-15-nom-du-pack.
        $owner = $this->member();
        $pack = $this->pack($this->offer($owner), 3);
        $page = fn (): array => $this->api($owner, 'GET', '/api/v1/lists/offer.pack?'.http_build_query(['filter' => ['pack' => $pack->getKey()]]))->assertOk()->json('data');
        $card = fn (): array => $this->api($owner, 'GET', '/api/v1/lists/subscription.packs.mine')->json('data.items.0');

        // « Nom » sur la page du pack : son nom, 50 caractères au plus, « Pack 3 offres » en attente.
        $action = collect($this->api($owner, 'GET', '/api/v1/auth/me/menu/pack.'.$pack->getKey())->json('data'))->firstWhere('key', 'name');
        $this->assertSame(['subscription.pack.rename', (string) $pack->getKey()], [$action['form'], $action['record']]);
        $field = collect($this->api($owner, 'GET', '/api/v1/forms/subscription.pack.rename?record='.$pack->getKey())->assertOk()->json('data.fields'))->firstWhere('name', 'name');
        $this->assertSame(['text', 'Nom', 50, 'Pack 3 annonces', true], [$field['type'], $field['label'], $field['max_length'], $field['placeholder'], $field['required']]);
        $this->api($this->member(), 'GET', '/api/v1/forms/subscription.pack.rename?record='.$pack->getKey())->assertNotFound();

        $url = '/api/v1/subscription-packs/'.$pack->getKey();
        $this->api($owner, 'PUT', $url, ['name' => str_repeat('a', 51)])->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->api($this->member(), 'PUT', $url, ['name' => 'Le sien'])->assertNotFound();
        $this->api($owner, 'PUT', $url, ['name' => '  Studios de Douala  '])->assertNoContent();

        // Son nom sur sa carte et dans la barre de sa page.
        $this->assertSame('Studios de Douala', $card()['title']);
        $this->assertSame(['Annonces du pack', 'Studios de Douala'], [$page()['title'], $page()['subtitle']]);
        // Obligatoire : vide, refusé ; le nom reste.
        $this->api($owner, 'PUT', $url, ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->assertSame('Studios de Douala', $pack->fresh()->name);
    }
}
