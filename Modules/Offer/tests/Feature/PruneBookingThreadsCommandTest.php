<?php

namespace Modules\Offer\Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Tests\TestCase;

/**
 * Le fil d'une demande close est supprimé en entier, son délai passé ; la demande reste et sa carte ouvre sa page
 * réduite (décision 2026-12-07-fil-demande-supprime-apres-cloture).
 */
class PruneBookingThreadsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
    }

    /** Une demande et deux notifications de son fil, la plus ancienne vieille de `$age` jours. */
    private function booking(BookingStatusEnum $status, array $attributes = [], int $age = 200): Booking
    {
        $booking = Booking::factory()->for(Offer::factory()->create(['status' => 'published']))->for(User::factory()->create())->status($status)->create($attributes);
        foreach ([$age, 1] as $days) {
            $booking->user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'Test', 'thread' => $booking->thread(), 'data' => ['title' => 'T', 'booking_id' => $booking->getKey()]])
                ->forceFill(['created_at' => now()->subDays($days)])->saveQuietly();
        }

        return $booking;
    }

    private function threadCount(Booking $booking): int
    {
        return DatabaseNotification::query()->where('thread', $booking->thread())->count();
    }

    public function test_only_closed_requests_past_their_delay_lose_their_whole_thread(): void
    {
        $refusedOld = $this->booking(BookingStatusEnum::REFUSED, ['answered_at' => now()->subDays(31)]);
        $refusedRecent = $this->booking(BookingStatusEnum::REFUSED, ['answered_at' => now()->subDays(29)]);
        $cancelledOld = $this->booking(BookingStatusEnum::CANCELLED, ['cancelled_at' => now()->subDays(31)]);
        $completedOld = $this->booking(BookingStatusEnum::COMPLETED, ['check_in' => today()->subDays(95), 'check_out' => today()->subDays(91)]);
        $completedRecent = $this->booking(BookingStatusEnum::COMPLETED, ['check_in' => today()->subDays(60), 'check_out' => today()->subDays(55)]);
        // Acceptée longtemps à l'avance, séjour à venir : jamais touchée.
        $upcoming = $this->booking(BookingStatusEnum::ACCEPTED, ['check_in' => today()->addDays(30), 'check_out' => today()->addDays(35)]);

        $this->artisan('booking:prune-threads')->assertSuccessful();

        foreach ([$refusedOld, $cancelledOld, $completedOld] as $gone) {
            $this->assertSame(0, $this->threadCount($gone));
            $this->assertNotNull($gone->refresh()->thread_pruned_at);
        }
        foreach ([$refusedRecent, $completedRecent, $upcoming] as $kept) {
            $this->assertSame(2, $this->threadCount($kept));
        }
        $this->assertSame(6, Booking::query()->count());
    }

    public function test_the_delays_are_set_in_the_back_office(): void
    {
        Setting::query()->create(['closed_thread_days' => 10]);
        $refused = $this->booking(BookingStatusEnum::REFUSED, ['answered_at' => now()->subDays(11)]);

        $this->artisan('booking:prune-threads')->assertSuccessful();

        $this->assertSame(0, $this->threadCount($refused));
    }

    public function test_the_daily_prune_keeps_request_threads(): void
    {
        // Le fil d'une demande à venir, vieux de 200 jours : `notification:prune` ne le touche pas.
        $upcoming = $this->booking(BookingStatusEnum::ACCEPTED, ['check_in' => today()->addDays(30), 'check_out' => today()->addDays(35)]);
        $other = User::factory()->create()->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'Test', 'data' => ['title' => 'Vieille']]);
        $other->forceFill(['created_at' => now()->subDays(200)])->saveQuietly();

        $this->artisan('notification:prune')->assertSuccessful();

        $this->assertSame(2, $this->threadCount($upcoming));
        $this->assertNull(DatabaseNotification::query()->find($other->getKey()));
    }

    public function test_a_request_without_thread_opens_its_short_page(): void
    {
        $booking = $this->booking(BookingStatusEnum::REFUSED, ['answered_at' => now()->subDays(40)]);
        $this->artisan('booking:prune-threads')->assertSuccessful();
        $owner = $booking->offer->user;
        $owner->forceFill(['locale' => 'fr'])->save();

        $form = $this->withToken($owner->createToken('t')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/forms/offer.booking.summary?record='.$booking->getKey())->assertOk()->json('data');
        $this->assertSame('Demande de séjour', $form['title']);
        $this->assertSame(['offer', 'guest', 'dates', 'guests', 'total', 'status'], array_column($form['fields'], 'name'));
        // Pas de bouton ni d'envoi.
        $this->assertTrue($form['submit']['hidden']);
        $this->assertArrayNotHasKey('endpoint', $form['submit']);

        // Un autre compte : 404.
        $this->app['auth']->forgetGuards();
        $this->withToken(User::factory()->create()->createToken('t')->plainTextToken)->withHeaders(['X-Country' => 'CM'])
            ->getJson('/api/v1/forms/offer.booking.summary?record='.$booking->getKey())->assertNotFound();
    }
}
