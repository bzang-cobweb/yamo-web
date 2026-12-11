<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Tests\TestCase;

/**
 * La durée minimum d'un séjour et le délai de prévenance d'un meublé (décision 2026-12-11-duree-minimum-et-prevenance) :
 * saisis dans « Prix et disponibilité », rappelés et appliqués dans « Réserver », montrés sur la fiche. La règle
 * d'annulation de l'offre (décision 2026-12-11-regle-d-annulation-par-offre).
 */
class OfferStayRulesTest extends TestCase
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

    /** @return array<string, mixed> */
    private function stay(int $in, int $out): array
    {
        return ['check_in' => today()->addDays($in)->toDateString(), 'check_out' => today()->addDays($out)->toDateString(), 'guests' => '1', 'message' => 'Bonjour !'];
    }

    public function test_the_minimum_stay_and_the_notice_apply_to_a_booking(): void
    {
        $offer = Offer::factory()->for($this->member(), 'user')->create([
            'status' => 'published', 'price' => '45000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', 'min_days' => 3, 'notice_days' => 1],
        ]);
        $guest = $this->member();
        $url = "/api/v1/offers/{$offer->getKey()}/bookings";

        // « Réserver » : la première arrivée demain, le premier départ 3 jours après ; les deux règles rappelées.
        $fields = collect($this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->assertOk()->json('data.fields'))->keyBy('name');
        $this->assertSame("Réservez au moins 1 jour à l'avance.", $fields['check_in']['help']);
        $this->assertStringEndsWith('Séjour de 3 jours au moins.', $fields['check_out']['help']);

        // Trop tôt, trop court : refusé, avec la règle.
        $this->asUser($guest)->postJson($url, $this->stay(0, 5))->assertUnprocessable()->assertJsonPath('errors.check_in.0', "Réservez au moins 1 jour à l'avance.");
        $this->asUser($guest)->postJson($url, $this->stay(5, 7))->assertUnprocessable()->assertJsonPath('errors.check_out.0', 'Séjour de 3 jours au moins.');
        // Dans les règles : envoyée.
        $this->asUser($guest)->postJson($url, $this->stay(1, 4))->assertNoContent();

        // Sur la fiche : les deux, en jours.
        $facts = collect(collect($this->asUser($guest)->getJson("/api/v1/offers/{$offer->getKey()}")->assertOk()->json('data.sections'))->firstWhere('key', 'facts')['rows'])->pluck('value', 'label');
        $this->assertSame(['3 jours', '1 jour'], [$facts["Durée minimum d'un séjour"] ?? null, $facts['Délai de prévenance'] ?? null]);
    }

    public function test_without_rules_a_one_day_stay_tomorrow_is_fine(): void
    {
        $offer = Offer::factory()->for($this->member(), 'user')->create(['status' => 'published', 'price' => '45000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);

        $this->asUser($this->member())->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->stay(0, 1))->assertNoContent();
        $facts = collect(collect($this->asUser($this->member())->getJson("/api/v1/offers/{$offer->getKey()}")->json('data.sections'))->firstWhere('key', 'facts')['rows'])->pluck('value', 'label');
        $this->assertFalse($facts->has("Durée minimum d'un séjour") || $facts->has('Délai de prévenance'));
    }

    public function test_the_offer_cancellation_policy_sets_the_notice(): void
    {
        // Décision 2026-12-11-regle-d-annulation-par-offre : modérée, 5 jours ; sans règle, celle de l'application (48 h).
        $offer = Offer::factory()->for($this->member(), 'user')->create([
            'status' => 'published', 'price' => '45000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', 'cancellation' => 'moderate'],
        ]);
        $guest = $this->member();

        $this->assertSame("Vous pourrez l'annuler jusqu'à 5 jours avant l'arrivée ou la visite.", $this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->assertOk()->json('data.description'));
        $facts = collect(collect($this->asUser($guest)->getJson("/api/v1/offers/{$offer->getKey()}")->json('data.sections'))->firstWhere('key', 'facts')['rows'])->pluck('value', 'label');
        $this->assertSame("Modérée : jusqu'à 5 jours avant", $facts["Règle d'annulation"] ?? null);

        // Acceptée, l'arrivée dans 4 jours : trop tard pour une règle modérée, pas pour celle de l'application.
        $booking = Booking::factory()->for($offer)->for($guest)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(4), 'check_out' => today()->addDays(6)]);
        $this->assertTrue($booking->isTooLateToCancel());
        $this->asUser($guest)->postJson("/api/v1/bookings/{$booking->getKey()}/cancel")->assertForbidden()
            ->assertJsonPath('message', 'Une réservation acceptée ne peut plus être annulée à moins de 5 jours de l’arrivée.');
        $offer->forceFill(['details' => [...$offer->details, 'cancellation' => null]])->save();
        $this->assertFalse($booking->refresh()->isTooLateToCancel());
    }
}
