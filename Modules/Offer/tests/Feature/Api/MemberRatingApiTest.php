<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Notifications\MemberRated;
use Tests\TestCase;

/**
 * Le propriétaire note le membre après un séjour ou une visite terminé ; le membre est prévenu ; sa page montre ses deux
 * notes (décision 2026-12-07-noter-le-membre).
 */
class MemberRatingApiTest extends TestCase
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

        $form = $this->api($this->owner, 'GET', '/api/v1/forms/offer.booking.rate-member?record='.$booking->getKey())->assertOk()->json('data');
        $this->assertSame('Noter le membre', $form['title']);
        $this->assertSame('/v1/bookings/'.$booking->getKey().'/member-rating', $form['submit']['endpoint']);

        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$booking->getKey().'/member-rating', ['rating' => '4.5'])->assertNoContent();
        $rating = $booking->memberRating()->sole();
        $this->assertSame([4.5, null, $this->guest->getKey(), $this->owner->getKey()], [$rating->rating, $rating->comment, $rating->user_id, $rating->author_id]);
        // Par e-mail et SMS selon ses canaux, rien en base (décision 2026-12-07-note-par-mail-et-sms).
        Notification::assertSentTo($this->guest, MemberRated::class, fn (MemberRated $sent, array $channels): bool => $channels === ['mail']);

        // Changée : une seule note, pas de nouvelle notification.
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$booking->getKey().'/member-rating', ['rating' => '5', 'comment' => 'Très soigneux.'])->assertNoContent();
        $this->assertSame([5.0, 'Très soigneux.'], [$booking->memberRating()->sole()->rating, $booking->memberRating()->sole()->comment]);
        Notification::assertSentToTimes($this->guest, MemberRated::class, 1);
        $this->assertSame('Modifier ma note', $this->api($this->owner, 'GET', '/api/v1/forms/offer.booking.rate-member?record='.$booking->getKey())->json('data.title'));
    }

    public function test_a_visit_is_not_rated(): void
    {
        // Un séjour seulement (décision 2026-12-07-invitations-avis-sejour).
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$this->booking(visit: true)->getKey().'/member-rating', ['rating' => '3'])->assertForbidden();
    }

    public function test_only_the_owner_of_a_completed_request_rates(): void
    {
        $pending = $this->booking(BookingStatusEnum::PENDING);
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$pending->getKey().'/member-rating', ['rating' => '4'])->assertForbidden();

        $completed = $this->booking();
        $this->api($this->guest, 'PUT', '/api/v1/bookings/'.$completed->getKey().'/member-rating', ['rating' => '4'])->assertNotFound();
        $this->api(User::factory()->create(), 'GET', '/api/v1/forms/offer.booking.rate-member?record='.$completed->getKey())->assertNotFound();
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$completed->getKey().'/member-rating', ['rating' => '6'])->assertUnprocessable();
    }

    public function test_the_mail_names_the_owner_and_the_rating_and_nothing_is_stored(): void
    {
        $booking = $this->booking();
        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$booking->getKey().'/member-rating', ['rating' => '4.5'])->assertNoContent();

        // Pas de carte dans l'onglet des notifications (décision 2026-12-07-note-par-mail-et-sms).
        $this->assertSame(0, $this->guest->notifications()->count());
        app()->setLocale('fr');
        $mail = (new MemberRated($booking->memberRating()->sole()))->toMail($this->guest);
        $this->assertStringStartsWith($this->owner->display_name.' vous a donné la note de 4,5/5 après votre séjour à « Studio » (', $mail->introLines[0]);
    }

    public function test_the_member_page_shows_both_ratings_when_there_are_some(): void
    {
        $booking = $this->booking();
        $line = fn (User $member, string $label): ?string => collect($this->api($this->guest, 'GET', '/api/v1/members/'.$member->getKey())->assertOk()->json('data.facts'))->firstWhere('label', $label)['value'] ?? null;

        // Sans note : aucune ligne.
        $this->assertNull($line($this->guest, 'Note comme voyageur'));
        $this->assertNull($line($this->owner, 'Note comme propriétaire'));

        $this->api($this->owner, 'PUT', '/api/v1/bookings/'.$booking->getKey().'/member-rating', ['rating' => '4.5'])->assertNoContent();
        $this->assertSame('4,5 (1)', $line($this->guest, 'Note comme voyageur'));

        // Comme propriétaire : la moyenne des avis sur ses offres.
        OfferReview::factory()->for($booking->offer)->create(['rating' => 4]);
        OfferReview::factory()->for(Offer::factory()->for($this->owner, 'user')->create())->create(['rating' => 5]);
        $this->assertSame('4,5 (2)', $line($this->owner, 'Note comme propriétaire'));
    }
}
