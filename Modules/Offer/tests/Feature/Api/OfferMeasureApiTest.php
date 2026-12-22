<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Auth\Services\AccountClosureService;
use Modules\Auth\Services\MemberMeasureService;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\OfferModerationService;
use Modules\Offer\Support\OfferSpaceMenu;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Tests\TestCase;

/**
 * L'annonce désactivée par l'équipe et la fermeture d'un compte (contrat 2026-12-21-mesures-d-un-signalement) : un statut
 * que l'annonceur ne change pas, hors des packs, sans duplication ; réactivée par l'équipe seule ; un compte fermé voit
 * ses réservations à venir annulées et l'autre membre prévenu.
 */
class OfferMeasureApiTest extends TestCase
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

    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        MemberBlock::forget();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->json($method, '/api/v1'.$uri, $data);
    }

    public function test_a_deactivated_offer_is_locked_out_of_packs_and_only_the_team_reactivates_it(): void
    {
        Notification::fake();
        $host = User::factory()->create(['locale' => 'fr']);
        $guest = User::factory()->create(['locale' => 'fr']);
        $offer = Offer::factory()->for($host, 'user')->create(['status' => 'published', 'title' => ['fr' => 'Studio à Bonapriso']]);
        $plan = Subscription::factory()->create(['type' => Offer::FEATURED, 'country_id' => $offer->country_id, 'months' => 1, 'max_items' => 1]);
        $pack = SubscriptionPack::query()->create(['type' => Offer::FEATURED, 'user_id' => $host->getKey(), 'country_id' => $offer->country_id, 'subscription_id' => $plan->getKey(), 'max_items' => 1, 'starts_at' => today(), 'expires_at' => today()->addMonth()]);
        $offer->forceFill(['featured_pack_id' => $pack->getKey()])->save();
        $report = MemberReport::query()->create(['reporter_id' => $guest->getKey(), 'reported_id' => $host->getKey(), 'offer_id' => $offer->getKey(), 'reason' => MemberReportReasonEnum::FALSE_INFO, 'message' => 'Fausses photos.']);

        $this->assertTrue(app(MemberModeration::class)->canDeactivateReportedOffer($report));
        $measure = app(MemberMeasureService::class)->deactivateReportedOffer($report, null);

        // Le statut, hors de son pack ; plus éligible ; plus ouvrable par les autres.
        $offer->refresh();
        $this->assertSame([OfferStatusEnum::DEACTIVATED, null], [$offer->status, $offer->featured_pack_id]);
        $this->assertFalse($offer->canHoldPackPlace(Offer::FEATURED));
        $this->assertFalse(app(MemberModeration::class)->canDeactivateReportedOffer($report));
        $this->api($guest, 'GET', "/offers/{$offer->getKey()}")->assertNotFound();
        Notification::assertSentTo($host, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->subject === 'Votre annonce « Studio à Bonapriso » a été désactivée');

        // L'annonceur ne change pas ce statut : ni publier, ni dépublier, ni dupliquer, ni pack.
        $this->api($host, 'POST', "/offers/{$offer->getKey()}/publish")->assertForbidden();
        $this->api($host, 'POST', "/offers/{$offer->getKey()}/unpublish")->assertForbidden();
        $this->api($host, 'POST', "/offers/{$offer->getKey()}/duplicate")->assertForbidden();
        $this->api($host, 'POST', "/offers/{$offer->getKey()}/extend")->assertForbidden();
        // Dans son formulaire, le statut en lecture seule, sans autre choix.
        $field = collect($this->api($host, 'GET', '/forms/offer.offer?record='.$offer->getKey())->assertOk()->json('data.fields'))->firstWhere('name', 'status');
        $this->assertSame([['deactivated'], true], [array_column($field['options'], 'value'), $field['readonly'] ?? null]);
        // Une autre annonce : jamais ce statut parmi les choix.
        $other = Offer::factory()->for($host, 'user')->create(['status' => 'draft']);
        $field = collect($this->api($host, 'GET', '/forms/offer.offer?record='.$other->getKey())->assertOk()->json('data.fields'))->firstWhere('name', 'status');
        $this->assertSame(['draft', 'published', 'archived'], array_column($field['options'], 'value'));

        // « Mes annonces » : la pastille ; la carte ouvre sa page, comme toute annonce, où il la modifie ; le filtre le
        // montre puisqu'il en a une.
        $list = $this->api($host, 'GET', '/lists/offer.mine')->assertOk()->json('data');
        $card = collect($list['items'])->firstWhere('id', (string) $offer->getKey());
        $this->assertSame(["Désactivée par l'équipe", OfferSpaceMenu::link($offer)], [$card['tag']['label'], $card['link']]);
        $this->assertContains('deactivated', array_column(collect($list['filters'])->firstWhere('name', 'status')['options'], 'value'));
        // Le fil est dans « Messages » de sa page (sans sujet à lui dans le filtre, qui vaut pour tous les membres).
        $filter = ['offer' => (string) $offer->getKey(), 'about' => 'offers'];
        $this->assertContains($measure->conversationFor()->uuid, array_column($this->api($host, 'GET', '/lists/offer.space.messages?'.http_build_query(['filter' => $filter]))->assertOk()->json('data.items'), 'id'));

        // Son fil : « Annonce désactivée · <motif> », l'annonce dessous, la règle, le message ; il peut répondre.
        $page = $this->api($host, 'GET', '/conversations/'.$measure->conversationFor()->uuid)->assertOk()->json('data');
        $this->assertSame(['Annonce désactivée · Informations fausses', 'Studio à Bonapriso', 'Désactivée', 'Écrire'], [$page['title'], $page['type_label'], $page['tag']['label'], $page['link_label']]);
        $this->assertStringContainsString('Une annonce doit dire vrai', $page['history'][0]['message']);
        // Menu ⋮ : « Voir l'annonce », sa page de « Mes annonces », comme sa carte.
        $this->assertSame([["Voir l'annonce", OfferSpaceMenu::link($offer)]], array_map(fn (array $entry): array => [$entry['label'], $entry['link']], $page['menu']));

        // L'équipe la réactive : publiée, hors pack, et le fil le dit.
        app(OfferModerationService::class)->reactivate($offer);
        app(MemberMeasureService::class)->offerReactivated((int) $offer->getKey());
        $offer->refresh();
        $this->assertSame([OfferStatusEnum::PUBLISHED, null], [$offer->status, $offer->featured_pack_id]);
        $page = $this->api($host, 'GET', '/conversations/'.$measure->conversationFor()->uuid)->assertOk()->json('data');
        $this->assertSame(['Réactivée', 'Votre annonce « Studio à Bonapriso » est de nouveau en ligne.'], [$page['tag']['label'], end($page['history'])['message']]);
        $this->assertSame(1, MemberMeasure::query()->count());

        // Annonce supprimée : plus de menu.
        $offer->delete();
        $this->assertSame([], $this->api($host, 'GET', '/conversations/'.$measure->conversationFor()->uuid)->assertOk()->json('data.menu'));
    }

    public function test_closing_an_account_cancels_upcoming_bookings_and_deactivates_offers(): void
    {
        Notification::fake();
        $host = User::factory()->create(['locale' => 'fr', 'name' => 'paul.etoa']);
        $guest = User::factory()->create(['locale' => 'fr']);
        $offer = Offer::factory()->for($host, 'user')->create(['status' => 'published']);
        $upcoming = Booking::factory()->for($guest)->for($offer)->create(['status' => BookingStatusEnum::ACCEPTED, 'check_in' => now()->addDays(5), 'check_out' => now()->addDays(7)]);
        $ongoing = Booking::factory()->for($guest)->for($offer)->create(['status' => BookingStatusEnum::ACCEPTED, 'check_in' => now()->subDay(), 'check_out' => now()->addDays(2)]);

        app(AccountClosureService::class)->close($host, null);

        $this->assertSame(BookingStatusEnum::CANCELLED, $upcoming->fresh()->status);
        // Le séjour commencé continue.
        $this->assertSame(BookingStatusEnum::ACCEPTED, $ongoing->fresh()->status);
        $this->assertSame(OfferStatusEnum::DEACTIVATED, Offer::query()->withoutGlobalScopes()->find($offer->getKey())->status);
        // L'autre membre : « Annulée par l'équipe » dans le fil de la réservation, et prévenu.
        $step = $upcoming->conversations()->first()->messages()->reorder()->latest('created_at')->first();
        $this->assertSame(["Annulée par l'équipe", "Cette réservation a été annulée par l'équipe Stay : le compte de paul.etoa a été fermé. Nous sommes désolés pour ce contretemps."], [$upcoming->fresh()->conversationStepLabel($step), $step->body]);
        Notification::assertSentTo($guest, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->subject === "Réservation annulée par l'équipe Stay");
    }
}
