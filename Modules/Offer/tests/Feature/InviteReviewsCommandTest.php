<?php

namespace Modules\Offer\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingReviewInvitation;
use Modules\Offer\Notifications\GuestReviewInvitation;
use Tests\TestCase;

/**
 * L'invitation à donner son avis, le lendemain de la fin d'un séjour ou d'une visite (décision 2026-11-22-invitation-avis).
 */
class InviteReviewsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
    }

    private function booking(int $endDaysAgo, BookingStatusEnum $status = BookingStatusEnum::ACCEPTED, string $type = 'stay'): Booking
    {
        $offer = Offer::factory()->create(['status' => 'published']);

        return Booking::factory()->for($offer)->for(User::factory()->create(['locale' => 'fr']))->status($status)->create([
            'type' => $type,
            'check_in' => today()->subDays($endDaysAgo + 2),
            'check_out' => $type === 'visit' ? null : today()->subDays($endDaysAgo),
            'guests' => $type === 'visit' ? null : 2,
        ]);
    }

    public function test_members_of_recently_completed_bookings_are_invited_once(): void
    {
        Notification::fake();
        $yesterday = $this->booking(1);
        $visit = $this->booking(1, type: 'visit');
        $old = $this->booking(10);
        $ongoing = $this->booking(-1);
        $pending = $this->booking(1, BookingStatusEnum::PENDING);
        $reviewed = $this->booking(1);
        $reviewed->offer->reviews()->create(['user_id' => $reviewed->user_id, 'booking_id' => $reviewed->getKey(), 'rating' => 4, 'comment' => 'Bien.']);

        $this->artisan('booking:invite-reviews')->assertSuccessful();

        Notification::assertSentTo($yesterday->user, BookingReviewInvitation::class, fn (BookingReviewInvitation $invitation): bool => $invitation->booking->is($yesterday));
        // Plus de visite (décision 2026-12-07-invitations-avis-sejour).
        foreach ([$visit, $old, $ongoing, $pending, $reviewed] as $booking) {
            Notification::assertNotSentTo($booking->user, BookingReviewInvitation::class);
        }
        $this->assertNotNull($yesterday->refresh()->review_invited_at);

        // Une seule fois.
        $this->artisan('booking:invite-reviews')->assertSuccessful();
        Notification::assertSentToTimes($yesterday->user, BookingReviewInvitation::class, 1);
    }

    public function test_the_owner_is_invited_once_to_rate_the_member_after_a_stay(): void
    {
        // Décision 2026-12-07-invitations-avis-sejour.
        Notification::fake();
        $stay = $this->booking(1);
        $visit = $this->booking(1, type: 'visit');
        $rated = $this->booking(1);
        $rated->guestReview()->create(['author_id' => $rated->offer->user_id, 'user_id' => $rated->user_id, 'rating' => 4]);
        // Déjà noté sur le logement : le propriétaire est invité quand même.
        $stay->offer->reviews()->create(['user_id' => $stay->user_id, 'booking_id' => $stay->getKey(), 'rating' => 4, 'comment' => 'Bien.']);

        $this->artisan('booking:invite-reviews')->assertSuccessful();
        $this->artisan('booking:invite-reviews')->assertSuccessful();

        Notification::assertSentToTimes($stay->offer->user, GuestReviewInvitation::class, 1);
        Notification::assertNotSentTo($stay->user, BookingReviewInvitation::class);
        Notification::assertNotSentTo($visit->offer->user, GuestReviewInvitation::class);
        Notification::assertNotSentTo($rated->offer->user, GuestReviewInvitation::class);
        $this->assertNotNull($stay->refresh()->guest_review_invited_at);
    }

    public function test_the_invitation_page_shows_the_booking_in_info(): void
    {
        // Décision 2026-12-07-avis-info-reservation : « Info » donne les lignes de la réservation.
        $booking = $this->booking(1);
        $this->artisan('booking:invite-reviews')->assertSuccessful();
        $owner = $booking->offer->user;
        $owner->forceFill(['locale' => 'fr'])->save();
        $id = $owner->notifications()->where('type', GuestReviewInvitation::class)->value('id');

        $page = $this->withToken($owner->createToken('t')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/notifications/'.$id)->assertOk()->json('data');
        $this->assertSame(['info'], array_column($page['menu'], 'key'));
        $this->assertContains('arrival', array_column($page['info_lines'], 'key'));
        $this->assertContains('departure', array_column($page['info_lines'], 'key'));
    }

    public function test_the_owner_invitation_opens_the_rating_form_and_names_the_member(): void
    {
        $booking = $this->booking(1);
        app()->setLocale('fr');

        $data = (new GuestReviewInvitation($booking))->toArray($booking->offer->user);
        $title = (string) $booking->offer->getTranslation('title', 'fr');
        $this->assertSame('Noter le membre', $data['title']);
        $this->assertSame('Le séjour de '.$booking->user->display_name.' '.$booking->period('fr').' à « '.$title.' ».', $data['body']);
        $this->assertSame(['/profile/offer.booking.review-guest?record='.$booking->getKey(), 'Laisser votre avis'], [$data['link'], $data['link_label']]);
        $this->assertSame($booking->offer_id, $data['offer_id']);
        // Sa réservation, pour « Info » ; pas `booking_id` (décision 2026-12-07-avis-info-reservation).
        $this->assertSame([(int) $booking->getKey(), false], [$data['review_booking_id'], array_key_exists('booking_id', $data)]);
        $this->assertSame((int) $booking->user_id, (new GuestReviewInvitation($booking))->notificationUserId($booking->offer->user));
    }

    public function test_the_invitation_opens_the_review_form_of_the_home(): void
    {
        $booking = $this->booking(1);
        $visit = $this->booking(1, type: 'visit');
        app()->setLocale('fr');

        $data = (new BookingReviewInvitation($booking))->toArray($booking->user);
        $title = (string) $booking->offer->getTranslation('title', 'fr');
        $this->assertSame('Votre avis', $data['title']);
        // « Votre séjour du … au … à « … ». », lu en entier sur la carte (décision 2026-12-07-texte-invitation-avis).
        $this->assertSame('Votre séjour '.$booking->period('fr').' à « '.$title.' ».', $data['body']);
        // Le formulaire d'avis, dans un panneau à sa hauteur (décision 2026-12-02-avis-en-panneau-demande).
        $this->assertSame(['/profile/offer.review?record='.$booking->getKey(), 'Laisser un avis'], [$data['link'], $data['link_label']]);
        $this->assertSame([['text' => $title, 'link' => '/offers/'.$booking->offer_id]], $data['text_links']);
        $this->assertArrayNotHasKey('booking_id', $data);
        $this->assertSame((int) $booking->getKey(), $data['review_booking_id']);
        $this->assertStringStartsWith('Votre visite de « ', (new BookingReviewInvitation($visit))->toArray($visit->user)['body']);
        $this->assertStringContainsString('Laissez un avis dans l\'app.', (new BookingReviewInvitation($booking))->toSms($booking->user));
    }

    public function test_accepted_bookings_whose_last_day_has_passed_become_completed_each_night(): void
    {
        // Décision 2026-11-22-statut-termine-enregistre.
        $past = $this->booking(1);
        $ongoing = $this->booking(-1);
        $pending = $this->booking(1, BookingStatusEnum::PENDING);
        $visit = $this->booking(2, type: 'visit');

        $this->artisan('booking:complete')->assertSuccessful();

        $this->assertSame(BookingStatusEnum::COMPLETED, $past->refresh()->status);
        $this->assertSame(BookingStatusEnum::COMPLETED, $visit->refresh()->status);
        $this->assertSame(BookingStatusEnum::ACCEPTED, $ongoing->refresh()->status);
        // Une demande en attente expire, mais ne devient pas terminée.
        $this->assertSame(BookingStatusEnum::PENDING, $pending->refresh()->status);
        $this->assertSame(['label' => 'Terminée', 'tone' => 'neutral'], $past->statusTag());
        $this->assertTrue($past->isCompleted());

        // Toujours invitée à donner son avis, et l'avis toujours permis.
        Notification::fake();
        $this->artisan('booking:invite-reviews')->assertSuccessful();
        Notification::assertSentTo($past->user, BookingReviewInvitation::class);
    }

    public function test_pending_bookings_whose_date_has_passed_become_expired_each_night(): void
    {
        // Décision 2026-11-22-statut-expire-enregistre.
        $past = $this->booking(1, BookingStatusEnum::PENDING);
        $upcoming = $this->booking(-3, BookingStatusEnum::PENDING);
        $accepted = $this->booking(1);

        $this->artisan('booking:expire')->assertSuccessful();

        $this->assertSame(BookingStatusEnum::EXPIRED, $past->refresh()->status);
        $this->assertSame(BookingStatusEnum::PENDING, $upcoming->refresh()->status);
        $this->assertSame(BookingStatusEnum::ACCEPTED, $accepted->refresh()->status);
        $this->assertTrue($past->isExpired());
        $this->assertFalse($past->isAwaitingAnswer());
        $this->assertFalse($past->isCancellable());
        $this->assertSame(['label' => 'Expirée', 'tone' => 'neutral'], $past->statusTag());
        $this->assertSame([(string) $past->getKey()], Booking::query()->expired()->pluck('id')->map(fn ($id): string => (string) $id)->all());
    }

    public function test_it_runs_every_morning(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('booking:complete')->expectsOutputToContain('booking:expire')->expectsOutputToContain('booking:invite-reviews')->assertSuccessful();
    }
}
