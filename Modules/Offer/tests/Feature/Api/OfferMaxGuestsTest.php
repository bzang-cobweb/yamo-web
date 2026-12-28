<?php

namespace Modules\Offer\Tests\Feature\Api;

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Filament\Resources\OfferResource\Pages\EditOffer;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Le maximum de voyageurs d'une location meublée (contrat 2026-12-28-maximum-de-voyageurs).
 */
class OfferMaxGuestsTest extends TestCase
{
    use RefreshDatabase;

    private const TOO_MANY = 'Ce logement accueille 4 voyageurs au maximum.';

    protected function setUp(): void
    {
        parent::setUp();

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

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    /** @param  array<string, mixed>  $details */
    private function home(array $details = [], ?User $owner = null): Offer
    {
        return Offer::factory()->for($owner ?? $this->member(), 'user')->create([
            'status' => 'published', 'price' => '25000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', 'bedrooms' => 0, ...$details],
        ]);
    }

    /** @return array<string, string> */
    private function stay(int $guests): array
    {
        return ['type' => 'stay', 'check_in' => today()->addDays(5)->toDateString(), 'check_out' => today()->addDays(8)->toDateString(), 'guests' => (string) $guests, 'message' => 'Bonjour !'];
    }

    /** @return array<string, mixed> */
    private function field(User $user, string $form, string $name, int $record): array
    {
        return (array) collect($this->asUser($user)->getJson("/api/v1/forms/{$form}?record={$record}")->assertOk()->json('data.fields'))->firstWhere('name', $name);
    }

    /** @return array<string, string> */
    private function facts(Offer $offer): array
    {
        return collect(collect($this->asUser($this->member())->getJson("/api/v1/offers/{$offer->getKey()}")->assertOk()->json('data.sections'))->firstWhere('key', 'facts')['rows'])->pluck('value', 'label')->all();
    }

    public function test_the_owner_may_say_it_for_a_furnished_home_only(): void
    {
        $owner = $this->member();
        $offer = $this->home(owner: $owner);

        $field = $this->field($owner, 'offer.offer', 'max_guests', $offer->getKey());
        $this->assertSame(['Voyageurs maximum', 'Enfants compris.', false, null], [$field['label'], $field['help'], $field['required'], $field['default'] ?? null]);
        $this->assertSame(['rental_type', ['furnished']], [$field['visible_when']['field'], $field['visible_when']['values']]);

        // L'étape « Caractéristiques », avec ou sans maximum, dans les bornes.
        $step = fn (?string $max, string $rental = 'furnished') => $this->asUser($owner)->postJson('/api/v1/forms/offer.offer/steps/2', ['property_type' => 'studio', 'rental_type' => $rental, 'bedrooms' => '0', 'max_guests' => $max]);
        foreach ([null, '1', '20'] as $max) {
            $step($max)->assertNoContent();
        }
        foreach (['0', '21', 'deux'] as $max) {
            $step($max)->assertUnprocessable()->assertJsonValidationErrors('max_guests');
        }
        // Une autre location n'a pas ce champ : ce qui arrive quand même n'est ni vérifié ni gardé.
        $step('99', 'long_term')->assertNoContent();
    }

    public function test_the_back_office_has_the_same_field_and_bounds(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(RoleEnum::SUPER_ADMIN->value, 'web')));
        Filament::setCurrentPanel('admin');
        $offer = Offer::factory()->at(Address::factory()->create())->create(['status' => 'published', 'price' => '25000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', 'bedrooms' => 0]]);
        $edit = fn (?int $max) => Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->fillForm(['details.max_guests' => $max])->call('save');
        foreach ([0, 21] as $max) {
            $edit($max)->assertHasFormErrors(['details.max_guests']);
        }
        $edit(4)->assertHasNoFormErrors();
        $this->assertSame(4, (int) $offer->fresh()->detail('max_guests'));
        Livewire::test(EditOffer::class, ['record' => $this->home(['rental_type' => 'long_term'])->getKey()])->assertFormFieldIsHidden('details.max_guests');
    }

    public function test_the_guest_reads_it_and_cannot_go_beyond(): void
    {
        $offer = $this->home(['max_guests' => 4]);
        $guest = $this->member();
        $this->assertSame('4', (string) $this->facts($offer)['Voyageurs maximum']);
        $this->assertSame('4 au maximum, enfants compris.', $this->field($guest, 'offer.booking', 'guests', $offer->getKey())['help']);

        $step = '/api/v1/forms/offer.booking/steps/1?record='.$offer->getKey();
        $url = "/api/v1/offers/{$offer->getKey()}/bookings";
        $this->asUser($guest)->postJson($step, $this->stay(5))->assertUnprocessable()->assertJsonPath('errors.guests', [self::TOO_MANY]);
        $this->asUser($guest)->postJson($url, $this->stay(5))->assertUnprocessable()->assertJsonPath('errors.guests', [self::TOO_MANY]);
        $this->assertSame(0, Booking::query()->count());
        $this->asUser($guest)->postJson($step, $this->stay(4))->assertOk();
        $this->asUser($guest)->postJson($url, $this->stay(4))->assertNoContent();
        $this->assertSame(4, Booking::query()->sole()->guests);

        // Une visite ne compte personne.
        $this->asUser($this->member())->postJson($url, ['type' => 'visit', 'visit_date' => today()->addDays(3)->toDateString(), 'message' => 'Bonjour !'])->assertNoContent();
    }

    public function test_without_it_nothing_is_said_and_the_limit_stays_twenty(): void
    {
        $offer = $this->home();
        $guest = $this->member();
        $this->assertArrayNotHasKey('Voyageurs maximum', $this->facts($offer));
        $this->assertNull($this->field($guest, 'offer.booking', 'guests', $offer->getKey())['help'] ?? null);
        $url = "/api/v1/offers/{$offer->getKey()}/bookings";
        $this->asUser($guest)->postJson($url, $this->stay(21))->assertUnprocessable()->assertJsonValidationErrors('guests');
        $this->asUser($guest)->postJson($url, $this->stay(20))->assertNoContent();
    }

    public function test_a_sent_booking_keeps_the_maximum_of_its_sending(): void
    {
        $offer = $this->home(['max_guests' => 4]);
        $guest = $this->member();
        $this->asUser($guest)->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->stay(4))->assertNoContent();
        $booking = Booking::query()->sole();
        $offer->update(['details' => [...$offer->details, 'max_guests' => 2]]);

        $this->assertSame('4 au maximum, enfants compris.', $this->field($guest, 'offer.booking.edit', 'guests', $booking->getKey())['help']);
        $later = [...$this->stay(4), 'check_out' => today()->addDays(9)->toDateString()];
        $this->asUser($guest)->putJson("/api/v1/bookings/{$booking->getKey()}", $later)->assertNoContent();
        $this->assertSame([4, today()->addDays(9)->toDateString()], [$booking->fresh()->guests, $booking->fresh()->check_out->toDateString()]);
        $this->asUser($guest)->putJson("/api/v1/bookings/{$booking->getKey()}", $this->stay(5))->assertUnprocessable()->assertJsonPath('errors.guests', [self::TOO_MANY]);
        // Une nouvelle réservation suit le nouveau maximum.
        $this->asUser($this->member())->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->stay(3))->assertUnprocessable()->assertJsonPath('errors.guests', ['Ce logement accueille 2 voyageurs au maximum.']);
    }

    /** @return array<string, array{string, string, string}> */
    public static function languages(): array
    {
        return [
            'français, un seul' => ['fr', '1 au maximum, enfants compris.', 'Ce logement accueille 1 voyageur au maximum.'],
            'anglais' => ['en', '1 at most, including children.', 'This place hosts 1 guest at most.'],
            'allemand' => ['de', 'Höchstens 1, Kinder eingeschlossen.', 'Diese Unterkunft bietet Platz für höchstens 1 Gast.'],
        ];
    }

    #[DataProvider('languages')]
    public function test_it_is_written_in_the_language_of_the_member(string $locale, string $help, string $error): void
    {
        config(['app.supported_locales' => ['fr', 'en', 'de']]);
        $offer = $this->home(['max_guests' => 1]);
        $guest = $this->member($locale);
        $this->assertSame($help, $this->field($guest, 'offer.booking', 'guests', $offer->getKey())['help']);
        $this->asUser($guest)->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->stay(2))->assertUnprocessable()->assertJsonPath('errors.guests', [$error]);
    }
}
