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
use Modules\Offer\Notifications\BookingReminder;
use Tests\TestCase;

/**
 * Le rappel de la veille d'un séjour ou d'une visite accepté, au membre et à l'hôte (décision 2026-12-02-rappel-la-veille).
 */
class RemindBookingsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
    }

    private function booking(int $inDays, BookingStatusEnum $status = BookingStatusEnum::ACCEPTED, string $type = 'stay'): Booking
    {
        $offer = Offer::factory()->for(User::factory()->create(['locale' => 'fr']))->create(['status' => 'published']);

        return Booking::factory()->for($offer)->for(User::factory()->create(['locale' => 'fr']))->status($status)->create([
            'type' => $type,
            'check_in' => today()->addDays($inDays),
            'check_out' => $type === 'visit' ? null : today()->addDays($inDays + 3),
            'guests' => $type === 'visit' ? null : 2,
        ]);
    }

    public function test_the_member_and_the_host_of_an_accepted_booking_starting_tomorrow_are_reminded_once(): void
    {
        Notification::fake();
        $tomorrow = $this->booking(1);
        $visit = $this->booking(1, type: 'visit');
        $later = $this->booking(3);
        $pending = $this->booking(1, BookingStatusEnum::PENDING);
        $cancelled = $this->booking(1, BookingStatusEnum::CANCELLED);

        $this->artisan('booking:remind')->assertSuccessful();

        Notification::assertSentTo($tomorrow->user, BookingReminder::class, fn (BookingReminder $reminder): bool => $reminder->booking->is($tomorrow) && ! $reminder->host);
        Notification::assertSentTo($tomorrow->offer->user, BookingReminder::class, fn (BookingReminder $reminder): bool => $reminder->host);
        Notification::assertSentTo($visit->user, BookingReminder::class);
        foreach ([$later, $pending, $cancelled] as $booking) {
            Notification::assertNotSentTo($booking->user, BookingReminder::class);
            Notification::assertNotSentTo($booking->offer->user, BookingReminder::class);
        }
        $this->assertNotNull($tomorrow->refresh()->reminded_at);

        // Une seule fois.
        $this->artisan('booking:remind')->assertSuccessful();
        Notification::assertSentToTimes($tomorrow->user, BookingReminder::class, 1);
    }

    public function test_the_texts_for_the_member_and_the_host(): void
    {
        app()->setLocale('fr');
        $stay = $this->booking(1);
        $visit = $this->booking(1, type: 'visit');
        $title = (string) $stay->offer->getTranslation('title', 'fr');

        $guest = (new BookingReminder($stay))->toArray($stay->user);
        $this->assertSame('C’est demain', $guest['title']);
        $this->assertSame('Votre séjour à « '.$title.' » commence demain ('.$stay->period('fr').').', $guest['body']);
        $this->assertSame(['/profile/lists/offer.bookings', 'Mes réservations'], [$guest['link'], $guest['link_label']]);

        $host = (new BookingReminder($stay, host: true))->toArray($stay->offer->user);
        $this->assertSame($stay->user->full_name.' arrive demain à « '.$title.' » ('.$stay->period('fr').').', $host['body']);
        $this->assertSame(['/offers/'.$stay->offer_id.'/calendar?day='.$stay->check_in->toDateString(), 'Calendrier'], [$host['link'], $host['link_label']]);

        $this->assertStringStartsWith('Votre visite de « ', (new BookingReminder($visit))->toArray($visit->user)['body']);
        $this->assertStringEndsWith(' demain ('.$visit->period('fr').').', (new BookingReminder($visit, host: true))->toArray($visit->offer->user)['body']);
    }
}
