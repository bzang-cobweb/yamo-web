<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingRequestAccepted;
use Modules\Offer\Notifications\BookingRequestReceived;
use Modules\Offer\Notifications\GuestReviewInvitation;
use Modules\Offer\Notifications\OfferMessageReceived;
use Modules\Partner\Notifications\PartnerMemberJoined;
use Modules\Partner\Notifications\PartnerPublished;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Tests\TestCase;

/**
 * Filtrer ses notifications par logement et par statut du logement (décision
 * 2026-11-20-filtres-notifications).
 */
class NotificationFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
    }

    private function notify(User $user, string $title, ?Offer $offer, ?string $status = null): void
    {
        $user->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'Test',
            'data' => ['title' => $title, 'body' => 'Texte', ...($offer === null ? [] : ['offer_id' => $offer->getKey()]), ...($status === null ? [] : ['booking_status' => $status])],
        ]);
    }

    /** @return list<string> */
    private function bodies(User $user, string $query = ''): array
    {
        $this->app['auth']->forgetGuards();

        return array_column($this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications'.$query)->assertOk()->json('data.items'), 'body');
    }

    /** @return list<string> */
    private function titles(User $user, string $query = ''): array
    {
        $this->app['auth']->forgetGuards();

        return array_column($this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications'.$query)->assertOk()->json('data.items'), 'title');
    }

    public function test_my_offers_keeps_only_what_touches_my_own_offers(): void
    {
        // La barre du bas de « Mes offres » (décision 2026-12-02-barre-mes-offres).
        $owner = User::factory()->create(['locale' => 'fr']);
        $mine = Offer::factory()->for($owner)->create(['status' => 'published']);
        $theirs = Offer::factory()->create(['status' => 'published']);
        $this->notify($owner, 'Demande reçue', $mine);
        $this->notify($owner, 'Ma demande', $theirs);
        $this->notify($owner, 'Partenaire', null);

        $this->assertEqualsCanonicalizing(['Demande reçue', 'Ma demande', 'Partenaire'], $this->titles($owner));
        $this->assertSame(['Demande reçue'], $this->titles($owner, '?filter[my_offers]=1'));

        // Le point sur la cloche de la barre de « Mes offres » : du non lu sur ses offres (décision
        // 2026-12-02-pastille-barre-mes-offres) ; lu, plus de point, même s'il reste du non lu ailleurs.
        $dot = function () use ($owner): bool {
            $this->app['auth']->forgetGuards();

            return (bool) $this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
                ->getJson('/api/v1/lists/offer.mine')->assertOk()->json('data.section_tabs.2.dot');
        };
        $this->assertTrue($dot());
        $owner->unreadNotifications()->where('data->offer_id', $mine->getKey())->update(['read_at' => now()]);
        $this->assertFalse($dot());
    }

    public function test_my_offers_serves_only_requests_messages_and_my_own_offers(): void
    {
        // L'espace propriétaire (décision 2026-12-02-notifications-espace-proprietaire).
        $owner = User::factory()->create(['locale' => 'fr']);
        $mine = Offer::factory()->for($owner)->create(['status' => 'published', 'title' => ['fr' => 'Mon studio']]);
        $theirs = Offer::factory()->create(['status' => 'published', 'title' => ['fr' => 'Leur maison']]);
        foreach ([[BookingRequestReceived::class, $mine], [BookingRequestAccepted::class, $theirs], [OfferMessageReceived::class, $mine], [PartnerPublished::class, null]] as [$type, $offer]) {
            $owner->notifications()->create([
                'id' => (string) Str::uuid(), 'type' => $type,
                'data' => ['title' => 'T', 'body' => 'Texte', ...($offer === null ? [] : ['offer_id' => $offer->getKey()])],
            ]);
        }
        $fields = fn (string $query): Collection => collect($this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications'.$query)->assertOk()->json('data.filters'))->keyBy('name');

        // Partout ailleurs : tous ses types, l'offre seulement pour une demande, toutes celles de ses notifications.
        $all = $fields('');
        $this->assertContains('partner', array_column($all['type']['options'], 'value'));
        $this->assertNotNull($all['offer']['visible_when']);
        $this->assertEqualsCanonicalizing(['Mon studio', 'Leur maison'], array_column($all['offer']['options'], 'label'));

        // « Mes offres » : demandes, messages et abonnements (décision 2026-12-04-filtre-type-abonnement), leurs statuts, ses propres offres, l'offre toujours proposée.
        $this->app['auth']->forgetGuards();
        $scoped = $fields('?filter[my_offers]=1');
        $this->assertEqualsCanonicalizing(['booking', 'offer_message'], array_column($scoped['type']['options'], 'value'));
        $this->assertSame(['booking', 'offer_subscription'], array_values(array_unique(array_column($scoped['status']['options'], 'parent'))));
        // Une vue restreinte : pas de « Concerne » (décision 2026-12-06-filtre-offre-ou-partenaire).
        $this->assertArrayNotHasKey('subject', $scoped);
        $this->assertNull($scoped['offer']['visible_when']);
        $this->assertSame(['Mon studio'], array_column($scoped['offer']['options'], 'label'));
    }

    public function test_first_the_subject_then_its_types_each_subscription_under_its_subject(): void
    {
        // Décision 2026-12-06-filtre-offre-ou-partenaire : « Concerne » (Offre, Partenaire), puis les types du sujet ;
        // l'abonnement d'une offre sous « Offre », celui d'un partenaire sous « Partenaire » ; les invitations et arrivées
        // dans « Membres ».
        $user = User::factory()->create(['locale' => 'fr']);
        $offer = Offer::factory()->for($user)->create(['status' => 'published']);
        foreach ([
            [BookingRequestReceived::class, 'booking:1', 'Réservation'],
            [OfferMessageReceived::class, 'offer_message:'.$offer->getKey().':9', 'Message'],
            [SubscriptionNotification::class, 'subscription:offer:'.$offer->getKey(), 'Abonnement offre'],
            [SubscriptionNotification::class, 'subscription:partner:5', 'Abonnement partenaire'],
            [PartnerPublished::class, 'partner:group:5', 'Validation'],
            [PartnerMemberJoined::class, 'partner:group:6', 'Membre'],
        ] as [$type, $thread, $title]) {
            $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => $type, 'thread' => $thread, 'data' => ['title' => $title, 'body' => 'Texte', 'offer_id' => $offer->getKey()]]);
        }

        $filters = collect($this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications')->assertOk()->json('data.filters'))->keyBy('name');
        $this->assertSame(['offer' => 'Offre', 'partner' => 'Partenaire'], array_column($filters['subject']['options'], 'label', 'value'));
        $this->assertSame([
            'booking' => 'offer', 'offer_message' => 'offer', 'offer_subscription' => 'offer',
            'partner' => 'partner', 'partner_members' => 'partner', 'partner_subscription' => 'partner',
        ], collect($filters['type']['options'])->pluck('parent', 'value')->sortKeys()->all());

        $this->assertEqualsCanonicalizing(['Réservation', 'Message', 'Abonnement offre'], $this->titles($user, '?filter[subject]=offer'));
        $this->assertEqualsCanonicalizing(['Abonnement partenaire', 'Validation', 'Membre'], $this->titles($user, '?filter[subject]=partner'));
        $this->assertSame(['Abonnement offre'], $this->titles($user, '?filter[subject]=offer&filter[type]=offer_subscription'));
        $this->assertSame(['Abonnement partenaire'], $this->titles($user, '?filter[subject]=partner&filter[type]=partner_subscription'));
        $this->assertSame(['Membre'], $this->titles($user, '?filter[subject]=partner&filter[type]=partner_members'));
    }

    public function test_the_offer_page_fixes_its_offer_in_a_hidden_filter(): void
    {
        // « Notifications » de la page de l'offre (décision 2026-12-05-notifications-offre-filtre-fixe) : l'offre filtre
        // par un champ caché, fixe ; pas de « Logement » ni de type de location à choisir ; les types de « Mes offres ».
        $owner = User::factory()->create(['locale' => 'fr']);
        $mine = Offer::factory()->for($owner)->create(['status' => 'published']);
        $other = Offer::factory()->for($owner)->create(['status' => 'published']);
        foreach ([[BookingRequestReceived::class, $mine, 'Demande'], [OfferMessageReceived::class, $mine, 'Message'], [BookingRequestReceived::class, $other, 'Autre'], [PartnerPublished::class, null, 'Partenaire']] as [$type, $offer, $title]) {
            $owner->notifications()->create([
                'id' => (string) Str::uuid(), 'type' => $type,
                'data' => ['title' => $title, 'body' => 'Texte', ...($offer === null ? [] : ['offer_id' => $offer->getKey()])],
            ]);
        }

        $filters = collect($this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson("/api/v1/notifications?filter[for_offer]={$mine->getKey()}")->assertOk()->json('data.filters'))->keyBy('name');
        $this->assertSame('hidden', $filters['for_offer']['type']);
        $this->assertArrayNotHasKey('offer', $filters->all());
        $this->assertArrayNotHasKey('rental_type', $filters->all());
        $this->assertEqualsCanonicalizing(['booking', 'offer_message'], array_column($filters['type']['options'], 'value'));

        $this->assertCount(2, $this->titles($owner, "?filter[for_offer]={$mine->getKey()}"));
        $this->assertSame(['Demande'], $this->titles($owner, "?filter[for_offer]={$mine->getKey()}&filter[type]=booking"));
    }

    public function test_the_reviews_link_of_the_offer_page_keeps_its_type_and_reviews_are_a_type_of_my_offers(): void
    {
        // Décision 2026-12-07-invitations-avis-sejour.
        $owner = User::factory()->create(['locale' => 'fr']);
        $mine = Offer::factory()->for($owner)->create(['status' => 'published']);
        foreach ([[GuestReviewInvitation::class, 'Noter le membre'], [OfferMessageReceived::class, 'Message']] as [$type, $title]) {
            $owner->notifications()->create(['id' => (string) Str::uuid(), 'type' => $type, 'data' => ['title' => $title, 'body' => 'Texte', 'offer_id' => $mine->getKey()]]);
        }
        $get = function (string $query) use ($owner): array {
            $this->app['auth']->forgetGuards();

            return $this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
                ->getJson('/api/v1/notifications'.$query)->assertOk()->json('data');
        };

        // « Avis » de la page de l'offre : le type caché, le titre « Avis », seulement l'invitation.
        $page = $get("?filter[for_offer]={$mine->getKey()}&filter[type]=review");
        $this->assertSame('hidden', collect($page['filters'])->firstWhere('name', 'type')['type']);
        $this->assertSame('Avis', $page['title']);
        $this->assertSame(['Noter le membre'], array_column($page['items'], 'title'));

        // « Mes offres » : « Avis » parmi les types.
        $type = collect($get('?filter[my_offers]=1')['filters'])->firstWhere('name', 'type');
        $this->assertContains('Avis', array_column($type['options'], 'label'));

        // Sa page : ni sous-titre ni menu ⋮ (décision 2026-12-07-avis-sans-sous-titre-ni-menu) ; un message les garde.
        $this->app['auth']->forgetGuards();
        $detail = fn (string $class): array => $this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications/'.$owner->notifications()->where('type', $class)->value('id'))->assertOk()->json('data');
        // Pas de sous-titre ; le menu ⋮ garde « Info » (décision 2026-12-07-avis-info-reservation).
        $this->assertNull($detail(GuestReviewInvitation::class)['type_label']);
        $this->assertSame(['info'], array_column($detail(GuestReviewInvitation::class)['menu'], 'key'));
        // Le texte de la carte, dans un encadré (décision 2026-12-07-avis-texte-dans-le-detail) ; un message, non.
        $this->assertSame([['title' => '', 'text' => 'Texte']], $detail(GuestReviewInvitation::class)['boxes']);
        // Sans l'heure d'envoi (décision 2026-12-07-avis-sans-heure) ; un message la garde.
        $this->assertNull($detail(GuestReviewInvitation::class)['stamp']);
        $this->assertNotNull($detail(OfferMessageReceived::class)['stamp']);
        $this->assertSame([], $detail(OfferMessageReceived::class)['boxes'] ?? []);
        $this->assertSame('Message', $detail(OfferMessageReceived::class)['type_label']);
        $this->assertNotSame([], $detail(OfferMessageReceived::class)['menu']);
    }

    public function test_a_link_of_the_offer_page_fixes_the_type_too(): void
    {
        // « Réservations », « Messages », « Abonnement » de la page de l'offre (décision
        // 2026-12-05-notifications-offre-trois-liens) : le type est caché, et « Effacer » le garde ; ses statuts restent.
        $owner = User::factory()->create(['locale' => 'fr']);
        $mine = Offer::factory()->for($owner)->create(['status' => 'published']);
        foreach ([[BookingRequestReceived::class, 'Demande'], [OfferMessageReceived::class, 'Message']] as [$type, $title]) {
            $owner->notifications()->create(['id' => (string) Str::uuid(), 'type' => $type, 'data' => ['title' => $title, 'body' => 'Texte', 'offer_id' => $mine->getKey()]]);
        }

        $filters = collect($this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson("/api/v1/notifications?filter[for_offer]={$mine->getKey()}&filter[type]=booking")->assertOk()->json('data.filters'))->keyBy('name');
        $this->assertSame('hidden', $filters['type']['type']);
        // Le titre de l'écran : le nom du lien (décision 2026-12-05-titre-liste-notifications-servi).
        $this->app['auth']->forgetGuards();
        $title = fn (string $query): ?string => $this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications'.$query)->json('data.title');
        $this->assertSame('Réservations', $title("?filter[for_offer]={$mine->getKey()}&filter[type]=booking"));
        $this->assertSame('Messages', $title("?filter[for_offer]={$mine->getKey()}&filter[type]=offer_message"));
        $this->assertNull($title('?filter[type]=booking'));
        // Le nombre : « 1 réservation », « 1 message », ailleurs « notifications » (décision 2026-12-05-nombre-reservations-messages).
        $count = fn (string $query): ?string => $this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications'.$query)->json('data.count');
        $this->assertSame('1 réservation', $count("?filter[for_offer]={$mine->getKey()}&filter[type]=booking"));
        $this->assertSame('1 message', $count("?filter[for_offer]={$mine->getKey()}&filter[type]=offer_message"));
        $this->assertSame('Aucune réservation', $count("?filter[for_offer]={$mine->getKey()}&filter[type]=booking&filter[unread]=no&filter[status][]=accepted"));
        $this->assertSame('1 notification', $count('?filter[type]=booking'));
        $this->assertContains('booking', array_column($filters['status']['options'], 'parent'));
        $this->assertSame(['Message'], $this->titles($owner, "?filter[for_offer]={$mine->getKey()}&filter[type]=offer_message"));

        // Sans l'offre fixée, « Type » reste un choix.
        $this->app['auth']->forgetGuards();
        $this->assertSame('select', collect($this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications?filter[type]=booking')->json('data.filters'))->firstWhere('name', 'type')['type']);
    }

    public function test_one_request_type_with_the_real_status_home_and_rental_type(): void
    {
        // Le titre d'une demande est calculé (décision 2026-11-26-titre-calcule) : les notifications se reconnaissent à leur
        // texte.
        // Décisions 2026-11-20-filtres-notifications et 2026-11-20-statut-reel.
        $user = User::factory()->create(['locale' => 'fr']);
        $studio = Offer::factory()->create(['title' => ['fr' => 'Studio photos'], 'details' => ['rental_type' => 'furnished']]);
        $flat = Offer::factory()->create(['title' => ['fr' => 'Appartement Akwa'], 'details' => ['rental_type' => 'long_term']]);
        $pending = Booking::factory()->for($studio)->create();
        $accepted = Booking::factory()->for($flat)->status(BookingStatusEnum::ACCEPTED)->create();
        $create = fn (string $type, string $title, ?Offer $offer, ?Booking $booking) => $user->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => $type,
            'data' => ['title' => $title, 'body' => $title, ...($offer === null ? [] : ['offer_id' => $offer->getKey()]), ...($booking === null ? [] : ['booking_id' => $booking->getKey()])],
        ]);
        $create(BookingRequestReceived::class, 'Demande studio', $studio, $pending);
        // Reçue en attente, acceptée depuis : son statut réel est « Acceptée ».
        $create(BookingRequestReceived::class, 'Demande appartement', $flat, $accepted);
        $create(BookingRequestAccepted::class, 'Acceptée appartement', $flat, $accepted);
        $create('Autre', 'Sans logement', null, null);
        // Un message à l'éditeur : le type « Message » (décision 2026-11-26-filtre-type-en-puces).
        $create(OfferMessageReceived::class, 'Un message', null, null);

        $this->app['auth']->forgetGuards();
        $filters = collect($this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications')->json('data.filters'))->keyBy('name');
        // « Statut » : commun, juste après « Type », ses options selon le groupe du type (décision
        // 2026-11-24-notifications-types-groupes-statut).
        // « Concerne » en tête (décision 2026-12-06-filtre-offre-ou-partenaire).
        $this->assertSame(['subject', 'type', 'status', 'offer', 'rental_type', 'my_offers', 'for_offer', 'unread'], $filters->keys()->all());
        // « Ses offres », caché : la barre du bas de « Mes offres » le choisit (décision 2026-12-02-barre-mes-offres).
        $this->assertSame('hidden', $filters['my_offers']['type']);
        $this->assertSame('type', $filters['status']['depends_on']);
        $this->assertSame('booking', collect($filters['status']['options'])->firstWhere('value', 'accepted')['parent']);
        $this->assertSame('partner', collect($filters['status']['options'])->firstWhere('value', 'partner_published')['parent']);
        // « Réservation » seulement, toutes les actions (décision 2026-11-24-notifications-types-reservation-partenaire) ;
        // un type inconnu des modules n'est pas proposé.
        $this->assertSame(['booking' => 'Réservation', 'offer_message' => 'Message'], array_column($filters['type']['options'], 'label', 'value'));
        // En liste : un seul type (décision 2026-11-26-filtre-type-select).
        $this->assertSame('select', $filters['type']['type']);
        // Une seule option ne verrouille pas un filtre ni n'en fait la valeur par défaut : l'app ne la prend pas pour « Tous »
        // (décision 2026-11-20-filtre-option-unique).
        $this->assertFalse($filters['type']['locked']);
        $this->assertNull($filters['type']['default']);
        $this->assertArrayNotHasKey('selected', $filters['type']);
        // Logement et type de location : pour « Réservation » seulement ; « Statut » : dès qu'un type est choisi, ses
        // options selon le type.
        foreach (['offer', 'rental_type'] as $name) {
            $this->assertSame(['booking'], $filters[$name]['visible_when']['values']);
        }
        $this->assertSame(['booking', 'partner', 'offer_subscription', 'partner_subscription'], $filters['status']['visible_when']['values']);
        $this->assertSame(['pending', 'accepted', 'refused', 'cancelled', 'completed', 'expired'], array_column(array_filter($filters['status']['options'], fn (array $option): bool => $option['parent'] === 'booking'), 'value'));
        $this->assertSame(['long_term' => 'Location', 'furnished' => 'Location meublée', 'sale' => 'Vente', 'shared' => 'Colocation'], array_column($filters['rental_type']['options'], 'label', 'value'));
        $this->assertTrue($filters['offer']['searchable']);
        $this->assertSame(['Appartement Akwa', 'Studio photos'], array_column($filters['offer']['options'], 'label'));

        $this->assertCount(3, $this->bodies($user, '?filter[type]=booking'));
        $this->assertCount(3, $this->bodies($user, '?filter[type][]=booking'));
        $this->assertSame(['Un message'], $this->bodies($user, '?filter[type][]=offer_message'));
        $this->assertCount(4, $this->bodies($user, '?filter[type][]=booking&filter[type][]=offer_message'));
        // Le statut réel de la demande, pas l'étape notifiée.
        $this->assertSame(['Demande studio'], $this->bodies($user, '?filter[type]=booking&filter[status]=pending'));
        $this->assertEqualsCanonicalizing(['Demande appartement', 'Acceptée appartement'], $this->bodies($user, '?filter[type]=booking&filter[status]=accepted'));
        // En puces : plusieurs statuts, plusieurs types de location (décision 2026-11-26-filtres-statut-location-en-puces).
        $this->assertSame(['chips', 'chips'], [$filters['status']['type'], $filters['rental_type']['type']]);
        $this->assertCount(3, $this->bodies($user, '?filter[type]=booking&filter[status][]=pending&filter[status][]=accepted'));
        $this->assertSame(['Demande studio'], $this->bodies($user, '?filter[type]=booking&filter[status][]=pending&filter[status][]=refused'));
        $this->assertCount(3, $this->bodies($user, '?filter[rental_type][]=furnished&filter[rental_type][]=long_term'));
        $this->assertSame(['Demande studio'], $this->bodies($user, '?filter[rental_type][]=furnished'));
        $this->assertSame(['Demande studio'], $this->bodies($user, "?filter[offer]={$studio->getKey()}"));
        $this->assertSame(['Demande studio'], $this->bodies($user, '?filter[rental_type]=furnished'));
        // Un type inconnu ne filtre rien.
        $this->assertCount(5, $this->bodies($user, '?filter[type]=Inconnu'));
        $this->assertCount(5, $this->bodies($user, '?filter[type][]=Inconnu'));
    }

    public function test_the_search_finds_who_acted_and_the_home_title(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $paul = User::factory()->create(['first_name' => 'Paul', 'last_name' => 'Etoa']);
        $studio = Offer::factory()->create(['title' => ['fr' => 'Studio photos', 'en' => 'Photo studio']]);
        $flat = Offer::factory()->create(['title' => ['fr' => 'Appartement Akwa']]);
        $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'Test', 'user_id' => $paul->getKey(), 'data' => ['title' => 'De Paul', 'body' => 'Texte', 'offer_id' => $flat->getKey()]]);
        $this->notify($user, 'Pour le studio', $studio);
        $this->notify($user, 'Sans rien', null);

        $this->assertSame(['De Paul'], $this->titles($user, '?search=paul%20etoa'));
        $this->assertSame(['De Paul'], $this->titles($user, '?search=etoa'));
        $this->assertSame(['Pour le studio'], $this->titles($user, '?search=photo'));
        $this->assertSame(['De Paul'], $this->titles($user, '?search=akwa'));
        $this->assertSame([], $this->titles($user, '?search=inconnu'));
        // Recherche et filtre ensemble.
        $this->assertSame([], $this->titles($user, "?search=paul&filter[offer]={$studio->getKey()}"));
    }

    public function test_notifications_have_no_sender_filter(): void
    {
        // Plus d'« Expéditeur » dans les filtres (décision 2026-12-05-filtre-expediteur-retire) ; un ancien `filter[user]`
        // est ignoré.
        $user = User::factory()->create(['locale' => 'fr']);
        $paul = User::factory()->create(['first_name' => 'Paul', 'last_name' => 'Etoa']);
        $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'Test', 'user_id' => $paul->getKey(), 'data' => ['title' => 'De Paul', 'body' => 'Texte']]);
        $this->notify($user, 'Sans membre', null);

        $this->app['auth']->forgetGuards();
        $filters = $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications')->json('data.filters');
        $this->assertNotContains('user', array_column($filters, 'name'));
        $this->assertCount(2, $this->titles($user, "?filter[user]={$paul->getKey()}"));
    }

    public function test_notifications_are_filtered_by_unread_a_thread_counting_as_one_card(): void
    {
        // Décision 2026-11-21-filtre-non-lues.
        $user = User::factory()->create(['locale' => 'fr']);
        $make = fn (string $title, ?string $thread, bool $read, int $minutes) => $user->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'Test', 'thread' => $thread, 'read_at' => $read ? now() : null,
            'created_at' => now()->subMinutes($minutes), 'data' => ['title' => $title, 'body' => 'Texte'],
        ]);
        $make('Seule lue', null, true, 50);
        $make('Seule non lue', null, false, 40);
        // Un fil dont la dernière étape est lue mais une plus ancienne ne l'est pas : la carte est non lue.
        $make('Fil ancienne', 'booking:1', false, 30);
        $make('Fil dernière', 'booking:1', true, 20);
        // Un fil tout lu.
        $make('Fil lu', 'booking:2', true, 10);

        $this->app['auth']->forgetGuards();
        $filter = collect($this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications')->json('data.filters'))->firstWhere('name', 'unread');
        $this->assertSame('segmented', $filter['type']);
        $this->assertSame('Non lues', $filter['label']);
        $this->assertSame('any', $filter['default']);
        $this->assertSame(['any' => 'Tous', 'yes' => 'Oui', 'no' => 'Non'], array_column($filter['options'], 'label', 'value'));

        $this->assertEqualsCanonicalizing(['Fil dernière', 'Seule non lue'], $this->titles($user, '?filter[unread]=yes'));
        $this->assertEqualsCanonicalizing(['Fil lu', 'Seule lue'], $this->titles($user, '?filter[unread]=no'));
        $this->assertCount(4, $this->titles($user, '?filter[unread]=any'));
    }
}
