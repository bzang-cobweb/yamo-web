<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Http\Resources\BookingResource;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Le total d'un séjour, à la seconde étape de « Réserver » et de « Modifier » (contrat 2026-12-28-total-avant-envoi). */
class BookingTotalStepTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 10:00:00');
        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
    }

    private function member(string $locale = 'fr'): User
    {
        $user = User::factory()->create(['locale' => $locale, 'email_verified_at' => now(), 'identified_at' => now()]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function asUser(User $user, string $locale = 'fr'): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => $locale, 'X-Country' => 'CM']);
    }

    /** @param  array<string, mixed>  $details */
    private function home(array $details = [], string $rental = 'furnished'): Offer
    {
        return Offer::factory()->for($this->member(), 'user')->create([
            'status' => 'published', 'price' => '25000', 'details' => ['property_type' => 'studio', 'rental_type' => $rental, ...$details],
        ]);
    }

    /** @return array<string, string> */
    private function values(int $days = 7, int $in = 7): array
    {
        return ['type' => 'stay', 'check_in' => today()->addDays($in)->toDateString(), 'check_out' => today()->addDays($in + $days)->toDateString(), 'guests' => '2', 'message' => 'Bonjour !'];
    }

    /** @param  array<string, mixed>  $values */
    private function step(User $user, Offer $offer, array $values, string $locale = 'fr'): TestResponse
    {
        return $this->asUser($user, $locale)->postJson('/api/v1/forms/offer.booking/steps/1?record='.$offer->getKey(), $values);
    }

    private function plain(string $text): string
    {
        return str_replace(["\u{a0}", "\u{202f}"], ' ', $text);
    }

    /** @return list<string> */
    private function lines(TestResponse $response): array
    {
        return array_map(fn (array $line): string => $this->plain($line['label'].' = '.$line['value']), $response->assertOk()->json('data.summary.lines'));
    }

    public function test_a_stay_reads_its_total_before_sending(): void
    {
        $offer = $this->home(['weekly_discount' => 10, 'deposit' => 100000, 'check_in_from' => '14:00', 'check_out_until' => '10:00']);
        $form = $this->asUser($this->member())->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->assertOk();
        // Tous les champs à la première étape, rien à saisir à la seconde ; une visite saute celle-ci.
        $this->assertSame(array_column($form->json('data.fields'), 'name'), $form->json('data.steps.0.fields'));
        $this->assertSame(['Récapitulatif', [], ['stay', '']], [$form->json('data.steps.1.title'), $form->json('data.steps.1.fields'), $form->json('data.steps.1.visible_when.0.values')]);
        $this->assertFalse($form->json('data.step_progress'));
        $this->assertSame('25 000 FCFA / jour · Caution : 100 000 FCFA. Réduction : 10 % dès 7 jours.', $this->plain((string) $form->json('data.fields.2.help')));

        $response = $this->step($this->member(), $offer, $this->values());
        $this->assertSame(['Voyageurs = 2', 'Arrivée = 4 janv. 2027 à partir de 14:00', 'Départ = 11 janv. 2027 au plus tard à 10:00', '7 jours × 25 000 FCFA = 175 000 FCFA', 'Réduction de 10 % = −17 500 FCFA', 'Caution = 100 000 FCFA', 'Total = 257 500 FCFA'], $this->lines($response));
        $this->assertSame([false, false, false, false, false, false, true], array_column($response->json('data.summary.lines'), 'strong'));
        // Lire n'enregistre rien.
        $this->assertSame(0, Booking::query()->count());
    }

    /** @return array<string, array{0: array<string, int>, 1: int, 2: int}> */
    public static function stays(): array
    {
        return [
            'sans réduction ni caution' => [[], 1, 5],
            'sans réduction, avec caution' => [['weekly_discount' => 10, 'deposit' => 50000], 6, 6],
            'à la semaine' => [['weekly_discount' => 15, 'monthly_discount' => 30], 7, 6],
            'au mois, avec caution' => [['weekly_discount' => 10, 'monthly_discount' => 33, 'deposit' => 75000], 29, 7],
        ];
    }

    /** @param  array<string, int>  $details */
    #[DataProvider('stays')]
    public function test_it_is_the_total_of_the_booking_once_sent(array $details, int $days, int $lines): void
    {
        $offer = $this->home($details);
        $guest = $this->member();
        $read = $this->step($guest, $offer, $this->values($days))->json('data.summary.lines');
        $this->assertCount($lines, $read);

        $this->asUser($guest)->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->values($days))->assertNoContent();
        app()->setLocale('fr');
        $page = collect((new BookingResource(Booking::query()->sole()))->resolve(request())['lines'])->keyBy('key');
        $this->assertSame($page['total']['value'], last($read)['value']);
    }

    /** Le délai d'annulation déjà passé pour ces dates : dit avant l'envoi (décision 2027-01-01-ne-plus-pouvoir-annuler-dit-avant). */
    public function test_it_says_when_the_stay_can_no_longer_be_cancelled_once_accepted(): void
    {
        $offer = $this->home(['cancel_days' => 7]);
        $guest = $this->member();
        $text = fn (int $in, ?Offer $of = null): ?string => $this->step($guest, $of ?? $offer, $this->values(2, $in))->assertOk()->json('data.summary.text');
        $warning = "Votre arrivée est dans moins de 7 jours : une fois la réservation acceptée, vous ne pourrez plus l'annuler.";
        $this->assertSame([$warning, $warning, null, null], [$text(1), $text(6), $text(7), $text(8)]);
        config(['app.supported_locales' => ['fr', 'en', 'de']]);
        foreach (['en' => 'less than 7 days', 'de' => 'weniger als 7 Tagen'] as $locale => $words) {
            $this->assertStringContainsString($words, (string) $this->step($this->member($locale), $offer, $this->values(2, 3), $locale)->json('data.summary.text'));
        }
        // À 1 jour, la règle par défaut, on réserve toujours à temps.
        $this->assertNull($text(1, $this->home()));

        // Ce qui est dit est ce qui arrive : acceptée, elle ne s'annule plus ; à temps, si.
        foreach ([6 => false, 7 => true] as $in => $cancellable) {
            $booking = Booking::factory()->for($offer)->for($guest)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays($in), 'check_out' => today()->addDays($in + 2)])->refresh();
            $this->assertSame($cancellable, $booking->isCancellable());
            $booking->forceDelete();
        }
    }

    /** En modifiant, la règle gardée à l'envoi, même si l'annonce a changé depuis. */
    public function test_an_edited_request_says_it_by_its_own_rule(): void
    {
        $offer = $this->home(['cancel_days' => 7]);
        $guest = $this->member();
        $this->asUser($guest)->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->values(2, 10))->assertNoContent();
        $offer->update(['details' => [...$offer->details, 'cancel_days' => 1]]);
        $booking = Booking::query()->sole();
        $text = fn (int $in): ?string => $this->asUser($guest)->postJson('/api/v1/forms/offer.booking.edit/steps/1?record='.$booking->getKey(), $this->values(2, $in))->assertOk()->json('data.summary.text');
        $this->assertStringContainsString('moins de 7 jours', (string) $text(3));
        $this->assertNull($text(9));
    }

    public function test_it_is_written_in_the_language_of_the_member(): void
    {
        config(['app.supported_locales' => ['fr', 'en', 'de']]);
        $offer = $this->home(['weekly_discount' => 10, 'deposit' => 100000]);
        $en = $this->step($this->member('en'), $offer, $this->values(), 'en');
        $de = $this->step($this->member('de'), $offer, $this->values(), 'de');
        $labels = fn (TestResponse $response): array => array_map(fn (string $label): string => explode(' × ', $label)[0], array_column($response->json('data.summary.lines'), 'label'));
        $this->assertSame(['Guests', 'Arrival', 'Departure', '7 days', '10% discount', 'Deposit', 'Total'], $labels($en));
        $this->assertSame(['Gäste', 'Anreise', 'Abreise', '7 Tage', '10 % Rabatt', 'Kaution', 'Gesamt'], $labels($de));
        foreach (['en' => 'Summary', 'de' => 'Zusammenfassung'] as $locale => $title) {
            $this->asUser($this->member($locale), $locale)->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->assertJsonPath('data.steps.1.title', $title);
        }
    }

    public function test_dates_that_cannot_be_booked_stop_at_the_first_step(): void
    {
        $offer = $this->home(['min_days' => 3]);
        $guest = $this->member();
        Booking::factory()->for($offer)->for($this->member())->create(['type' => 'stay', 'status' => BookingStatusEnum::ACCEPTED, 'check_in' => today()->addDays(20), 'check_out' => today()->addDays(25)]);
        $offer->blockedDates()->create(['date' => today()->addDays(40)->toDateString()]);
        $taken = "Ces dates ne sont pas disponibles : choisissez d'autres jours.";

        $this->step($guest, $offer, $this->values(5, 18))->assertUnprocessable()->assertJsonPath('errors.check_in.0', $taken);
        $this->step($guest, $offer, $this->values(5, 38))->assertUnprocessable()->assertJsonPath('errors.check_in.0', $taken);
        $this->step($guest, $offer, $this->values(2))->assertUnprocessable()->assertJsonValidationErrors('check_out');
        $this->step($guest, $offer, $this->values(-2))->assertUnprocessable()->assertJsonValidationErrors('check_out');
        // On arrive le jour où l'autre part.
        $this->step($guest, $offer, $this->values(5, 25))->assertOk();
    }

    public function test_a_changed_booking_keeps_the_price_and_deposit_of_its_sending(): void
    {
        $offer = $this->home(['deposit' => 100000]);
        $guest = $this->member();
        $this->asUser($guest)->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->values(3))->assertNoContent();
        $booking = Booking::query()->sole();
        $offer->update(['price' => '40000', 'details' => [...$offer->details, 'deposit' => 500000]]);

        $form = $this->asUser($guest)->getJson('/api/v1/forms/offer.booking.edit?record='.$booking->getKey())->assertOk();
        $this->assertSame('25 000 FCFA / jour · Caution : 100 000 FCFA.', $this->plain((string) collect($form->json('data.fields'))->firstWhere('name', 'check_out')['help']));
        $this->assertSame([array_column($form->json('data.fields'), 'name'), []], array_column($form->json('data.steps'), 'fields'));

        // Ses propres dates ne la gênent pas.
        $values = $this->values(4);
        $read = $this->asUser($guest)->postJson('/api/v1/forms/offer.booking.edit/steps/1?record='.$booking->getKey(), $values);
        $this->assertSame(['Voyageurs = 2', 'Arrivée = 4 janv. 2027', 'Départ = 8 janv. 2027', '4 jours × 25 000 FCFA = 100 000 FCFA', 'Caution = 100 000 FCFA', 'Total = 200 000 FCFA'], $this->lines($read));
        $this->asUser($guest)->putJson('/api/v1/bookings/'.$booking->getKey(), $values)->assertNoContent();
        $this->assertSame('100000.00', $booking->fresh()->total);
    }

    public function test_a_visit_has_one_step(): void
    {
        $guest = $this->member();
        $monthly = $this->home([], 'long_term');
        $this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$monthly->getKey())->assertOk()->assertJsonPath('data.steps', []);
        $furnished = $this->home();
        $visit = ['type' => 'visit', 'visit_date' => today()->addDays(3)->toDateString(), 'message' => 'Bonjour !'];
        $this->step($guest, $furnished, $visit)->assertNoContent();
        $this->asUser($guest)->postJson("/api/v1/offers/{$furnished->getKey()}/bookings", $visit)->assertNoContent();
        $booking = Booking::query()->sole();
        $this->asUser($guest)->getJson('/api/v1/forms/offer.booking.edit?record='.$booking->getKey())->assertOk()->assertJsonPath('data.steps', []);

        // Une annonce sans prix : rien à lire, un seul écran.
        $free = $this->home();
        $free->forceFill(['price' => null])->saveQuietly();
        $this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$free->getKey())->assertOk()->assertJsonPath('data.steps', []);
    }

    public function test_who_cannot_open_the_form_cannot_read_a_total(): void
    {
        $offer = $this->home();
        $this->postJson('/api/v1/forms/offer.booking/steps/1?record='.$offer->getKey(), $this->values())->assertUnauthorized();
        $hidden = $this->home();
        $hidden->forceFill(['status' => 'draft'])->saveQuietly();
        $guest = $this->member();
        $opening = $this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$hidden->getKey())->status();
        $this->assertContains($opening, [403, 404]);
        $this->step($guest, $hidden, $this->values())->assertStatus($opening);

        $this->asUser($guest)->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->values())->assertNoContent();
        $this->asUser($this->member())->postJson('/api/v1/forms/offer.booking.edit/steps/1?record='.Booking::query()->sole()->getKey(), $this->values())->assertNotFound();
    }
}
