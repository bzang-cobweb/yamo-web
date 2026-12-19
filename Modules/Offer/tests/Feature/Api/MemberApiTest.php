<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Modules\Auth\Services\UserAddressService;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Tests\TestCase;

/**
 * La page publique d'un membre (décision 2026-11-19-page-membre) : photo, nom,
 * « Membre depuis », présentation, ville, séjours acceptés ; jamais ses coordonnées.
 */
class MemberApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF', 'name' => ['fr' => 'Cameroun', 'en' => 'Cameroon']]);
        $this->seed(OfferDatabaseSeeder::class);
    }

    public function test_a_signed_in_account_sees_the_public_page_of_a_member_without_contact_details(): void
    {
        $member = User::factory()->create([
            'name' => 'paul.etoa', 'first_name' => 'Paul', 'last_name' => 'Etoa', 'description' => 'Réalisateur de clips.',
            'email' => 'paul@example.test', 'phone' => '+237690000099', 'created_at' => '2026-03-10 10:00:00',
            'identified_at' => null,
        ]);
        // Sa ville et son pays : ceux de sa résidence (décision 2026-12-07-pays-region-de-la-residence).
        app(UserAddressService::class)->saveResidence($member, ['country_id' => Country::query()->where('code', 'CM')->value('id'), 'street' => 'Rue 1', 'city' => 'Douala']);
        Booking::factory()->for($member)->status(BookingStatusEnum::ACCEPTED)->count(2)->create();
        Booking::factory()->for($member)->create();
        $viewer = User::factory()->create(['locale' => 'fr']);

        $this->withHeaders(['X-Country' => 'CM'])->getJson("/api/v1/members/{$member->getKey()}")->assertUnauthorized();

        $response = $this->withToken($viewer->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM'])
            ->getJson("/api/v1/members/{$member->getKey()}")
            ->assertOk();

        // Sans titre (décision 2026-12-19-profil-sans-titre).
        $response->assertJsonPath('data.title', '')
            ->assertJsonPath('data.name', 'paul.etoa')
            ->assertJsonPath('data.since', null)
            ->assertJsonPath('data.description', 'Réalisateur de clips.')
            // Son pays et s'il est identifié (décision 2026-12-07-page-membre-identifie-pays).
            ->assertJsonPath('data.facts', [['label' => 'Depuis', 'value' => 'mars 2026'], ['label' => 'Ville', 'value' => 'Douala'], ['label' => 'Pays', 'value' => 'Cameroun'], ['label' => 'Séjours', 'value' => '2'], ['label' => 'Identifié', 'value' => 'Non']]);
        $member->forceFill(['identified_at' => now()])->save();
        $this->assertSame('Oui', $this->withToken($viewer->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM'])
            ->getJson("/api/v1/members/{$member->getKey()}")->json('data.facts.4.value'));
        // Son panneau (réservation, fil) : sans sa présentation (décision 2026-12-19-panneau-membre-sans-description).
        $this->assertNull($this->withToken($viewer->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM'])
            ->getJson("/api/v1/members/{$member->getKey()}?panel=1")->assertOk()->json('data.description'));
        $this->assertStringNotContainsString('paul@example.test', (string) $response->getContent());
        $this->assertStringNotContainsString('690000099', (string) $response->getContent());

        $this->withToken($viewer->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM'])->getJson('/api/v1/members/999999')->assertNotFound();
    }
}
