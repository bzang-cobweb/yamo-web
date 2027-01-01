<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Support\MediaUrl;
use Bza\Form\Support\DisplayTime;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Number;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Models\User;
use Modules\Auth\Sms\SmsSender;
use Modules\Auth\Support\Masks;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Auth\Tests\Concerns\FakeSmsSender;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Notifications\MessageReceived;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Forms\ReviewShowForm;
use Modules\Offer\Http\Resources\BookingResource;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Notifications\BookingReviewInvitation;
use Modules\Offer\Services\BookingService;
use Modules\Offer\Support\BookingLinks;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\BookingText;
use Tests\TestCase;

/**
 * Le suivi d'une demande (décision 2026-11-20-suivi-demande) : une conversation par demande ; sa page montre tout le
 * suivi, des deux côtés, de la plus ancienne étape à la plus récente (plus de notifications en base : décision
 * 2026-12-09-contrat-sans-notifications).
 */
class BookingThreadTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $guest;

    private Offer $offer;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        $this->app->instance(SmsSender::class, new FakeSmsSender);
        $this->owner = User::factory()->create(['locale' => 'fr']);
        $this->guest = User::factory()->create(['locale' => 'fr']);
        $this->offer = Offer::factory()->for($this->owner, 'user')->create([
            'status' => 'published', 'price' => '45000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished'],
        ]);
    }

    private function request(int $from, string $message = 'Bonjour !'): Booking
    {
        return app(BookingService::class)->request($this->guest, $this->offer, [
            'check_in' => today()->addDays($from)->toDateString(), 'check_out' => today()->addDays($from + 2)->toDateString(), 'guests' => 1, 'message' => $message,
        ]);
    }

    private function api(User $user, string $method, string $uri): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->json($method, '/api/v1'.$uri);
    }

    private function uri(Booking $booking): string
    {
        return '/conversations/'.$booking->conversation(Conversation::TOPIC_BOOKING)->uuid;
    }

    /** La page de la conversation de la demande, telle que `$reader` la voit (et l'ouvre). @return array<string, mixed> */
    private function page(User $reader, Booking $booking): array
    {
        return $this->api($reader, 'GET', $this->uri($booking))->assertOk()->json('data');
    }

    private function unread(Booking $booking, User $user): int
    {
        return (int) $booking->conversation(Conversation::TOPIC_BOOKING)->participants()->newPivotQuery()->where('user_id', $user->getKey())->value('unread_count');
    }

    public function test_a_stay_without_a_frozen_price_writes_its_deposit_in_the_currency_of_the_country(): void
    {
        $booking = $this->request(3);
        $booking->forceFill(['unit_price' => null, 'total' => null, 'currency' => null])->save();
        $price = collect($this->api($this->owner, 'GET', '/auth/me/menu/booking.'.$booking->getKey())->assertOk()->json('data'))->firstWhere('key', 'group-price');
        $this->assertStringContainsString('FCFA', json_encode($price, JSON_UNESCAPED_UNICODE));
        $this->assertStringNotContainsString('$', json_encode($price, JSON_UNESCAPED_UNICODE));
    }

    public function test_one_conversation_per_request_and_the_whole_follow_up_on_both_sides(): void
    {
        $this->travelTo(now()->setTime(9, 0));
        $booking = $this->request(3);
        $this->travel(5)->minutes();
        app(BookingService::class)->answer($booking, true);
        $this->travel(5)->minutes();
        app(BookingService::class)->cancel($booking->refresh());

        // Une conversation pour la demande, ses trois étapes.
        $this->assertSame(1, Conversation::query()->count());
        $expected = ['Réservation de séjour envoyée', 'Réservation de séjour acceptée', 'Réservation de séjour annulée'];
        foreach ([$this->owner, $this->guest] as $reader) {
            $history = $this->page($reader, $booking)['history'];
            // Les deux côtés, de la plus ancienne étape à la plus récente.
            $this->assertSame($expected, array_column($history, 'label'));
            $this->assertSame([(string) $this->guest->getKey(), (string) $this->owner->getKey(), (string) $this->guest->getKey()], array_column(array_column($history, 'actor'), 'id'));
            $this->assertSame(['Bonjour !', null, 'Réservation de séjour annulée'], array_column($history, 'message'));
            $this->assertSame(array_column($history, 'created_at'), collect($history)->pluck('created_at')->sort()->values()->all());
        }
    }

    public function test_a_refusal_shows_its_reason_in_the_follow_up(): void
    {
        $this->travelTo(now()->setTime(9, 0));
        $booking = $this->request(3);
        $this->travel(5)->minutes();
        app(BookingService::class)->answer($booking, false, 'Déjà réservé');

        // Sous le titre de la barre, le type du fil (décision 2026-12-04-type-sous-le-titre).
        // Avec le type de la demande, séjour ou visite.
        $page = $this->page($this->owner, $booking);
        $this->assertSame('Séjour '.$booking->period('fr'), $page['type_label']);
        $history = $page['history'];

        $this->assertSame(['Réservation de séjour envoyée', 'Réservation de séjour refusée'], array_column($history, 'label'));
        $this->assertSame('Déjà réservé', $history[1]['message']);
    }

    public function test_a_new_step_moves_its_request_to_the_top(): void
    {
        $this->travelTo(now()->setTime(9, 0));
        $first = $this->request(3, 'Première');
        $this->travel(5)->minutes();
        $second = $this->request(10, 'Seconde');
        // L'onglet « Messages » : une carte par demande, la plus récente en tête.
        $links = fn (): array => array_column($this->api($this->owner, 'GET', '/lists/conversations')->assertOk()->json('data.items'), 'link');
        $this->assertSame([$this->uri($second), $this->uri($first)], $links());

        $this->travel(5)->minutes();
        app(BookingService::class)->cancel($first->refresh());

        // L'annulation de la première la remonte en tête.
        $this->assertSame([$this->uri($first), $this->uri($second)], $links());
    }

    public function test_the_owner_answer_is_already_read_by_him(): void
    {
        // Décision 2026-11-20-reponse-dans-son-fil.
        $this->travelTo(now()->setTime(9, 0));
        $first = $this->request(3, 'Première');
        $this->travel(5)->minutes();
        $second = $this->request(10, 'Seconde');
        $this->travel(5)->minutes();
        app(BookingService::class)->answer($first, true);

        // Sa réponse ne compte pas comme non lue chez lui, et répondre lit la demande à laquelle il répond (l'auteur a lu
        // jusqu'à ce qu'il écrit) ; reste l'autre demande reçue ; non lue chez le membre.
        $this->assertSame([0, 1, 1], [$this->unread($first, $this->owner), $this->unread($second, $this->owner), $this->unread($first, $this->guest)]);
        $this->assertSame(1, $this->api($this->owner, 'GET', '/conversations/unread-count')->json('data.unread'));
        // Le suivi : la demande reçue, puis sa réponse, de lui.
        $history = $this->page($this->owner, $first)['history'];
        $this->assertSame(['Réservation de séjour envoyée', 'Réservation de séjour acceptée'], array_column($history, 'label'));
        $this->assertSame((string) $this->owner->getKey(), $history[1]['actor']['id']);
    }

    public function test_the_member_sees_the_offer_contact_or_else_the_owner_one(): void
    {
        // Décision 2026-11-21-contact-offre ; masqués à l'affichage (décision 2026-11-27-email-telephone-masques).
        $this->owner->forceFill(['email' => 'hote@example.test', 'phone' => '+237670000001'])->save();
        // Une fois la demande acceptée (décision 2026-11-29-consentements).
        $booking = $this->request(3);
        app(BookingService::class)->answer($booking, true);
        $contact = fn (): array => array_column(array_filter(
            $this->page($this->guest, $booking)['booking']['lines'],
            fn (array $line): bool => in_array($line['key'], ['phone', 'email'], true),
        ), 'value', 'key');

        // Le téléphone seul, plus d'e-mail (décision 2026-12-19-telephone-sans-email).
        $this->assertSame(['phone' => Masks::phone('+237670000001')], $contact());
        $this->offer->update(['phone' => '+237690000002']);
        $this->assertSame(['phone' => Masks::phone('+237690000002')], $contact());
    }

    public function test_each_side_sees_the_other_ones_phone_on_their_page_once_the_booking_is_accepted(): void
    {
        // « le téléphone se voit une fois la réservation acceptée dans la réservation quand on clique sur client ou
        // annonceur » (décision 2026-12-19-telephone-sans-email).
        $this->owner->forceFill(['phone' => '+237690000001', 'email' => 'hote@example.test'])->save();
        $this->guest->forceFill(['phone' => '+237670000009', 'email' => 'membre@example.test'])->save();
        $booking = $this->request(3);
        // Le panneau ouvert par « Annonceur » ou « Client » de la page de cette réservation.
        $phone = function (User $reader, User $member, ?string $query = null) use (&$booking): ?array {
            $this->app['auth']->forgetGuards();
            $query ??= '?panel=1&booking='.$booking->getKey();
            $facts = $this->withToken($reader->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr'])
                ->getJson('/api/v1/members/'.$member->getKey().$query)->assertOk()->json('data.facts');

            return collect($facts)->firstWhere('label', 'Téléphone');
        };

        // En attente : ni l'un ni l'autre.
        $this->assertNull($phone($this->guest, $this->owner));
        $this->assertNull($phone($this->owner, $this->guest));

        app(BookingService::class)->answer($booking, true);
        // Acceptée : le client voit celui de l'annonceur (son compte, l'annonce n'en ayant pas), l'annonceur celui du client.
        // En entier ; le toucher appelle (« faire lien téléphone normal », « téléphone pas affiché en entier »).
        $this->assertSame(['label' => 'Téléphone', 'value' => PhoneNumbers::international('+237690000001'), 'link' => 'tel:+237690000001'], $phone($this->guest, $this->owner));
        $this->assertSame(['label' => 'Téléphone', 'value' => PhoneNumbers::international('+237670000009'), 'link' => 'tel:+237670000009'], $phone($this->owner, $this->guest));
        // Celui de l'annonce, s'il y en a un.
        $this->offer->update(['phone' => '+237690000002']);
        $this->assertSame('tel:+237690000002', $phone($this->guest, $this->owner)['link']);
        // Jamais l'e-mail ; pas à un autre membre.
        $this->assertStringNotContainsString('example.test', (string) json_encode($phone($this->guest, $this->owner)));
        $this->assertNull($phone(User::factory()->create(), $this->owner));
        // Jamais sur sa page ouverte ailleurs, ni dans un panneau sans rôle ou avec le mauvais (« attention le téléphone est
        // maintenant affiché sur le profil »).
        $this->assertNull($phone($this->guest, $this->owner, ''));
        $this->assertNull($phone($this->guest, $this->owner, '?panel=1'));
        $this->assertNull($phone($this->guest, $this->owner, '?panel=1&booking=999999'));
        // Une autre réservation entre eux, en attente : rien dans son panneau, même avec la première acceptée (« je vois
        // l'adresse et le téléphone alors que la réservation n'est pas encore acceptée », décision
        // 2026-12-19-telephone-de-cette-reservation).
        $accepted = $booking;
        $booking = $this->request(20);
        $this->assertNull($phone($this->guest, $this->owner));
        $this->assertNull($phone($this->owner, $this->guest));
        $booking = $accepted;
        // Le bloc « Client » de la page de la réservation : le nom seul, le téléphone étant sur sa page.
        $this->app['auth']->forgetGuards();
        $page = $this->withToken($this->owner->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/auth/me/menu/booking.'.$booking->getKey())->assertOk()->json('data');
        $this->assertSame((string) $this->guest->display_name, collect($page)->firstWhere('key', 'group-contact')['description']);
    }

    public function test_the_owner_shows_or_hides_the_address_to_the_requester(): void
    {
        // Décision 2026-11-21-afficher-adresse : la demande part du choix de l'offre ; le propriétaire le change.
        $this->offer->offerAddress()->create(['address_id' => Address::factory()->create(['street' => 'Rue Joss', 'zip' => '', 'city' => 'Douala'])->getKey()]);
        $this->offer->update(['address_visibility' => 'never']);
        $booking = $this->request(3);
        $this->assertFalse($booking->show_address);
        $keys = fn (User $reader): array => array_column($this->page($reader, $booking)['booking']['lines'], 'key');

        // Masquée : pas de ligne « Adresse » pour le demandeur, pas même la ville (décision
        // 2026-11-24-adresse-masquee-sans-ville) ; le propriétaire voit l'adresse entière, après le titre composé et les
        // dates (décision 2026-11-22-detail-lignes-titre-dates-adresse).
        $this->assertNotContains('address', $keys($this->guest));
        // « Offre » en tête, vers sa fiche (décision 2026-12-06-info-lien-offre-partout).
        $this->assertSame(['offer', 'arrival', 'departure', 'address'], array_slice($keys($this->owner), 0, 4));

        $this->app['auth']->forgetGuards();
        $this->withToken($this->guest->createToken('iPhone')->plainTextToken)->postJson("/api/v1/bookings/{$booking->getKey()}/address/show")->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->withToken($this->owner->createToken('iPhone')->plainTextToken)->postJson("/api/v1/bookings/{$booking->getKey()}/address/show")->assertNoContent();
        $this->assertTrue($booking->fresh()->show_address);
        $this->assertSame(['offer', 'arrival', 'departure', 'address'], array_slice($keys($this->guest), 0, 4));
        $this->assertNotContains('host', $keys($this->guest));

        $this->app['auth']->forgetGuards();
        $this->withToken($this->owner->createToken('iPhone')->plainTextToken)->postJson("/api/v1/bookings/{$booking->getKey()}/address/hide")->assertNoContent();
        $this->assertFalse($booking->fresh()->show_address);
    }

    public function test_existing_bookings_follow_a_changed_address_setting(): void
    {
        // Décision 2026-12-19-adresse-reservations-alignees : « Oui, aligner ».
        $this->offer->offerAddress()->create(['address_id' => Address::factory()->create(['street' => 'Rue Joss', 'zip' => '', 'city' => 'Douala'])->getKey()]);
        $this->offer->update(['address_visibility' => 'never']);
        $booking = $this->request(3);
        app(BookingService::class)->answer($booking, true);
        $keys = fn (User $reader): array => array_column($this->page($reader, $booking)['booking']['lines'], 'key');
        $this->assertNotContains('address', $keys($this->guest));

        // « Jamais » → « Toujours » : la réservation acceptée la montre.
        $this->offer->update(['address_visibility' => 'always']);
        $this->assertTrue($booking->fresh()->show_address);
        $this->assertContains('address', $keys($this->guest));

        // → « Jamais » : elle ne la montre plus.
        $this->offer->update(['address_visibility' => 'never']);
        $this->assertFalse($booking->fresh()->show_address);
        $this->assertNotContains('address', $keys($this->guest));

        // Un autre changement de l'offre ne touche pas un choix fait pour une réservation.
        app(BookingService::class)->showAddress($booking->fresh(), true);
        $this->offer->update(['phone' => '+237690000003']);
        $this->assertTrue($booking->fresh()->show_address);
    }

    public function test_an_address_shown_after_acceptance_appears_once_the_request_is_accepted(): void
    {
        // Décision 2026-11-29-consentements.
        $this->offer->offerAddress()->create(['address_id' => Address::factory()->create(['street' => 'Rue Joss', 'zip' => '', 'city' => 'Douala'])->getKey()]);
        $this->offer->update(['address_visibility' => 'accepted']);
        $booking = $this->request(3);
        $keys = fn (User $reader): array => array_column($this->page($reader, $booking)['booking']['lines'], 'key');

        $this->assertNotContains('address', $keys($this->guest));
        $this->assertContains('address', $keys($this->owner));

        app(BookingService::class)->answer($booking, true);
        $this->assertContains('address', $keys($this->guest));
    }

    public function test_the_request_page_shows_the_indications_under_the_address_once_shown(): void
    {
        // Décision 2026-12-08-page-demande-indications.
        $this->offer->offerAddress()->create(['address_id' => Address::factory()->create(['street' => 'Rue Joss', 'zip' => '', 'city' => 'Douala'])->getKey(), 'indication' => ['fr' => 'Portail vert, 2e étage']]);
        $this->offer->update(['address_visibility' => 'accepted']);
        $booking = $this->request(3);
        $address = function (User $reader) use ($booking): ?array {
            $this->app['auth']->forgetGuards();
            $page = $this->withToken($reader->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
                ->getJson('/api/v1/auth/me/menu/booking.'.$booking->getKey())->assertOk()->json();

            return collect($page['data'])->firstWhere('key', 'group-address');
        };

        // Le propriétaire : l'adresse, puis ses indications ; le membre, rien avant l'acceptation.
        $this->assertStringEndsWith("\nPortail vert, 2e étage", $address($this->owner)['description']);
        $this->assertNull($address($this->guest));
        app(BookingService::class)->answer($booking, true);
        $this->assertStringEndsWith("\nPortail vert, 2e étage", $address($this->guest)['description']);
    }

    public function test_each_side_sees_the_other_ones_phone_and_email_once_the_request_is_accepted(): void
    {
        // Décision 2026-11-21-detail-reservation-contact ; seulement une fois acceptée (décision 2026-11-29-consentements).
        $this->owner->forceFill(['first_name' => 'Paul', 'last_name' => 'Hôte', 'email' => 'hote@example.test', 'phone' => '+237690000001'])->save();
        $this->guest->forceFill(['name' => 'lea.m', 'first_name' => 'Léa', 'last_name' => 'Membre', 'email' => 'membre@example.test', 'phone' => null])->save();
        $booking = $this->request(3);
        $contact = fn (User $reader): array => array_values(array_filter(
            $this->page($reader, $booking)['booking']['lines'],
            fn (array $line): bool => in_array($line['key'], ['host', 'member', 'phone', 'email', 'contact'], true),
        ));

        // En attente : pas de téléphone ni d'e-mail, une ligne le dit ; le propriétaire voit le nom du membre.
        $waiting = ['key' => 'contact', 'label' => 'Coordonnées', 'value' => 'Visibles une fois la réservation acceptée'];
        $this->assertSame([$waiting], $contact($this->guest));
        $this->assertSame([
            ['key' => 'member', 'label' => 'Client', 'value' => 'lea.m', 'link' => '/members/'.$this->guest->getKey(), 'opens_in' => 'sheet'],
            $waiting,
        ], $contact($this->owner));

        app(BookingService::class)->answer($booking, true);

        // Acceptée : pour le membre, le téléphone et l'e-mail de l'offre, sans le nom de l'hôte (décision
        // 2026-11-21-detail-reservation-contact-ordre).
        $host = $contact($this->guest);
        // Le téléphone seul, plus d'e-mail (décision 2026-12-19-telephone-sans-email).
        $this->assertSame([
            ['key' => 'phone', 'label' => 'Téléphone', 'value' => Masks::phone('+237690000001'), 'link' => 'tel:+237690000001'],
        ], $host);
        // Sans téléphone : pas de ligne.
        $this->assertSame([
            ['key' => 'member', 'label' => 'Client', 'value' => 'lea.m', 'link' => '/members/'.$this->guest->getKey(), 'opens_in' => 'sheet'],
        ], $contact($this->owner));
        // Après l'adresse ; sans adresse, après le titre composé et les dates (décision 2026-11-22-detail-lignes-titre-dates-adresse).
        $lines = $this->page($this->guest, $booking)['booking']['lines'];
        $this->assertSame(['offer', 'arrival', 'departure', 'phone', 'whatsapp', 'days', 'guests'], array_slice(array_column($lines, 'key'), 0, 7));
        // WhatsApp au même numéro (décision 2026-12-02-whatsapp-itineraire).
        $this->assertSame(['key' => 'whatsapp', 'label' => 'WhatsApp', 'value' => 'Écrire', 'link' => 'https://wa.me/'.preg_replace('/\D/', '', '+237690000001')], collect($lines)->firstWhere('key', 'whatsapp'));
    }

    public function test_the_page_shows_the_first_step_title_status_summary_and_price(): void
    {
        // Décision 2026-11-20-entete-premiere-etape : sur les deux côtés, quelle que soit l'étape ouverte.
        $this->travelTo(now()->setTime(9, 0));
        $booking = $this->request(3);
        $this->travel(5)->minutes();
        app(BookingService::class)->answer($booking, false, 'Déjà réservé');

        foreach ([$this->owner, $this->guest] as $reader) {
            $page = $this->page($reader, $booking);

            // La barre du haut : « Ma réservation » pour le membre, « Demande reçue » pour le propriétaire (décision
            // 2026-11-22-detail-titre-compose-et-dates) ; le titre composé sans ville, la première ligne (décision 2026-11-22-detail-lignes-titre-dates-adresse).
            $this->assertSame($reader->is($this->guest) ? 'Ma réservation' : 'Réservation de séjour reçue', $page['title']);
            // Le titre composé, sous le nom du logement (décision 2026-11-22-detail-titre-compose-sous-titre) : sans adresse, pas de ville.
            $this->assertSame('Location meublée · Studio', $page['booking']['composed_title']);
            // Le titre du panneau de « Voir plus » (décision 2026-11-26-lignes-en-panneau).
            $this->assertSame('Détail réservation de séjour', $page['lines_title']);
            // L'en-tête générique de la page : le nom du logement vers sa fiche, et le titre composé.
            $this->assertSame([
                'title' => $this->offer->getTranslation('title', 'fr'),
                'subtitle' => 'Location meublée · Studio',
                'link' => '/offers/'.$this->offer->getKey(),
                'opens_in' => 'page',
            ], $page['heading']);
            // Le statut, en encadré en tête de page (décision 2026-12-04-encadre-statut-seul) ; l'autre partie dans la barre
            // (la page d'une conversation n'a plus l'étape d'une notification ouverte : décision
            // 2026-12-09-contrat-sans-notifications).
            $this->assertSame((string) ($reader->is($this->guest) ? $this->owner : $this->guest)->getKey(), $page['actor']['id']);
            // La demande, ajoutée par le module Offer (décision 2026-11-20-notification-generique).
            $this->assertArrayNotHasKey('total', $page);
            $this->assertSame([
                'id' => (string) $booking->getKey(), 'offer_id' => (string) $this->offer->getKey(), 'type' => 'stay', 'status' => 'refused',
                'check_in' => $booking->check_in->toDateString(), 'check_out' => $booking->check_out?->toDateString(), 'guests' => 1,
                'offer' => ['title' => $this->offer->getTranslation('title', 'fr'), 'rental_type' => 'Location meublée', 'property_type' => 'Studio'],
            ], array_diff_key($page['booking'], ['lines' => true, 'composed_title' => true]));
            // Les lignes, libellé et valeur, dans l'ordre ; sans chambres renseignées, pas de ligne (décision 2026-11-20-lignes-demande).
            $this->assertSame([
                ['key' => 'arrival', 'label' => 'Arrivée', 'value' => $booking->check_in->locale('fr')->isoFormat('ll')],
                ['key' => 'departure', 'label' => 'Départ', 'value' => (string) $booking->check_out?->locale('fr')->isoFormat('ll')],
                // La durée, puis les personnes (décision 2026-12-08-duree-avant-personnes).
                ['key' => 'days', 'label' => 'Durée', 'value' => '2 jours'],
                ['key' => 'guests', 'label' => 'Personnes', 'value' => '1'],
                ['key' => 'price', 'label' => 'Prix par jour', 'value' => Number::currency(45000, 'XAF', 'fr')],
                // La caution du meublé, toujours (décision 2026-11-20-caution-meuble-toujours).
                ['key' => 'deposit', 'label' => 'Caution', 'value' => Number::currency(0, 'XAF', 'fr')],
                ['key' => 'total', 'label' => 'Total', 'value' => (string) $booking->formattedTotal('fr')],
            ], array_values(array_filter($page['booking']['lines'], fn (array $line): bool => ! in_array($line['key'], ['offer', 'host', 'member', 'phone', 'email', 'contact'], true))));
            // En tête, l'offre, en lien vers sa fiche (décision 2026-12-06-info-lien-offre-partout).
            $this->assertSame(['key' => 'offer', 'label' => 'Annonce', 'value' => $this->offer->getTranslation('title', 'fr'), 'link' => '/offers/'.$this->offer->getKey(), 'opens_in' => 'page'], $page['booking']['lines'][0]);
        }

        // L'adresse du logement, avant les dates (décision 2026-11-21-detail-reservation-adresse).
        // Refusée, la réservation ne suit plus l'annonce : l'adresse est posée sur sa copie.
        $booking->forceFill(['address_id' => Address::factory()->create(['street' => 'Rue Joss', 'zip' => '', 'city' => 'Douala'])->getKey()])->save();
        $resource = (new BookingResource($booking->refresh()))->resolve(request());
        // La ville au bout du titre composé (décision 2026-11-23-detail-titre-compose-avec-ville).
        $this->assertSame('Location meublée · Studio · Douala', $resource['composed_title']);
        $lines = $resource['lines'];
        // Après le titre composé et les dates (décision 2026-11-22-detail-lignes-titre-dates-adresse).
        $this->assertSame(['arrival', 'departure', 'address', 'days', 'guests'], array_slice(array_column($lines, 'key'), 0, 5));
        $this->assertSame('Adresse', $lines[2]['label']);
        $this->assertStringStartsWith('Rue Joss, Douala', $lines[2]['value']);
    }

    public function test_the_reader_steps_say_whether_the_other_party_got_and_read_them(): void
    {
        // Décision 2026-11-20-coches-lecture.
        $this->travelTo(now()->setTime(9, 0));
        $booking = $this->request(3);
        $this->guest->forceFill(['last_seen_at' => null])->save();
        $this->travel(5)->minutes();
        app(BookingService::class)->answer($booking, true);
        $delivery = fn (): array => array_column($this->page($this->owner, $booking)['history'], 'delivery');

        // La demande est du membre : rien ; la réponse du propriétaire : envoyée.
        $this->assertSame([null, 'sent'], $delivery());

        // Le membre s'est connecté depuis, sans lire : remise.
        $this->travel(5)->minutes();
        $this->guest->forceFill(['last_seen_at' => now()])->save();
        $this->assertSame([null, 'delivered'], $delivery());

        // Le membre l'a lue : il a ouvert la conversation.
        $this->page($this->guest, $booking);
        $this->assertSame([null, 'read'], $delivery());
    }

    public function test_the_thread_shows_what_the_reader_received_and_did(): void
    {
        // Décision 2026-11-24-notifications-fil-de-groupe : sa conversation montre ce qu'il a reçu et ce qu'il a fait
        // (le filtre « Membre » est retiré : décision 2026-12-05-filtre-expediteur-retire).
        $booking = $this->request(3);
        $this->travel(5)->minutes();
        app(BookingService::class)->answer($booking, true);

        $history = $this->page($this->owner, $booking)['history'];
        $this->assertSame([(string) $this->guest->getKey(), (string) $this->owner->getKey()], array_column(array_column($history, 'actor'), 'id'));
    }

    public function test_the_unread_count_follows_what_the_reader_received(): void
    {
        // Décision 2026-11-24-filtre-non-lues-lecteur : sa propre action, pas encore lue par l'autre partie, n'est pas
        // une non lue pour lui ; ce qu'il a reçu et pas lu, si.
        $this->travelTo(now()->setTime(9, 0));
        $booking = $this->request(3);

        // La demande : non lue chez le propriétaire, pas chez le membre qui l'a envoyée.
        $this->assertSame([1, 0], [$this->unread($booking, $this->owner), $this->unread($booking, $this->guest)]);

        // Le propriétaire ouvre la conversation : plus rien de non lu chez lui.
        $this->page($this->owner, $booking);
        $this->assertSame([0, 0], [$this->unread($booking, $this->owner), $this->unread($booking, $this->guest)]);

        // La réponse : non lue chez le membre ; chez le propriétaire, qui l'a écrite, rien.
        $this->travel(5)->minutes();
        app(BookingService::class)->answer($booking, true);
        $this->assertSame([0, 1], [$this->unread($booking, $this->owner), $this->unread($booking, $this->guest)]);
    }

    public function test_each_request_is_read_once_per_api_call(): void
    {
        // Décision 2026-11-20-cache-fil : une demande lue une fois, quel que soit le nombre de cartes ou d'usages.
        $this->travelTo(now()->setTime(9, 0));
        $first = $this->request(3);
        $this->travel(5)->minutes();
        $second = $this->request(10);
        $this->travel(5)->minutes();
        app(BookingService::class)->answer($second, true);
        $count = function (string $uri): int {
            $queries = [];
            DB::listen(function (QueryExecuted $query) use (&$queries): void {
                if (str_contains($query->sql, 'from `bookings`') || str_contains($query->sql, 'from "bookings"')) {
                    $queries[] = $query->sql;
                }
            });
            $this->api($this->owner, 'GET', $uri)->assertOk();
            $this->app['events']->forget(QueryExecuted::class);

            return count($queries);
        };

        // La page de sa conversation : la pastille et la demande, une seule lecture.
        $this->assertSame(1, $count($this->uri($second)));
        $this->assertSame(1, $count($this->uri($first)));
    }

    public function test_the_dates_of_a_stay_use_the_home_hours_and_a_visit_its_second_date(): void
    {
        // Décision 2026-11-20-heures-arrivee-depart ; encore ouverte, elle suit les horaires de l'annonce.
        $this->travelTo('2026-11-20');
        $stay = Booking::factory()->for($this->offer)->create(['check_in' => '2026-12-05', 'check_out' => '2026-12-07']);
        $this->assertSame([['key' => 'arrival', 'label' => 'Arrivée', 'value' => '5 déc. 2026'], ['key' => 'departure', 'label' => 'Départ', 'value' => '7 déc. 2026']], $stay->dateLines('fr'));

        $this->offer->update(['details' => [...$this->offer->details, 'check_in_from' => '14:00', 'check_out_until' => '11:00']]);
        $this->assertSame([['key' => 'arrival', 'label' => 'Arrivée', 'value' => '5 déc. 2026 à partir de 14:00'], ['key' => 'departure', 'label' => 'Départ', 'value' => '7 déc. 2026 au plus tard à 11:00']], $stay->refresh()->dateLines('fr'));
        $this->assertSame([['key' => 'arrival', 'label' => 'Arrival', 'value' => 'Dec 5, 2026 from 14:00'], ['key' => 'departure', 'label' => 'Departure', 'value' => 'Dec 7, 2026 by 11:00']], $stay->dateLines('en'));

        // Une visite : sa seule date, même avec une ancienne seconde date (décision 2026-11-22-visite-une-seule-date).
        $visit = Booking::factory()->for($this->offer)->create(['type' => 'visit', 'check_in' => '2026-11-28', 'check_out' => '2026-11-30', 'guests' => null]);
        $this->assertSame([['key' => 'visit', 'label' => 'Visite', 'value' => '28 nov. 2026']], $visit->dateLines('fr'));
        app()->setLocale('fr');
        $this->assertSame('Une réservation de visite pour « '.$this->offer->getTranslation('title', 'fr').' » (le 28 nov. 2026) a été enregistrée.', BookingText::summary($visit, 'requested'));
    }

    public function test_a_visit_shows_its_charges_deposit_and_advance_when_set_and_the_total_of_the_months(): void
    {
        // Décisions 2026-11-20-charges-visite et 2026-11-20-caution-dans-le-total.
        $flat = Offer::factory()->for($this->owner, 'user')->create([
            'status' => 'published', 'price' => '250000',
            'details' => ['property_type' => 'apartment', 'rental_type' => 'long_term', 'bedrooms' => 2],
        ]);
        $request = fn (): Booking => Booking::factory()->for($flat)->create(['type' => 'visit', 'check_in' => '2026-11-28', 'check_out' => null, 'guests' => null]);
        $visit = $request();
        $lines = fn (?Booking $of = null): array => array_column((new BookingResource(($of ?? $visit)->refresh()))->resolve(request())['lines'], 'value', 'label');
        app()->setLocale('fr');

        // Rien de renseigné : ni charges, ni caution, ni avance ; un total à 0 ne s'affiche pas
        // (décisions 2026-11-20-lignes-vides-masquees et 2026-11-20-total-positif).
        $this->assertSame([
            'Visite' => '28 nov. 2026',
            'Loyer mensuel' => Number::currency(250000, 'XAF', 'fr'),
        ], $lines());

        // Les mois dans le libellé, le loyer fois ces mois en valeur ; le total, leur somme, sans les
        // charges (décision 2026-11-20-caution-en-montant).
        $flat->update(['details' => [...$flat->details, 'charges' => 15000, 'deposit_months' => 2, 'advance_months' => 6]]);
        // Les montants d'une demande déjà faite ne bougent pas (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
        $this->assertSame(['Visite', 'Loyer mensuel'], array_keys($lines()));
        $later = $request();
        $this->assertSame([
            '2 mois de caution' => Number::currency(500000, 'XAF', 'fr'),
            '6 mois d’avance' => Number::currency(1500000, 'XAF', 'fr'),
            // Avec des charges : « Total (sans charges) » (décision 2026-11-20-total-sans-charges).
            'Total (sans charges)' => Number::currency(2000000, 'XAF', 'fr'),
        ], array_slice($lines($later), -3));
        // Les charges, puis le loyer (décision 2026-11-20-loyer-apres-charges).
        // Avec des charges, « Loyer mensuel (sans charges) » (décision 2026-11-20-loyer-sans-charges-avec-charges).
        $this->assertSame(['Charges mensuelles', 'Loyer mensuel (sans charges)'], array_slice(array_keys($lines($later)), 1, 2));
    }

    public function test_the_lines_give_the_availability_date_after_the_dates_when_set(): void
    {
        // Décision 2026-11-20-disponibilite-demande.
        $this->travelTo('2026-11-20');
        app()->setLocale('fr');
        $flat = Offer::factory()->for($this->owner, 'user')->create([
            'status' => 'published', 'price' => '250000',
            'details' => ['property_type' => 'apartment', 'rental_type' => 'long_term', 'bedrooms' => 2, 'available_from' => '2026-12-01'],
        ]);
        $visit = Booking::factory()->for($flat)->create(['type' => 'visit', 'check_in' => '2026-11-28', 'check_out' => null, 'guests' => null]);
        $labels = fn (): array => array_column((new BookingResource($visit->refresh()))->resolve(request())['lines'], 'value', 'label');

        // Après la date de visite, avant l'adresse (décision 2026-11-22-detail-disponible-avant-adresse).
        $this->assertSame(['Visite' => '28 nov. 2026', 'Disponible dès le' => '1 déc. 2026'], array_slice($labels(), 0, 2));
        $flat->offerAddress()->create(['address_id' => Address::factory()->create(['street' => 'Rue Joss', 'zip' => '', 'city' => 'Douala'])->getKey()]);
        $this->assertSame(['Visite', 'Disponible dès le', 'Adresse'], array_slice(array_keys($labels()), 0, 3));

        // Ce jour-là et après : « Disponible : Maintenant » (décision 2027-01-02-saisie-d-une-annonce).
        $this->travelTo('2026-12-01 12:00');
        $this->assertSame('Maintenant', $labels()['Disponible']);
        $this->assertArrayNotHasKey('Disponible dès le', $labels());
        $this->travelTo('2026-11-20');

        // Sans date : pas de ligne.
        $flat->update(['details' => [...$flat->details, 'available_from' => null]]);
        $this->assertSame([], array_intersect(['Disponible', 'Disponible dès le'], array_keys($labels())));

        // Un séjour (meublé) : jamais, même avec une ancienne date (décision 2026-11-20-disponibilite-sans-meuble).
        $studio = Offer::factory()->for($this->owner, 'user')->create([
            'status' => 'published', 'price' => '85000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', 'bedrooms' => 0, 'available_from' => '2026-12-01'],
        ]);
        $stay = Booking::factory()->for($studio)->create(['type' => 'stay', 'check_in' => '2026-12-01', 'check_out' => '2026-12-04', 'guests' => 2]);
        $this->assertNotContains('available_from', array_column((new BookingResource($stay))->resolve(request())['lines'], 'key'));
    }

    public function test_a_stay_shows_its_deposit_when_set_before_the_total_that_adds_it(): void
    {
        // Décision 2026-11-20-caution-dans-le-total.
        app()->setLocale('fr');
        $studio = Offer::factory()->for($this->owner, 'user')->create([
            'status' => 'published', 'price' => '85000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', 'bedrooms' => 0],
        ]);
        $request = fn (): Booking => Booking::factory()->for($studio)->create(['type' => 'stay', 'check_in' => '2026-12-01', 'check_out' => '2026-12-04', 'guests' => 2, 'total' => '255000', 'currency' => 'XAF']);
        $stay = $request();
        $tail = fn (?Booking $of = null): array => array_slice(array_column((new BookingResource(($of ?? $stay)->refresh()))->resolve(request())['lines'], 'value', 'label'), -2);

        // Sans caution : la ligne à 0 (décision 2026-11-20-caution-meuble-toujours).
        $this->assertSame(['Caution' => Number::currency(0, 'XAF', 'fr'), 'Total' => Number::currency(255000, 'XAF', 'fr')], $tail());

        $studio->update(['details' => [...$studio->details, 'deposit' => 100000]]);
        $this->assertSame(['Caution' => Number::currency(100000, 'XAF', 'fr'), 'Total' => Number::currency(355000, 'XAF', 'fr')], $tail($request()));
        // La caution d'une demande déjà faite ne bouge pas (contrat 2026-12-23-supprimer-ou-archiver-une-annonce).
        $this->assertSame(Number::currency(0, 'XAF', 'fr'), $tail()['Caution']);
    }

    public function test_unread_count_by_request_and_opening_reads_the_whole_request(): void
    {
        $this->travelTo(now()->setTime(9, 0));
        $booking = $this->request(3);
        $this->travel(5)->minutes();
        app(BookingService::class)->cancel($booking->refresh());

        // Deux étapes reçues : deux non lues dans sa conversation.
        $this->assertSame(2, $this->unread($booking, $this->owner));
        $this->assertSame(2, $this->api($this->owner, 'GET', '/conversations/unread-count')->assertOk()->json('data.unread'));

        // L'ouvrir lit toute la demande.
        $this->page($this->owner, $booking);

        $this->assertSame(0, $this->api($this->owner, 'GET', '/conversations/unread-count')->json('data.unread'));
    }

    public function test_the_request_page_holds_the_decisions_and_the_discussion_only_writes(): void
    {
        // Décision 2026-12-07-page-demande.
        $booking = $this->request(3);
        $call = function (User $user, string $method, string $uri, array $data = []): TestResponse {
            $this->app['auth']->forgetGuards();

            return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->json($method, '/api/v1'.$uri, $data);
        };
        $space = fn (User $reader): array => $call($reader, 'GET', '/auth/me/menu/booking.'.$booking->getKey())->assertOk()->json();
        $footer = fn (User $reader): ?array => $space($reader)['footer'];
        $menu = fn (User $reader): array => collect($space($reader)['menu'])->keyBy('key')->all();
        $thread = fn (User $reader): array => $this->page($reader, $booking);
        $write = ['/forms/offer.booking.message?record='.$booking->getKey(), 'Écrire'];
        // La pastille de « Discussion » : la demande reçue, non lue tant que le propriétaire n'a pas ouvert sa conversation.
        $this->assertSame(1, $space($this->owner)['bar_action']['badge']);
        // Le bloc « Messages », ses non lues en deuxième ligne (« ajouter un bloc messages dans page réservation après le
        // bloc prix »).
        $this->assertSame('1 message non lu', collect($space($this->owner)['data'])->firstWhere('key', 'messages')['description']);

        // La discussion : « Écrire » ; dans le menu ⋮, la page de la réservation (décision 2026-12-09-avis-lien-reservation).
        foreach ([$this->guest, $this->owner] as $reader) {
            $this->assertSame($write, [$thread($reader)['link'], $thread($reader)['link_label']]);
            $this->assertArrayNotHasKey('secondary_link', $thread($reader));
            $this->assertSame([BookingSpaceMenu::link($booking)], array_column($thread($reader)['menu'], 'link'));
        }
        // « Ma réservation » pour le membre, « Réservation » pour le propriétaire (décision 2026-12-12-menu-fil-reservation).
        $this->assertSame(['Ma réservation', 'Réservation'], [$thread($this->guest)['menu'][0]['label'], $thread($this->owner)['menu'][0]['label']]);

        // En attente : « Annuler » pour le membre, « Accepter » et « Refuser » pour le propriétaire.
        // « Modifier » passe par le bloc « Dates » ; en bas, « Annuler » seul (décision 2026-12-08-modifier-par-le-bloc-dates).
        $this->assertSame(['Annuler', 'offer.booking.cancel', true], [$footer($this->guest)['label'], $footer($this->guest)['form'], $footer($this->guest)['destructive']]);
        $this->assertArrayNotHasKey('secondary', $footer($this->guest));
        $this->assertSame(['Accepter', 'offer.booking.accept', 'Refuser', 'offer.booking.refuse', (string) $booking->getKey()], [$footer($this->owner)['label'], $footer($this->owner)['form'], $footer($this->owner)['secondary']['label'], $footer($this->owner)['secondary']['form'], $footer($this->owner)['record']]);
        // L'en-tête : le logement, le type et les dates, le statut ; « Discussion » vers le fil.
        $page = $space($this->owner);
        $this->assertSame('Réservation de séjour', $page['title']);
        // En attente : pas d'échéance de séjour (décision 2026-12-10-compte-a-rebours) ni de temps pour
        // répondre (décision 2026-12-23-sans-delai-de-reponse) : « En attente », des deux côtés.
        // Sur la photo, en haut à gauche (décision 2026-12-19-page-reservation-statut-sur-photo).
        $this->assertSame([['label' => 'En attente', 'tone' => 'warning'], []], [$page['header']['image_tag'], $page['header']['tags']]);
        $this->assertSame(['label' => 'En attente', 'tone' => 'warning'], $space($this->guest)['header']['image_tag']);
        $this->assertStringStartsWith('Séjour du ', $page['header']['subtitle']);
        // « Discussion » : une icône dans la barre du haut, vers le fil, ses non lues en pastille ; plus de bloc (décision
        // 2026-12-08-discussion-dans-la-barre).
        $this->assertSame(['discussion', 'Discussion', ['ios' => 'bubble.left.and.bubble.right', 'android' => 'forum']], [$page['bar_action']['key'], $page['bar_action']['label'], $page['bar_action']['icon']]);
        // Sa conversation (chantier 2026-12-08-conversations).
        $this->assertSame($booking->conversation(Conversation::TOPIC_BOOKING)->appLink(), $page['bar_action']['link']);
        $this->assertNull(collect($page['data'])->firstWhere('key', 'discussion'));
        // Ouverte (ci-dessus) : plus de pastille.
        $this->assertNull($space($this->owner)['bar_action']['badge']);
        // Ses lignes en quatre blocs (décision 2026-12-07-page-demande-regroupee) : « Membre » vers sa page chez le
        // propriétaire, « Contact » chez le membre.
        // Sans adresse dans l'offre de ce test, pas de bloc d'adresse.
        // « Membre » chez le propriétaire, vers sa page (décision 2026-12-08-page-demande-membre-hote).
        // « Discussion » en dernier (décision 2026-12-08-discussion-en-dernier).
        // Adresse, membre ou hôte, dates, prix, discussion (décision 2026-12-08-page-demande-ordre-blocs) ; sans adresse
        // dans l'offre de ce test, pas de bloc d'adresse.
        // Le membre ou l'hôte après le prix (décision 2026-12-08-membre-apres-prix).
        // La référence en premier, comme en tête du reçu (décision 2026-12-12-reference-en-premier).
        // « Messages » juste après « Prix », vers sa conversation ; lu, sans deuxième ligne.
        // Plus de lien « Avis » (décision 2026-12-18-page-reservation-avis, retirée).
        $this->assertSame(['group-reference', 'group-dates', 'group-price', 'messages', 'group-contact'], array_column($page['data'], 'key'));
        // Les photos de l'annonce, en carrousel et en galerie, comme sa fiche (décision 2026-12-18-reserves-app-espaces-et-galerie).
        $this->assertSame($booking->offer->headerPhotos(), ['photos' => $page['header']['photos'], 'gallery' => $page['header']['gallery']]);
        $messages = collect($page['data'])->firstWhere('key', 'messages');
        // Sans icône, comme les autres liens de la page (décision 2026-12-19-reservation-liens-sans-icone).
        $this->assertSame(['Messages', null, $booking->conversation(Conversation::TOPIC_BOOKING)->appLink()], [$messages['label'], $messages['icon'] ?? null, $messages['link']]);
        $this->assertArrayNotHasKey('description', $messages);
        $this->assertSame(['Référence', $booking->refresh()->reference], [$page['data'][0]['label'], $page['data'][0]['description']]);
        // Les boutons s'ouvrent en panneau (décision 2026-12-08-page-demande-boutons-en-panneau).
        $this->assertSame(['sheet', 'sheet'], [$footer($this->owner)['opens_in'], $footer($this->owner)['secondary']['opens_in']]);
        // Sous la photo, « Voir l'offre », vers sa fiche (décision 2026-12-08-page-demande-voir-l-offre).
        $this->assertSame(["Voir l'annonce", '/offers/'.$booking->offer_id], [$page['header']['link']['label'], $page['header']['link']['link']]);
        $groups = collect($page['data'])->keyBy('key');
        $this->assertSame(['Dates', 'Client', 'Prix'], [$groups['group-dates']['label'], $groups['group-contact']['label'], $groups['group-price']['label']]);
        // Avec cette réservation : son panneau en tire son rôle, sa seule note comme client (décision
        // 2026-12-19-panneau-membre-note-du-role).
        $this->assertSame('/members/'.$this->guest->getKey().'?booking='.$booking->getKey(), $groups['group-contact']['link']);
        $this->assertStringContainsString("\n", $groups['group-dates']['description']);
        // Chez le membre, « Hôte » à la place du contact : le nom du propriétaire, vers sa page.
        $guestPage = collect($space($this->guest)['data'])->keyBy('key');
        $this->assertNull($guestPage->get('group-contact'));
        $this->assertSame(['Annonceur', (string) $this->owner->display_name, '/members/'.$this->owner->getKey().'?booking='.$booking->getKey()], [$guestPage['group-host']['label'], $guestPage['group-host']['description'], $guestPage['group-host']['link']]);
        // Pas de menu ⋮, propriétaire compris (décision 2026-12-08-page-demande-sans-menu).
        $this->assertSame([], $space($this->owner)['menu']);
        // En attente : le bloc des dates ouvre « Modifier » chez le membre ; une simple ligne chez le propriétaire.
        $dates = fn (User $reader): array => collect($space($reader)['data'])->firstWhere('key', 'group-dates');
        $this->assertSame(['offer.booking.edit', (string) $booking->getKey(), 'sheet'], [$dates($this->guest)['form'], $dates($this->guest)['record'], $dates($this->guest)['opens_in']]);
        // Tout son texte : l'app coupe sinon à une ligne un lien qui ouvre (décision 2026-12-28-dates-entieres).
        $this->assertTrue($dates($this->guest)['description_full']);
        $this->assertTrue($dates($this->owner)['info']);

        // Acceptée, pas encore commencée : « Annuler » pour les deux (contrat 2026-12-25-annulation-tardive).
        app(BookingService::class)->answer($booking, true);
        // L'échéance à côté du statut, en rouge comme sur la carte (décision 2026-12-10-compte-a-rebours).
        // Sa couleur selon sa proximité (décision 2026-12-17-echeance-couleurs).
        $this->assertSame([['label' => 'Acceptée', 'tone' => 'success'], [['label' => $booking->fresh()->countdown('fr'), 'tone' => $booking->fresh()->countdownTone()]]], [$space($this->guest)['header']['image_tag'], $space($this->guest)['header']['tags']]);
        $this->assertNotSame('danger', $booking->fresh()->countdownTone());
        $this->assertNotNull($booking->fresh()->countdown('fr'));
        $this->assertSame(['Annuler', 'offer.booking.cancel'], [$footer($this->guest)['label'], $footer($this->guest)['form']]);
        // Acceptée : le bloc des dates ne se modifie plus.
        $this->assertTrue($dates($this->guest)['info']);
        $this->assertArrayNotHasKey('secondary', $footer($this->guest));
        $this->assertSame(['Annuler', 'offer.booking.cancel'], [$footer($this->owner)['label'], $footer($this->owner)['form']]);

        // Terminée : le bloc « Votre avis » et le bas ouvrent « Laisser un avis » pour le membre, « Laisser votre avis »
        // pour le propriétaire ; « Inviter à donner un avis » dans son menu ⋮.
        $this->travel(10)->days();
        $this->assertSame(['Laisser un avis', 'offer.review', 'sheet'], [$footer($this->guest)['label'], $footer($this->guest)['form'], $footer($this->guest)['opens_in']]);
        // Chez le propriétaire, tant que le membre n'a pas donné son avis : « Inviter à donner un avis » seul ; il peut noter
        // le premier depuis le bloc « Votre avis » (décision 2026-12-24-un-seul-bouton-d-avis).
        $this->assertSame(['Inviter à donner un avis', 'offer.booking.invite-review'], [$footer($this->owner)['label'], $footer($this->owner)['form']]);
        $this->assertArrayNotHasKey('secondary', $footer($this->owner));
        $past = collect($this->api($this->owner, 'GET', '/lists/offer.bookings.received?filter[period]=past')->assertOk()->json('data.items'))->firstWhere('id', (string) $booking->getKey());
        $this->assertSame([[], ['Terminée']], [array_column($past['actions'] ?? [], 'label'), array_column($past['counters'], 'label')]);
        // Terminée : on écrit toujours (décision 2026-12-25-fil-de-reservation-toujours-ouvert).
        $this->assertSame($write, [$thread($this->guest)['link'], $thread($this->guest)['link_label']]);
        $this->assertSame($write, [$thread($this->owner)['link'], $thread($this->owner)['link_label']]);
        // Le membre n'a pas de menu ⋮ (décision 2026-12-08-page-demande-membre-sans-menu).
        $this->assertSame([], $space($this->guest)['menu']);
        $guestBlock = collect($space($this->guest)['data'])->firstWhere('key', 'review');
        $ownerBlock = collect($space($this->owner)['data'])->firstWhere('key', 'review');
        $this->assertSame(['Votre avis', 'Laisser un avis', 'offer.review', (string) $booking->getKey(), 'sheet'], [$guestBlock['label'], $guestBlock['description'], $guestBlock['form'], $guestBlock['record'], $guestBlock['opens_in']]);
        $this->assertSame(['Votre avis', 'Laisser votre avis', 'offer.booking.review-guest'], [$ownerBlock['label'], $ownerBlock['description'], $ownerBlock['form']]);
        // « Avis du membre » chez le propriétaire : « Inviter à donner un avis » tant qu'il manque ; rien chez le membre tant
        // que le propriétaire n'a pas donné le sien (décision 2026-12-08-avis-de-l-autre-partie).
        $other = fn (User $reader): ?array => collect($space($reader)['data'])->firstWhere('key', 'other_review');
        $this->assertSame(['Avis du client', 'Inviter à donner un avis', 'offer.booking.invite-review', 'sheet'], [$other($this->owner)['label'], $other($this->owner)['description'], $other($this->owner)['form'], $other($this->owner)['opens_in']]);
        $this->assertArrayNotHasKey('invite_review', $menu($this->owner));
        $this->assertNull($other($this->guest));
        // Son formulaire, comme « Laisser votre avis » : l'action dans la barre, le membre en tête avec l'offre et le séjour
        // dessous, pas de titre à part (décision 2026-12-12-inviter-avis-comme-laisser).
        $invite = $call($this->owner, 'GET', "/forms/offer.booking.invite-review?record={$booking->getKey()}")->assertOk()->json('data');
        $leave = $call($this->owner, 'GET', "/forms/offer.booking.review-guest?record={$booking->getKey()}")->assertOk()->json('data');
        $this->assertSame(['Inviter à donner un avis', null, 'Séjour '.$booking->period('fr'), 'start'], [$invite['navigation_title'], $invite['title'], $invite['subtitle'], $invite['title_align']]);
        $this->assertSame($leave['avatar'], $invite['avatar']);
        // Le titre de l'annonce sous la barre, dans les deux (décision 2026-12-20-avis-hote-titre-sous-la-barre).
        $this->assertNotNull($invite['navigation_subtitle'] ?? null);
        $this->assertSame($leave['navigation_subtitle'], $invite['navigation_subtitle']);
        // Sous le voyageur, les dates seules ; le titre de l'annonce est sous la barre.
        $this->assertSame(OfferCardTitle::of($booking->offer, 'fr')[0], $invite['navigation_subtitle']);
        $this->assertStringNotContainsString(OfferCardTitle::of($booking->offer, 'fr')[0], (string) $invite['subtitle']);
        $this->assertSame((string) $this->guest->display_name, $invite['avatar']['name']);
        // Un message facultatif, cité dans l'invitation (décision 2026-12-08-inviter-avis-message).
        $this->assertSame(['message', 'textarea', false], [$invite['fields'][0]['name'], $invite['fields'][0]['type'], (bool) ($invite['fields'][0]['required'] ?? false)]);
        Notification::fake();
        $call($this->owner, 'POST', "/bookings/{$booking->getKey()}/invite-review", ['message' => '  Merci pour votre séjour !  '])->assertNoContent();
        $this->assertNotNull($booking->refresh()->review_invited_at);
        // Une alerte seulement, sans conversation (contrat 2026-12-09-avis-sans-conversation).
        Notification::assertSentTo($this->guest, BookingReviewInvitation::class);
        $this->assertSame(0, Conversation::query()->where('topic', 'review')->count());
        // « Mes avis » dans l'onglet de son espace (contrat 2026-12-10-mes-avis) : ouvert sur « À donner », son nombre dessous,
        // un point sur l'onglet ; rien chez le propriétaire tant que le membre n'a pas donné le sien.
        $entry = fn (User $reader, string $key = 'reviews'): ?array => collect($call($reader, 'GET', '/auth/me/menu/space')->assertOk()->json('data'))->firstWhere('key', $key);
        // Les listes de « Mes avis » selon le rôle (décision 2026-12-10-avis-par-role).
        $reviews = fn (User $reader, string $view, string $role = 'client'): array => $call($reader, 'GET', '/lists/offer.my_reviews?'.http_build_query(['filter' => ['role' => $role, 'view' => $view]]))->assertOk()->json('data');
        $attention = fn (User $reader): int => $call($reader, 'GET', '/auth/me/attention')->assertOk()->json('data.count');
        $this->assertSame(['Avis', '1 avis à donner', 'offer.my_reviews', ['role' => 'client', 'view' => 'pending'], 'traveler'], [$entry($this->guest)['label'], $entry($this->guest)['description'], $entry($this->guest)['list'], $entry($this->guest)['filter'], $entry($this->guest)['group']['key']]);
        // « Avis clients » chez le propriétaire, dans « Annonceur » ; un avis à donner, même avant celui du membre (décision
        // 2026-12-12-noter-le-client-en-premier).
        $this->assertSame(['Avis', '1 avis à donner', 'offer.my_reviews', ['role' => 'advertiser', 'view' => 'pending'], 'host'], [$entry($this->owner, 'advertiser_reviews')['label'], $entry($this->owner, 'advertiser_reviews')['description'], $entry($this->owner, 'advertiser_reviews')['list'], $entry($this->owner, 'advertiser_reviews')['filter'], $entry($this->owner, 'advertiser_reviews')['group']['key']]);
        $this->assertNull($entry($this->guest, 'advertiser_reviews'));
        $this->assertSame(1, $attention($this->guest));
        $this->assertSame(1, $attention($this->owner));
        $list = $reviews($this->guest, 'pending');
        // Le titre de l'offre d'abord, le titre composé dessous, seulement dans « Avis » (décision 2026-12-10-avis-titre-compose).
        $this->assertSame(OfferCardTitle::of($booking->offer, 'fr'), [$list['items'][0]['title'], $list['items'][0]['subtitle']]);
        // Sans statut, le cœur des favoris à la place (décision 2026-12-10-avis-a-donner-coeur).
        $this->assertArrayNotHasKey('tag', array_filter($list['items'][0]));
        $this->assertSame(false, $list['items'][0]['favorite']['active']);
        $this->assertSame(['Avis', '1 avis à donner', [(string) $booking->getKey()]], [$list['title'], $list['heading']['title'], array_column($list['items'], 'id')]);
        // Touchée, son formulaire d'avis en panneau (décision 2026-12-10-avis-panneau).
        $this->assertSame(['form', '/forms/offer.review?record='.$booking->getKey(), 'Donner votre avis'], [$list['items'][0]['tap']['panel']['name'], $list['items'][0]['tap']['panel']['record'], $list['items'][0]['tap']['label']]);
        // La vue, un filtre servi en boutons au-dessus de la recherche (décision 2026-12-10-avis-filtre-en-haut) ; pas
        // d'onglets.
        $view = collect($list['filters'])->firstWhere('name', 'view');
        $this->assertSame(['segmented', 'top', ['Avis à donner', 'Vos avis', 'Avis annonceurs']], [$view['type'], $view['placement'], array_column($view['options'], 'label')]);
        $this->assertArrayNotHasKey('section_tabs', $list);
        // Son formulaire, rien de l'autre encore : pas de note.
        $notice = fn (User $reader, string $form): ?string => $call($reader, 'GET', "/forms/{$form}?record={$booking->getKey()}")->assertOk()->json('data.notice');
        $this->assertNull($notice($this->guest, 'offer.review'));

        // À l'aveugle : le membre a donné le sien ; le propriétaire, qui peut encore donner le sien, voit qu'il est donné
        // sans le lire (décision 2026-12-08-avis-a-l-aveugle).
        OfferReview::query()->create(['user_id' => $this->guest->getKey(), 'booking_id' => $booking->getKey(), 'rating' => 5, 'comment' => 'Parfait.']);
        $booking->unsetRelation('offerReview');
        // Seul le sien donné : le membre le modifie encore depuis son bloc.
        $alone = collect($space($this->guest)['data'])->firstWhere('key', 'review');
        $this->assertSame(['Votre avis (5)', 'Parfait.', 'offer.review', (string) $booking->getKey(), 'sheet'], [$alone['label'], $alone['description'], $alone['form'], $alone['record'], $alone['opens_in']]);
        // Son avis donné : « Laisser votre avis » en bas chez le propriétaire, plus d'invitation.
        $this->assertSame(['Laisser votre avis', 'offer.booking.review-guest'], [$footer($this->owner)['label'], $footer($this->owner)['form']]);
        // Sur sa carte des réservations passées : le bouton, sans la pastille « Terminée » (décision
        // 2026-12-12-avis-sans-pastille-terminee).
        $card = collect($this->api($this->owner, 'GET', '/lists/offer.bookings.received?filter[period]=past')->assertOk()->json('data.items'))->firstWhere('id', (string) $booking->getKey());
        $this->assertSame([['Laisser votre avis'], []], [array_column($card['actions'], 'label'), array_column($card['counters'], 'label')]);
        $this->assertSame(['Avis du client', "Déjà donné : il s'affichera quand vous aurez donné le vôtre.", true], [$other($this->owner)['label'], $other($this->owner)['description'], $other($this->owner)['info']]);
        $this->assertNull($other($this->guest));
        // Son avis donné : « Mes avis » s'ouvre sur « Donnés », plus de nombre ni de point ; l'avis y est, ouvert sur la
        // réservation.
        $this->assertSame([null, ['role' => 'client', 'view' => 'given']], [$entry($this->guest)['description'], $entry($this->guest)['filter']]);
        $this->assertSame(0, $attention($this->guest));
        $this->assertSame('1 avis', $reviews($this->guest, 'given')['heading']['title']);
        $given = $reviews($this->guest, 'given')['items'];
        // En cartes, avec leur cadre (décision 2026-12-10-avis-en-cartes).
        $this->assertSame(['review', true], [$given[0]['layout'], $given[0]['framed']]);
        // La photo de l'offre en tête (décision 2026-12-12-vos-avis-photo).
        $this->assertSame(MediaUrl::onRequestHost($booking->photoUrl()), $given[0]['image']);
        // Et le cœur des favoris, comme « Avis à donner ».
        $this->assertFalse($given[0]['favorite']['active']);
        // L'offre ; « Séjour du … » dessous ; la note et la date ; le texte (décision 2026-12-10-vos-avis-carte).
        // Le titre composé, le titre saisi dessous en gris (décision 2026-12-10-avis-titre-compose).
        [$composed, $entered] = OfferCardTitle::of($booking->offer, 'fr');
        $this->assertSame([$composed, null, 'Séjour '.$booking->period('fr')], [$given[0]['title'], $given[0]['line'] ?? null, $given[0]['highlight']]);
        $this->assertNotNull($given[0]['detail']);
        // Touché, l'avis en entier en panneau (décision 2026-12-10-avis-panneau).
        // Encore modifiable : son formulaire.
        $this->assertSame([['Parfait.', null, '/forms/offer.review?record='.$booking->getKey()]], array_map(fn (array $item): array => [$item['quote'], $item['link'] ?? null, $item['tap']['panel']['record']], $given));
        // Son panneau : le titre de l'offre en sous-titre (décision 2026-12-18-avis-cartes-sous-titre-du-panneau).
        $this->assertSame($composed, $given[0]['tap']['subtitle']);
        $shown = $call($this->guest, 'GET', '/forms/offer.review.show?record='.$booking->getKey().'.given')->assertOk()->json('data');
        // Le titre de l'offre sous la barre, plus dans le contenu (décision 2026-12-18-avis-titre-annonce-sous-la-barre).
        $this->assertSame(['Votre avis', $composed, '', 'Séjour '.$booking->period('fr'), false], [$shown['navigation_title'], $shown['navigation_subtitle'], $shown['title'] ?? '', $shown['subtitle'], $shown['fit_content']]);
        // Lu comme une carte : la note, la date, le texte ; pas de champs (décision 2026-12-10-avis-lecture-carte).
        $this->assertSame([[], 5.0, 'Parfait.'], [$shown['fields'], (float) $shown['review']['rating'], $shown['review']['text']]);
        // La même date que sa carte, l'heure comprise, même modifié depuis (décision 2027-01-01-avis-meme-date-dans-le-panneau).
        OfferReview::query()->where('booking_id', $booking->getKey())->toBase()->update(['created_at' => now()->subDays(5), 'updated_at' => now()]);
        $shown = $call($this->guest, 'GET', '/forms/offer.review.show?record='.$booking->getKey().'.given')->assertOk()->json('data');
        $this->assertSame(DisplayTime::stamp(now()->subDays(5), locale: 'fr'), $shown['review']['date']);
        $this->assertSame($shown['review']['date'], $reviews($this->guest, 'given')['items'][0]['detail']);
        // Un autre compte, ou l'avis encore caché : 404.
        $call(User::factory()->create(), 'GET', '/forms/offer.review.show?record='.$booking->getKey().'.given')->assertNotFound();
        $call($this->owner, 'GET', '/forms/offer.review.show?record='.$booking->getKey().'.received')->assertNotFound();
        // Le propriétaire : sa note devient due, dans « Mes avis » aussi (décision 2026-12-10-mes-avis-proprietaire) ; l'avis
        // du membre dans ses « Reçus », encore caché.
        $this->assertSame(['1 avis à donner', ['role' => 'advertiser', 'view' => 'pending'], 1], [$entry($this->owner, 'advertiser_reviews')['description'], $entry($this->owner, 'advertiser_reviews')['filter'], $attention($this->owner)]);
        $this->assertSame(['Avis', [(string) $booking->getKey()]], [$reviews($this->owner, 'pending', 'advertiser')['title'], array_column($reviews($this->owner, 'pending', 'advertiser')['items'], 'id')]);
        // Sa carte : le voyageur en tête, le logement et le séjour dessous (décision 2026-12-10-avis-hote-voyageur).
        $ownerCard = $reviews($this->owner, 'pending', 'advertiser')['items'][0];
        // Sous son nom, depuis quand il est membre, sans date (décision 2027-01-01-cartes-avis-membre-depuis).
        $since = 'Membre depuis '.$this->guest->created_at->copy()->locale('fr')->isoFormat('MMM YYYY');
        $this->assertSame([$since, null], [$ownerCard['date_text'], $ownerCard['date'] ?? null]);
        $this->assertSame([(string) $this->guest->display_name, 'avatar_inline', OfferCardTitle::of($booking->offer, 'fr')[0], 'Séjour '.$booking->period('fr')], [$ownerCard['title'], $ownerCard['image_layout'], $ownerCard['highlight'], $ownerCard['detail']]);
        // Son panneau : le titre de l'annonce en sous-titre, comme depuis la réservation (décision 2027-01-01-avis-hote-sous-titre-depuis-la-liste).
        $this->assertSame(['Laisser votre avis', $composed], [$ownerCard['tap']['label'], $ownerCard['tap']['subtitle']]);
        // Ses avis de client, à part : rien.
        $this->assertSame([], $reviews($this->owner, 'pending')['items']);
        // L'avis du membre, encore caché : pas dans « Avis sur vos offres », ni sur la carte à donner (décision
        // 2026-12-10-avis-caches-a-donner).
        $this->assertNull($ownerCard['quote']);
        // L'annonceur : « Avis sur vos offres », pas « sur vous » (décision 2026-12-10-avis-sur-vos-offres).
        $ownerReceived = $reviews($this->owner, 'received', 'advertiser');
        // Vide : pas de titre, le texte de liste vide seul (décision 2026-12-11-liste-vide-sans-doublon).
        $this->assertSame([[], null, 'Avis clients'], [$ownerReceived['items'], $ownerReceived['heading'], array_column(collect($ownerReceived['filters'])->firstWhere('name', 'view')['options'], 'label')[2]]);
        $this->assertSame(['form', '/forms/offer.booking.review-guest?record='.$booking->getKey()], [$reviews($this->owner, 'pending', 'advertiser')['items'][0]['tap']['panel']['name'], $reviews($this->owner, 'pending', 'advertiser')['items'][0]['tap']['panel']['record']]);
        // L'avis du membre donné : le propriétaire le lira une fois le sien envoyé (décision 2026-12-09-avis-formulaire-note).
        $this->assertSame('Le client a déjà donné son avis : vous le lirez une fois le vôtre envoyé.', $notice($this->owner, 'offer.booking.review-guest'));
        // Le sien donné : plus de note.
        $this->assertNull($notice($this->guest, 'offer.review'));

        // Les avis donnés : leurs blocs sur la page ; plus d'invitation possible.
        $booking->guestReview()->create(['user_id' => $this->owner->getKey(), 'rating' => 4.5, 'comment' => 'Soigneuse.']);
        // Donnés, ils se modifient depuis leur bloc : plus de bouton en bas.
        $this->assertNull($footer($this->guest));
        $this->assertNull($footer($this->owner));
        // « Reçus » : la note du propriétaire, lisible maintenant que le sien est donné (à l'aveugle).
        $this->assertSame('1 avis annonceur', $reviews($this->guest, 'received')['heading']['title']);
        $received = $reviews($this->guest, 'received')['items'];
        // Comme « Vos avis » : la photo du logement et son cœur, le titre, le séjour, la date ; plus l'annonceur (décision
        // 2027-01-01-cartes-avis-annonceurs-photo).
        $this->assertSame([$composed, 'Séjour '.$booking->period('fr'), null, 4.5], [$received[0]['title'], $received[0]['highlight'], $received[0]['line'] ?? null, (float) $received[0]['rating']['average']]);
        $mine = $reviews($this->guest, 'given')['items'][0];
        $this->assertSame([$mine['image'], $mine['image_layout'] ?? null, $mine['favorite']['active']], [$received[0]['image'], $received[0]['image_layout'] ?? null, $received[0]['favorite']['active']]);
        $this->assertNotNull($received[0]['detail']);
        $this->assertStringNotContainsString((string) $this->owner->display_name, json_encode($received[0], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        $this->assertSame([['Soigneuse.', ReviewShowForm::link($booking, 'received')]], array_map(fn (array $item): array => [$item['quote'], $item['tap']['panel']['record']], $received));
        // Le panneau de l'avis de l'annonceur : la photo du logement, le séjour dessous.
        $shown = $call($this->guest, 'GET', '/forms/offer.review.show?record='.$booking->getKey().'.received')->assertOk()->json('data');
        // « Avis de l'annonceur » dans la barre, comme le bloc de la page (décision 2026-12-10-avis-lecture-carte).
        // Pas l'annonceur (décision 2027-01-01-avis-de-l-annonceur-photo-du-logement) ; l'offre sous la barre (2026-12-18-avis-titre-annonce-sous-la-barre).
        $this->assertSame(["Avis de l'annonceur", $composed, '', 'rounded', 'Séjour '.$booking->period('fr'), 4.5], [$shown['navigation_title'], $shown['navigation_subtitle'], $shown['avatar']['name'], $shown['avatar']['shape'], $shown['subtitle'], (float) $shown['review']['rating']]);
        $this->assertSame(["Avis de l'annonceur", $composed], [$received[0]['tap']['label'], $received[0]['tap']['subtitle']]);
        // Le propriétaire : sa note dans ses « Donnés », l'avis du membre lisible dans ses « Reçus », plus rien à donner.
        $this->assertSame('Soigneuse.', $reviews($this->owner, 'given', 'advertiser')['items'][0]['quote']);
        $ownerGiven = $reviews($this->owner, 'given', 'advertiser')['items'][0];
        // Le voyageur en tête, comme sur « Avis à donner » ; l'offre, le séjour ; la date après la note (décision
        // 2027-01-01-vos-avis-annonceur-client-en-tete).
        $this->assertSame([(string) $this->guest->display_name, 'avatar_inline', $composed, 'Séjour '.$booking->period('fr'), $since, 4.5], [$ownerGiven['title'], $ownerGiven['image_layout'], $ownerGiven['highlight'], $ownerGiven['line'], $ownerGiven['date_text'], (float) $ownerGiven['rating']['average']]);
        $this->assertNotEmpty($ownerGiven['detail']);
        $this->assertSame($composed, $ownerGiven['tap']['subtitle']);
        // Les deux donnés, figés : l'avis en lecture.
        $this->assertSame(ReviewShowForm::link($booking, 'given'), $reviews($this->guest, 'given')['items'][0]['tap']['panel']['record']);
        $this->assertSame('Parfait.', $reviews($this->owner, 'received', 'advertiser')['items'][0]['quote']);
        // L'annonceur, lui, voit le client.
        $fromGuest = $reviews($this->owner, 'received', 'advertiser')['items'][0];
        $this->assertSame([(string) $this->guest->display_name, 'avatar_inline', $composed, 'Séjour '.$booking->period('fr')], [$fromGuest['title'], $fromGuest['image_layout'], $fromGuest['highlight'], $fromGuest['line']]);
        $this->assertSame([], $reviews($this->owner, 'given')['items']);
        $this->assertSame(0, $attention($this->owner));
        // L'avis de l'autre, à lire, après le sien et avant « Discussion ».
        // L'hôte relit le sien : le voyageur noté en tête (décision 2026-12-10-avis-hote-voyageur).
        $mine = $call($this->owner, 'GET', '/forms/offer.review.show?record='.$booking->getKey().'.given')->assertOk()->json('data');
        $this->assertSame(['Votre avis', (string) $this->guest->display_name, 'Note 4,5 (1) · Membre depuis '.$this->guest->created_at->copy()->locale('fr')->isoFormat('MMM YYYY'), null], [$mine['navigation_title'], $mine['avatar']['name'], $mine['avatar']['subtitle'], $mine['title']]);
        $this->assertSame([$composed, 'Séjour '.$booking->period('fr')], [$mine['navigation_subtitle'], $mine['subtitle']]);
        // Lisible, il s'ouvre dans le panneau de « Avis annonceurs » (décision 2026-12-10-avis-autre-partie-panneau).
        $received = $booking->getKey().'.received';
        $this->assertSame(['Avis du client (5)', 'Parfait.', 'offer.review.show', $received, 'sheet'], [$other($this->owner)['label'], $other($this->owner)['description'], $other($this->owner)['form'], $other($this->owner)['record'], $other($this->owner)['opens_in']]);
        $this->assertSame(["Avis de l'annonceur (4,5)", 'Soigneuse.', 'offer.review.show', $received], [$other($this->guest)['label'], $other($this->guest)['description'], $other($this->guest)['form'], $other($this->guest)['record']]);
        $this->assertSame('', $call($this->guest, 'GET', '/forms/offer.review.show?record='.$received)->assertOk()->json('data.avatar.name'));
        $this->assertSame(['review', 'other_review'], array_slice(array_column($space($this->owner)['data'], 'key'), -2));
        $guestBlock = collect($space($this->guest)['data'])->firstWhere('label', 'Votre avis (5)');
        $ownerBlock = collect($space($this->owner)['data'])->firstWhere('label', 'Votre avis (4,5)');
        // Les deux donnés : figés, de simples lignes ; plus de formulaire (décision
        // 2026-12-08-avis-figes-une-fois-les-deux-donnes).
        // Figés, ils s'ouvrent dans le panneau de lecture de « Vos avis » (décision 2026-12-10-avis-panneau-reservation).
        $this->assertSame(['Parfait.', 'offer.review.show', $booking->getKey().'.given', 'sheet'], [$guestBlock['description'], $guestBlock['form'], $guestBlock['record'], $guestBlock['opens_in']]);
        $this->assertSame(['Soigneuse.', 'offer.review.show', $booking->getKey().'.given'], [$ownerBlock['description'], $ownerBlock['form'], $ownerBlock['record']]);
        // En lecture, sans la règle (décision 2026-12-10-avis-photo-et-regle).
        $this->assertNull($call($this->guest, 'GET', '/forms/offer.review.show?record='.$booking->getKey().'.given')->json('data.description'));
        $this->assertArrayNotHasKey('info', $guestBlock);
        $call($this->guest, 'GET', '/forms/offer.review?record='.$booking->getKey())->assertForbidden();
        $call($this->owner, 'GET', '/forms/offer.booking.review-guest?record='.$booking->getKey())->assertForbidden();
        // Dans le fil, plus d'encadré « Votre avis » (décision 2026-12-08-fil-sans-avis).
        $this->assertNotContains('Votre avis', array_column($thread($this->guest)['boxes'], 'title'));
        $this->assertNotContains('Votre avis', array_column($thread($this->owner)['boxes'], 'title'));
        $this->travelBack();

        // Un autre compte : 404.
        $call(User::factory()->create(), 'GET', '/auth/me/menu/booking.'.$booking->getKey())->assertNotFound();
    }

    public function test_an_edited_request_adds_a_step_unread_for_the_owner(): void
    {
        $this->travelTo(now()->setTime(9, 0));
        $booking = $this->request(3, 'Premier message');
        $this->page($this->owner, $booking);
        $this->travel(5)->minutes();

        app(BookingService::class)->update($booking, [
            'check_in' => today()->addDays(5)->toDateString(), 'check_out' => today()->addDays(9)->toDateString(), 'guests' => 2, 'message' => 'Message modifié',
        ]);

        // Le propriétaire : une étape « Demande modifiée », non lue ; le membre, qui l'a faite, rien de non lu.
        $this->assertSame([1, 0], [$this->unread($booking, $this->owner), $this->unread($booking, $this->guest)]);
        $history = $this->page($this->owner, $booking)['history'];
        $this->assertSame(['Réservation de séjour envoyée', 'Réservation de séjour modifiée'], array_column($history, 'label'));
        $this->assertSame(['Premier message', 'Message modifié'], array_column($history, 'message'));
        // Les deux côtés lisent la même conversation.
        $this->assertSame(['Premier message', 'Message modifié'], array_column($this->page($this->guest, $booking)['history'], 'message'));
    }

    public function test_the_in_app_step_is_written_before_the_api_answers_and_the_other_channels_are_queued(): void
    {
        $booking = $this->request(3);
        // Une vraie file, sans travailleur : ce qui y part n'est pas traité.
        config(['queue.default' => 'database']);

        app(BookingService::class)->update($booking, [
            'check_in' => today()->addDays(5)->toDateString(), 'check_out' => today()->addDays(9)->toDateString(), 'guests' => 1, 'message' => 'Message modifié',
        ]);

        // Sans travailleur de file : la nouvelle étape est déjà dans la conversation de la demande.
        $this->assertSame('updated', $booking->conversation(Conversation::TOPIC_BOOKING)->messages()->get()->last()?->event);
        // Les canaux du propriétaire (e-mail) attendent en file.
        $this->assertGreaterThan(0, DB::table('jobs')->count());
    }

    public function test_a_stranger_gets_no_follow_up(): void
    {
        $booking = $this->request(3);

        $this->api(User::factory()->create(), 'GET', $this->uri($booking))->assertNotFound();
    }

    public function test_after_the_answer_both_parties_write_in_the_thread_of_the_request(): void
    {
        // Décision 2026-12-04-messages-demande.
        $booking = $this->request(3);
        $this->travel(1)->minutes();
        app(BookingService::class)->answer($booking->refresh(), true);
        $this->travel(1)->minutes();
        $post = function (User $user, string $text) use ($booking): TestResponse {
            $this->app['auth']->forgetGuards();

            return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
                ->postJson('/api/v1/bookings/'.$booking->getKey().'/messages', ['message' => $text]);
        };

        // Un autre membre : 404 ; le membre : une ligne dans la conversation de la demande, une alerte au propriétaire
        // (chantier 2026-12-08-conversations).
        Notification::fake();
        $post(User::factory()->create(), 'Bonjour')->assertNotFound();
        $post($this->guest, "J'arrive vers 20 h.")->assertNoContent();
        $conversation = $booking->conversation(Conversation::TOPIC_BOOKING);
        $sent = $conversation->messages()->where('type', 'message')->sole();
        $this->assertSame([(int) $this->guest->getKey(), "J'arrive vers 20 h."], [(int) $sent->user_id, $sent->body]);
        Notification::assertSentTo($this->owner, MessageReceived::class);

        // Le propriétaire répond ; les bulles de la conversation, dans l'ordre.
        $this->travel(1)->minutes();
        $post($this->owner, 'Parfait, à ce soir.')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $history = $this->withToken($this->guest->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/conversations/'.$conversation->uuid)->assertOk()->json('data.history');
        $this->assertSame(["J'arrive vers 20 h.", 'Parfait, à ce soir.'], array_values(array_filter(array_column($history, 'message'), fn (?string $message): bool => in_array($message, ["J'arrive vers 20 h.", 'Parfait, à ce soir.'], true))));
    }

    public function test_the_arrival_instructions_show_once_the_booking_is_accepted(): void
    {
        // Décision 2026-12-10-instructions-d-arrivee : privées, jamais sur la fiche ; sur la page de la réservation, au
        // client et au propriétaire, une fois acceptée.
        $this->offer->update(['details' => [...$this->offer->details, 'arrival_instructions' => 'Code 4521, clés chez le gardien.']]);
        $booking = $this->request(3);
        $arrival = fn (User $reader): ?array => collect($this->actingAs($reader, 'sanctum')->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->getJson('/api/v1/auth/me/menu/booking.'.$booking->getKey())->assertOk()->json('data'))->firstWhere('key', 'group-arrival');

        $this->assertStringNotContainsString('4521', (string) $this->getJson('/api/v1/offers/'.$this->offer->getKey())->getContent());
        $this->assertNull($arrival($this->guest));

        app(BookingService::class)->answer($booking, true);
        $this->assertSame(['Arrivée', 'Code 4521, clés chez le gardien.'], [$arrival($this->guest)['label'], $arrival($this->guest)['description']]);
        $this->assertNotNull($arrival($this->owner));
        $this->assertStringNotContainsString('4521', (string) $this->withHeaders(['X-Country' => 'CM'])->getJson('/api/v1/offers/'.$this->offer->getKey())->getContent());
    }

    public function test_an_accepted_booking_has_its_calendar_file_and_receipt(): void
    {
        // Décision 2026-12-10-calendrier-et-recu.
        $booking = $this->request(3);
        $entries = fn (User $reader): Collection => collect($this->actingAs($reader, 'sanctum')->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->getJson('/api/v1/auth/me/menu/booking.'.$booking->getKey())->assertOk()->json('data'))->keyBy('key');

        // En attente : ni l'un ni l'autre ; et un lien signé ne sert rien tant qu'elle n'est pas acceptée.
        $this->assertFalse($entries($this->guest)->has('calendar'));
        $this->get(BookingLinks::receipt($booking, 'fr'))->assertNotFound();

        app(BookingService::class)->answer($booking, true);
        $page = $entries($this->guest);
        $this->assertSame(['Ajouter au calendrier', 'Reçu'], [$page['calendar']['label'], $page['receipt']['label']]);
        $this->assertStringStartsWith('http', $page['calendar']['link']);
        $this->assertTrue($entries($this->owner)->has('receipt'));

        // Le fichier de calendrier : un événement sur la journée, de l'arrivée au départ.
        $ics = $this->get($page['calendar']['link'])->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->getContent();
        $this->assertStringContainsString('DTSTART;VALUE=DATE:'.$booking->check_in->format('Ymd'), (string) $ics);
        $this->assertStringContainsString('DTEND;VALUE=DATE:'.$booking->check_out->format('Ymd'), (string) $ics);
        $this->assertStringContainsString('SUMMARY:Séjour — ', (string) $ics);

        // Le reçu : la référence et les dates.
        // Sa référence, à part de son identifiant : « STAY-CMBK-… », le pays de l'offre (décision 2026-12-12-references).
        $this->assertMatchesRegularExpression('/^STAY-'.$booking->offer->country->code.'BK-[A-HJ-NP-Z2-9]{6}$/', (string) $booking->refresh()->reference);
        $this->get($page['receipt']['link'])->assertOk()->assertSee('Réservation n° '.$booking->refresh()->reference)->assertSee('Séjour '.$booking->period('fr'), false)
            // Le logo en tête (décision 2026-12-12-recu-logo).
            ->assertSee('images/logo/stay-mot-couleur.svg', false);

        // Sans signature, ou modifié : refusé.
        $this->get('/bookings/'.$booking->getKey().'/receipt')->assertForbidden();
        $this->get(str_replace('lang=fr', 'lang=en', $page['receipt']['link']))->assertForbidden();
    }
}
