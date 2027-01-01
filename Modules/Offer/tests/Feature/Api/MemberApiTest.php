<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Services\SuspensionService;
use Modules\Auth\Services\UserAddressService;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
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

    public function test_another_member_can_be_reported_from_the_page_and_the_panel(): void
    {
        // « page profil membre ajouter lien signaler » (décision 2026-12-20-signaler-un-membre).
        $member = User::factory()->create(['locale' => 'fr']);
        $viewer = User::factory()->create(['locale' => 'fr']);
        $get = fn (User $reader, string $query = ''): array => $this->actingAs($reader, 'sanctum')->withHeaders(['X-Country' => 'CM'])->getJson("/api/v1/members/{$member->getKey()}".$query)->assertOk()->json('data');

        // Sur sa page, « Signaler » ouvre son formulaire dans un panneau ; pas dans son panneau (« enlever les liens signaler
        // et bloquer dans le panneau membre »), ni sur son propre profil.
        $report = $get($viewer)['report'];
        $this->assertSame(['Signaler', 'sheet'], [$report['label'], $report['opens_in']]);
        // Dans son panneau, « Voir le profil » ouvre sa page, où sont « Signaler » et « Bloquer ».
        $panel = $get($viewer, '?panel=1');
        $this->assertSame([null, [['label' => 'Voir le profil', 'link' => '/members/'.$member->getKey(), 'opens_in' => 'page']]], [$panel['report'], $panel['links']]);
        $this->assertNull($get($member)['report']);

        // Son formulaire : son nom en tête, quatre motifs (pas de « faux profil »), un message obligatoire.
        $form = $this->actingAs($viewer, 'sanctum')->getJson('/api/v1/forms/member.report?record='.$member->getKey())->assertOk()->json('data');
        // Son nom sous « Signaler », dans la barre du panneau.
        $this->assertSame(['Signaler un membre', (string) $member->display_name, null], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'] ?? null]);
        $reasons = collect($form['fields'])->firstWhere('name', 'reason');
        $this->assertSame(['behavior', 'fraud', 'inappropriate', 'other'], array_column($reasons['options'], 'value'));
        $this->actingAs($member, 'sanctum')->getJson('/api/v1/forms/member.report?record='.$member->getKey())->assertNotFound();

        // Envoyé : enregistré pour l'équipe ; un motif obligatoire ; pas soi-même.
        $this->assertTrue(collect($form['fields'])->firstWhere('name', 'message')['required']);
        $this->actingAs($viewer, 'sanctum')->postJson("/api/v1/members/{$member->getKey()}/report", ['message' => 'Rien.'])->assertUnprocessable()->assertJsonValidationErrors(['reason']);
        $this->actingAs($viewer, 'sanctum')->postJson("/api/v1/members/{$member->getKey()}/report", ['reason' => 'fraud'])->assertUnprocessable()->assertJsonValidationErrors(['message']);
        $this->actingAs($viewer, 'sanctum')->postJson("/api/v1/members/{$member->getKey()}/report", ['reason' => 'fraud', 'message' => '  Paiement hors de l\'app.  '])->assertNoContent();
        $this->assertDatabaseHas('member_reports', ['reporter_id' => $viewer->getKey(), 'reported_id' => $member->getKey(), 'reason' => 'fraud', 'message' => "Paiement hors de l'app.", 'handled_at' => null]);
        $this->actingAs($member, 'sanctum')->postJson("/api/v1/members/{$member->getKey()}/report", ['reason' => 'other', 'message' => 'Moi.'])->assertNotFound();

        // Déjà signalé : « Voir mon signalement » ouvre son fil, sur sa page (contrat 2026-12-20-suivi-des-signalements).
        $thread = MemberReport::query()->sole()->conversationFor();
        $report = $get($viewer)['report'];
        $this->assertSame(['Voir mon signalement', '/conversations/'.$thread->uuid, 'page'], [$report['label'], $report['link'], $report['opens_in']]);
    }

    public function test_a_suspended_member_has_his_page_closed_and_his_offers_hidden_until_reactivated(): void
    {
        // Contrat 2026-12-20-suspension-et-suite-des-signalements.
        $member = User::factory()->create(['locale' => 'fr']);
        $viewer = User::factory()->create(['locale' => 'fr']);
        $offer = Offer::factory()->for($member, 'user')->create(['status' => 'published']);
        $browse = fn (): array => array_column($this->actingAs($viewer, 'sanctum')->withHeaders(['X-Country' => 'CM'])->getJson('/api/v1/lists/offer.browse')->assertOk()->json('data.items'), 'id');
        $this->assertContains((string) $offer->getKey(), $browse());

        app(SuspensionService::class)->suspend($member, 'Fraude.', null);
        // Sa page : introuvable pour les autres ; ses annonces : plus dans les listes, sa fiche ne se réserve plus.
        $this->actingAs($viewer, 'sanctum')->withHeaders(['X-Country' => 'CM'])->getJson("/api/v1/members/{$member->getKey()}")->assertNotFound();
        $this->assertNotContains((string) $offer->getKey(), $browse());
        $this->assertFalse($offer->fresh()->isVisibleToOthers());
        $this->assertTrue($offer->fresh()->isViewableByOthers());
        // L'app dit pourquoi, par un texte servi.
        $this->assertSame("Ce profil n'est plus disponible.", $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/messages')->assertOk()->json('data.messages')['member.unavailable']);

        // Réactivé : tout revient.
        app(SuspensionService::class)->reactivate($member->fresh());
        $this->actingAs($viewer, 'sanctum')->withHeaders(['X-Country' => 'CM'])->getJson("/api/v1/members/{$member->getKey()}")->assertOk();
        $this->assertContains((string) $offer->getKey(), $browse());
    }
}
