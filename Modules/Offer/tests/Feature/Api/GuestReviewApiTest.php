<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Models\User;
use Modules\Auth\Services\UserAddressService;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Notifications\ReviewReceived;
use Tests\TestCase;

/**
 * Le propriétaire note le membre après un séjour ou une visite terminé ; le membre est prévenu ; sa page montre ses deux
 * notes (décision 2026-12-07-noter-le-membre).
 */
class GuestReviewApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $guest;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF', 'name' => ['fr' => 'Cameroun', 'en' => 'Cameroon']]);
        $this->seed(OfferDatabaseSeeder::class);
        $this->owner = User::factory()->create(['locale' => 'fr']);
        $this->guest = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now()]);
    }

    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->json($method, $uri, $data);
    }

    private function booking(BookingStatusEnum $status = BookingStatusEnum::COMPLETED, bool $visit = false): Booking
    {
        $factory = Booking::factory()->for($this->guest)->for(Offer::factory()->for($this->owner, 'user')->create(['status' => 'published', 'title' => ['fr' => 'Studio']]));

        return ($visit ? $factory->visit() : $factory)->status($status)->create(['check_in' => today()->subDays(5), ...($visit ? [] : ['check_out' => today()->subDays(2)])]);
    }

    public function test_the_owner_rates_the_member_after_a_completed_stay_and_the_member_is_told_once(): void
    {
        Notification::fake();
        $booking = $this->booking();

        $form = $this->api($this->owner, 'GET', '/api/v1/forms/offer.booking.review-guest?record='.$booking->getKey())->assertOk()->json('data');
        // Le membre en titre, les dates dessous (décision 2026-12-07-formulaires-demande-membre-dates).
        // Le membre dans la barre ; « Demande de séjour » en titre, les dates dessous (décision
        // 2026-12-07-panneau-membre-titre-type).
        // « Laisser votre avis » en titre, centré (décision 2026-12-08-avis-proprietaire-titre).
        // Le voyageur noté en tête, l'offre et le séjour dessous ; pas de titre à part (décision 2026-12-10-avis-hote-voyageur).
        [$entered, $composed] = OfferCardTitle::of($booking->offer, 'fr');
        // Le titre de l'annonce sous la barre, comme l'avis du client ; sous le voyageur, les dates seules (décision
        // 2026-12-20-avis-hote-titre-sous-la-barre).
        $this->assertSame(['Laisser votre avis', $entered, (string) $this->guest->display_name, 'Membre depuis '.$this->guest->created_at->copy()->locale('fr')->isoFormat('MMM YYYY'), null, 'Séjour '.$booking->period('fr'), 'start'], [$form['navigation_title'], $form['navigation_subtitle'] ?? null, $form['avatar']['name'], $form['avatar']['subtitle'], $form['title'], $form['subtitle'], $form['title_align']]);
        // La règle : la même date limite que le client, 14 jours après la fin (contrat 2026-12-25-moderation-et-delai-des-avis).
        $this->assertSame("Vous avez jusqu'au ".today()->addDays(12)->locale('fr')->isoFormat('ll')." pour donner et modifier votre avis, tant que l'autre n'a pas donné le sien.", $form['description']);
        // Le même bouton que le voyageur (décision 2026-12-10-avis-hote-voyageur).
        $this->assertSame('Publier votre avis', $form['submit']['label']);
        $this->assertSame('/v1/bookings/'.$booking->getKey().'/guest-review', $form['submit']['endpoint']);

        // Le commentaire obligatoire (décision 2026-12-08-avis-commentaire-obligatoire).
        $this->assertTrue((bool) collect($form['fields'])->firstWhere('name', 'comment')['required']);
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$booking->getKey().'/guest-review', ['rating' => '4.5'])->assertUnprocessable()->assertJsonValidationErrors('comment');
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$booking->getKey().'/guest-review', ['rating' => '4.5', 'comment' => 'Soigneuse.'])->assertNoContent();
        $rating = $booking->guestReview()->sole();
        $this->assertSame([4.5, 'Soigneuse.', $this->guest->getKey(), $this->owner->getKey()], [$rating->rating, $rating->comment, $rating->booking->user_id, $rating->user_id]);
        // Par e-mail et SMS selon ses canaux, rien en base (décision 2026-12-07-note-par-mail-et-sms).
        Notification::assertSentTo($this->guest, ReviewReceived::class, fn (ReviewReceived $sent, array $channels): bool => $channels === ['mail']);

        // Changée : une seule note, pas de nouvelle notification.
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$booking->getKey().'/guest-review', ['rating' => '5', 'comment' => 'Très soigneux.'])->assertNoContent();
        $this->assertSame([5.0, 'Très soigneux.'], [$booking->guestReview()->sole()->rating, $booking->guestReview()->sole()->comment]);
        Notification::assertSentToTimes($this->guest, ReviewReceived::class, 1);
        $this->assertSame('Modifier votre avis', $this->api($this->owner, 'GET', '/api/v1/forms/offer.booking.review-guest?record='.$booking->getKey())->json('data.navigation_title'));
    }

    public function test_the_owner_deletes_his_review_until_the_guest_gives_his_own(): void
    {
        Notification::fake();
        $booking = $this->booking();
        $uri = '/api/v1/bookings/'.$booking->getKey().'/guest-review';
        $record = (string) $booking->getKey();
        $form = fn (User $user, string $name, string $key): TestResponse => $this->api($user, 'GET', "/api/v1/forms/{$name}?record={$key}");
        $give = fn (): TestResponse => $this->api($this->owner, 'PUT', $uri, ['rating' => '3', 'comment' => 'Bruyant.']);

        // Rien de donné : rien à supprimer.
        $this->assertSame([], $form($this->owner, 'offer.booking.review-guest', $record)->assertOk()->json('data.after_submit') ?? []);
        $this->api($this->owner, 'DELETE', $uri)->assertNotFound();

        $give()->assertNoContent();
        $action = $form($this->owner, 'offer.booking.review-guest', $record)->json('data.after_submit.0');
        $this->assertSame(['Supprimer', true, true, ['name' => 'offer.booking.review-guest.delete', 'params' => ['record' => $record], 'opens_in' => 'sheet']], [$action['label'], $action['centered'], $action['destructive'], $action['form']]);
        $panel = $form($this->owner, 'offer.booking.review-guest.delete', $record)->assertOk()->json('data');
        $this->assertSame(['Supprimer votre avis', 'DELETE', "/v1/bookings/{$record}/guest-review", true], [$panel['navigation_title'], $panel['submit']['method'], $panel['submit']['endpoint'], $panel['submit']['destructive']]);
        $this->assertStringContainsString("Vous pourrez en donner un autre jusqu'au", $panel['description']);

        // Ni le client, ni un autre.
        foreach ([$this->guest, User::factory()->create()] as $other) {
            $this->api($other, 'DELETE', $uri)->assertNotFound();
            $form($other, 'offer.booking.review-guest.delete', $record)->assertNotFound();
        }
        $this->api($this->owner, 'DELETE', $uri)->assertNoContent();
        $this->assertSame(0, $booking->guestReview()->count());

        // Il en donne un autre ; le délai passé, il le supprime encore, et n'en redonne plus.
        $give()->assertNoContent();
        $this->travel(30)->days();
        $this->assertSame('offer.booking.review-guest.delete', $form($this->owner, 'offer.review.show', $record.'.given')->assertOk()->json('data.after_submit.0.form.name'));
        $this->assertStringContainsString('vous ne pourrez plus en donner un autre', $form($this->owner, 'offer.booking.review-guest.delete', $record)->assertOk()->json('data.description'));
        $this->api($this->owner, 'DELETE', $uri)->assertNoContent();
        $give()->assertForbidden();
        $this->travelBack();

        // Les deux donnés : plus rien ne se supprime.
        $give()->assertNoContent();
        OfferReview::query()->create(['user_id' => $this->guest->getKey(), 'booking_id' => $booking->getKey(), 'rating' => 5, 'comment' => 'Parfait.']);
        $this->api($this->owner, 'DELETE', $uri)->assertForbidden();
        $this->assertSame([], $form($this->owner, 'offer.review.show', $record.'.given')->assertOk()->json('data.after_submit') ?? []);
        $this->assertSame(1, $booking->guestReview()->count());
    }

    public function test_a_review_removed_by_the_team_is_not_deleted_by_the_owner(): void
    {
        Notification::fake();
        $booking = $this->booking();
        $uri = '/api/v1/bookings/'.$booking->getKey().'/guest-review';
        $this->api($this->owner, 'PUT', $uri, ['rating' => '3', 'comment' => 'Bruyant.'])->assertNoContent();
        $booking->guestReview()->sole()->forceFill(['removed_at' => now()])->save();

        $this->api($this->owner, 'DELETE', $uri)->assertNotFound();
        $this->assertNotNull($booking->refresh()->givenGuestReview);
    }

    public function test_a_visit_is_not_rated(): void
    {
        // Un séjour seulement (décision 2026-12-07-invitations-avis-sejour).
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$this->booking(visit: true)->getKey().'/guest-review', ['rating' => '3'])->assertForbidden();
    }

    public function test_only_the_owner_of_a_completed_request_rates(): void
    {
        $pending = $this->booking(BookingStatusEnum::PENDING);
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$pending->getKey().'/guest-review', ['rating' => '4'])->assertForbidden();

        $completed = $this->booking();
        $this->api($this->guest, 'PUT', '/api/v1/bookings/'.$completed->getKey().'/guest-review', ['rating' => '4'])->assertNotFound();
        $this->api(User::factory()->create(), 'GET', '/api/v1/forms/offer.booking.review-guest?record='.$completed->getKey())->assertNotFound();
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$completed->getKey().'/guest-review', ['rating' => '6'])->assertUnprocessable();
    }

    public function test_the_mail_names_the_owner_and_the_rating_and_nothing_is_stored(): void
    {
        $booking = $this->booking();
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$booking->getKey().'/guest-review', ['rating' => '4.5', 'comment' => 'Soigneuse.'])->assertNoContent();

        // Rien dans une conversation, ni à la donner ni à la changer (contrat 2026-12-09-avis-sans-conversation) ; la note
        // par e-mail et SMS (décision 2026-12-07-note-par-mail-et-sms).
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$booking->getKey().'/guest-review', ['rating' => '4.5', 'comment' => 'Soigneuse et ponctuelle.'])->assertNoContent();
        $this->assertSame(0, Conversation::query()->count());
        app()->setLocale('fr');
        $mail = fn (): MailMessage => (new ReviewReceived($booking->guestReview()->sole()))->toMail($this->guest);
        // Le membre n'a pas encore donné son avis : sans la note, à l'aveugle (décision 2026-12-12-noter-le-client-en-premier).
        $this->assertStringStartsWith($this->owner->display_name.' vous a donné son avis après votre séjour à « Studio » (', $mail()->introLines[0]);
        $this->assertStringEndsWith('Donnez le vôtre pour le lire.', $mail()->introLines[0]);
        $this->assertStringNotContainsString('4,5', $mail()->introLines[0]);
        // Son avis donné : la note.
        OfferReview::query()->create(['user_id' => $this->guest->getKey(), 'booking_id' => $booking->getKey(), 'rating' => 5, 'comment' => 'Parfait.']);
        $booking->unsetRelation('offerReview');
        $this->assertStringStartsWith($this->owner->display_name.' vous a donné la note de 4,5/5 après votre séjour à « Studio » (', $mail()->introLines[0]);
    }

    public function test_the_member_page_shows_both_ratings_when_there_are_some(): void
    {
        $booking = $this->booking();
        $line = fn (User $member, string $label): ?string => collect($this->api($this->guest, 'GET', '/api/v1/members/'.$member->getKey())->assertOk()->json('data.facts'))->firstWhere('label', $label)['value'] ?? null;

        // Sans note : aucune ligne.
        $this->assertNull($line($this->guest, 'Note comme client'));
        $this->assertNull($line($this->owner, 'Note comme annonceur'));

        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$booking->getKey().'/guest-review', ['rating' => '4.5', 'comment' => 'Soigneuse.'])->assertNoContent();
        // À l'aveugle : pas encore lisible, le membre n'a pas donné son avis (décision 2026-12-12-noter-le-client-en-premier).
        $this->assertNull($line($this->guest, 'Note comme client'));
        OfferReview::query()->create(['user_id' => $this->guest->getKey(), 'booking_id' => $booking->getKey(), 'rating' => 4, 'comment' => 'Bien.']);
        $this->assertSame('4,5 (1)', $line($this->guest, 'Note comme client'));
        // Le délai passé, lisible même sans son avis.
        $other = $this->booking();
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$other->getKey().'/guest-review', ['rating' => '3.5', 'comment' => 'Discrète.'])->assertNoContent();
        $this->assertSame('4,5 (1)', $line($this->guest, 'Note comme client'));
        $this->travel(15)->days();
        $this->assertSame('4,0 (2)', $line($this->guest, 'Note comme client'));

        // Comme propriétaire : la moyenne des avis publiés sur ses offres.
        OfferReview::factory()->forOffer(Offer::factory()->for($this->owner, 'user')->create())->create(['rating' => 5]);
        $this->assertSame('4,5 (2)', $line($this->owner, 'Note comme annonceur'));

        // Chaque note mène à ses avis, dans un panneau (décision 2026-12-19-profil-notes-vers-les-avis).
        $fact = fn (User $member, string $label): array => collect($this->api($this->guest, 'GET', '/api/v1/members/'.$member->getKey())->json('data.facts'))->firstWhere('label', $label);
        $client = $fact($this->guest, 'Note comme client');
        $this->assertSame(['offer.member.client_reviews', ['member' => (string) $this->guest->getKey()], 'sheet'], [$client['list'], $client['filter'], $client['opens_in']]);
        $clientList = $this->api($this->guest, 'GET', '/api/v1/lists/offer.member.client_reviews?filter[member]='.$this->guest->getKey())->assertOk()->json('data');
        // Sa note en tête du contenu, sans recherche.
        $this->assertSame(['Note comme client', 2, '4,0 (2)', 'title', null], [$clientList['title'], count($clientList['items']), $clientList['heading']['title'], $clientList['heading']['title_style'], $clientList['search']]);
        $advertiser = $fact($this->owner, 'Note comme annonceur');
        $this->assertSame('offer.member.advertiser_reviews', $advertiser['list']);
        // Dans le panneau ouvert depuis une réservation (« Client », « Annonceur ») : les notes en texte, sans lien
        // (décision 2026-12-19-telephone-sans-email).
        $panel = collect($this->api($this->guest, 'GET', '/api/v1/members/'.$this->owner->getKey().'?panel=1')->json('data.facts'))->firstWhere('label', 'Note comme annonceur');
        $this->assertSame(['label' => 'Note comme annonceur', 'value' => $advertiser['value']], $panel);
        // Ouvert depuis une réservation : son rôle dans celle-ci, la seule note de ce rôle (« afficher seulement la note du
        // rôle », décision 2026-12-19-panneau-membre-note-du-role).
        $labels = fn (User $reader, User $member, string $query): array => array_column($this->api($reader, 'GET', '/api/v1/members/'.$member->getKey().'?panel=1'.$query)->json('data.facts'), 'label');
        $this->assertContains('Note comme annonceur', $labels($this->guest, $this->owner, '&booking='.$booking->getKey()));
        $this->assertContains('Note comme client', $labels($this->owner, $this->guest, '&booking='.$booking->getKey()));
        $this->assertNotContains('Note comme annonceur', $labels($this->owner, $this->guest, '&booking='.$booking->getKey()));
        // Une réservation qui n'est pas entre eux : ignorée, ses deux notes.
        $this->assertContains('Note comme client', $labels($this->owner, $this->guest, '&booking=999999'));
        $advertiserList = $this->api($this->guest, 'GET', '/api/v1/lists/offer.member.advertiser_reviews?filter[member]='.$this->owner->getKey())->assertOk()->json('data');
        $this->assertSame(['Note comme annonceur', 2], [$advertiserList['title'], count($advertiserList['items'])]);

        // La personne de chaque carte : jamais sa ville ni son pays (décision 2026-12-19-lieu-sur-le-profil).
        $card = fn (): array => $this->api($this->guest, 'GET', '/api/v1/lists/offer.member.client_reviews?filter[member]='.$this->guest->getKey())->json('data.items.0');
        app(UserAddressService::class)->saveResidence($this->owner, ['country_id' => Country::query()->where('code', 'CM')->value('id'), 'street' => 'Rue 1', 'city' => 'Douala']);
        $this->assertSame([(string) $this->owner->display_name, 'avatar_inline', null], [$card()['title'], $card()['image_layout'], $card()['line'] ?? null]);
        $this->owner->forceFill(['privacy_settings' => ['show_location' => true]])->save();
        $this->assertNull($card()['line'] ?? null);
    }

    public function test_my_received_ratings_stay_hidden_until_i_give_my_review(): void
    {
        // Contrat 2026-12-10-mes-avis : « Reçus », à l'aveugle comme sur la page de la réservation.
        $booking = $this->booking();
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$booking->getKey().'/guest-review', ['rating' => '4.5', 'comment' => 'Soigneuse.'])->assertNoContent();

        // Encore cachée : pas dans « Avis annonceurs », ni sur la carte à donner (décision 2026-12-10-avis-caches-a-donner).
        $list = fn (string $view): array => $this->api($this->guest, 'GET', '/api/v1/lists/offer.my_reviews?'.http_build_query(['filter' => ['view' => $view]]))->assertOk()->json('data');
        $item = fn (): array => $list('received')['items'][0];
        $this->assertSame([[], null], [$list('received')['items'], $list('received')['heading']]);
        $pending = $list('pending')['items'][0];
        $this->assertNull($pending['quote']);

        OfferReview::query()->create(['user_id' => $this->guest->getKey(), 'booking_id' => $booking->getKey(), 'rating' => 5, 'comment' => 'Parfait.']);
        $this->assertSame('Soigneuse.', $item()['quote']);
        $this->assertNotNull($item()['rating'] ?? null);
    }

    public function test_the_reviews_link_of_the_offer_page_opens_the_reviews_list_of_this_offer(): void
    {
        // Décisions 2026-12-07-avis-proprietaire-page-demande et 2026-12-11-avis-d-une-offre-comme-la-liste.
        $stay = $this->booking();
        $offer = $stay->offer;
        Booking::factory()->for($this->guest)->for($offer)->status(BookingStatusEnum::PENDING)->create(['check_in' => today()->addDays(10), 'check_out' => today()->addDays(12)]);
        Booking::factory()->for($this->guest)->for($offer)->visit()->status(BookingStatusEnum::COMPLETED)->create(['check_in' => today()->subDays(4)]);
        // Un séjour terminé d'une autre de ses offres, avis du membre donné : pas dans la liste de celle-ci.
        $elsewhere = Booking::factory()->for($this->guest)->for(Offer::factory()->for($this->owner, 'user')->create(['status' => 'published']))->status(BookingStatusEnum::COMPLETED)->create(['check_in' => today()->subDays(9), 'check_out' => today()->subDays(7)]);
        OfferReview::query()->create(['user_id' => $this->guest->getKey(), 'booking_id' => $elsewhere->getKey(), 'rating' => 3, 'comment' => 'Correct.']);

        // Le compte suit la règle des avis : le propriétaire peut noter le premier (décision
        // 2026-12-12-noter-le-client-en-premier).
        $link = fn (): array => collect($this->api($this->owner, 'GET', '/api/v1/auth/me/menu/offer.'.$offer->getKey())->assertOk()->json('data'))->firstWhere('key', 'reviews');
        // La liste « Avis clients », comme depuis le profil, limitée à l'offre : un avis à donner, ouverte sur « À donner ».
        $this->assertSame(['Avis', '1 avis à donner', 'offer.space.reviews'], [$link()['label'], $link()['description'], $link()['list']]);
        $this->assertSame(['role' => 'advertiser', 'offer' => (string) $offer->getKey(), 'view' => 'pending'], $link()['filter']);
        OfferReview::query()->create(['user_id' => $this->guest->getKey(), 'booking_id' => $stay->getKey(), 'rating' => 4, 'comment' => 'Bien.']);
        $this->assertSame(['1 avis à donner', 'pending'], [$link()['description'], $link()['filter']['view']]);

        $list = fn (array $filter): array => $this->api($this->owner, 'GET', '/api/v1/lists/offer.space.reviews?'.http_build_query(['filter' => $filter]))->assertOk()->json('data');
        $pending = $list($link()['filter']);
        // « Avis », et dessous le titre de l'offre, comme les autres pages ouvertes depuis la page d'une offre.
        $this->assertSame([(string) __('offer::offer.space.reviews_link'), $offer->getTranslation('title', 'fr')], [$pending['title'], $pending['subtitle']]);
        $this->assertSame('1 avis à donner', $pending['heading']['title']);
        $this->assertSame([(string) $stay->getKey()], array_column($pending['items'], 'id'));
        // Les mêmes filtres que la liste du profil : le rôle et l'offre cachés, la vue en boutons.
        $this->assertSame(['hidden', 'hidden', 'segmented'], array_column($pending['filters'], 'type'));

        // Son avis donné : plus rien à donner ; « Reçus » : l'avis du membre sur cette offre seule.
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$stay->getKey().'/guest-review', ['rating' => '4', 'comment' => 'Bien.'])->assertNoContent();
        $this->assertSame([null, 'received'], [$link()['description'], $link()['filter']['view']]);
        $this->assertSame([(string) $stay->getKey()], array_column($list($link()['filter'])['items'], 'id'));
    }
}
