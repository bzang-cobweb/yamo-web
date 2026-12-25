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

    public function test_an_old_cancellation_policy_is_no_longer_read(): void
    {
        // Contrat 2026-12-25-annulation-tardive : la règle par annonce a disparu ; une valeur gardée ne gêne rien.
        $owner = $this->member();
        $offer = Offer::factory()->for($owner, 'user')->create([
            'status' => 'published', 'price' => '45000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', 'cancellation' => 'strict'],
        ]);
        $guest = $this->member();

        $this->assertStringContainsString('À moins de 48 heures', $this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->assertOk()->json('data.description'));
        $page = $this->asUser($guest)->getJson("/api/v1/offers/{$offer->getKey()}")->assertOk();
        $this->assertStringNotContainsString("Règle d'annulation", (string) json_encode($page->json(), JSON_UNESCAPED_UNICODE));
        $form = $this->asUser($owner)->getJson('/api/v1/forms/offer.offer?record='.$offer->getKey())->assertOk();
        $this->assertNotContains('cancellation', array_column($form->json('data.fields'), 'name'));

        $booking = Booking::factory()->for($offer)->for($guest)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(4), 'check_out' => today()->addDays(6)]);
        $this->assertFalse($booking->isLateToCancel());
    }
}
