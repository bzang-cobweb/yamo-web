<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Models\User;
use Modules\Auth\Services\AvatarService;
use Modules\Auth\Services\UserAddressService;
use Modules\Auth\Sms\SmsSender;
use Modules\Auth\Tests\Concerns\FakeSmsSender;
use Modules\Location\Models\Country;
use Modules\Location\Models\Region;
use Modules\Notification\Http\Resources\NotificationResource;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Tests\TestCase;

/**
 * La confidentialité d'un membre là où un autre le voit (décision 2026-11-27-confidentialite) : sa page publique selon
 * sa « Visibilité du profil » (404 sinon), et son lieu sous ses avis s'il l'autorise.
 */
class MemberPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF', 'name' => ['fr' => 'Cameroun', 'en' => 'Cameroon']]);
        $this->seed(OfferDatabaseSeeder::class);
        $this->app->instance(SmsSender::class, new FakeSmsSender);
    }

    private function page(User $viewer, User $member): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($viewer->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson("/api/v1/members/{$member->getKey()}");
    }

    private function member(string $visibility): User
    {
        return User::factory()->create(['privacy_settings' => ['profile_visibility' => $visibility]]);
    }

    public function test_anyone_sees_a_profile_open_to_everyone(): void
    {
        $this->page(User::factory()->create(), User::factory()->create())->assertOk();
        $this->page(User::factory()->create(), $this->member('anyone'))->assertOk();
    }

    public function test_identified_only_needs_an_identified_viewer(): void
    {
        // Décision 2026-11-29-identifies-et-photo-de-profil.
        $member = $this->member('identified');
        $viewer = User::factory()->create(['identified_at' => null]);

        $this->page($viewer, $member)->assertNotFound();
        $viewer->forceFill(['identified_at' => now()])->save();
        $this->page($viewer, $member)->assertOk();
    }

    public function test_the_profile_photo_is_shown_only_when_allowed(): void
    {
        Storage::fake('public');
        $member = $this->member('anyone');
        $member->addMedia(UploadedFile::fake()->image('photo.webp', 400, 400))->toMediaCollection(AvatarService::COLLECTION, 'public');
        $viewer = User::factory()->create();

        // Par défaut, montrée ; refusée dans « Visibilité du profil », cachée.
        $this->assertNotNull($this->page($viewer, $member)->assertOk()->json('data.photo'));
        $member->forceFill(['privacy_settings' => ['profile_visibility' => 'anyone', 'show_photo' => false]])->save();
        $this->assertNull($this->page($viewer, $member)->assertOk()->json('data.photo'));
    }

    public function test_the_description_is_shown_only_when_allowed(): void
    {
        // Décision 2026-12-07-afficher-ma-description : montrée par défaut.
        $member = User::factory()->create(['description' => 'Réalisateur de clips.']);
        $viewer = User::factory()->create();

        $this->assertSame('Réalisateur de clips.', $this->page($viewer, $member)->assertOk()->json('data.description'));
        $member->forceFill(['privacy_settings' => ['show_description' => false]])->save();
        $this->assertNull($this->page($viewer, $member)->assertOk()->json('data.description'));
    }

    public function test_the_page_shows_ten_properties_and_links_to_all_of_them(): void
    {
        // Décision 2026-12-07-afficher-mes-biens : les 10 plus récents en carrousel, la flèche s'il en a plus de deux.
        $member = User::factory()->create();
        $viewer = User::factory()->create(['locale' => 'fr']);
        $offers = Offer::factory()->for($member, 'user')->count(11)->sequence(fn ($sequence) => ['published_at' => now()->subDays($sequence->index)])->create(['status' => 'published']);
        Offer::factory()->for($member, 'user')->create(['status' => 'draft']);

        $carousel = $this->page($viewer, $member)->assertOk()->json('data.offers');
        $this->assertSame('Biens', $carousel['title']);
        $this->assertSame('/members/'.$member->getKey().'/offers', $carousel['link']);
        $this->assertSame($offers->take(10)->map(fn (Offer $offer): string => (string) $offer->getKey())->all(), array_column($carousel['items'], 'id'));

        // La liste entière : ses 11 biens publiés, son nom en titre.
        $this->app['auth']->forgetGuards();
        $list = $this->withToken($viewer->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/lists/offer.member?filter%5Bmember%5D='.$member->getKey())->assertOk()->json('data');
        $this->assertCount(11, $list['items']);
        $this->assertSame('Biens de '.$member->display_name, $list['title']);

        // Deux ou moins, ceux de l'écran : pas de flèche (décision 2026-12-07-page-membre-identifie-pays).
        $offers->slice(2)->each(fn (Offer $offer) => $offer->forceFill(['status' => 'archived'])->save());
        $this->assertNull($this->page($viewer, $member)->json('data.offers.link'));
        Offer::factory()->for($member, 'user')->create(['status' => 'published']);
        $this->assertSame('/members/'.$member->getKey().'/offers', $this->page($viewer, $member)->json('data.offers.link'));
    }

    public function test_the_properties_are_hidden_when_not_allowed(): void
    {
        $member = User::factory()->create(['privacy_settings' => ['show_offers' => false]]);
        $viewer = User::factory()->create();
        Offer::factory()->for($member, 'user')->create(['status' => 'published']);

        $this->assertNull($this->page($viewer, $member)->assertOk()->json('data.offers'));
        $this->app['auth']->forgetGuards();
        $this->withToken($viewer->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/lists/offer.member?filter%5Bmember%5D='.$member->getKey())->assertOk()->assertJsonCount(0, 'data.items');

        // Ni à qui ne peut pas voir sa page.
        $member->forceFill(['privacy_settings' => ['profile_visibility' => 'connections']])->save();
        $this->app['auth']->forgetGuards();
        $this->withToken($viewer->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/lists/offer.member?filter%5Bmember%5D='.$member->getKey())->assertOk()->assertJsonCount(0, 'data.items');
    }

    /** Un message de `$writer` sur `$offer` : le premier, ou la réponse de son éditeur à `$member`. */
    private function write(User $writer, Offer $offer, ?User $member = null): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($writer->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->postJson("/api/v1/offers/{$offer->getKey()}/messages", ['message' => 'Bonjour.', ...($member === null ? [] : ['member' => (string) $member->getKey()])])
            ->assertSuccessful();
    }

    public function test_only_my_exchanges_hides_the_profile_from_strangers_and_owners(): void
    {
        // Décision 2026-12-07-visibilite-du-profil : plus de choix « propriétaires ».
        $member = $this->member('connections');
        $owner = User::factory()->create(['identified_at' => now()]);
        Offer::factory()->for($owner, 'user')->create();

        $this->page(User::factory()->create(), $member)->assertNotFound();
        $this->page($owner, $member)->assertNotFound();
        // Sa propre page, toujours.
        $this->page($member, $member)->assertOk();
    }

    public function test_a_request_shows_the_guest_to_the_owner_and_the_owner_only_once_accepted(): void
    {
        $guest = $this->member('connections');
        $owner = $this->member('connections');
        $booking = Booking::factory()->for($guest)->for(Offer::factory()->for($owner, 'user')->create())->create(['status' => 'pending']);

        // Celui qui fait le premier pas se montre ; l'autre, pas encore.
        $this->page($owner, $guest)->assertOk();
        $this->page($guest, $owner)->assertNotFound();

        // Un refus n'ouvre rien.
        $booking->forceFill(['status' => 'refused'])->save();
        $this->page($guest, $owner)->assertNotFound();

        $booking->forceFill(['status' => 'accepted'])->save();
        $this->page($guest, $owner)->assertOk();
    }

    public function test_a_message_shows_its_writer_and_the_publisher_only_once_he_replies(): void
    {
        $writer = $this->member('connections');
        $publisher = $this->member('connections');
        $offer = Offer::factory()->for($publisher, 'user')->create(['status' => 'published', 'title' => ['fr' => 'Studio']]);

        // Écrire à un propriétaire ne montre pas son profil.
        $this->write($writer, $offer);
        $this->page($publisher, $writer)->assertOk();
        $this->page($writer, $publisher)->assertNotFound();

        $this->write($publisher, $offer, $writer);
        $this->page($writer, $publisher)->assertOk();
    }

    public function test_the_name_links_to_the_page_only_when_it_can_be_seen(): void
    {
        $guest = $this->member('anyone');
        $owner = $this->member('connections');
        $booking = Booking::factory()->for($guest)->for(Offer::factory()->for($owner, 'user')->create())->create(['status' => 'pending']);
        $notification = fn (User $reader, User $actor): array => (new NotificationResource(
            $reader->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'Test', 'user_id' => $actor->getKey(), 'data' => [
                'title' => 'Demande', 'body' => 'Texte', 'text_links' => [['text' => 'Nom', 'link' => '/members/'.$actor->getKey()]],
            ]])
        ))->toArray(request()->setUserResolver(fn () => $reader));

        // Le propriétaire voit la page du membre qui l'a demandé : lien.
        $seen = $notification($owner, $guest);
        $this->assertSame('/members/'.$guest->getKey(), $seen['actor']['link']);
        $this->assertSame([['text' => 'Nom', 'link' => '/members/'.$guest->getKey()]], $seen['text_links']);

        // Le membre ne voit pas encore celle du propriétaire : le nom, sans lien.
        $hidden = $notification($guest, $owner);
        $this->assertSame('', $hidden['actor']['link']);
        $this->assertSame([], $hidden['text_links']);

        $booking->forceFill(['status' => 'accepted'])->save();
        $this->assertSame('/members/'.$owner->getKey(), $notification($guest, $owner)['actor']['link']);
    }

    public function test_a_review_shows_the_author_location_only_when_allowed(): void
    {
        $region = Region::factory()->create(['country_id' => $this->cameroon->getKey(), 'name' => ['fr' => 'Littoral', 'en' => 'Littoral']]);
        $author = User::factory()->create(['first_name' => 'Awa']);
        // Ville, région et pays de sa résidence (décision 2026-12-07-pays-region-de-la-residence).
        app(UserAddressService::class)->saveResidence($author, ['country_id' => $this->cameroon->getKey(), 'region' => $region->getKey(), 'street' => 'Rue 1', 'city' => 'Douala']);
        $offer = Offer::factory()->create(['status' => 'published', 'title' => ['fr' => 'Studio']]);
        OfferReview::query()->create(['offer_id' => $offer->getKey(), 'user_id' => $author->getKey(), 'rating' => 5, 'comment' => 'Parfait.']);
        $reviews = fn (): array => $this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson("/api/v1/offers/{$offer->getKey()}/reviews")->assertOk()->json('data.items');

        $this->assertNull($reviews()[0]['author_location']);

        $author->forceFill(['privacy_settings' => ['review_location' => true]])->save();
        $this->assertSame('Douala, Littoral, Cameroun', $reviews()[0]['author_location']);
    }
}
