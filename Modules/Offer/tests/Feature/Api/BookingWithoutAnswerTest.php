<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Notifications\BookingAnswerReminder;
use Modules\Offer\Notifications\BookingExpired;
use Modules\Offer\Services\BookingService;
use Modules\Offer\Services\MemberProfile;
use Tests\TestCase;

/**
 * Une demande sans réponse : en attente jusqu'à sa date, sans délai (décision 2026-12-23-sans-delai-de-reponse), un
 * rappel à l'annonceur après 72 heures, puis expirée ; et ce que l'hôte voit de sa journée et de son client.
 */
class BookingWithoutAnswerTest extends TestCase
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

    private function request(User $guest, int $in = 10): Booking
    {
        $offer = Offer::factory()->for($this->member(), 'user')->create([
            'status' => 'published', 'price' => '45000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished'],
        ]);

        return app(BookingService::class)->request($guest, $offer, [
            'check_in' => today()->addDays($in)->toDateString(), 'check_out' => today()->addDays($in + 2)->toDateString(), 'guests' => 1, 'message' => 'Bonjour !',
        ]);
    }

    public function test_a_request_waits_until_its_date_then_expires_without_an_answer(): void
    {
        $guest = $this->member();
        $booking = $this->request($guest);
        $owner = $booking->offer->user;

        // Sur sa carte de « Réservations reçues » : « En attente », sans temps restant.
        $card = $this->asUser($owner)->getJson('/api/v1/lists/offer.bookings.received')->assertOk()->json('data.items.0');
        $this->assertSame([['En attente', 'warning', true]], array_map(fn (array $counter): array => [$counter['label'], $counter['tone'] ?? null, $counter['at_bottom'] ?? false], $card['counters']));

        // Deux jours plus tard : pareil, l'hôte peut encore répondre.
        $this->travel(49)->hours();
        $booking->refresh();
        $this->assertFalse($booking->isExpired());
        $this->assertTrue($booking->isAwaitingAnswer());
        $card = $this->asUser($owner)->getJson('/api/v1/lists/offer.bookings.received')->json('data.items.0');
        $this->assertSame([['En attente', 'warning', true]], array_map(fn (array $counter): array => [$counter['label'], $counter['tone'] ?? null, $counter['at_bottom'] ?? false], $card['counters']));

        // Sa date passée sans réponse : expirée, sans réponse possible, avec un message qui le dit.
        $this->travel(9)->days();
        $booking->refresh();
        $this->assertTrue($booking->isExpired());
        $this->assertFalse($booking->isAwaitingAnswer());
        $this->assertSame(['label' => 'Expirée', 'tone' => 'neutral'], $booking->statusTag());
        $this->asUser($owner)->postJson("/api/v1/bookings/{$booking->getKey()}/answer", ['answer' => 'accept'])
            ->assertForbidden()->assertJsonPath('message', 'Cette réservation a expiré : sa date est passée.');
        // Rangée par sa date (décision 2026-12-10-periodes-par-date) : toujours dans « À venir », « Expirée », sans délai.
        $card = $this->asUser($owner)->getJson('/api/v1/lists/offer.bookings.received')->json('data.items.0');
        $this->assertSame((string) $booking->getKey(), $card['id']);
        // Le statut en pastille en bas, plus au bout des dates (décision 2026-12-12-statut-en-pastille-hote).
        $this->assertStringNotContainsString('Expirée', (string) $card['subtitle']);
        $this->assertSame([['Expirée', 'neutral', true]], array_map(fn (array $counter): array => [$counter['label'], $counter['tone'] ?? null, $counter['at_bottom'] ?? false], $card['counters']));
        // La tâche d'expiration l'enregistre.
        $this->artisan('booking:expire')->assertSuccessful();
        $this->assertSame(BookingStatusEnum::EXPIRED, $booking->refresh()->status);
        // Le membre et l'hôte sont prévenus, une fois (décision 2026-12-12-avertir-expiration).
        Notification::assertSentToTimes($guest, BookingExpired::class, 1);
        Notification::assertSentTo($owner, BookingExpired::class, fn (BookingExpired $notice): bool => $notice->host);
        $this->artisan('booking:expire')->assertSuccessful();
        Notification::assertSentToTimes($guest, BookingExpired::class, 1);
        app()->setLocale('fr');
        $this->assertStringStartsWith("L'annonceur n'a pas répondu à temps à votre réservation de séjour pour « ", (new BookingExpired($booking))->toMail($guest)->introLines[0]);
        $this->assertStringStartsWith('Vous n\'avez pas répondu à temps à la réservation de séjour de ', (new BookingExpired($booking, host: true))->toMail($owner)->introLines[0]);
    }

    public function test_the_host_is_reminded_once_72_hours_after_the_request(): void
    {
        $booking = $this->request($this->member());
        $owner = $booking->offer->user;

        $this->travel(71)->hours();
        $this->artisan('booking:remind-answer')->assertSuccessful();
        Notification::assertNotSentTo($owner, BookingAnswerReminder::class);

        $this->travel(1)->hours();
        $this->artisan('booking:remind-answer')->assertSuccessful();
        $this->artisan('booking:remind-answer')->assertSuccessful();
        Notification::assertSentToTimes($owner, BookingAnswerReminder::class, 1);
        Notification::assertNotSentTo($booking->user, BookingAnswerReminder::class);

        app()->setLocale('fr');
        $notice = new BookingAnswerReminder($booking->refresh());
        foreach ([$notice->toMail($owner)->introLines[0], $notice->toSms($owner)] as $text) {
            $this->assertStringContainsString('attend toujours votre réponse', $text);
        }
    }

    public function test_the_team_sets_when_the_host_is_reminded(): void
    {
        Setting::current()->update(['answer_reminder_hours' => 24]);
        $booking = $this->request($this->member());

        $this->travel(23)->hours();
        $this->artisan('booking:remind-answer')->assertSuccessful();
        Notification::assertNotSentTo($booking->offer->user, BookingAnswerReminder::class);

        $this->travel(1)->hours();
        $this->artisan('booking:remind-answer')->assertSuccessful();
        Notification::assertSentToTimes($booking->offer->user, BookingAnswerReminder::class, 1);
    }

    public function test_a_past_or_answered_booking_is_never_reminded(): void
    {
        // Dans deux jours : sa date est passée avant les 72 heures.
        $past = $this->request($this->member(), 2);
        $answered = $this->request($this->member());
        app(BookingService::class)->answer($answered, true);

        $this->travel(73)->hours();
        $this->artisan('booking:remind-answer')->assertSuccessful();
        Notification::assertNotSentTo($past->offer->user, BookingAnswerReminder::class);
        Notification::assertNotSentTo($answered->offer->user, BookingAnswerReminder::class);
    }

    public function test_the_host_opens_on_today_and_sees_the_day(): void
    {
        // Décisions 2026-12-10-periode-aujourd-hui et 2026-12-10-vue-aujourd-hui-hote.
        $pending = $this->request($this->member());
        $owner = $pending->offer->user;
        $list = fn (string $query = ''): array => $this->asUser($owner)->getJson('/api/v1/lists/offer.bookings.received'.$query)->assertOk()->json('data');

        // Rien aujourd'hui : « Aujourd'hui » · « À venir » · « Passées », ouverte sur « À venir » ; plus de « À répondre ».
        $period = collect($list()['filters'])->firstWhere('name', 'period');
        $this->assertSame(['upcoming', ["Aujourd'hui", 'À venir', 'Passées']], [$period['default'], array_column($period['options'], 'label')]);
        $this->assertSame([(string) $pending->getKey()], array_column($list()['items'], 'id'));

        // Une arrivée aujourd'hui, un séjour en cours et un départ, acceptés : ouverte sur « Aujourd'hui », eux seuls ; le
        // résumé du jour sous le titre.
        $make = fn (int $in, int $out): Booking => Booking::factory()->for($pending->offer)->for($this->member())->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays($in), 'check_out' => today()->addDays($out)]);
        $today = collect([$make(0, 2), $make(-1, 3), $make(-3, 0)])->map(fn (Booking $booking): string => (string) $booking->getKey())->sort()->values()->all();
        $this->assertSame('today', collect($list()['filters'])->firstWhere('name', 'period')['default']);
        $this->assertSame($today, collect($list()['items'])->pluck('id')->sort()->values()->all());
        // Le titre selon la période ; le résumé du jour sous « Aujourd'hui » seulement (décision 2026-12-11-titres-par-periode).
        $this->assertSame(["3 réservations aujourd'hui", '1 arrivée · 1 départ · 1 en cours'], [$list()['heading']['title'], $list()['heading']['subtitle']]);
        // Une visite aujourd'hui : comptée à part, pas comme une arrivée (décision 2026-12-11-resume-avec-visites).
        Booking::factory()->for($pending->offer)->for($this->member())->visit()->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()]);
        $this->assertSame('1 arrivée · 1 départ · 1 en cours · 1 visite', $list()['heading']['subtitle']);
        // « À venir » : celles qui commencent après aujourd'hui.
        $upcoming = $list('?filter[period]=upcoming');
        $this->assertSame([(string) $pending->getKey()], array_column($upcoming['items'], 'id'));

        $this->assertSame(['1 réservation à venir', null], [$upcoming['heading']['title'], $upcoming['heading']['subtitle']]);

        // « Réservations » de la page d'une offre : la même présentation, d'après cette offre seule (décision
        // 2026-12-11-reservations-d-une-offre-comme-la-liste).
        $mine = $list('?filter[offer]='.$pending->offer_id);
        $this->assertSame('today', collect($mine['filters'])->firstWhere('name', 'period')['default']);
        $this->assertSame(["4 réservations aujourd'hui", '1 arrivée · 1 départ · 1 en cours · 1 visite'], [$mine['heading']['title'], $mine['heading']['subtitle']]);
        // Une autre de ses offres, rien aujourd'hui : ouverte sur « À venir », même si ses autres offres ont du monde.
        $quiet = Offer::factory()->for($owner, 'user')->create(['status' => 'published', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        Booking::factory()->for($quiet)->for($this->member())->create(['check_in' => today()->addDays(5), 'check_out' => today()->addDays(7)]);
        $other = $list('?filter[offer]='.$quiet->getKey());
        $this->assertSame('upcoming', collect($other['filters'])->firstWhere('name', 'period')['default']);
        $this->assertSame(['1 réservation à venir', null], [$other['heading']['title'], $other['heading']['subtitle']]);
    }

    public function test_the_client_summary_gives_the_rating_and_identified(): void
    {
        // Décision 2026-12-10-repondre-profil-client : la note comme voyageur, « Identifié », l'ancienneté.
        $guest = $this->member();
        $guest->forceFill(['identified_at' => now()])->save();
        $stay = $this->request($guest);
        $stay->forceFill(['status' => BookingStatusEnum::COMPLETED])->save();
        GuestReview::query()->create(['booking_id' => $stay->getKey(), 'user_id' => $stay->offer->user_id, 'rating' => 4.5, 'comment' => 'Soigneux.']);
        // Lisible une fois l'avis du membre donné (décision 2026-12-12-noter-le-client-en-premier).
        OfferReview::query()->create(['booking_id' => $stay->getKey(), 'user_id' => $guest->getKey(), 'rating' => 4, 'comment' => 'Bien.']);

        $summary = app(MemberProfile::class)->summary($guest->refresh(), 'fr');
        $this->assertSame('Note 4,5 (1) · Identifié · Membre depuis '.$guest->created_at->copy()->locale('fr')->isoFormat('MMM YYYY'), $summary);
    }
}
