<?php

namespace Modules\Offer\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Notifications\BookingReviewInvitation;
use Modules\Offer\Notifications\GuestReviewInvitation;
use Modules\Offer\Services\BookingService;
use Modules\Offer\Support\BookingSpaceMenu;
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
        OfferReview::query()->create(['user_id' => $reviewed->user_id, 'booking_id' => $reviewed->getKey(), 'rating' => 4, 'comment' => 'Bien.']);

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
        $rated->guestReview()->create(['user_id' => $rated->offer->user_id, 'rating' => 4]);
        // Déjà noté sur le logement : le propriétaire est invité quand même.
        OfferReview::query()->create(['user_id' => $stay->user_id, 'booking_id' => $stay->getKey(), 'rating' => 4, 'comment' => 'Bien.']);

        $this->artisan('booking:invite-reviews')->assertSuccessful();
        $this->artisan('booking:invite-reviews')->assertSuccessful();

        Notification::assertSentToTimes($stay->offer->user, GuestReviewInvitation::class, 1);
        Notification::assertNotSentTo($stay->user, BookingReviewInvitation::class);
        Notification::assertNotSentTo($visit->offer->user, GuestReviewInvitation::class);
        Notification::assertNotSentTo($rated->offer->user, GuestReviewInvitation::class);
        $this->assertNotNull($stay->refresh()->guest_review_invited_at);
    }

    public function test_the_invitations_are_alerts_only_and_write_no_conversation(): void
    {
        // Contrat 2026-12-09-avis-sans-conversation : une invitation à un avis est une alerte (e-mail, SMS), rien de plus.
        Notification::fake();
        $booking = $this->booking(1);
        $this->artisan('booking:invite-reviews')->assertSuccessful();

        Notification::assertSentTo($booking->user, BookingReviewInvitation::class);
        Notification::assertSentTo($booking->offer->user, GuestReviewInvitation::class);
        $this->assertSame(0, Conversation::query()->count());
    }

    public function test_the_owner_invitation_names_the_member_by_mail_and_sms(): void
    {
        $booking = $this->booking(1);
        app()->setLocale('fr');

        $invitation = new GuestReviewInvitation($booking);
        $mail = $invitation->toMail($booking->offer->user);
        $title = (string) $booking->offer->getTranslation('title', 'fr');
        $this->assertSame('Noter '.$booking->user->display_name.' après « '.$title.' »', $mail->subject);
        $this->assertSame('Le séjour de '.$booking->user->display_name.' '.$booking->period('fr').' à « '.$title.' ».', $mail->introLines[0]);
        $this->assertStringContainsString('Donnez-lui une note dans l\'app.', $invitation->toSms($booking->offer->user));
    }

    public function test_the_invitation_names_the_stay_or_the_visit_by_mail_and_sms(): void
    {
        $booking = $this->booking(1);
        $visit = $this->booking(1, type: 'visit');
        app()->setLocale('fr');

        $mail = (new BookingReviewInvitation($booking))->toMail($booking->user);
        $title = (string) $booking->offer->getTranslation('title', 'fr');
        $this->assertSame('Votre avis sur « '.$title.' »', $mail->subject);
        // « Votre séjour du … au … à « … ». » (décision 2026-12-07-texte-invitation-avis).
        $this->assertSame('Votre séjour '.$booking->period('fr').' à « '.$title.' ».', $mail->introLines[0]);
        $this->assertStringStartsWith('Votre visite de « ', (new BookingReviewInvitation($visit))->toMail($visit->user)->introLines[0]);
        $this->assertStringContainsString('Laissez un avis dans l\'app.', (new BookingReviewInvitation($booking))->toSms($booking->user));
        // Le mot du propriétaire, joint (décision 2026-12-08-inviter-avis-message).
        $this->assertContains('Message : Merci !', (new BookingReviewInvitation($booking, 'Merci !'))->toMail($booking->user)->introLines);
    }

    public function test_the_invitation_mails_open_the_booking_page_in_the_app(): void
    {
        // Décision 2026-12-09-avis-lien-direct-email, contrat 2026-12-09-avis-sans-conversation : un bouton, un lien https
        // qui redirige vers la page de la réservation dans l'app.
        app()->setLocale('fr');
        $booking = $this->booking(1);
        $path = 'profile/menu/'.BookingSpaceMenu::name($booking);

        $member = (new BookingReviewInvitation($booking))->toMail($booking->user);
        $owner = (new GuestReviewInvitation($booking))->toMail($booking->offer->user);
        $this->assertSame(['Laisser un avis', url('/open/'.$path)], [$member->actionText, $member->actionUrl]);
        $this->assertSame(['Laisser votre avis', url('/open/'.$path)], [$owner->actionText, $owner->actionUrl]);
        $this->get('/open/'.$path)->assertRedirect('stay://'.$path);
        $this->get('/open/https://example.com')->assertNotFound();
    }

    public function test_an_invitation_by_the_owner_sends_his_word_without_keeping_it(): void
    {
        // Contrat 2026-12-09-avis-sans-conversation, question 3 : le mot part dans l'alerte, il n'est pas gardé.
        Notification::fake();
        $booking = $this->booking(1);
        $owner = $booking->offer->user;

        app(BookingService::class)->inviteReview($booking, '  Merci pour votre séjour !  ');
        app(BookingService::class)->inviteGuestReview($booking);

        Notification::assertSentTo($booking->user, BookingReviewInvitation::class, fn (BookingReviewInvitation $invitation): bool => $invitation->message === 'Merci pour votre séjour !');
        Notification::assertNotSentTo($owner, BookingReviewInvitation::class);
        Notification::assertSentTo($owner, GuestReviewInvitation::class);
        $this->assertNotNull($booking->refresh()->review_invited_at);
        $this->assertNotNull($booking->guest_review_invited_at);
        $this->assertSame(0, Conversation::query()->count());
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
