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
use Modules\Offer\Notifications\BookingReminder;
use Modules\Offer\Services\BookingService;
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

        // Par e-mail et SMS (décision 2026-12-09-contrat-sans-notifications).
        $guest = (new BookingReminder($stay))->toMail($stay->user);
        $this->assertSame('Rappel : « '.$title.' » demain', $guest->subject);
        $this->assertSame('Votre séjour à « '.$title.' » commence demain ('.$stay->period('fr').').', $guest->introLines[0]);
        $this->assertStringContainsString('votre séjour à « '.$title.' » commence demain.', (new BookingReminder($stay))->toSms($stay->user));

        $host = (new BookingReminder($stay, host: true))->toMail($stay->offer->user);
        $this->assertSame($stay->user->display_name.' arrive demain à « '.$title.' » ('.$stay->period('fr').').', $host->introLines[0]);

        $this->assertStringStartsWith('Votre visite de « ', (new BookingReminder($visit))->toMail($visit->user)->introLines[0]);
        $this->assertStringEndsWith(' demain ('.$visit->period('fr').').', (new BookingReminder($visit, host: true))->toMail($visit->offer->user)->introLines[0]);
    }

    public function test_the_reminder_is_a_step_of_the_request_conversation_unread_by_both(): void
    {
        // Le rappel de la veille : une étape « C'est demain » de la conversation de la demande, non lue chez les deux,
        // et l'alerte à chacun (décision 2026-12-09-contrat-sans-notifications).
        Notification::fake();
        $stay = $this->booking(1);

        app(BookingService::class)->remind($stay);

        $conversation = $stay->conversation(Conversation::TOPIC_BOOKING);
        $step = $conversation->messages()->sole();
        $this->assertSame(['reminder', null, null], [$step->event, $step->body, $step->user_id]);
        $unread = fn (int|string $id): int => (int) $conversation->participants()->newPivotQuery()->where('user_id', $id)->value('unread_count');
        $this->assertSame([1, 1], [$unread($stay->user_id), $unread($stay->offer->user_id)]);
        Notification::assertSentTo($stay->user, BookingReminder::class, fn (BookingReminder $reminder): bool => ! $reminder->host);
        Notification::assertSentTo($stay->offer->user, BookingReminder::class, fn (BookingReminder $reminder): bool => $reminder->host);
        $this->assertNotNull($stay->refresh()->reminded_at);

        // Sur la page de la conversation, « C'est demain ».
        $page = $this->withToken($stay->user->createToken('t')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/conversations/'.$conversation->uuid)->assertOk()->json('data');
        $this->assertSame(['C’est demain'], array_column($page['history'], 'label'));
    }

    public function test_the_guest_reminder_gives_the_arrival_instructions(): void
    {
        // Décision 2026-12-11-rappel-instructions-arrivee : au client, dans l'e-mail ; dans le SMS, un renvoi à l'app ;
        // rien pour l'hôte ni sans instructions.
        $booking = $this->booking(1);
        $guest = new BookingReminder($booking);
        $host = new BookingReminder($booking, host: true);
        $this->assertStringNotContainsString('Instructions d’arrivée', implode("\n", $guest->toMail($booking->user)->introLines));

        $booking->offer->update(['details' => [...($booking->offer->details ?? []), 'arrival_instructions' => 'Code 4521, clés chez le gardien.']]);
        $booking->refresh();
        $guest = new BookingReminder($booking);
        $this->assertContains('Instructions d’arrivée : Code 4521, clés chez le gardien.', $guest->toMail($booking->user)->introLines);
        // Puis sa référence (décision 2026-12-12-reference-sms).
        $this->assertStringEndsWith('Les instructions d’arrivée sont dans l’app. Réf. '.$booking->refresh()->reference, $guest->toSms($booking->user));
        $this->assertStringNotContainsString('4521', $guest->toSms($booking->user));
        $host = new BookingReminder($booking, host: true);
        $this->assertStringNotContainsString('4521', implode("\n", $host->toMail($booking->offer->user)->introLines));
    }
}
