<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Http\Resources\BookingResource;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Tests\TestCase;

/**
 * Les réductions à la semaine et au mois (décision
 * 2026-12-11-reductions-semaine-mois) : saisis depuis la page de l'offre, appliqués au total d'un séjour, montrés dans
 * « Réserver » et sur la page de la réservation.
 */
class OfferPricingTest extends TestCase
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
        $user = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now(), 'identified_at' => now()]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    private function home(User $owner, array $details = []): Offer
    {
        return Offer::factory()->for($owner, 'user')->create([
            'status' => 'published', 'price' => '10000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', ...$details],
        ]);
    }

    private function book(Offer $offer, int $in, int $out): Booking
    {
        $this->asUser($this->member())->postJson("/api/v1/offers/{$offer->getKey()}/bookings", [
            'check_in' => today()->addDays($in)->toDateString(), 'check_out' => today()->addDays($out)->toDateString(), 'guests' => '1', 'message' => 'Bonjour !',
        ])->assertNoContent();

        return Booking::query()->latest('id')->firstOrFail();
    }

    public function test_a_stay_is_priced_per_day_with_its_discount(): void
    {
        // Le prix de l'offre chaque jour, plus de prix par période (décision 2026-12-12-retrait-prix-par-periode).
        $offer = $this->home($this->member(), ['weekly_discount' => 10, 'monthly_discount' => 20]);

        // 3 jours : 30 000, sans réduction.
        $short = $this->book($offer, 9, 12);
        $this->assertSame(['30000.00', null], [$short->total, $short->discount]);

        // 7 jours (20 à 26) : 70 000, 10 % de moins.
        $week = $this->book($offer, 20, 27);
        $this->assertSame(['63000.00', '7000.00'], [$week->total, $week->discount]);
        app()->setLocale('fr');
        $lines = collect((new BookingResource($week))->resolve(request())['lines'])->keyBy('key');
        $this->assertSame('−7 000 FCFA', str_replace(["\u{a0}", "\u{202f}"], ' ', (string) $lines['discount']['value']));

        // 28 jours : 20 %.
        $month = $this->book($offer, 30, 58);
        $this->assertSame(['224000.00', '56000.00'], [$month->total, $month->discount]);

        // « Réserver » le dit sous le départ.
        $fields = collect($this->asUser($this->member())->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->json('data.fields'))->keyBy('name');
        $this->assertStringEndsWith('Réduction : 10 % dès 7 jours, 20 % dès 28 jours.', str_replace(["\u{a0}", "\u{202f}"], ' ', (string) $fields['check_out']['help']));
    }
}
