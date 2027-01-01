<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Tests\TestCase;

/**
 * Signaler une annonce (contrat 2026-12-21-signaler-une-annonce) : depuis le bas de sa fiche, ses propres motifs, une fois
 * par annonce, suivi comme un signalement de membre ; l'annonceur ne peut pas signaler la sienne et n'en sait rien.
 */
class OfferReportApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF', 'name' => ['fr' => 'Cameroun', 'en' => 'Cameroon']]);
        $this->seed(OfferDatabaseSeeder::class);
        Setting::current()->update(['partner_notify_user_id' => User::factory()->create(['locale' => 'fr'])->getKey()]);
    }

    private function api(?User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        MemberBlock::forget();
        $request = $user === null ? $this->withoutToken() : $this->withToken($user->createToken('iPhone')->plainTextToken);

        return $request->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->json($method, '/api/v1'.$uri, $data);
    }

    public function test_a_member_reports_an_offer_once_and_follows_it_like_a_member_report(): void
    {
        $host = User::factory()->create(['locale' => 'fr', 'name' => 'paul.etoa']);
        $guest = User::factory()->create(['locale' => 'fr']);
        $offer = Offer::factory()->for($host, 'user')->create(['status' => 'published', 'title' => ['fr' => 'Studio à Bonapriso']]);

        // En bas de la fiche : « Signaler l'annonce », en panneau ; rien pour un visiteur ni pour l'annonceur.
        $links = $this->api($guest, 'GET', "/offers/{$offer->getKey()}")->assertOk()->json('data.links');
        $this->assertSame([['label' => "Signaler l'annonce", 'form' => 'offer.report', 'record' => (string) $offer->getKey(), 'opens_in' => 'sheet']], $links);
        $this->assertSame([], $this->api(null, 'GET', "/offers/{$offer->getKey()}")->assertOk()->json('data.links'));
        $this->assertSame([], $this->api($host, 'GET', "/offers/{$offer->getKey()}")->assertOk()->json('data.links'));

        // Le formulaire : « Signaler », le titre de l'annonce dessous, les motifs d'une annonce, un message.
        $form = $this->api($guest, 'GET', '/forms/offer.report?record='.$offer->getKey())->assertOk()->json('data');
        $this->assertSame(['Signaler une annonce', 'Studio à Bonapriso', true], [$form['navigation_title'], $form['navigation_subtitle'], $form['fit_content'] ?? null]);
        $reasons = collect($form['fields'])->firstWhere('name', 'reason');
        $this->assertSame(['fraud', 'false_info', 'inappropriate', 'other'], array_column($reasons['options'], 'value'));
        $this->assertSame(['Fraude ou arnaque', 'Informations fausses', 'Contenu inapproprié', 'Autre'], array_column($reasons['options'], 'label'));
        $this->api($host, 'GET', '/forms/offer.report?record='.$offer->getKey())->assertNotFound();

        // L'envoi : motif et message obligatoires ; un motif de membre refusé ; l'annonceur, 404.
        $this->api($guest, 'POST', "/offers/{$offer->getKey()}/report", ['reason' => 'fraud'])->assertUnprocessable()->assertJsonValidationErrors(['message']);
        $this->api($guest, 'POST', "/offers/{$offer->getKey()}/report", ['reason' => 'behavior', 'message' => 'Rien.'])->assertUnprocessable()->assertJsonValidationErrors(['reason']);
        $this->api($host, 'POST', "/offers/{$offer->getKey()}/report", ['reason' => 'other', 'message' => 'Moi.'])->assertNotFound();
        $this->api($guest, 'POST', "/offers/{$offer->getKey()}/report", ['reason' => 'false_info', 'message' => '  Les photos ne sont pas celles du logement.  '])->assertNoContent();
        $report = MemberReport::query()->sole();
        $this->assertSame([(int) $host->getKey(), (int) $offer->getKey(), 'Les photos ne sont pas celles du logement.'], [(int) $report->reported_id, (int) $report->offer_id, $report->message]);

        // Une seule fois : refusé, le formulaire le dit, le lien mène au fil.
        $this->api($guest, 'POST', "/offers/{$offer->getKey()}/report", ['reason' => 'fraud', 'message' => 'Encore.'])->assertUnprocessable()->assertJsonValidationErrors(['reason']);
        $this->assertSame('Vous avez déjà signalé cette annonce. Suivez votre signalement dans Messages, ou dans Profil › Confidentialité › Signalements.', $this->api($guest, 'GET', '/forms/offer.report?record='.$offer->getKey())->assertOk()->json('data.notice'));
        $thread = $report->conversationFor();
        $this->assertSame([['label' => 'Voir mon signalement', 'link' => '/conversations/'.$thread->uuid, 'opens_in' => 'page']], $this->api($guest, 'GET', "/offers/{$offer->getKey()}")->assertOk()->json('data.links'));

        // Son fil et sa carte disent l'annonce ; dans « Signalements », l'annonce, puis son annonceur dessous.
        $page = $this->api($guest, 'GET', '/conversations/'.$thread->uuid)->assertOk()->json('data');
        $this->assertSame(['Signalement · Annonce · Informations fausses', 'Studio à Bonapriso'], [$page['title'], $page['type_label']]);
        // Menu ⋮ : « Voir l'annonce », sa fiche ; plus de menu quand il ne peut plus l'ouvrir.
        $this->assertSame([["Voir l'annonce", "/offers/{$offer->getKey()}"]], array_map(fn (array $entry): array => [$entry['label'], $entry['link']], $page['menu']));
        $offer->forceFill(['status' => 'deactivated'])->save();
        $this->assertSame([], $this->api($guest, 'GET', '/conversations/'.$thread->uuid)->assertOk()->json('data.menu'));
        $offer->forceFill(['status' => 'published'])->save();
        $this->assertSame("Signalement · En cours\nStudio à Bonapriso · Informations fausses", $report->fresh()->conversationCard(MemberReport::TOPIC, $guest)['context']);
        $items = $this->api($guest, 'GET', '/lists/auth.reports')->assertOk()->json('data.items');
        $this->assertSame(['Studio à Bonapriso'], array_column($items, 'title'));
        $this->assertStringStartsWith("Annonceur : paul.etoa\nInformations fausses · ", $items[0]['subtitle']);

        // L'annonceur n'en sait rien : pas de fil ; son annonce reste en ligne.
        $this->api($host, 'GET', '/conversations/'.$thread->uuid)->assertNotFound();
        $this->assertNull($this->api($guest, 'GET', "/offers/{$offer->getKey()}")->json('data.unavailable'));

        // Signaler l'annonce n'empêche pas de signaler son annonceur.
        $this->assertSame('Signaler', $this->api($guest, 'GET', "/members/{$host->getKey()}")->assertOk()->json('data.report.label'));
        $this->api($guest, 'POST', "/members/{$host->getKey()}/report", ['reason' => 'behavior', 'message' => 'Il insiste.'])->assertNoContent();
        $this->assertSame(2, MemberReport::query()->count());
    }

    public function test_no_link_on_an_offer_others_cannot_see(): void
    {
        $guest = User::factory()->create(['locale' => 'fr']);
        $offer = Offer::factory()->create(['status' => 'archived']);

        $this->api($guest, 'GET', '/forms/offer.report?record='.$offer->getKey())->assertNotFound();
        $this->api($guest, 'POST', "/offers/{$offer->getKey()}/report", ['reason' => 'fraud', 'message' => 'Arnaque.'])->assertNotFound();
    }
}
