<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;
use Tests\TestCase;

/**
 * Bloquer un membre (contrat 2026-12-20-bloquer-un-membre) : dans les deux sens, ni profil, ni annonces, ni demande, ni
 * question ; les réservations existantes continuent ; « Membres bloqués » pour débloquer.
 */
class MemberBlockApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF', 'name' => ['fr' => 'Cameroun', 'en' => 'Cameroon']]);
        $this->seed(OfferDatabaseSeeder::class);
    }

    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        MemberBlock::forget();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->json($method, '/api/v1'.$uri, $data);
    }

    /** @return list<string> */
    private function browse(User $user): array
    {
        return array_column($this->api($user, 'GET', '/lists/offer.browse')->assertOk()->json('data.items'), 'id');
    }

    public function test_blocking_hides_profiles_and_offers_both_ways_until_unblocked(): void
    {
        $me = User::factory()->create(['locale' => 'fr']);
        $other = User::factory()->create(['locale' => 'fr', 'name' => 'paul.etoa']);
        $hisOffer = Offer::factory()->for($other, 'user')->create(['status' => 'published']);
        $myOffer = Offer::factory()->for($me, 'user')->create(['status' => 'published']);

        // Avant : « Signaler » puis « Bloquer » en bas de sa page.
        $links = $this->api($me, 'GET', "/members/{$other->getKey()}")->assertOk()->json('data.links');
        $this->assertSame(['Signaler', 'Bloquer'], array_column($links, 'label'));
        $this->assertSame(['member.block', 'sheet'], [$links[1]['form'], $links[1]['opens_in']]);
        $this->assertContains((string) $hisOffer->getKey(), $this->browse($me));

        // La confirmation, puis le blocage.
        $form = $this->api($me, 'GET', '/forms/member.block?record='.$other->getKey())->assertOk()->json('data');
        $this->assertSame(['Bloquer', 'paul.etoa', null, 'Bloquer'], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'] ?? null, $form['submit']['label']]);
        $this->api($me, 'POST', "/members/{$other->getKey()}/block")->assertNoContent();
        $this->api($me, 'POST', "/members/{$other->getKey()}/block")->assertNoContent();
        $this->assertSame(1, MemberBlock::query()->count());
        // Bloqué : le même lien ouvre « Débloquer », à la hauteur de son contenu.
        $form = $this->api($me, 'GET', '/forms/member.block?record='.$other->getKey())->assertOk()->json('data');
        $this->assertSame(['Débloquer', 'paul.etoa', null, 'Débloquer', true], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'] ?? null, $form['submit']['label'], $form['fit_content'] ?? null]);
        $this->assertSame('DELETE', $form['submit']['method']);
        $this->api($me, 'POST', "/members/{$me->getKey()}/block")->assertNotFound();

        // Pour moi : sa page au minimum, « Vous avez bloqué ce membre. », seulement « Débloquer » ; ses annonces, plus dans
        // les listes, sa fiche « Plus disponible ».
        $page = $this->api($me, 'GET', "/members/{$other->getKey()}")->assertOk()->json('data');
        $this->assertSame(['Vous avez bloqué ce membre.', ['Débloquer'], null], [$page['description'], array_column($page['links'], 'label'), $page['offers']]);
        $this->assertNotContains((string) $hisOffer->getKey(), $this->browse($me));
        $this->assertSame('Plus disponible', $this->api($me, 'GET', "/offers/{$hisOffer->getKey()}")->assertOk()->json('data.unavailable'));

        // Pour lui : ma page ne s'ouvre plus, mes annonces ne sont plus dans ses listes ; il n'est prévenu de rien.
        $this->api($other, 'GET', "/members/{$me->getKey()}")->assertNotFound();
        $this->assertNotContains((string) $myOffer->getKey(), $this->browse($other));
        $this->assertSame('Plus disponible', $this->api($other, 'GET', "/offers/{$myOffer->getKey()}")->assertOk()->json('data.unavailable'));

        // « Membres bloqués », dans Confidentialité : puis « Débloquer » rend tout.
        $privacy = array_column($this->api($me, 'GET', '/auth/me/menu/privacy')->assertOk()->json('data'), 'key');
        $this->assertContains('blocked-members', $privacy);
        $this->assertNotContains('blocked-members', array_column($this->api($other, 'GET', '/auth/me/menu/privacy')->assertOk()->json('data'), 'key'));
        $blockedList = $this->api($me, 'GET', '/lists/auth.blocked')->assertOk()->json('data');
        $items = $blockedList['items'];
        $this->assertSame('1 membre bloqué', $blockedList['heading']['title'] ?? null);
        $this->assertSame(['paul.etoa'], array_column($items, 'title'));
        // « Débloquer » ouvre la même confirmation que depuis son profil, dans un panneau.
        $unblock = $items[0]['actions'][0];
        $this->assertSame(['Débloquer', 'member.block', (string) $other->getKey(), 'sheet'], [$unblock['label'], $unblock['form']['form'] ?? $unblock['form'], (string) ($unblock['form']['record'] ?? $unblock['record']), $unblock['opens_in']]);
        $this->api($me, 'DELETE', "/members/{$other->getKey()}/block")->assertNoContent();
        $this->assertContains((string) $hisOffer->getKey(), $this->browse($me));
        $this->api($other, 'GET', "/members/{$me->getKey()}")->assertOk();
    }

    public function test_questions_close_but_bookings_go_on(): void
    {
        $guest = User::factory()->create(['locale' => 'fr']);
        $host = User::factory()->create(['locale' => 'fr']);
        $offer = Offer::factory()->for($host, 'user')->create(['status' => 'published']);
        $question = OfferQuestion::query()->create(['offer_id' => $offer->getKey(), 'user_id' => $guest->getKey()]);
        $booking = Booking::factory()->for($guest)->for($offer)->create();
        $this->assertTrue($question->acceptsMessages('question'));

        MemberBlock::query()->create(['blocker_id' => $host->getKey(), 'blocked_id' => $guest->getKey()]);

        // Plus de message dans leur question sur l'annonce.
        $this->assertFalse($question->fresh()->acceptsMessages('question'));
        // Leur réservation continue : son panneau, ouvert depuis elle, s'ouvre encore.
        $this->api($guest, 'GET', "/members/{$host->getKey()}?panel=1&booking={$booking->getKey()}")->assertOk();
        // L'hôte, qui a bloqué, ouvre le client depuis la réservation : le panneau normal, sans « Voir le profil »
        // (« enlever le lien voir profil si on a bloqué le membre ») ; sur sa page, « Débloquer ».
        $panel = $this->api($host, 'GET', "/members/{$guest->getKey()}?panel=1&booking={$booking->getKey()}")->assertOk()->json('data');
        $this->assertSame([[], null], [$panel['links'], $panel['report']]);
        // Pareil hors réservation (« Annonceur », « Client » depuis une annonce).
        $this->assertSame([], $this->api($host, 'GET', "/members/{$guest->getKey()}?panel=1")->assertOk()->json('data.links'));
        $this->assertSame(['Débloquer'], array_column($this->api($host, 'GET', "/members/{$guest->getKey()}")->assertOk()->json('data.links'), 'label'));

        // En cours et acceptée : son téléphone, pour se joindre.
        $guest->forceFill(['phone' => '+237690000077', 'phone_verified_at' => now()])->save();
        $host->forceFill(['phone' => '+237690000088', 'phone_verified_at' => now()])->save();
        $booking->forceFill(['status' => BookingStatusEnum::ACCEPTED, 'check_in' => now()->addDays(3), 'check_out' => now()->addDays(5)])->save();
        $facts = fn (): array => array_column($this->api($host, 'GET', "/members/{$guest->getKey()}?panel=1&booking={$booking->getKey()}")->assertOk()->json('data.facts'), 'label');
        $this->assertContains('Téléphone', $facts());
        // Terminée, refusée, annulée : la réservation ne continue plus, le blocage s'applique aussi depuis elle, sans téléphone.
        $booking->forceFill(['status' => BookingStatusEnum::REFUSED])->save();
        $this->api($guest, 'GET', "/members/{$host->getKey()}?panel=1&booking={$booking->getKey()}")->assertNotFound();
        $this->assertSame('Vous avez bloqué ce membre.', $this->api($host, 'GET', "/members/{$guest->getKey()}?panel=1&booking={$booking->getKey()}")->assertOk()->json('data.description'));
        $this->assertNotContains('Téléphone', $facts());
        $this->api($guest, 'GET', "/members/{$host->getKey()}")->assertNotFound();
    }
}
