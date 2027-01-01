<?php

namespace Modules\Offer\Tests\Feature;

use Bza\Form\Support\DisplayTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Location\Support\CountryDay;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\NoStayDecisionEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingReminder;
use Modules\Offer\Services\BookingService;
use Modules\Offer\Services\OfferCalendar;
use Modules\Offer\Services\OfferStatistics;
use Modules\Offer\Support\ReviewPanel;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Notifications\PackReminder;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * « Aujourd'hui » est le jour du pays (contrat 2027-01-01-le-jour-du-pays). Il est 23 h 30 UTC le 1er janvier : 0 h 30 le 2 à Douala,
 * 12 h 30 le 2 à Auckland, 18 h 30 le 1er à New York.
 */
class CountryDayTest extends TestCase
{
    use RefreshDatabase;

    private User $host;

    private User $guest;

    /** @var array<string, Offer> */
    private array $offers = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['offer.domain' => 'rental']);
        $this->travelTo('2027-01-01 23:30:00');
        foreach (['CM' => 'Africa/Douala', 'US' => 'America/New_York', 'NZ' => 'Pacific/Auckland'] as $code => $zone) {
            Country::factory()->create(['code' => $code, 'currency' => 'XAF', 'timezone' => $zone]);
        }
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
        app()->setLocale('fr');
        [$this->host, $this->guest] = [$this->member(), $this->member()];
        foreach (Country::query()->pluck('id', 'code') as $code => $country) {
            $this->offers[$code] = Offer::factory()->for($this->host, 'user')->create(['country_id' => $country, 'status' => 'published', 'price' => '45000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        }
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now(), 'identified_at' => now()]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function booking(string $country, string $in, ?string $out = null, BookingStatusEnum $status = BookingStatusEnum::ACCEPTED): Booking
    {
        return Booking::factory()->for($this->offers[$country])->for($this->guest)->status($status)
            ->create(['check_in' => $in, 'check_out' => $out ?? Carbon::parse($in)->addDays(2)->toDateString()])->refresh();
    }

    private function pack(string $country, string $end, string $type = 'offer'): SubscriptionPack
    {
        return SubscriptionPack::query()->create(['type' => $type, 'name' => 'Pack '.$country, 'user_id' => $this->host->getKey(), 'country_id' => $this->offers[$country]->country_id, 'max_items' => 5, 'starts_at' => '2026-12-02', 'expires_at' => $end]);
    }

    /** @return list<string> les pays des réservations d'une requête */
    private function countries($query): array
    {
        return $query->with('country')->get()->map(fn ($row): string => $row->country->code)->sort()->values()->all();
    }

    public function test_a_booking_that_starts_today_in_its_country_is_no_longer_cancelled(): void
    {
        $bookings = collect(['CM', 'US', 'NZ'])->mapWithKeys(fn (string $code): array => [$code => $this->booking($code, '2027-01-02')]);
        $this->assertSame(['CM' => false, 'US' => true, 'NZ' => false], $bookings->map->isCancellable()->all());
        $this->assertSame(['CM' => false, 'US' => true, 'NZ' => false], $bookings->map->isAcceptedNotStarted()->all());
        $this->assertSame(['CM' => 'Arrivée aujourd’hui', 'US' => 'Arrivée demain', 'NZ' => 'Arrivée aujourd’hui'], $bookings->map->countdown('fr')->all());
        $this->assertSame(['CM' => true, 'US' => false, 'NZ' => true], $bookings->map->isNoStayDeclarable()->all());
        // Les listes et les compteurs disent pareil, ligne par ligne.
        $this->assertSame(['CM', 'NZ'], $this->countries(Booking::query()->inPeriod('today')));
        $this->assertSame(['CM', 'NZ'], $this->countries(Booking::query()->ongoing()));
        $this->assertSame(['US'], $this->countries(Booking::query()->inPeriod('upcoming')));
    }

    public function test_a_request_expires_and_a_stay_ends_with_the_day_of_its_country(): void
    {
        foreach (['CM', 'US', 'NZ'] as $code) {
            $this->booking($code, '2027-01-01', status: BookingStatusEnum::PENDING);
            $this->booking($code, '2026-12-30', '2027-01-01');
        }
        foreach (Booking::query()->with('country')->get() as $booking) {
            $over = $booking->country->code !== 'US';
            $this->assertSame($over, $booking->status === BookingStatusEnum::PENDING ? $booking->isExpired() : $booking->isCompleted());
        }
        $this->assertSame(['US'], $this->countries(Booking::query()->awaitingAnswer()));
        $this->assertSame(['CM', 'NZ'], $this->countries(Booking::query()->expired()));
        $this->assertSame(['US'], $this->countries(Booking::query()->acceptedNotOver()));
        $this->assertSame(['US'], $this->countries(Booking::query()->inStatusGroup('upcoming')));

        $this->artisan('booking:expire')->assertSuccessful();
        $this->artisan('booking:complete')->assertSuccessful();
        $this->assertSame(['CM', 'NZ'], $this->countries(Booking::query()->where('status', BookingStatusEnum::EXPIRED)));
        $this->assertSame(['CM', 'NZ'], $this->countries(Booking::query()->where('status', BookingStatusEnum::COMPLETED)));
    }

    public function test_a_late_cancellation_counts_from_midnight_in_the_country(): void
    {
        // Le 4 commence à Douala le 3 à 23 h UTC : 48 heures avant, le 1er à 23 h.
        $booking = $this->booking('CM', '2027-01-04');
        $this->travelTo('2027-01-01 23:00:00');
        $this->assertFalse($booking->isLateToCancel());
        $this->travelTo('2027-01-01 23:00:01');
        $this->assertTrue($booking->isLateToCancel());
        // À New York, le 2 à 5 h.
        $other = $this->booking('US', '2027-01-04');
        $this->travelTo('2027-01-02 05:00:00');
        $this->assertFalse($other->isLateToCancel());
        $this->travelTo('2027-01-02 05:01:00');
        app(BookingService::class)->cancel($other, 'Une fuite.', $this->host);
        $this->assertSame([true, BookingCancellationEnum::HOST], [$other->refresh()->cancelled_late, $other->cancellation_reason]);
    }

    public function test_reviews_close_with_the_day_of_the_country_even_after_a_restored_stay(): void
    {
        $last = Carbon::parse('2027-01-01')->subDays(Booking::query()->getModel()->newInstance(['check_in' => '2027-01-01'])->reviewDeadline()->diffInDays('2027-01-01', true));
        foreach (['CM', 'US', 'NZ'] as $code) {
            $this->booking($code, $last->copy()->subDays(2)->toDateString(), $last->toDateString(), BookingStatusEnum::COMPLETED);
            // Rétabli à 23 h 30 UTC, déjà le lendemain à Douala et à Auckland : un jour de plus.
            $restored = $this->booking($code, $last->copy()->subDays(4)->toDateString(), $last->copy()->subDays(2)->toDateString(), BookingStatusEnum::COMPLETED);
            $restored->forceFill(['no_stay_decision' => NoStayDecisionEnum::RESTORED, 'no_stay_decided_at' => $last->copy()->setTime(23, 30)])->save();
        }
        foreach (Booking::query()->get() as $booking) {
            $open = $booking->country->code === 'US' || $booking->no_stay_decision !== null;
            $this->assertSame($open, $booking->reviewsOpen());
            $this->assertSame(! $open, Booking::query()->whereKey($booking->getKey())->reviewsOver()->exists());
        }
    }

    public function test_the_calendar_shows_the_day_of_the_country(): void
    {
        $state = fn (array $month, string $date): string => collect($month['days'])->firstWhere('date', $date)['state'];
        $calendar = app(OfferCalendar::class);
        $this->assertSame('past', $state($calendar->month($this->offers['CM'], null, 'fr'), '2027-01-01'));
        $this->assertSame('free', $state($calendar->month($this->offers['US'], null, 'fr'), '2027-01-01'));
        // Toutes ses annonces d'un pays : le jour de ce pays.
        foreach (['CM' => 'past', 'US' => 'free', 'NZ' => 'past'] as $code => $expected) {
            $days = $this->withToken($this->host->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => $code])->getJson('/api/v1/my-offers/calendar')->assertOk()->json('data');
            $this->assertSame($expected, $state($days, '2027-01-01'));
        }

        $block = fn (string $code) => $this->withToken($this->host->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => $code])->putJson('/api/v1/offers/'.$this->offers[$code]->getKey().'/blocked-dates/2027-01-01');
        $block('CM')->assertUnprocessable();
        $block('US')->assertNoContent();
    }

    public function test_a_pack_runs_until_the_end_of_its_last_day_in_the_country(): void
    {
        foreach (['CM', 'US', 'NZ'] as $code) {
            $this->offers[$code]->joinPack($this->pack($code, '2027-01-01'));
        }
        $packs = SubscriptionPack::query()->where('name', 'like', 'Pack %');
        $this->assertSame(['US'], $this->countries($packs->clone()->running()));
        foreach ($packs->get() as $pack) {
            $this->assertSame($pack->country->code === 'US', $pack->isRunning());
        }
        $this->assertSame(['US'], $this->countries(Offer::query()->inDisplayPeriod()));
        foreach ($this->offers as $code => $offer) {
            $this->assertSame($code === 'US', $offer->fresh()->isInDisplayPeriod());
        }
        // Repris, un pack fini repart le 2 à Douala.
        $ended = $packs->clone()->where('name', 'Pack CM')->sole();
        $ended->extend(1);
        $this->assertSame(['2027-01-02', '2027-02-01'], [$ended->starts_at->toDateString(), $ended->expires_at->toDateString()]);
    }

    public function test_a_view_counts_on_the_day_of_the_country(): void
    {
        $ids = array_map(fn (Offer $offer): int => (int) $offer->getKey(), $this->offers);
        OfferStatistics::record(array_values($ids), 'views');
        OfferStatistics::record(array_values($ids), 'views');
        $days = DB::table(OfferStatistics::TABLE)->get()->mapWithKeys(fn ($row): array => [array_search((int) $row->offer_id, $ids, true) => substr($row->date, 0, 10).' × '.$row->views])->sortKeys()->all();
        $this->assertSame(['CM' => '2027-01-02 × 2', 'NZ' => '2027-01-02 × 2', 'US' => '2027-01-01 × 2'], $days);
        $this->assertSame(2, app(OfferStatistics::class)->last($this->offers['CM'], 'views', 1));
    }

    public function test_a_reminder_leaves_once_at_ten_in_the_country(): void
    {
        foreach (['CM', 'US', 'NZ'] as $code) {
            $this->booking($code, '2027-01-03');
            $this->offers[$code]->joinPack($this->pack($code, '2027-01-02'));
        }
        $sent = [];
        foreach (range(0, 47) as $hour) {
            $this->travelTo(Carbon::parse('2027-01-01 12:00:00')->addHours($hour));
            Notification::fake();
            $this->artisan('booking:remind', ['--hour' => 10])->assertSuccessful();
            $this->artisan('pack:remind', ['--hour' => 10])->assertSuccessful();
            foreach (Notification::sent($this->guest, BookingReminder::class) as $reminder) {
                $sent[] = now()->format('d H').' séjour';
            }
            foreach (Notification::sent($this->host, PackReminder::class)->where('event', PackReminder::LAST_DAY) as $reminder) {
                $sent[] = now()->format('d H').' pack';
            }
        }
        // 10 h le 2 : à Auckland, le 1er à 21 h UTC ; à Douala, le 2 à 9 h ; à New York, le 2 à 15 h.
        $this->assertSame(['01 21 séjour', '01 21 pack', '02 09 séjour', '02 09 pack', '02 15 séjour', '02 15 pack'], $sent);
    }

    /** Sans fuseau, un pays suit l'heure du serveur, et ses rappels partent aussi (contrôle du 2027-01-01). */
    public function test_a_country_without_a_time_zone_keeps_its_reminders(): void
    {
        $this->offers['US']->country->update(['timezone' => null]);
        $this->booking('US', '2027-01-03');
        $sent = [];
        foreach (range(0, 47) as $hour) {
            $this->travelTo(Carbon::parse('2027-01-01 12:00:00')->addHours($hour));
            Notification::fake();
            $this->artisan('booking:remind', ['--hour' => 10])->assertSuccessful();
            foreach (Notification::sent($this->guest, BookingReminder::class) as $reminder) {
                $sent[] = now()->format('d H');
            }
        }
        $this->assertSame(['02 10'], $sent);
    }

    /** Un jour reste ce jour à l'écran, même dans un pays en retard sur l'heure du serveur. */
    public function test_a_review_deadline_is_written_as_its_own_day(): void
    {
        $booking = $this->booking('US', '2026-12-28', '2026-12-30', BookingStatusEnum::COMPLETED);
        $deadline = $booking->reviewDeadline()->locale('fr')->isoFormat('ll');
        request()->headers->set('X-Country', 'US');
        $this->assertSame('America/New_York', DisplayTime::zone());
        $this->assertStringContainsString($deadline, ReviewPanel::rule($booking, false));
    }

    /** À chaque heure, le jour d'un modèle et celui d'une requête sont les mêmes, décalage d'un mois et changement d'heure compris. */
    public function test_the_query_and_the_model_always_agree(): void
    {
        foreach (['Asia/Kolkata', 'Pacific/Kiritimati', 'Pacific/Pago_Pago', null] as $zone) {
            Country::factory()->create(['timezone' => $zone]);
        }
        $shift = fn (Carbon $today): Carbon => $today->subMonthsNoOverflow(1);
        foreach (['2027-01-01 00:30:00', '2027-03-14 00:30:00', '2027-10-31 00:30:00'] as $start) {
            foreach (range(0, 23) as $hour) {
                $this->travelTo(Carbon::parse($start)->addHours($hour));
                $day = app(CountryDay::class);
                $rows = DB::table('countries')->select('id')->selectRaw($day->sqlToday('countries.id').' as today, '.$day->sqlToday('countries.id', $shift).' as before, '.$day->sqlMidnight('countries.id').' as midnight')->get();
                foreach ($rows as $row) {
                    $today = $day->today((int) $row->id);
                    $this->assertSame([$today->toDateString(), $shift($today->copy())->toDateString(), $day->midnight($today, (int) $row->id)->toDateTimeString()], [$row->today, $row->before, $row->midnight]);
                    $this->assertTrue($day->dayOf(now(), (int) $row->id)->equalTo($today));
                }
            }
        }
    }

    /** Le garde-fou : rien de ce qui a un pays ne reprend le jour du serveur. */
    public function test_no_code_reads_the_day_of_the_server(): void
    {
        // La date proposée par défaut dans une formule du back-office : sans pays choisi encore.
        $allowed = ['SubscriptionForm.php'];
        $files = Finder::create()->files()->name('*.php')->notName($allowed)
            ->in(array_map(base_path(...), ['app', 'Modules/Offer/app', 'Modules/Subscription/app', 'Modules/Partner/app', 'Modules/Conversation/app']));
        $found = [];
        $without = fn (string $source, array $tokens): string => implode('', array_map(fn ($token): string => is_array($token) ? (in_array($token[0], $tokens, true) ? '' : $token[1]) : $token, token_get_all($source)));
        foreach ($files as $file) {
            $code = $without($file->getContents(), [T_COMMENT, T_DOC_COMMENT]);
            // `date()` de PHP, et non celui d'une requête, écrit dans un texte.
            $calls = $without($file->getContents(), [T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE]);
            if (preg_match('/(?<!function )(?<![\w>:$])today\(|Carbon::(today|tomorrow|yesterday)\(|\b(now|today)\(\)->(startOfDay|endOfDay|toDateString|locale|isoFormat|format|year|month|day)\b|->is(Today|Tomorrow|Yesterday)\(|cur(rent_)?date\b/i', $code) === 1
                || preg_match('/(?<!function )(?<![\w>:$])date\(/', $calls) === 1) {
                $found[] = $file->getRelativePathname();
            }
        }
        $this->assertSame([], $found, 'Le jour du pays se lit par HasLocalDay ou CountryDay (contrat 2027-01-01-le-jour-du-pays).');
    }
}
