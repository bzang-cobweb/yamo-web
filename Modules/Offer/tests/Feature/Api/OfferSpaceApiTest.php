<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Number;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Domains\DomainRegistry;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Services\SubscriptionService;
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
        // Dans aucun pack : sa page dit « Dans aucun pack » (décision 2026-12-15-offre-affichee-seulement-dans-un-pack).
        return Offer::factory()->for($owner, 'user')->unpacked()->create([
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
        $this->assertSame('1 en attente', collect($card['counters'])->first()['label']);

        // Un autre compte : introuvable.
        $this->asUser($this->member())->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->assertNotFound();
        $this->asUser($owner)->getJson('/api/v1/auth/me/menu/offer.999999')->assertNotFound();

        // Non lu : deux étapes d'une même demande (une conversation), un message d'un visiteur (chantier
        // 2026-12-08-conversations).
        $booking = Booking::factory()->for($offer)->create(['status' => 'refused']);
        $bookingConversation = app(ConversationService::class)->for($booking, Conversation::TOPIC_BOOKING);
        app(MessageService::class)->record($bookingConversation, null, 'updated', null, null, [$owner]);
        app(MessageService::class)->record($bookingConversation, null, 'updated', null, null, [$owner]);
        $exchange = OfferQuestion::query()->create(['offer_id' => $offer->getKey(), 'user_id' => $this->member()->getKey()]);
        app(MessageService::class)->send(app(ConversationService::class)->for($exchange, Conversation::TOPIC_QUESTION), $exchange->user, 'Bonjour', [$owner], alert: false);

        $page = $this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->assertOk()->json();
        [$title, $line] = OfferCardTitle::of($offer->fresh(), 'fr');
        $this->assertSame(['Annonce', $title, $line, 1, true], [$page['title'], $page['header']['title'], $page['header']['subtitle'], $page['header']['subtitle_lines'], $page['header']['image_placeholder']]);
        // La photo en rectangle aux coins arrondis, comme la page d'une réservation (décision 2026-12-11-page-offre-photo-rectangle).
        $this->assertSame('rounded', $page['header']['image_shape']);
        // Son statut sur la photo, en haut à gauche (décision 2026-12-18-page-annonce-statut-sur-photo) ; publiée, son
        // affichage dessous.
        $this->assertSame([['label' => 'Publiée', 'tone' => 'success'], [$offer->fresh()->displayTag('fr')]], [$page['header']['image_tag'], $page['header']['tags']]);

        $links = collect($page['data'])->keyBy('key');
        // « Pack » avant « Avis » (« page offre, inverser position liens pack et avis »).
        $this->assertSame(['information', 'calendar', 'bookings', 'messages', 'subscription', 'reviews', 'statistics'], $links->keys()->all());
        // Ses notifications en deux liens, l'offre et le type fixés, ses non lues (décision
        // 2026-12-05-notifications-offre-trois-liens) ; l'abonnement par « Abonnement », comme un partenaire.
        // « Messages » : la liste « Messages », limitée à l'offre par un filtre caché, ni visible ni effaçable, qui fixe
        // « Concerne » ; « 3 messages non lus » en deuxième ligne (décision 2026-12-12-messages-d-une-offre-liste-messages).
        $this->assertSame(['Messages', '3 messages non lus', 'offer.space.messages', ['offer' => (string) $offer->getKey(), 'about' => 'offers']], [$links['messages']['label'], $links['messages']['description'], $links['messages']['list'], $links['messages']['filter']]);
        $list = $this->asUser($owner)->getJson('/api/v1/lists/offer.space.messages?'.http_build_query(['filter' => $links['messages']['filter']]))->assertOk()->json('data');
        $this->assertEqualsCanonicalizing([$exchange->conversation(Conversation::TOPIC_QUESTION)->appLink(), $bookingConversation->appLink()], array_column($list['items'], 'link'));
        // « Concerne » et l'offre cachés ; les sujets des offres et leurs statuts proposés, comme dans « Messages » du profil.
        $filters = collect($list['filters'])->keyBy('name');
        $this->assertSame(['hidden', 'hidden', 'chips'], [$filters['offer']['type'], $filters['about']['type'], $filters['topic']['type']]);
        // Ses sujets au singulier, « Pack » avant « Question » (décision 2026-12-12-sujets-des-messages ; « renommer le filtre sujet abonnement par pack »).
        $this->assertSame(['Réservation', 'Pack', 'Question'], array_column(array_values(array_filter($filters['topic']['options'], fn (array $option): bool => ($option['parent'] ?? null) === 'offers')), 'label'));
        // Sous un nom à elle : ses filtres ne passent pas à « Messages » du profil, ni l'inverse (décision
        // 2026-12-12-listes-de-la-page-offre).
        $general = $this->asUser($owner)->getJson('/api/v1/lists/conversations')->json('data');
        $this->assertNotSame($general['name'], $list['name']);
        $this->assertSame(array_column($general['filters'], 'name'), array_column($list['filters'], 'name'));
        // « Messages », et dessous le titre de l'offre, comme les autres pages ouvertes depuis la page d'une offre.
        $this->assertSame(['Messages', $offer->getTranslation('title', 'fr')], [$list['title'], $list['subtitle']]);
        $about = collect($general['filters'])->keyBy('name')['about'];
        $this->assertSame(['radio', 'chips'], [$about['type'], $about['display']]);
        // Un sujet coché, avec les filtres du lien : ceux de cette offre seulement.
        $messagesOnly = $this->asUser($owner)->getJson('/api/v1/lists/offer.space.messages?'.http_build_query(['filter' => [...$links['messages']['filter'], 'topic' => [Conversation::TOPIC_QUESTION]]]))->json('data.items');
        $this->assertSame([$exchange->conversation(Conversation::TOPIC_QUESTION)->appLink()], array_column($messagesOnly, 'link'));
        // « Avis » : ses invitations à noter le membre, l'offre et le type fixés (décision 2026-12-07-invitations-avis-sejour).
        // « Avis » : ses séjours terminés (décision 2026-12-07-avis-proprietaire-page-demande).
        $this->assertSame(['Avis', 'offer.space.reviews', ['role' => 'advertiser', 'offer' => (string) $offer->getKey(), 'view' => 'received']], [$links['reviews']['label'], $links['reviews']['list'], $links['reviews']['filter']]);
        // « Réservations » : la liste de ses réservations, chacune ouverte sur sa dernière notification (décision
        // 2026-12-05-page-offre-reservations-abonnement).
        $this->assertSame(['Réservations', '1 en attente', 'offer.space.bookings', ['offer' => (string) $offer->getKey()]], [$links['bookings']['label'], $links['bookings']['description'], $links['bookings']['list'], $links['bookings']['filter']]);
        $this->assertArrayNotHasKey('link', $links['bookings']);
        // « Pack » (contrat 2026-12-14-acheter-un-pack) : sans pack, « Dans aucun pack » vers « Tarifs » ; un pack du compte
        // avec une place, « Choisir un pack » ; dedans, « Choisir un pack » si un autre a une place, sinon « Tarifs ».
        $pageOf = fn (): array => $this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->json();
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $offer->country_id, 'months' => 1, 'max_items' => 2, 'price' => 5000]);
        $first = collect($pageOf()['data'])->firstWhere('key', 'subscription');
        // Aucun pack avec une place : « Prendre un pack » ; le lien ouvre son formulaire dans un panneau (décision
        // 2026-12-16-prendre-un-pack-depuis-une-offre), le bouton du bas « Tarifs ».
        $this->assertSame(['Pack', 'Prendre un pack', 'subscription.pack.take', "offer.{$offer->getKey()}"], [$first['label'], $first['description'], $first['form'], $first['record']]);
        // « Tarifs » de cette offre (sans formule à prendre, le lien y mène) : le titre de l'offre dessous, dans la barre
        // (« faire la même chose pour pack quand c'est tarifs »).
        $pricing = $this->asUser($owner)->getJson('/api/v1/lists/offer.space.pricing?'.http_build_query(['filter' => ['offer' => (string) $offer->getKey()]]))->assertOk()->json('data');
        $this->assertSame([(string) __('subscription::subscription.pricing.offer_title'), $offer->getTranslation('title', 'fr')], [$pricing['title'], $pricing['subtitle']]);
        $this->assertSame(['Prendre un pack', '/lists/subscription.pricing.offer'], [$pageOf()['footer']['label'], $pageOf()['footer']['link']]);
        $service = app(SubscriptionService::class);
        $service->validate($service->buyPack((int) $owner->getKey(), $plan, $owner), null);
        $pack = SubscriptionPack::query()->sole();
        $this->assertSame(['subscription.extend', "offer.{$offer->getKey()}"], [collect($pageOf()['data'])->firstWhere('key', 'subscription')['form'], collect($pageOf()['data'])->firstWhere('key', 'subscription')['record']]);
        // Un pack avec une place : « Choisir un pack », sur le lien et en bas.
        $this->assertSame(['Choisir un pack', 'Choisir un pack'], [collect($pageOf()['data'])->firstWhere('key', 'subscription')['description'], $pageOf()['footer']['label']]);
        $service->join($offer, $pack->getKey());
        // Dedans, sans autre pack avec une place : toujours « Choisir un pack », son pack coché (« si l'offre a déjà un pack on
        // affiche toujours choisir un pack même s'il n'y plus de place », décision 2026-12-15-choisir-un-pack-toujours-dans-un-pack).
        $this->assertSame('subscription.extend', collect($pageOf()['data'])->firstWhere('key', 'subscription')['form']);
        // « Informations » : sa page, une étape du formulaire par lien (décision 2026-12-05-page-offre-etapes).
        $this->assertSame("offer.{$offer->getKey()}.info", $links['information']['menu']);
        // « Calendrier » : ses demandes en attente, ouvert sur la première à traiter.
        // La même deuxième ligne que « Réservations » (décision 2026-12-12-calendrier-comme-reservations).
        $this->assertSame('1 en attente', $links['calendar']['description']);
        $this->assertSame($links['bookings']['description'], $links['calendar']['description']);
        $this->assertStringStartsWith("/offers/{$offer->getKey()}/calendar?day=", $links['calendar']['link']);
        // « Statistiques » : ses vues et ses favoris, puis la sous-page.
        $this->assertSame('12 vues · Aucun favori', $links['statistics']['description']);
        // Dans un panneau (décision 2026-12-07-statistiques-en-panneau).
        $this->assertSame('sheet', $links['statistics']['opens_in']);
        $statsPage = $this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}.stats")->assertOk()->json();
        // Sous « Statistiques », le titre de l'offre.
        $this->assertSame(['Statistiques', $offer->getTranslation('title', 'fr')], [$statsPage['title'], $statsPage['subtitle']]);
        $stats = collect($statsPage['data'])->keyBy('key');
        $this->assertSame(['12 au total · 0 sur 7 jours · 0 sur 30 jours', '3 au total · 0 sur 7 jours · 0 sur 30 jours', '0', 'Aucun avis'], [$stats['views']['description'], $stats['clicks']['description'], $stats['saves']['description'], $stats['rating']['description']]);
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

        // Le menu ⋮ : sa fiche, « Partager », « Dépublier » non (une demande en cours), « Exporter le calendrier », « Dupliquer », « Supprimer » non
        // (une demande en cours).
        $this->assertSame(['public', 'share', 'calendar_export', 'duplicate'], array_column($page['menu'], 'key'));
    }

    public function test_without_pending_or_ongoing_bookings_the_next_one_is_shown(): void
    {
        $owner = $this->member();
        $offer = $this->home($owner);
        $line = fn (): array => collect($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->json('data'))
            ->keyBy('key')->only(['calendar', 'bookings'])->map(fn (array $link): ?string => $link['description'] ?? null)->all();

        // Rien : pas de deuxième ligne.
        $this->assertSame(['calendar' => null, 'bookings' => null], $line());
        // Une réservation acceptée à venir, seule : « Prochaine : 20 déc. », sur les deux liens (« oui, pour les deux liens »).
        $first = today()->addDays(10);
        Booking::factory()->for($offer)->for($this->member())->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => $first, 'check_out' => $first->copy()->addDays(2)]);
        Booking::factory()->for($offer)->for($this->member())->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(30), 'check_out' => today()->addDays(32)]);
        $date = $first->copy()->locale('fr');
        $expected = 'Prochaine : '.($date->year === today()->year ? $date->isoFormat('D MMM') : $date->isoFormat('ll'));
        $this->assertSame(['calendar' => $expected, 'bookings' => $expected], $line());
        // Une en attente : elle prend sa place.
        Booking::factory()->for($offer)->for($this->member())->status(BookingStatusEnum::PENDING)->create(['check_in' => today()->addDays(5), 'check_out' => today()->addDays(6)]);
        $this->assertSame(['calendar' => '1 en attente', 'bookings' => '1 en attente'], $line());
    }

    public function test_a_draft_offers_publish_and_delete_and_no_subscription(): void
    {
        $owner = $this->member();
        $draft = $this->home($owner, 'draft');

        $page = $this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$draft->getKey()}")->assertOk()->json();
        // Un brouillon : sa seule pastille de statut, pas d'affichage.
        $this->assertSame([['label' => 'Brouillon', 'tone' => 'warning'], []], [$page['header']['image_tag'], $page['header']['tags']]);
        // Un brouillon peut avoir sa place dans un pack (décision 2026-12-14-brouillon-dans-un-pack) : « Pack » ; aucun pack
        // du compte, « Prendre un pack », sur le lien et en bas.
        $this->assertSame('Prendre un pack', collect($page['data'])->firstWhere('key', 'subscription')['description']);
        $this->assertSame(['Prendre un pack', '/lists/subscription.pricing.offer'], [$page['footer']['label'], $page['footer']['link']]);
        $menu = collect($page['menu'])->keyBy('key');
        $this->assertSame(['public', 'publish', 'calendar_export', 'duplicate'], $menu->keys()->all());
        $this->assertSame(['POST', "/v1/offers/{$draft->getKey()}/publish", 'reload'], [$menu['publish']['method'], $menu['publish']['endpoint'], $menu['publish']['success']['action']]);
        // « Supprimer » : un lien rouge en bas de la page, qui ouvre son formulaire en panneau (« lien supprimer en rouge en
        // bas faire la même chose pour supprimer une offre avec un formulaire »).
        $remove = collect($page['data'])->last();
        $this->assertSame(['remove', 'Supprimer', 'offer.delete', (string) $draft->getKey(), 'sheet', true], [$remove['key'], $remove['label'], $remove['form'], $remove['record'], $remove['opens_in'], $remove['destructive']]);
        $form = $this->asUser($owner)->getJson('/api/v1/forms/offer.delete?record='.$draft->getKey())->assertOk()->json('data');
        // « Supprimer l'offre » dans la barre, le titre de l'offre en titre du formulaire (« titre du formulaire le titre de
        // l'offre », « pas du panel »).
        $this->assertSame([OfferCardTitle::of($draft, 'fr')[0], implode("\n", array_filter([OfferCardTitle::of($draft, 'fr')[1], $draft->addressLine()]))], [$form['title'], $form['subtitle']]);
        $this->assertSame(["Supprimer l'annonce", 'Supprimer', 'DELETE', true, 'back'], [$form['navigation_title'], $form['submit']['label'], $form['submit']['method'], $form['submit']['destructive'], $form['submit']['success']['action']]);
        // Ses conséquences : disparue de « Mes offres », des recherches et des favoris, sa place de pack libérée, sans retour.
        $this->assertStringStartsWith("Elle n'apparaîtra plus dans « Mes annonces »", $form['description']);
        $this->assertStringContainsString('Vous ne pourrez pas la récupérer.', $form['description']);
        $this->asUser($this->member())->getJson('/api/v1/forms/offer.delete?record='.$draft->getKey())->assertNotFound();

        // Publiée, sans demande : « Dépublier ».
        $this->asUser($owner)->postJson("/api/v1/offers/{$draft->getKey()}/publish")->assertNoContent();
        $this->assertContains('unpublish', array_column($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$draft->getKey()}")->json('menu'), 'key'));
    }

    public function test_informations_lists_each_step_and_saving_one_keeps_the_rest(): void
    {
        // Décision 2026-12-05-page-offre-etapes.
        $owner = $this->member();
        $offer = $this->home($owner);
        $offer->update(['title' => ['fr' => 'Studio Akwa'], 'description' => ['fr' => 'Lumineux'], 'details' => [...$offer->details, 'surface' => 30]]);
        $offer->offerAddress()->create(['address_id' => Address::factory()->for(Country::query()->where('code', 'CM')->sole())->create(['street' => 'Rue Njo-Njo 12', 'zip' => '00237', 'city' => 'Douala'])->getKey()]);
        $offer->addMedia(UploadedFile::fake()->image('salon.jpg', 1600, 1200))->toMediaCollection(Offer::PHOTOS);
        $offer->addMedia(UploadedFile::fake()->image('cuisine.jpg', 1600, 1200))->toMediaCollection(Offer::PHOTOS);

        // Avec une adresse : sous la ligne du type, sur sa ligne, dans l'en-tête de la page.
        $header = $this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->json('header');
        [, $line] = OfferCardTitle::of($offer->fresh(), 'fr');
        // Sans le pays.
        $this->assertSame([$line."\nRue Njo-Njo 12, 00237 Douala", 3], [$header['subtitle'], $header['subtitle_lines']]);

        // « Informations » de la page : sa page, une étape par lien.
        $info = collect($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}")->json('data'))->firstWhere('key', 'information');
        $this->assertSame("offer.{$offer->getKey()}.info", $info['menu']);
        $steps = $this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}.info")->assertOk()->json('data');
        $titles = array_column($steps, 'label');
        $this->assertContains('Prix et disponibilité', $titles);
        $this->assertContains('Photos', $titles);
        $price = collect($steps)->firstWhere('label', 'Prix et disponibilité');
        $this->assertSame('offer.offer', $price['form']);
        // Les liens des étapes, sans icône.
        $this->assertSame([null], array_values(array_unique(array_column($steps, 'icon'))));

        // Le formulaire de cette étape : ses champs seuls, sans étapes, envoyé à `PATCH /offers/{id}/{étape}`.
        $form = $this->asUser($owner)->getJson('/api/v1/forms/offer.offer?record='.$price['record'])->assertOk()->json('data');
        $names = array_column($form['fields'], 'name');
        $this->assertContains('price', $names);
        $this->assertNotContains('title', $names);
        $this->assertNotContains('photos', $names);
        $this->assertSame([], $form['steps'] ?? []);
        $this->assertSame(['PATCH', '/v1/offers/'.str_replace('.', '/', $price['record'])], [$form['submit']['method'], $form['submit']['endpoint']]);
        // Un texte à traduire dans l'étape : le choix de la langue en tête (décision 2026-12-05-etape-langue-en-tete) ; sans
        // texte à traduire (le prix), pas de choix.
        $this->assertNotContains('content_locale', $names);
        $presentation = collect($steps)->firstWhere('label', 'Présentation');
        $this->assertSame('content_locale', $this->asUser($owner)->getJson('/api/v1/forms/offer.offer?record='.$presentation['record'])->json('data.fields.0.name'));
        // Une étape qui n'existe pas, ou l'offre d'un autre : introuvable.
        $this->asUser($owner)->getJson("/api/v1/forms/offer.offer?record={$offer->getKey()}.99")->assertNotFound();
        $this->asUser($this->member())->getJson('/api/v1/forms/offer.offer?record='.$price['record'])->assertNotFound();

        // Enregistrer cette étape seule : le prix change ; le titre, la description, la surface, l'adresse et les photos restent.
        $values = collect($form['fields'])->mapWithKeys(fn (array $field): array => [$field['name'] => $field['default']])->all();
        $this->asUser($owner)->patchJson('/api/v1/offers/'.str_replace('.', '/', $price['record']), [...$values, 'price' => '60000'])->assertNoContent();
        $offer->refresh();
        $this->assertSame('60000', (string) (int) $offer->price);
        $this->assertSame(['Studio Akwa', 'Lumineux', 30], [$offer->getTranslation('title', 'fr'), $offer->getTranslation('description', 'fr'), (int) $offer->detail('surface')]);
        $this->assertSame('Rue Njo-Njo 12', $offer->address?->street);
        $this->assertCount(2, $offer->getMedia(Offer::PHOTOS));

        // Une étape enregistrée dans une autre langue : le titre, hors de l'étape, ne reçoit pas de « traduction » copiée
        // du français (décision 2026-12-05-etape-langue-en-tete).
        $place = collect($steps)->firstWhere('label', 'Localisation');
        $placeForm = $this->asUser($owner)->getJson('/api/v1/forms/offer.offer?record='.$place['record'].'&content_locale=en')->assertOk()->json('data');
        $placeValues = collect($placeForm['fields'])->mapWithKeys(fn (array $field): array => [$field['name'] => $field['default']])->all();
        $phone = $placeValues['phone'] ?? null;
        unset($placeValues['phone']);
        $this->asUser($owner)->patchJson('/api/v1/offers/'.str_replace('.', '/', $place['record']), [...$placeValues, 'content_locale' => 'en', 'indication' => 'Blue gate', 'phone' => $phone['number'] ?? null, 'phone_country' => $phone['country'] ?? null])->assertNoContent();
        $offer->refresh();
        $this->assertSame(['fr' => 'Studio Akwa'], $offer->getTranslations('title'));
        $this->assertSame('Blue gate', $offer->offerAddress->getTranslation('indication', 'en'));
    }

    public function test_informations_of_an_offer_for_sale_lists_only_its_steps(): void
    {
        // Décision 2026-12-06-contrat-vente : une vente n'a ni « Prix et disponibilité » ni « Règles », mais « Prix » ;
        // chaque lien garde le rang de son étape dans le formulaire entier (« Langue » en premier).
        $owner = $this->member();
        $offer = Offer::factory()->for($owner, 'user')->create(['status' => 'published', 'price' => '45000000', 'details' => ['rental_type' => 'sale', 'property_type' => 'house', 'bedrooms' => 3]]);
        $info = $this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}.info")->assertOk()->json();
        $steps = collect($info['data']);
        // D'abord sa progression : la barre seule, le pourcentage écrit dedans, sans titre ni ligne ; puis ses étapes.
        $checks = collect(app(DomainRegistry::class)->require()->qualityChecks($offer->fresh(), 'fr'));
        $percent = (int) floor(100 * $checks->where('ok', true)->count() / $checks->count());
        $this->assertLessThan(100, $percent);
        $this->assertSame(['Informations', $offer->getTranslation('title', 'fr')], [$info['title'], $info['subtitle']]);
        $this->assertSame(['progress'], array_keys($info['header']));
        $this->assertEqualsWithDelta($percent / 100, $info['header']['progress']['value'], 0.0001);
        $this->assertSame([Number::percentage($percent, locale: 'fr'), 'primary'], [$info['header']['progress']['label'], $info['header']['progress']['tone']]);
        $this->assertSame(['Présentation', 'Caractéristiques', 'Prix', 'Informations', 'Localisation', 'Photos'], $steps->pluck('label')->all());
        $this->assertSame($offer->getKey().'.5', $steps->firstWhere('label', 'Prix')['record']);
        // Le formulaire de « Prix » : le prix de vente et « Négociable », la valeur actuelle.
        $form = $this->asUser($owner)->getJson('/api/v1/forms/offer.offer?record='.$offer->getKey().'.5')->assertOk()->json('data');
        $fields = collect($form['fields'])->keyBy('name');
        $this->assertSame(['sale_price', 'negotiable', 'cancellation', 'status'], $fields->keys()->all());
        $this->assertEquals(45000000, $fields['sale_price']['default']);
        // « Louer ou vendre » n'est pas dans l'étape : sa condition est tranchée par le serveur, sinon l'app, qui ne la
        // lit pas, cacherait le prix et « Négociable » (décision 2026-12-06-etape-seule-conditions).
        $this->assertNull($fields['sale_price']['visible_when']);
        $this->assertNull($fields['negotiable']['visible_when']);

        // Une location meublée : sa caution, pas les charges d'une longue durée ; le loyer au jour.
        $furnished = Offer::factory()->for($owner, 'user')->create(['status' => 'published', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', 'bedrooms' => 1]]);
        $rent = collect($this->asUser($owner)->getJson('/api/v1/forms/offer.offer?record='.$furnished->getKey().'.4')->assertOk()->json('data.fields'))->keyBy('name');
        $this->assertSame(['price', 'deposit', 'weekly_discount', 'monthly_discount', 'min_days', 'notice_days', 'cancellation', 'show_taken_dates', 'status'], $rent->keys()->all());
        $this->assertSame([], array_filter($rent->pluck('visible_when')->all()));
        $this->assertStringEndsWith('/ jour', (string) $rent['price']['suffix']);
        $this->assertNull($rent['price']['suffix_when']);
    }

    public function test_a_published_offer_does_not_switch_between_rent_and_sale(): void
    {
        // Décision 2026-12-06-vente-type-offre : le même nombre sert de loyer et de prix de vente.
        $owner = $this->member();
        $offer = Offer::factory()->for($owner, 'user')->create(['status' => 'published', 'published_at' => now(), 'price' => '45000000', 'details' => ['rental_type' => 'sale', 'property_type' => 'house', 'bedrooms' => 3]]);
        $type = fn (Offer $offer): array => collect($this->asUser($owner)->getJson('/api/v1/forms/offer.offer?record='.$offer->getKey().'.2')->assertOk()->json('data.fields'))->firstWhere('name', 'rental_type');
        // Une vente publiée : son type en lecture seule ; « Longue durée » envoyé, ou rien, elle reste une vente.
        $this->assertSame([true, 'sale', 'Une vente publiée reste une vente.'], [$type($offer)['readonly'], $type($offer)['default'], $type($offer)['help']]);
        foreach ([['rental_type' => 'long_term'], []] as $sent) {
            $this->asUser($owner)->patchJson('/api/v1/offers/'.$offer->getKey().'/2', ['title' => 'Maison', 'property_type' => 'house', ...$sent])->assertNoContent();
            $this->assertSame('sale', $offer->fresh()->detail('rental_type'));
        }
        // Son étape « Prix », sans le type d'offre : le prix de vente est enregistré.
        $this->asUser($owner)->patchJson('/api/v1/offers/'.$offer->getKey().'/5', ['sale_price' => 50000000, 'negotiable' => true, 'status' => 'published'])->assertNoContent();
        $this->assertEquals(50000000, $offer->fresh()->price);

        // Une location publiée : elle change encore de type, jamais pour une vente.
        $rental = Offer::factory()->for($owner, 'user')->create(['status' => 'published', 'published_at' => now(), 'details' => ['rental_type' => 'long_term', 'property_type' => 'house', 'bedrooms' => 3]]);
        $this->assertSame([false, ['long_term', 'furnished', 'shared'], 'Une location publiée ne devient pas une vente.'], [$type($rental)['readonly'], array_column($type($rental)['options'], 'value'), $type($rental)['help']]);
        $this->asUser($owner)->patchJson('/api/v1/offers/'.$rental->getKey().'/2', ['title' => 'Maison', 'property_type' => 'house', 'rental_type' => 'sale'])->assertJsonValidationErrors('rental_type');
        $this->asUser($owner)->patchJson('/api/v1/offers/'.$rental->getKey().'/2', ['title' => 'Maison', 'property_type' => 'house', 'rental_type' => 'furnished'])->assertNoContent();

        // Repassée en brouillon : toujours limitée, elle a été publiée. Jamais publiée : libre.
        $offer->update(['status' => 'draft']);
        $this->assertTrue($type($offer)['readonly']);
        $draft = Offer::factory()->for($owner, 'user')->create(['status' => 'draft', 'published_at' => null, 'details' => ['rental_type' => 'sale', 'property_type' => 'house', 'bedrooms' => 3]]);
        $this->assertSame([false, ['long_term', 'furnished', 'sale', 'shared']], [$type($draft)['readonly'], array_column($type($draft)['options'], 'value')]);
    }

    public function test_the_information_step_opens_its_form_with_the_language_first_and_blocks_in_a_panel(): void
    {
        // Décision 2026-12-05-informations-etape-langue.
        $owner = $this->member();
        $offer = $this->home($owner);
        $offer->addMedia(UploadedFile::fake()->image('salon.jpg', 1600, 1200))->toMediaCollection(Offer::PHOTOS);
        $block = $offer->informations()->create(['title' => ['fr' => 'Parking'], 'description' => ['fr' => 'Deux places'], 'position' => 0]);
        $steps = collect($this->asUser($owner)->getJson("/api/v1/auth/me/menu/offer.{$offer->getKey()}.info")->json('data'))->keyBy('label');
        // « Photos » : leur nombre en deuxième ligne, et ce qui manque (décision 2026-12-11-qualite-de-l-annonce) ;
        // « Informations » : la description du champ.
        $this->assertSame('1 photo · Ajoutez encore 4 photos', $steps['Photos']['description']);
        $this->assertStringStartsWith("Des blocs d'informations pratiques", $steps['Informations']['description']);

        // Comme « Présentation » : le formulaire de l'étape, la langue de saisie en tête, puis les blocs, chacun dans un
        // panneau (décision 2026-12-05-repeater-en-panneau).
        $this->assertSame('offer.offer', $steps['Informations']['form']);
        $form = $this->asUser($owner)->getJson('/api/v1/forms/offer.offer?record='.$steps['Informations']['record'])->assertOk()->json('data');
        $this->assertSame(['content_locale', 'informations'], array_column($form['fields'], 'name'));
        $this->assertSame(['submit' => 'Valider', 'remove' => 'Supprimer'], $form['fields'][1]['repeater']['panel']);

        // Enregistré en anglais : le bloc garde son français, reçoit son anglais ; un nouveau bloc s'ajoute ; le reste de
        // l'offre ne change pas.
        $this->asUser($owner)->patchJson('/api/v1/offers/'.str_replace('.', '/', $steps['Informations']['record']), [
            'content_locale' => 'en',
            'informations' => [
                ['id' => (string) $block->getKey(), 'title' => 'Parking lot', 'description' => 'Two spaces'],
                ['id' => '', 'title' => 'Check-in', 'description' => 'From 2 pm'],
            ],
        ])->assertNoContent();
        $this->assertSame(['fr' => 'Parking', 'en' => 'Parking lot'], $block->fresh()->getTranslations('title'));
        $this->assertSame(2, $offer->informations()->count());
        $this->assertCount(1, $offer->fresh()->getMedia(Offer::PHOTOS));
    }
}
