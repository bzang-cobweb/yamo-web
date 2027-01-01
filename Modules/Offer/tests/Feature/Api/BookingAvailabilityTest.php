<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingStepEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingRequestAccepted;
use Modules\Offer\Notifications\BookingRequestRefused;
use Tests\TestCase;

/**
 * Disponibilité d'un logement (décision 2026-11-19-contrat-calendrier-offre) : jamais
 * deux séjours acceptés qui se chevauchent, ni un séjour sur un jour bloqué ;
 * accepter refuse les demandes en attente qui chevauchent.
 */
class BookingAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private int $phones = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
    }

    private function member(array $attributes = []): User
    {
        $user = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now(), ...$attributes]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    private function home(bool $furnished = true): Offer
    {
        $owner = $this->member(['phone' => '+23769000010'.(++$this->phones), 'phone_verified_at' => now()]);

        return Offer::factory()->for($owner, 'user')->create([
            'status' => 'published', 'price' => '45000',
            'details' => ['property_type' => 'studio', 'rental_type' => ($furnished ? 'furnished' : 'long_term')],
        ]);
    }

    /** Un séjour du jour `$in` au jour `$out` (comptés depuis aujourd'hui). */
    private function stay(Offer $offer, int $in, int $out, BookingStatusEnum $status = BookingStatusEnum::PENDING, array $guest = []): Booking
    {
        return Booking::factory()->for($offer)->for($this->member($guest))->status($status)->create([
            'check_in' => today()->addDays($in), 'check_out' => today()->addDays($out),
        ]);
    }

    private function request(Offer $offer, int $in, ?int $out = null): TestResponse
    {
        $data = ['check_in' => today()->addDays($in)->toDateString(), 'message' => null];
        if ($out !== null) {
            $data += ['check_out' => today()->addDays($out)->toDateString(), 'guests' => '1'];
        }

        return $this->asUser($this->member())->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $data);
    }

    private function block(Offer $offer, int $day): void
    {
        $offer->blockedDates()->create(['date' => today()->addDays($day)]);
    }

    public function test_a_request_cannot_take_the_nights_of_an_accepted_stay_or_a_blocked_day(): void
    {
        $offer = $this->home();
        $this->stay($offer, 5, 8, BookingStatusEnum::ACCEPTED);
        $this->block($offer, 12);

        $this->request($offer, 7, 10)->assertUnprocessable()->assertJsonPath('errors.check_in.0', "Ces dates ne sont pas disponibles : choisissez d'autres jours.");
        $this->request($offer, 2, 6)->assertUnprocessable();
        $this->request($offer, 11, 13)->assertUnprocessable();
        // Le jour du départ est libre pour une arrivée ; la veille d'un jour bloqué aussi.
        $this->request($offer, 8, 10)->assertNoContent();
        $this->request($offer, 2, 5)->assertNoContent();
        $this->request($offer, 10, 12)->assertNoContent();
        // Une demande en attente ne bloque personne.
        $this->request($offer, 9, 11)->assertNoContent();
    }

    public function test_a_visit_is_only_stopped_by_a_blocked_day(): void
    {
        $offer = $this->home(false);
        $this->block($offer, 4);

        $this->request($offer, 4)->assertUnprocessable()->assertJsonValidationErrors('check_in');
        $this->request($offer, 5)->assertNoContent();
        $this->request($offer, 5)->assertNoContent();
    }

    public function test_accepting_declines_the_overlapping_pending_requests_and_tells_their_members(): void
    {
        $offer = $this->home();
        $chosen = $this->stay($offer, 5, 8);
        $overlapping = $this->stay($offer, 6, 8, guest: ['locale' => 'en']);
        $after = $this->stay($offer, 8, 10);

        // Le formulaire d'acceptation avertit, sous le titre, des demandes qui seront refusées, chacune nommée (décisions
        // 2026-11-22-accepter-avec-message et 2026-12-08-conflits-en-cases).
        $notice = fn (Booking $booking): ?string => $this->asUser($offer->user)->getJson('/api/v1/forms/offer.booking.accept?record='.$booking->getKey())->json('data.notice');
        // La consigne de paiement seule, en note (contrat 2026-12-22-suspension-et-reservations).
        $this->assertSame(__('offer::booking.payment.host', ['app' => config('app.name')]), $notice($chosen));
        // En cases cochées, grisées (décision 2026-12-08-conflits-en-cases).
        $boxes = collect($this->asUser($offer->user)->getJson('/api/v1/forms/offer.booking.accept?record='.$chosen->getKey())->json('data.fields'))->firstWhere('name', 'conflicts');
        $this->assertSame([(string) $overlapping->getKey()], $boxes['default']);
        $this->assertSame(__('offer::booking.payment.host', ['app' => config('app.name')]), $notice($after));

        // Accepter avec un message : gardé, en corps de l'étape de la conversation et joint à l'alerte du membre (décision
        // 2026-12-09-contrat-sans-notifications).
        $this->asUser($offer->user)->postJson("/api/v1/bookings/{$chosen->getKey()}/answer", ['answer' => 'accept', 'acceptance_message' => 'Bienvenue, à bientôt !'])->assertNoContent();
        $this->assertSame('Bienvenue, à bientôt !', $chosen->refresh()->acceptance_message);
        $this->assertSame('Bienvenue, à bientôt !', $chosen->conversation(Conversation::TOPIC_BOOKING)->messages()->where('event', 'accepted')->sole()->body);
        Notification::assertSentTo($chosen->user, BookingRequestAccepted::class, fn (BookingRequestAccepted $sent): bool => str_contains(implode("\n", $sent->toMail($chosen->user)->introLines), 'Bienvenue, à bientôt !'));

        $this->assertSame(BookingStatusEnum::ACCEPTED, $chosen->fresh()->status);
        $this->assertSame(BookingStatusEnum::REFUSED, $overlapping->fresh()->status);
        $this->assertSame('These dates are already taken.', $overlapping->fresh()->refusal_message);
        $this->assertSame(BookingStatusEnum::PENDING, $after->fresh()->status);
        Notification::assertSentTo($chosen->user, BookingRequestAccepted::class, fn (BookingRequestAccepted $notification): bool => $notification->step === BookingStepEnum::ACCEPTED);
        Notification::assertSentTo($overlapping->user, BookingRequestRefused::class, fn (BookingRequestRefused $notification): bool => $notification->step === BookingStepEnum::REFUSED);
        Notification::assertNotSentTo($after->user, BookingRequestRefused::class, fn (BookingRequestRefused $notification): bool => $notification->step === BookingStepEnum::REFUSED);
    }

    public function test_a_request_overlapping_an_accepted_stay_or_a_blocked_day_cannot_be_accepted(): void
    {
        $offer = $this->home();
        $this->stay($offer, 5, 8, BookingStatusEnum::ACCEPTED);
        $overlapping = $this->stay($offer, 6, 9);
        $blocked = $this->stay($offer, 20, 22);
        $this->block($offer, 21);

        foreach ([$overlapping, $blocked] as $booking) {
            $this->asUser($offer->user)->postJson("/api/v1/bookings/{$booking->getKey()}/accept")
                ->assertUnprocessable()
                ->assertJsonPath('errors.booking.0', 'Ces dates sont déjà prises par un séjour accepté ou un jour bloqué : la réservation ne peut pas être acceptée.');
            $this->assertSame(BookingStatusEnum::PENDING, $booking->fresh()->status);
        }

        // Par le formulaire de réponse aussi ; refuser reste possible.
        $this->asUser($offer->user)->postJson("/api/v1/bookings/{$overlapping->getKey()}/answer", ['answer' => 'accept'])->assertUnprocessable();
        $this->asUser($offer->user)->postJson("/api/v1/bookings/{$overlapping->getKey()}/answer", ['answer' => 'refuse', 'refusal_message' => 'Complet.'])->assertNoContent();
        $this->assertSame(BookingStatusEnum::REFUSED, $overlapping->fresh()->status);
    }

    public function test_the_booking_form_greys_out_taken_and_blocked_days(): void
    {
        $offer = $this->home();
        $this->stay($offer, 5, 7, BookingStatusEnum::ACCEPTED);
        $this->stay($offer, 9, 11);
        $this->block($offer, 12);
        $day = fn (int $days): string => today()->addDays($days)->toDateString();

        $fields = collect($this->asUser($this->member())->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->assertOk()->json('data.fields'))->keyBy('name');
        $this->assertSame(['unavailable' => [$day(5), $day(6), $day(12)], 'after' => null], $fields['check_in']['calendar']);
        $this->assertSame(['unavailable' => [$day(5), $day(6), $day(12)], 'after' => 'check_in'], $fields['check_out']['calendar']);
        $this->assertNull($fields['guests']['calendar']);

        $visit = $this->home(false);
        $this->block($visit, 3);
        $this->assertSame(['unavailable' => [$day(3)], 'after' => null], $this->asUser($this->member())->getJson('/api/v1/forms/offer.booking?record='.$visit->getKey())->json('data.fields.0.calendar'));
    }

    public function test_hidden_booked_dates_are_not_greyed_out_but_still_refused(): void
    {
        // Décision 2026-11-29-consentements.
        $offer = $this->home();
        $offer->update(['show_taken_dates' => false]);
        $this->stay($offer, 5, 7, BookingStatusEnum::ACCEPTED);

        $fields = collect($this->asUser($this->member())->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->assertOk()->json('data.fields'))->keyBy('name');
        $this->assertSame([], $fields['check_in']['calendar']['unavailable']);

        $this->request($offer, 5, 6)->assertUnprocessable()->assertJsonPath('errors.check_in.0', "Ces dates ne sont pas disponibles : choisissez d'autres jours.");
    }

    public function test_a_visit_has_a_single_date(): void
    {
        // Décision 2026-11-22-visite-une-seule-date.
        $offer = $this->home(false);
        $this->block($offer, 9);
        $url = "/api/v1/offers/{$offer->getKey()}/bookings";
        $date = fn (int $days): string => today()->addDays($days)->toDateString();

        // Une seconde date envoyée quand même : ignorée.
        $this->asUser($this->member())->postJson($url, ['check_in' => $date(5), 'check_out' => $date(7)])->assertNoContent();
        $booking = $offer->bookings()->latest('id')->first();
        $this->assertSame($date(5), $booking->check_in->toDateString());
        $this->assertNull($booking->check_out);
        $this->assertNull($booking->days());
        $this->assertNull($booking->guests);
        $this->assertMatchesRegularExpression('/^le \d+ .+ \d{4}$/', $booking->period('fr'));
        // Jamais un jour bloqué.
        $this->asUser($this->member())->postJson($url, ['check_in' => $date(9)])->assertUnprocessable();

        // Le calendrier ne colore que ce jour-là.
        $days = collect($this->asUser($offer->user)->getJson("/api/v1/offers/{$offer->getKey()}/calendar?month=".today()->addDays(5)->format('Y-m'))->json('data.days'))->keyBy('date');
        $this->assertSame('pending', $days[$date(5)]['state']);
        if (isset($days[$date(7)])) {
            $this->assertSame('free', $days[$date(7)]['state']);
        }
    }

    public function test_a_past_pending_request_expires_and_a_past_accepted_one_is_completed(): void
    {
        // Décision 2026-11-22-statuts-terminee-expiree.
        $offer = $this->home();
        $expired = $this->stay($offer, -3, -1);
        $today = $this->stay($offer, 0, 2);
        $completed = $this->stay($offer, -5, -2, BookingStatusEnum::ACCEPTED);
        $ongoing = $this->stay($offer, -1, 2, BookingStatusEnum::ACCEPTED);
        $visit = Booking::factory()->for($this->home(false))->for($this->member())->create(['type' => 'visit', 'check_in' => today()->subDays(2), 'check_out' => today()->addDay(), 'guests' => null]);

        $this->assertTrue($expired->isExpired());
        $this->assertFalse($expired->isAwaitingAnswer());
        $this->assertFalse($expired->isCancellable());
        $this->assertSame(['label' => 'Expirée', 'tone' => 'neutral'], $expired->statusTag());
        // L'arrivée aujourd'hui : encore en attente.
        $this->assertFalse($today->isExpired());
        $this->assertSame(['label' => 'En attente', 'tone' => 'warning'], $today->statusTag());
        $this->assertSame(['label' => 'Terminée', 'tone' => 'neutral'], $completed->statusTag());
        $this->assertSame(['label' => 'Acceptée', 'tone' => 'success'], $ongoing->statusTag());
        // Une visite avec une seconde date à venir n'expire pas.
        $this->assertFalse($visit->isExpired());
        $this->assertSame([(string) $today->getKey()], Booking::query()->whereKey([$expired->getKey(), $today->getKey()])->awaitingAnswer()->pluck('id')->map(fn ($id): string => (string) $id)->all());

        // Plus de réponse, de modification ni d'annulation : « Cette demande a expiré ».
        $this->asUser($offer->user)->postJson("/api/v1/bookings/{$expired->getKey()}/answer", ['answer' => 'accept'])
            ->assertForbidden()->assertJsonPath('message', 'Cette réservation a expiré : sa date est passée.');
        $this->asUser($expired->user)->postJson("/api/v1/bookings/{$expired->getKey()}/cancel")->assertForbidden();

        // La pastille dans « Mes réservations » ; plus dans le filtre « En attente ».
        $items = collect($this->asUser($expired->user)->getJson('/api/v1/lists/offer.bookings?filter[period]=past')->json('data.items'))->keyBy('id');
        $this->assertSame('Expirée', $items[(string) $expired->getKey()]['tag']['label']);
        $this->assertSame([], $this->asUser($expired->user)->getJson('/api/v1/lists/offer.bookings?filter[status][]=pending')->json('data.items'));
        $this->assertSame('Terminée', collect($this->asUser($completed->user)->getJson('/api/v1/lists/offer.bookings?filter[period]=past')->json('data.items'))->first()['tag']['label']);

        // Le compteur des demandes en attente de « Mes logements » ne la compte plus.
        $card = collect($this->asUser($offer->user)->getJson('/api/v1/lists/offer.mine')->json('data.items'))->firstWhere('id', (string) $offer->getKey());
        $this->assertStringStartsWith('1 ', $card['counter']['label']);
    }

    public function test_accepting_a_visit_can_accept_the_other_visits_of_that_day(): void
    {
        // Décision 2026-11-22-accepter-autres-visites.
        $offer = $this->home(false);
        $visit = fn (int $day) => Booking::factory()->for($offer)->for($this->member())->create(['type' => 'visit', 'check_in' => today()->addDays($day), 'check_out' => null, 'guests' => null]);
        [$chosen, $second, $third, $other] = [$visit(5), $visit(5), $visit(5), $visit(6)];
        $form = fn (Booking $booking): array => $this->asUser($offer->user)->getJson('/api/v1/forms/offer.booking.accept?record='.$booking->getKey())->assertOk()->json('data');

        // L'avertissement sous le titre, et la case, décochée.
        $data = $form($chosen);
        // L'avertissement en note de la case, plus en note du formulaire (décision 2026-11-22-accepter-visites-note-case) :
        // elle dit la consigne de paiement (contrat 2026-12-22-suspension-et-reservations).
        $this->assertSame("Ne demandez aucun paiement avant l'arrivée. Tout paiement entre membres est à vos risques et n'engage pas ".config('app.name').'.', $data['notice']);
        // Barre du haut : « Accepter la demande » ; titre : le membre et la date ; sous-titre : le logement ; pas de
        // description ; centrés (décision 2026-11-22-formulaire-titre-navigation).
        // Le membre dans la barre ; la demande en titre, les dates dessous (décision 2026-12-07-panneau-membre-titre-type).
        // « Accepter la visite / le séjour » dans la barre, le client en tête (décision 2026-12-10-accepter-visite-titre).
        // Puis « Visite » ou « Séjour » (décision 2026-12-17-accepter-refuser-titre-type-offre).
        $this->assertSame($chosen->type->value === 'visit' ? 'Visite' : 'Séjour', $data['navigation_title']);
        $this->assertSame([(string) $chosen->user->display_name, null, 'Accepter '.($chosen->type->value === 'visit' ? 'la visite' : 'le séjour')], [$data['avatar']['name'], $data['title'], $data['submit']['label']]);
        $this->assertStringContainsString($chosen->period('fr'), (string) $data['subtitle']);
        $this->assertNull($data['description']);
        // La note à gauche, comme les champs (demande du 2026-12-22).
        $this->assertSame('start', $data['title_align']);
        // Les autres visites du jour, comme les conflits : une liste, toutes sélectionnées, les sélectionnées acceptées aussi
        // (décision 2026-12-08-visites-a-cocher).
        $box = collect($data['fields'])->firstWhere('name', 'other_visits');
        $this->assertSame(['checkbox_group', '2 autres réservations de visite le même jour', 'Les réservations sélectionnées seront aussi acceptées.'], [$box['type'], $box['label'], $box['help']]);
        $this->assertNull($box['notice'] ?? null);
        // Celle des visites reste grise (décision 2026-12-08-aide-en-rouge).
        $this->assertArrayNotHasKey('help_tone', $box);
        // Avant le message, qui part aussi à ces visites (décision 2026-12-08-ordre-champs-accepter).
        $this->assertSame(['answer', 'read', 'other_visits', 'acceptance_message'], array_column($data['fields'], 'name'));
        $this->assertEqualsCanonicalizing([(string) $second->getKey(), (string) $third->getKey()], $box['default']);
        // Seule ce jour-là : pas de liste.
        $this->assertNull(collect($form($other)['fields'])->firstWhere('name', 'other_visits'));

        // Sans cocher : les autres restent en attente.
        $this->asUser($offer->user)->postJson("/api/v1/bookings/{$second->getKey()}/answer", ['answer' => 'accept'])->assertNoContent();
        $this->assertSame([BookingStatusEnum::ACCEPTED, BookingStatusEnum::PENDING, BookingStatusEnum::PENDING], [$second->refresh()->status, $chosen->refresh()->status, $third->refresh()->status]);

        // Sélectionnée : acceptée aussi, avec le même message, notifiée ; pas celle d'un autre jour.
        $this->asUser($offer->user)->postJson("/api/v1/bookings/{$chosen->getKey()}/answer", ['answer' => 'accept', 'acceptance_message' => 'À bientôt !', 'other_visits' => [(string) $third->getKey()]])->assertNoContent();
        $this->assertSame([BookingStatusEnum::ACCEPTED, BookingStatusEnum::ACCEPTED, BookingStatusEnum::PENDING], [$chosen->refresh()->status, $third->refresh()->status, $other->refresh()->status]);
        $this->assertSame('À bientôt !', $third->acceptance_message);
        Notification::assertSentTo($third->user, BookingRequestAccepted::class);
    }
}
