<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Enums\NoStayDecisionEnum;
use Modules\Offer\Forms\BookingAcceptForm;
use Modules\Offer\Forms\BookingRefuseForm;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\MissedBookings;
use Tests\TestCase;

/**
 * Les absences établies, lues par l'autre membre avant de réserver ou de répondre (contrat 2026-12-26-absences-visibles).
 */
class MissedBookingsApiTest extends TestCase
{
    use RefreshDatabase;

    private User $host;

    private User $guest;

    private Offer $offer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
        $this->travelTo(today()->setTime(10, 0));
        $this->host = $this->member();
        $this->guest = $this->member();
        $this->offer = $this->offerOf($this->host);
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now(), 'identified_at' => now()]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function offerOf(User $host): Offer
    {
        return Offer::factory()->for($host, 'user')->create(['status' => 'published', 'price' => '45000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    /**
     * Une absence du client (`$absent` = le client) ou de l'annonceur, dite par `$other`, arrivée il y a `$ago` jours ; confirmée
     * sauf si `$more` dit autre chose.
     *
     * @param  array<string, mixed>  $more
     */
    private function missed(User $absent, bool $host, BookingTypeEnum $type, ?User $other = null, int $ago = 30, array $more = ['no_stay_decision' => NoStayDecisionEnum::CONFIRMED]): Booking
    {
        $other ??= $this->member();
        $in = today()->subDays($ago);
        $factory = Booking::factory()->for($host ? $this->offer : $this->offerOf($other))->for($host ? $other : $absent)->status(BookingStatusEnum::CANCELLED);
        $booking = ($type === BookingTypeEnum::VISIT ? $factory->visit() : $factory)->create(['check_in' => $in, 'check_out' => $type === BookingTypeEnum::VISIT ? null : $in->copy()->addDays(2)]);
        $booking->forceFill(['cancelled_at' => $in, 'cancellation_reason' => $host ? BookingCancellationEnum::NO_ACCESS : BookingCancellationEnum::GUEST_ABSENT, ...$more])->save();

        return $booking;
    }

    private function shown(User $member, bool $host, BookingTypeEnum $type = BookingTypeEnum::STAY): int
    {
        return MissedBookings::shown($member, $host, $type);
    }

    private function pending(BookingTypeEnum $type = BookingTypeEnum::STAY): Booking
    {
        $factory = Booking::factory()->for($this->offer)->for($this->guest)->status(BookingStatusEnum::PENDING);
        $in = today()->addDays(10);

        return ($type === BookingTypeEnum::VISIT ? $factory->visit() : $factory)->create(['check_in' => $in, 'check_out' => $type === BookingTypeEnum::VISIT ? null : $in->copy()->addDays(2)]);
    }

    public function test_only_established_absences_count(): void
    {
        $this->missed($this->guest, false, BookingTypeEnum::STAY);
        $second = $this->missed($this->guest, false, BookingTypeEnum::STAY, more: ['contested_at' => now()]);
        $this->assertSame(0, $this->shown($this->guest, false), 'contestée, en attente');

        $second->forceFill(['no_stay_decision' => NoStayDecisionEnum::CONFIRMED])->save();
        $this->assertSame(2, $this->shown($this->guest, false), 'confirmée');

        // Rétablie, même annulée ensuite pour une autre raison.
        $second->forceFill(['no_stay_decision' => NoStayDecisionEnum::RESTORED, 'status' => BookingStatusEnum::COMPLETED])->save();
        $this->assertSame(0, $this->shown($this->guest, false), 'rétablie');

        // Une annulation ordinaire n'est pas une absence.
        $this->missed($this->guest, false, BookingTypeEnum::STAY, more: ['cancellation_reason' => BookingCancellationEnum::HOST]);
        $this->assertSame(0, $this->shown($this->guest, false));
    }

    public function test_uncontested_it_counts_the_day_after_the_deadline(): void
    {
        $this->missed($this->guest, false, BookingTypeEnum::VISIT);
        $visit = $this->missed($this->guest, false, BookingTypeEnum::VISIT, ago: Setting::reviewDays(), more: []);
        $this->assertTrue($visit->canContestNoStay($this->guest));
        $this->assertSame(0, $this->shown($this->guest, false, BookingTypeEnum::VISIT));

        $this->travel(1)->days();
        $this->assertFalse($visit->canContestNoStay($this->guest));
        $this->assertSame(2, $this->shown($this->guest, false, BookingTypeEnum::VISIT));
    }

    public function test_people_are_counted_not_declarations_and_only_for_twelve_months(): void
    {
        $insistent = $this->member();
        foreach (range(1, 10) as $time) {
            $this->missed($this->guest, false, BookingTypeEnum::STAY, $insistent, 20 + $time);
        }
        $this->assertSame(0, $this->shown($this->guest, false));

        $old = $this->missed($this->guest, false, BookingTypeEnum::STAY);
        $this->assertSame(2, $this->shown($this->guest, false));
        $old->forceFill(['check_in' => today()->subMonthsNoOverflow(12)])->save();
        $this->assertSame(0, $this->shown($this->guest, false));
        $old->forceFill(['check_in' => today()->subMonthsNoOverflow(12)->addDay()])->save();
        $this->assertSame(2, $this->shown($this->guest, false));
    }

    public function test_stays_and_visits_and_both_roles_are_apart(): void
    {
        $this->missed($this->host, true, BookingTypeEnum::STAY);
        $this->missed($this->host, true, BookingTypeEnum::VISIT);
        $this->assertSame([0, 0], [$this->shown($this->host, true), $this->shown($this->host, true, BookingTypeEnum::VISIT)]);

        $this->missed($this->host, true, BookingTypeEnum::VISIT);
        $this->assertSame([0, 2, 0], [$this->shown($this->host, true), $this->shown($this->host, true, BookingTypeEnum::VISIT), $this->shown($this->host, false, BookingTypeEnum::VISIT)]);
        $counts = app(MemberModeration::class)->noStayCounts($this->host);
        $this->assertSame(['stays' => ['total' => 1, 'shown' => 0], 'visits' => ['total' => 2, 'shown' => 2]], $counts['no_access']);
    }

    public function test_the_guest_reads_it_in_the_booking_form_with_his_choice(): void
    {
        $notices = fn (): array => collect($this->asUser($this->guest)->getJson('/api/v1/forms/offer.booking?record='.$this->offer->getKey())->assertOk()->json('data.fields'))
            ->filter(fn (array $field): bool => ($field['notice'] ?? null) !== null)->map(fn (array $field): array => [$field['notice'], $field['visible_when']['values'] ?? [$field['visible_when']['value']]])->pluck(1, 0)->all();
        $this->assertSame([], $notices());

        foreach ([1, 2] as $time) {
            $this->missed($this->host, true, BookingTypeEnum::STAY);
        }
        $this->assertSame(['Cet annonceur n\'a pas honoré 2 séjours.' => ['stay', '']], $notices());

        foreach ([1, 2, 3] as $time) {
            $this->missed($this->host, true, BookingTypeEnum::VISIT);
        }
        $this->assertSame(['Cet annonceur n\'a pas honoré 2 séjours.' => ['stay', ''], 'Cet annonceur a été absent à 3 visites.' => ['visit']], $notices());

        // Pas sur la page de l'annonce.
        $page = $this->asUser($this->guest)->getJson('/api/v1/offers/'.$this->offer->getKey())->assertOk()->getContent();
        $this->assertStringNotContainsString('honor', json_encode(json_decode($page), JSON_UNESCAPED_UNICODE));
        $this->assertStringNotContainsString('absent', $page);
    }

    public function test_the_host_reads_it_before_answering(): void
    {
        $stay = $this->pending();
        $visit = $this->pending(BookingTypeEnum::VISIT);
        foreach ([1, 2] as $time) {
            $this->missed($this->guest, false, BookingTypeEnum::STAY);
            $this->missed($this->guest, false, BookingTypeEnum::VISIT);
        }
        $said = ['Ce client n\'a pas honoré 2 séjours.', 'Ce client a été absent à 2 visites.'];
        foreach ([[$stay, $said[0], $said[1]], [$visit, $said[1], $said[0]]] as [$booking, $own, $other]) {
            foreach ([BookingAcceptForm::name(), BookingRefuseForm::name()] as $form) {
                $subtitle = $this->asUser($this->host)->getJson("/api/v1/forms/{$form}?record={$booking->getKey()}")->assertOk()->json('data.avatar.subtitle');
                $this->assertStringEndsWith("\n".$own, $subtitle);
                $this->assertStringNotContainsString($other, $subtitle);
            }
            $client = $this->block($booking, $this->host);
            $this->assertSame($own, $client);
            // Le client ne lit pas les siennes sur sa réservation.
            $this->assertStringNotContainsString($own, json_encode($this->pageOf($booking, $this->guest), JSON_UNESCAPED_UNICODE));
        }

        // Une fois la réponse donnée, elle quitte la page.
        $stay->forceFill(['status' => BookingStatusEnum::ACCEPTED])->save();
        $this->assertNull($this->block($stay, $this->host));
    }

    /** @return array<string, mixed> */
    private function pageOf(Booking $booking, User $user): array
    {
        app()->setLocale('fr');

        return app(BookingSpaceMenu::class)->resolve($user, (string) $booking->getKey());
    }

    private function block(Booking $booking, User $user): ?string
    {
        return collect($this->pageOf($booking, $user)['data'])->firstWhere('key', 'missed')['description'] ?? null;
    }

    public function test_the_profile_says_it_only_from_a_booking_between_the_two(): void
    {
        $booking = $this->pending(BookingTypeEnum::VISIT);
        foreach ([1, 2] as $time) {
            $this->missed($this->guest, false, BookingTypeEnum::STAY);
            $this->missed($this->guest, false, BookingTypeEnum::VISIT);
            $this->missed($this->host, true, BookingTypeEnum::VISIT);
        }
        $missed = fn (User $reader, User $member, string $query = ''): array => collect($this->asUser($reader)->getJson('/api/v1/members/'.$member->getKey().$query)->assertOk()->json('data.facts'))
            ->whereIn('label', ['Absent à des visites', 'Séjours non honorés'])->map(fn (array $fact): string => $fact['label'].' : '.$fact['value'])->values()->all();

        $from = '?booking='.$booking->getKey();
        $this->assertSame(['Absent à des visites : 2'], $missed($this->host, $this->guest, $from));
        $this->assertSame(['Absent à des visites : 2'], $missed($this->guest, $this->host, $from));
        $this->assertSame([], $missed($this->host, $this->guest));
        $this->assertSame([], $missed($this->guest, $this->host));
        // La réservation d'un autre ne l'ouvre pas.
        $this->assertSame([], $missed($this->member(), $this->guest, $from));
    }

    public function test_the_other_is_told_before_it_counts(): void
    {
        $booking = $this->missed($this->guest, false, BookingTypeEnum::STAY, $this->host, 2, []);
        $warning = 'Sans contestation, cette absence pourra être comptée et montrée à d\'autres membres.';
        $of = fn (User $user): string => (string) collect($this->pageOf($booking, $user)['data'])->firstWhere('key', 'no_stay')['label'];
        $this->assertStringContainsString($warning, $of($this->guest));
        $this->assertStringNotContainsString($warning, $of($booking->host));
        foreach (['guest_absent', 'no_access', 'no_access_visit'] as $key) {
            $this->assertStringEndsWith($warning, __('offer::booking.notify.'.$key.'.body', [], 'fr'));
            $this->assertStringNotContainsString('comptée', __('offer::booking.notify.'.$key.'.sms', [], 'fr'));
        }
    }

    public function test_the_form_asks_the_bookings_once(): void
    {
        $queries = 0;
        DB::listen(function ($query) use (&$queries): void {
            $queries += str_contains($query->sql, 'no_stay_decision') ? 1 : 0;
        });
        $this->asUser($this->guest)->getJson('/api/v1/forms/offer.booking?record='.$this->offer->getKey())->assertOk();
        $this->assertSame(1, $queries);
    }

    public function test_the_texts_are_in_the_three_languages(): void
    {
        $texts = fn (string $locale): array => Arr::dot((array) trans('offer::booking.missed', [], $locale));
        foreach (['en', 'de'] as $locale) {
            $this->assertSame(array_keys($texts('fr')), array_keys($texts($locale)));
            $this->assertSame([], array_intersect_assoc($texts('fr'), $texts($locale)));
        }
    }
}
