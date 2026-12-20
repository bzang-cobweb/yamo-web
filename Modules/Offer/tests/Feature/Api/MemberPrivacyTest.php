<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Models\User;
use Modules\Auth\Services\AvatarService;
use Modules\Auth\Services\UserAddressService;
use Modules\Auth\Sms\SmsSender;
use Modules\Auth\Tests\Concerns\FakeSmsSender;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Location\Models\Country;
use Modules\Location\Models\Region;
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

    /**
     * Caché à ce compte : le profil minimal, plus une erreur (décision 2026-12-19-profil-minimal) — ni présentation, ni
     * séjours, ni biens.
     */
    private function assertMinimal(TestResponse $response): void
    {
        $response->assertOk();
        // Depuis quand il est membre, s'il est identifié : rien d'autre.
        $this->assertCount(2, $response->json('data.facts'));
        $this->assertNull($response->json('data.description'));
        $this->assertNull($response->json('data.offers'));
    }

    /** Visible de ce compte : le profil entier (ses séjours en plus, au moins). */
    private function assertFull(TestResponse $response): void
    {
        $response->assertOk();
        $this->assertGreaterThan(2, count($response->json('data.facts')));
    }

    private function member(string $visibility): User
    {
        return User::factory()->create(['privacy_settings' => ['profile_visibility' => $visibility]]);
    }

    public function test_anyone_sees_a_profile_open_to_everyone(): void
    {
        $this->assertFull($this->page(User::factory()->create(), User::factory()->create()));
        $this->assertFull($this->page(User::factory()->create(), $this->member('anyone')));
    }

    public function test_identified_only_needs_an_identified_viewer(): void
    {
        // Décision 2026-11-29-identifies-et-photo-de-profil.
        $member = $this->member('identified');
        $viewer = User::factory()->create(['identified_at' => null]);

        $this->assertMinimal($this->page($viewer, $member));
        $viewer->forceFill(['identified_at' => now()])->save();
        $this->assertFull($this->page($viewer, $member));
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
        $this->assertSame('Annonces', $carousel['title']);
        // La liste entière dans un panneau (décision 2026-12-19-annonces-du-membre-en-panneau).
        $this->assertSame(['offer.member', ['member' => (string) $member->getKey()], 'sheet'], [$carousel['list'], $carousel['filter'], $carousel['opens_in']]);
        $this->assertSame('/members/'.$member->getKey().'/offers', $carousel['link']);
        $this->assertSame($offers->take(10)->map(fn (Offer $offer): string => (string) $offer->getKey())->all(), array_column($carousel['items'], 'id'));

        // La liste entière : ses 11 biens publiés, son nom en titre.
        $this->app['auth']->forgetGuards();
        $list = $this->withToken($viewer->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/lists/offer.member?filter%5Bmember%5D='.$member->getKey())->assertOk()->json('data');
        $this->assertCount(11, $list['items']);
        // « Annonces », son nom dessous (décision 2026-12-19-profil-annonces).
        $this->assertSame(['Annonces', (string) $member->display_name], [$list['title'], $list['subtitle']]);
        // Deux petites cartes par ligne (décision 2026-12-19-annonces-du-membre-en-panneau).
        $this->assertSame(2, $list['columns']);

        // Deux ou moins, ceux de l'écran : pas de flèche (décision 2026-12-07-page-membre-identifie-pays).
        $offers->slice(2)->each(fn (Offer $offer) => $offer->forceFill(['status' => 'archived'])->save());
        $this->assertNull($this->page($viewer, $member)->json('data.offers.link'));
        // Ni le panneau de la liste entière.
        $this->assertNull($this->page($viewer, $member)->json('data.offers.opens_in'));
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

        $this->assertMinimal($this->page(User::factory()->create(), $member));
        $this->assertMinimal($this->page($owner, $member));
        // Sa propre page, toujours.
        $this->assertFull($this->page($member, $member));
    }

    public function test_a_request_shows_the_guest_to_the_owner_and_the_owner_only_once_accepted(): void
    {
        $guest = $this->member('connections');
        $owner = $this->member('connections');
        $booking = Booking::factory()->for($guest)->for(Offer::factory()->for($owner, 'user')->create())->create(['status' => 'pending']);

        // Celui qui fait le premier pas se montre ; l'autre, pas encore.
        $this->assertFull($this->page($owner, $guest));
        $this->assertMinimal($this->page($guest, $owner));

        // Un refus n'ouvre rien.
        $booking->forceFill(['status' => 'refused'])->save();
        $this->assertMinimal($this->page($guest, $owner));

        $booking->forceFill(['status' => 'accepted'])->save();
        $this->assertFull($this->page($guest, $owner));
    }

    public function test_a_message_shows_its_writer_and_the_publisher_only_once_he_replies(): void
    {
        $writer = $this->member('connections');
        $publisher = $this->member('connections');
        $offer = Offer::factory()->for($publisher, 'user')->create(['status' => 'published', 'title' => ['fr' => 'Studio']]);

        // Écrire à un propriétaire ne montre pas son profil.
        $this->write($writer, $offer);
        $this->assertFull($this->page($publisher, $writer));
        $this->assertMinimal($this->page($writer, $publisher));

        $this->write($publisher, $offer, $writer);
        $this->assertFull($this->page($writer, $publisher));
    }

    public function test_the_name_links_to_the_page_only_when_it_can_be_seen(): void
    {
        $guest = $this->member('anyone');
        $owner = $this->member('connections');
        $booking = Booking::factory()->for($guest)->for(Offer::factory()->for($owner, 'user')->create())->create(['status' => 'pending']);
        // L'autre partie, en tête de la page de la conversation de la demande (décision 2026-12-09-contrat-sans-notifications).
        $conversation = app(ConversationService::class)->for($booking, Conversation::TOPIC_BOOKING);
        $actor = function (User $reader) use ($conversation): array {
            $this->app['auth']->forgetGuards();

            return $this->withToken($reader->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
                ->getJson('/api/v1/conversations/'.$conversation->uuid)->assertOk()->json('data.actor');
        };

        // Le propriétaire voit la page du membre qui l'a demandé : lien.
        $this->assertSame('/members/'.$guest->getKey(), $actor($owner)['link']);

        // Le membre ne voit pas encore celle du propriétaire : le nom, sans lien.
        $this->assertSame('', $actor($guest)['link']);

        $booking->forceFill(['status' => 'accepted'])->save();
        $this->assertSame('/members/'.$owner->getKey(), $actor($guest)['link']);
    }

    public function test_the_location_shows_on_the_profile_only_when_allowed_and_never_under_a_review(): void
    {
        $region = Region::factory()->create(['country_id' => $this->cameroon->getKey(), 'name' => ['fr' => 'Littoral', 'en' => 'Littoral']]);
        $author = User::factory()->create(['first_name' => 'Awa']);
        // Ville, région et pays de sa résidence (décision 2026-12-07-pays-region-de-la-residence).
        app(UserAddressService::class)->saveResidence($author, ['country_id' => $this->cameroon->getKey(), 'region' => $region->getKey(), 'street' => 'Rue 1', 'city' => 'Douala']);
        $offer = Offer::factory()->create(['status' => 'published', 'title' => ['fr' => 'Studio']]);
        OfferReview::factory()->forOffer($offer)->for($author)->create(['rating' => 5, 'comment' => 'Parfait.']);
        $reviews = fn (): array => $this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson("/api/v1/offers/{$offer->getKey()}/reviews")->assertOk()->json('data.items');

        // Jamais sous un avis (« on affiche jamais la ville et le pays dans les avis », décision 2026-12-19-lieu-sur-le-profil).
        $this->assertNull($reviews()[0]['author_location']);
        // Sa photo seulement s'il la montre (décisions 2026-11-29-identifies-et-photo-de-profil et 2026-12-20-avis-avatar) ;
        // sans photo, `null`.
        $this->assertNull($reviews()[0]['author_photo']);
        // Ses libellés dans sa langue : en français.
        $viewer = User::factory()->create(['locale' => 'fr']);
        $place = function () use ($viewer, $author): array {
            $facts = array_column($this->actingAs($viewer)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
                ->getJson('/api/v1/members/'.$author->getKey())->assertOk()->json('data.facts'), 'value', 'label');

            return [$facts['Ville'] ?? null, $facts['Pays'] ?? null];
        };
        // Sur son profil, par défaut ; caché s'il le veut.
        $this->assertSame(['Douala', 'Cameroun'], $place());
        $author->forceFill(['privacy_settings' => ['show_location' => false]])->save();
        $this->assertSame([null, null], $place());
    }

    public function test_the_birth_year_shows_on_the_profile_only_when_allowed(): void
    {
        // Non par défaut ; l'année seule (décision 2026-12-19-annee-de-naissance-sur-le-profil).
        $member = User::factory()->create(['birth_date' => '1990-06-15']);
        // Ses libellés dans sa langue : en français.
        $viewer = User::factory()->create(['locale' => 'fr']);
        $year = fn (): ?string => array_column($this->actingAs($viewer)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/members/'.$member->getKey())->assertOk()->json('data.facts'), 'value', 'label')['Année de naissance'] ?? null;

        $this->assertNull($year());
        $member->forceFill(['privacy_settings' => ['show_birth_year' => true]])->save();
        $this->assertSame('1990', $year());
    }
}
