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
 * La durée minimum d'un séjour meublé, et jamais le jour même (décision 2026-12-25-pas-de-reservation-le-jour-meme) (décision 2026-12-11-duree-minimum-et-prevenance) :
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

    public function test_the_minimum_stay_applies_and_nobody_books_for_today(): void
    {
        $offer = Offer::factory()->for($this->member(), 'user')->create([
            'status' => 'published', 'price' => '45000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', 'min_days' => 3, 'notice_days' => 4],
        ]);
        $guest = $this->member();
        $url = "/api/v1/offers/{$offer->getKey()}/bookings";

        // « Réserver » : la première arrivée demain, le premier départ 3 jours après ; un ancien délai de prévenance n'est plus lu.
        $fields = collect($this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->assertOk()->json('data.fields'))->keyBy('name');
        $this->assertSame([today()->addDay()->toDateString(), today()->addDays(4)->toDateString()], [$fields['check_in']['range']['min'], $fields['check_out']['range']['min']]);
        $this->assertNull($fields['check_in']['help'] ?? null);
        $this->assertStringEndsWith('Séjour de 3 jours au moins.', $fields['check_out']['help']);

        // Trop tôt, trop court : refusé, avec la règle.
        $this->asUser($guest)->postJson($url, $this->stay(0, 5))->assertUnprocessable()->assertJsonPath('errors.check_in.0', 'Choisissez une date à partir du '.today()->addDay()->locale('fr')->isoFormat('ll').'.');
        $this->asUser($guest)->postJson($url, $this->stay(5, 7))->assertUnprocessable()->assertJsonPath('errors.check_out.0', 'Séjour de 3 jours au moins.');
        // Dans les règles : envoyée.
        $this->asUser($guest)->postJson($url, $this->stay(1, 4))->assertNoContent();

        // Sur la fiche, en jours.
        $facts = collect(collect($this->asUser($guest)->getJson("/api/v1/offers/{$offer->getKey()}")->assertOk()->json('data.sections'))->firstWhere('key', 'facts')['rows'])->pluck('value', 'label');
        $this->assertSame('3 jours', $facts["Durée minimum d'un séjour"] ?? null);
        $this->assertFalse($facts->has('Délai de prévenance'));
    }

    public function test_without_rules_a_one_day_stay_tomorrow_is_fine(): void
    {
        $offer = Offer::factory()->for($this->member(), 'user')->create(['status' => 'published', 'price' => '45000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);

        $this->asUser($this->member())->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $this->stay(1, 2))->assertNoContent();
        $facts = collect(collect($this->asUser($this->member())->getJson("/api/v1/offers/{$offer->getKey()}")->json('data.sections'))->firstWhere('key', 'facts')['rows'])->pluck('value', 'label');
        $this->assertFalse($facts->has("Durée minimum d'un séjour"));
    }

    public function test_the_cancel_rule_is_required_in_days_one_by_default(): void
    {
        // Décision 2026-12-25-regle-d-annulation-en-jours.
        $owner = $this->member();
        $offer = Offer::factory()->for($owner, 'user')->create(['status' => 'published', 'price' => '45000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        $field = collect($this->asUser($owner)->getJson('/api/v1/forms/offer.offer?record='.$offer->getKey())->assertOk()->json('data.fields'))->firstWhere('name', 'cancel_days');
        $this->assertSame(["Règle d'annulation", true, '1'], [$field['label'], $field['required'], (string) $field['default']]);

        $page = fn (): array => collect(collect($this->asUser($owner)->getJson("/api/v1/offers/{$offer->getKey()}")->assertOk()->json('data.sections'))->firstWhere('key', 'facts')['rows'])->pluck('value', 'label')->all();
        $note = fn (): ?string => $this->asUser($this->member())->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->assertOk()->json('data.description');
        $this->assertSame("Jusqu'à 1 jour avant l'arrivée", $page()["Règle d'annulation"]);
        $this->assertSame("Vous pourrez l'annuler jusqu'à 1 jour avant l'arrivée ou la visite.", $note());

        $offer->update(['details' => [...$offer->details, 'cancel_days' => 5]]);
        $this->assertSame("Jusqu'à 5 jours avant l'arrivée", $page()["Règle d'annulation"]);
        $this->assertSame("Vous pourrez annuler un séjour jusqu'à 5 jours avant l'arrivée, une visite jusqu'à 1 jour avant.", $note());
    }

    public function test_a_visit_is_not_booked_for_today_either(): void
    {
        $offer = Offer::factory()->for($this->member(), 'user')->create(['status' => 'published', 'price' => '45000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        $visit = fn (int $in): array => ['type' => 'visit', 'visit_date' => today()->addDays($in)->toDateString(), 'message' => 'Bonjour !'];
        $guest = $this->member();
        $this->asUser($guest)->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $visit(0))->assertUnprocessable()->assertJsonValidationErrors('visit_date');
        $this->asUser($guest)->postJson("/api/v1/offers/{$offer->getKey()}/bookings", $visit(1))->assertNoContent();
    }

    public function test_a_request_edited_on_its_arrival_day_keeps_its_date(): void
    {
        $offer = Offer::factory()->for($this->member(), 'user')->create(['status' => 'published', 'price' => '45000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        $guest = $this->member();
        $booking = Booking::factory()->for($offer)->for($guest)->create(['check_in' => today(), 'check_out' => today()->addDays(2)]);
        $this->asUser($guest)->putJson("/api/v1/bookings/{$booking->getKey()}", [...$this->stay(0, 2), 'guests' => '2'])->assertNoContent();
        $this->assertSame(2, $booking->fresh()->guests);
        // Une réservation à venir ne s'avance pas au jour même.
        $later = Booking::factory()->for($offer)->for($guest)->create(['check_in' => today()->addDays(5), 'check_out' => today()->addDays(7)]);
        $this->asUser($guest)->putJson("/api/v1/bookings/{$later->getKey()}", $this->stay(0, 1))->assertUnprocessable()->assertJsonValidationErrors('check_in');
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

        $this->assertStringContainsString("jusqu'à 1 jour avant", $this->asUser($guest)->getJson('/api/v1/forms/offer.booking?record='.$offer->getKey())->assertOk()->json('data.description'));
        $page = $this->asUser($guest)->getJson("/api/v1/offers/{$offer->getKey()}")->assertOk();
        $this->assertStringContainsString("Jusqu'à 1 jour avant l'arrivée", (string) json_encode($page->json(), JSON_UNESCAPED_UNICODE));
        $form = $this->asUser($owner)->getJson('/api/v1/forms/offer.offer?record='.$offer->getKey())->assertOk();
        $this->assertNotContains('cancellation', array_column($form->json('data.fields'), 'name'));

        $booking = Booking::factory()->for($offer)->for($guest)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(4), 'check_out' => today()->addDays(6)]);
        $this->assertFalse($booking->isLateToCancel());
    }
}
