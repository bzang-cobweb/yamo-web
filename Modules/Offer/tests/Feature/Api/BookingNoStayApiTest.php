<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Location\Models\Region;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\NoStayDecisionEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Notifications\BookingRequestCancelled;
use Modules\Offer\Notifications\BookingReviewInvitation;
use Modules\Offer\Services\BookingService;
use Modules\Offer\Services\OfferAvailability;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\ReviewsToGive;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Dire qu'un séjour n'a pas eu lieu, le contester, et la décision de l'équipe (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
 */
class BookingNoStayApiTest extends TestCase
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
        $this->offer = Offer::factory()->for($this->host, 'user')->create([
            'status' => 'published', 'price' => '45000', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished'],
        ]);
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr', 'email_verified_at' => now(), 'identified_at' => now()]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }

    /** Un séjour arrivé il y a `$since` jours, de `$nights` nuits. */
    private function stay(int $since = 0, int $nights = 5, BookingStatusEnum $status = BookingStatusEnum::ACCEPTED): Booking
    {
        $in = today()->subDays($since);

        return Booking::factory()->for($this->offer)->for($this->guest)->status($status)->create(['check_in' => $in, 'check_out' => $in->copy()->addDays($nights)]);
    }

    private function send(User $user, Booking $booking, string $route, array $data = ['message' => 'Personne à la porte.']): TestResponse
    {
        return $this->asUser($user)->postJson("/api/v1/bookings/{$booking->getKey()}/{$route}", $data);
    }

    /** Déclaré par l'annonceur, contesté par le client. */
    private function contested(int $since = 0, int $nights = 5): Booking
    {
        $booking = $this->stay($since, $nights);
        $this->send($this->host, $booking, 'no-stay')->assertNoContent();
        $this->send($this->guest, $booking, 'contest', ['message' => "J'y étais."])->assertNoContent();

        return $booking->refresh();
    }

    private function decide(Booking $booking, NoStayDecisionEnum $decision, ?string $note = null): Booking
    {
        return app(BookingService::class)->decideNoStay($booking, $decision, null, $note)->refresh();
    }

    /** @return array<string, mixed> */
    private function page(Booking $booking, User $user): array
    {
        app()->setLocale('fr');

        return app(BookingSpaceMenu::class)->resolve($user, (string) $booking->getKey());
    }

    private function block(Booking $booking, User $user): ?string
    {
        $first = collect($this->page($booking, $user)['data'])->first();
        if ($first['key'] !== 'no_stay') {
            return null;
        }
        // En rouge, avant tous les blocs.
        $this->assertSame([true, true], [$first['destructive'], $first['info']]);
        $this->assertArrayNotHasKey('description', $first);

        return $first['label'];
    }

    private function step(Booking $booking, string $event, User $reader): string
    {
        app()->setLocale('fr');

        return (string) $booking->conversationStepText($booking->conversation(Conversation::TOPIC_BOOKING)->messages()->where('event', $event)->sole(), $reader);
    }

    /** @return array{subject: string, text: string, sms: string} */
    private function cancelledMail(User $user): array
    {
        $sent = [];
        Notification::assertSentToTimes($user, BookingRequestCancelled::class, 1);
        Notification::assertSentTo($user, BookingRequestCancelled::class, function (BookingRequestCancelled $notification) use (&$sent, $user): bool {
            app()->setLocale('fr');
            $mail = $notification->toMail($user);
            $sent = ['subject' => (string) $mail->subject, 'text' => implode("\n", array_map(strval(...), $mail->introLines)), 'sms' => $notification->toSms($user)];

            return true;
        });

        return $sent;
    }

    private function notices(User $user): array
    {
        return Notification::sent($user, MemberNotice::class)->map(fn (MemberNotice $notice): string => $notice->subject.' | '.$notice->text)->all();
    }

    /** @return array<string, array{0: string}> */
    public static function members(): array
    {
        return ['le client' => ['guest'], "l'annonceur" => ['host']];
    }

    #[DataProvider('members')]
    public function test_a_stay_is_declared_from_arrival_to_two_days_after_and_never_past_departure(string $member): void
    {
        $user = $this->{$member};
        // [arrivé il y a, nuits, déclarable]
        foreach ([[-1, 5, false], [0, 5, true], [2, 5, true], [3, 5, false], [0, 1, true], [1, 1, true], [2, 1, false]] as [$since, $nights, $open]) {
            $booking = $this->stay($since, $nights);
            $form = $this->page($booking, $user)['footer']['form'] ?? null;
            $this->assertSame($open, $form === 'offer.booking.no-stay', "{$since}/{$nights}");
            $this->asUser($user)->getJson('/api/v1/forms/offer.booking.no-stay?record='.$booking->getKey())->assertStatus($open ? 200 : 403);
            $this->send($user, $booking, 'no-stay')->assertStatus($open ? 204 : 403);
            $this->assertSame($open ? BookingStatusEnum::CANCELLED : BookingStatusEnum::ACCEPTED, $booking->refresh()->status);
            // La veille : « Annuler », comme avant ; ensuite, plus jamais.
            $this->assertSame($since < 0, $form === 'offer.booking.cancel');
        }
    }

    public function test_only_an_accepted_stay_and_its_two_members(): void
    {
        $this->send($this->host, $this->stay(status: BookingStatusEnum::PENDING), 'no-stay')->assertForbidden();

        $booking = $this->stay();
        $this->send($this->member(), $booking, 'no-stay')->assertNotFound();
        $this->send($this->member(), $booking, 'contest')->assertNotFound();
        $this->send($this->guest, $booking, 'contest')->assertForbidden();
        $this->send($this->host, $booking, 'no-stay', ['message' => ''])->assertUnprocessable();
        $this->assertSame(BookingStatusEnum::ACCEPTED, $booking->refresh()->status);
    }

    public function test_the_panel_warns_and_tells_the_guest_he_can_report(): void
    {
        $booking = $this->stay();
        $form = fn (User $user): array => $this->asUser($user)->getJson('/api/v1/forms/offer.booking.no-stay?record='.$booking->getKey())->assertOk()->json('data');
        [$host, $guest] = [$form($this->host), $form($this->guest)];
        $this->assertStringContainsString("C'est sans retour de votre part.", $host['description']);
        $this->assertStringNotContainsString('signaler', $host['description']);
        $this->assertStringContainsString('vous pouvez aussi la signaler', $guest['description']);
        // Le titre de l'annonce sous celui du panneau, à la déclaration comme à la contestation.
        $title = $this->offer->getTranslation('title', 'fr');
        $this->assertSame([$title, $title], [$host['navigation_subtitle'], $guest['navigation_subtitle']]);
        $this->assertSame("Le client n'est pas venu", $this->page($booking, $this->host)['footer']['label']);
        $this->assertSame("Je n'ai pas pu séjourner", $this->page($booking, $this->guest)['footer']['label']);
        $this->send($this->host, $booking, 'no-stay')->assertNoContent();
        $this->asUser($this->guest)->getJson('/api/v1/forms/offer.booking.contest?record='.$booking->getKey())->assertOk()
            ->assertJsonPath('data.navigation_subtitle', $title)
            // En note, le texte de la page.
            ->assertJsonPath('data.notice', $this->block($booking->refresh(), $this->guest));
    }

    public function test_the_host_says_the_guest_did_not_come(): void
    {
        $booking = $this->stay();
        $this->send($this->host, $booking, 'no-stay')->assertNoContent();
        $booking->refresh();
        $this->assertSame(BookingCancellationEnum::GUEST_ABSENT, $booking->cancellation_reason);
        $this->assertFalse($booking->cancelled_late);
        // Une seule déclaration : la suivante, de l'un ou de l'autre, est refusée.
        $this->send($this->host, $booking, 'no-stay')->assertForbidden();
        $this->send($this->guest, $booking, 'no-stay')->assertForbidden();

        // Les nuits qui restent sont libres, l'annonce se retire, le fil reste ouvert.
        $this->assertFalse(app(OfferAvailability::class)->conflicts($this->offer, $booking->type, today()->addDay(), today()->addDays(3)));
        $this->assertTrue($booking->acceptsMessages(Conversation::TOPIC_BOOKING));

        $sent = $this->cancelledMail($this->guest);
        $name = $this->host->display_name;
        $deadline = $booking->check_out->copy()->addDays(14)->locale('fr')->isoFormat('ll');
        $this->assertStringContainsString("{$name} a indiqué que vous n'êtes pas venu à", $sent['text']);
        $this->assertStringContainsString("contestez jusqu'au {$deadline}", $sent['text']);
        $this->assertStringContainsString('Personne à la porte.', $sent['text']);
        $this->assertStringContainsString('Personne à la porte.', $sent['sms']);
        $this->assertStringNotContainsStringIgnoringCase('tardive', implode(' ', $sent));
        Notification::assertNotSentTo($this->host, BookingRequestCancelled::class);

        $this->assertSame("Le client n'est pas venu.\nPersonne à la porte.", $this->step($booking, 'guest_absent', $this->guest));
        $this->assertSame("L'annonceur dit que vous n'êtes pas venu.\nSi c'est faux, contestez jusqu'au {$deadline}. Sans contestation, cette absence pourra être comptée et montrée à d'autres membres.", $this->block($booking, $this->guest));
        $this->assertSame("Vous avez dit que le client n'est pas venu.", $this->block($booking, $this->host));
        $this->assertSame('offer.booking.contest', $this->page($booking, $this->guest)['footer']['form']);
        $this->assertNull($this->page($booking, $this->host)['footer']);
    }

    public function test_the_guest_says_he_could_not_stay_and_sees_other_listings(): void
    {
        $region = Region::factory()->create();
        $booking = $this->stay();
        $booking->forceFill(['address_id' => Address::factory()->create(['region_id' => $region->getKey()])->getKey()])->save();
        $this->send($this->guest, $booking, 'no-stay')->assertNoContent();
        $booking->refresh();
        $this->assertSame(BookingCancellationEnum::NO_ACCESS, $booking->cancellation_reason);
        $sent = $this->cancelledMail($this->host);
        $this->assertStringContainsString("{$this->guest->display_name} a indiqué ne pas avoir pu séjourner à", $sent['text']);
        $this->assertStringContainsString('les nuits restantes sont de nouveau libres', $sent['text']);
        $this->assertSame("Voir d'autres annonces", $this->page($booking, $this->guest)['footer']['label']);
        $this->assertSame('offer.booking.contest', $this->page($booking, $this->host)['footer']['form']);
        $this->assertStringStartsWith("Le client dit qu'il n'a pas pu séjourner.\nSi c'est faux", (string) $this->block($booking, $this->host));
        $this->assertSame("Vous avez dit que vous n'avez pas pu séjourner.", $this->block($booking, $this->guest));
    }

    public function test_a_stay_that_did_not_take_place_has_no_review(): void
    {
        $booking = $this->stay(nights: 1);
        $this->send($this->host, $booking, 'no-stay')->assertNoContent();
        $this->travel(3)->days();
        $this->artisan('booking:complete');
        $this->artisan('booking:invite-reviews');
        $this->travelTo($booking->check_out->copy()->addDays(12)->setTime(9, 0));
        $this->artisan('booking:remind-reviews');
        Notification::assertNotSentTo($this->guest, BookingReviewInvitation::class);
        $this->assertSame(BookingStatusEnum::CANCELLED, $booking->refresh()->status);
        $this->asUser($this->guest)->putJson("/api/v1/bookings/{$booking->getKey()}/review", ['rating' => 1, 'comment' => 'Nul.'])->assertForbidden();
        $this->asUser($this->host)->putJson("/api/v1/bookings/{$booking->getKey()}/guest-review", ['rating' => 1, 'comment' => 'Nul.'])->assertForbidden();
    }

    public function test_the_other_contests_once_until_the_review_deadline(): void
    {
        $booking = $this->contested();
        $this->assertTrue($booking->awaitsNoStayDecision());
        $this->assertSame(BookingStatusEnum::CANCELLED, $booking->status);
        $this->assertSame("J'y étais.", $booking->contest_message);
        $this->send($this->guest, $booking, 'contest')->assertForbidden();
        $this->send($this->host, $booking, 'contest')->assertForbidden();
        $this->assertSame("L'annonceur dit que vous n'êtes pas venu.\nContestée : l'équipe Stay examine.", str_replace((string) config('app.name'), 'Stay', (string) $this->block($booking, $this->guest)));
        $this->assertCount(1, $this->notices($this->host));
        $this->assertStringContainsString("{$this->guest->display_name} conteste", $this->notices($this->host)[0]);
        $this->assertSame([], $this->notices($this->guest));

        [$last, $late] = [$this->stay(nights: 1), $this->stay(nights: 1)];
        $this->send($this->host, $last, 'no-stay')->assertNoContent();
        $this->send($this->host, $late, 'no-stay')->assertNoContent();
        $this->travelTo($last->check_out->copy()->addDays(Setting::reviewDays())->setTime(22, 0));
        $this->send($this->guest, $last, 'contest')->assertNoContent();
        $this->travel(1)->days();
        $this->send($this->guest, $late, 'contest')->assertForbidden();
        $this->assertNotSame('offer.booking.contest', $this->page($late, $this->guest)['footer']['form'] ?? null);
    }

    public function test_the_team_confirms_and_tells_both(): void
    {
        $booking = $this->contested();
        Notification::fake();
        $booking = $this->decide($booking, NoStayDecisionEnum::CONFIRMED, 'Vu les photos.');
        $this->assertSame(BookingStatusEnum::CANCELLED, $booking->status);
        foreach ([$this->guest, $this->host] as $member) {
            $this->assertCount(1, $this->notices($member));
            $this->assertStringContainsString("n'a pas eu lieu", $this->notices($member)[0]);
            $this->assertStringContainsString('Vu les photos.', $this->notices($member)[0]);
            $this->assertStringContainsString('Confirmé', (string) $this->block($booking, $member));
            $this->assertStringEndsWith("n'a pas eu lieu.\nVu les photos.", $this->step($booking, 'no_stay_confirmed', $member));
        }
        // Une fois pour toutes.
        $this->expectException(ValidationException::class);
        $this->decide($booking, NoStayDecisionEnum::RESTORED);
    }

    public function test_restored_during_the_stay_it_is_accepted_again_and_not_declarable_twice(): void
    {
        $booking = $this->contested();
        $pending = Booking::factory()->for($this->offer)->for($this->member())->create(['check_in' => today()->addDay(), 'check_out' => today()->addDays(3)]);
        $booking = $this->decide($booking, NoStayDecisionEnum::RESTORED);
        $this->assertSame(BookingStatusEnum::ACCEPTED, $booking->status);
        $this->assertSame(BookingStatusEnum::REFUSED, $pending->refresh()->status);
        $this->assertFalse($booking->isNoStayDeclarable());
        $this->send($this->host, $booking, 'no-stay')->assertForbidden();
        $this->assertNull($this->block($booking, $this->guest));
        // Finie comme prévu : le délai des avis part de sa fin.
        $this->assertTrue($booking->reviewDeadline()->isSameDay($booking->check_out->copy()->addDays(14)));
    }

    public function test_it_is_not_restored_over_nights_booked_again_until_its_end(): void
    {
        $booking = $this->contested();
        $again = Booking::factory()->for($this->offer)->for($this->member())->status(BookingStatusEnum::ACCEPTED)
            ->create(['check_in' => today()->addDays(2), 'check_out' => today()->addDays(8)]);
        try {
            $this->decide($booking, NoStayDecisionEnum::RESTORED);
            $this->fail('Deux séjours acceptés se chevauchent.');
        } catch (ValidationException) {
            $this->assertTrue($booking->fresh()->awaitsNoStayDecision());
            $this->assertSame(BookingStatusEnum::CANCELLED, $booking->fresh()->status);
        }
        $this->travelTo($booking->check_out->copy()->addDay()->setTime(9, 0));
        $this->assertSame(BookingStatusEnum::COMPLETED, $this->decide($booking->fresh(), NoStayDecisionEnum::RESTORED)->status);
        $this->assertSame(BookingStatusEnum::ACCEPTED, $again->refresh()->status);
    }

    public function test_restored_late_both_have_the_full_delay_to_review(): void
    {
        $booking = $this->contested(nights: 1);
        // Décidé vingt jours après la fin : le délai des avis (14 jours) serait passé.
        $this->travelTo($booking->check_out->copy()->addDays(20)->setTime(9, 0));
        Notification::fake();
        $booking = $this->decide($booking, NoStayDecisionEnum::RESTORED);
        $deadline = today()->addDays(14);
        $this->assertTrue($booking->reviewDeadline()->isSameDay($deadline));
        $this->assertStringContainsString($deadline->copy()->locale('fr')->isoFormat('ll'), $this->notices($this->guest)[0]);
        $this->assertSame([$booking->getKey()], app(ReviewsToGive::class)->asOwner($this->host));

        $this->artisan('booking:invite-reviews');
        Notification::assertSentToTimes($this->guest, BookingReviewInvitation::class, 1);
        $this->asUser($this->guest)->putJson("/api/v1/bookings/{$booking->getKey()}/review", ['rating' => 4, 'comment' => 'Bien.'])->assertSuccessful();
        // À l'aveugle jusqu'à la nouvelle date, le modèle et la requête d'accord.
        $review = OfferReview::query()->sole();
        foreach ([[$deadline, false], [$deadline->copy()->addDay(), true]] as [$day, $public]) {
            $this->travelTo($day->copy()->setTime(9, 0));
            $this->assertSame($public, OfferReview::query()->revealed()->exists());
            $this->assertSame($public, $review->fresh()->isRevealed());
        }
        $this->artisan('review:refresh-summaries');
        $this->assertSame(1, (int) $this->offer->refresh()->reviews_count);
    }

    public function test_the_team_counts_absences_without_the_restored_ones(): void
    {
        $this->contested();
        $restored = $this->contested(nights: 1);
        $this->travel(2)->days();
        $this->decide($restored, NoStayDecisionEnum::RESTORED);
        $this->send($this->guest, $this->stay(), 'no-stay')->assertNoContent();
        $counts = fn (User $user): array => app(MemberModeration::class)->noStayCounts($user);
        $none = ['total' => 0, 'shown' => 0];
        $one = ['total' => 1, 'shown' => 0];
        $this->assertSame(['absent' => ['stays' => $one, 'visits' => $none], 'no_access' => ['stays' => $none, 'visits' => $none]], $counts($this->guest));
        $this->assertSame(['absent' => ['stays' => $none, 'visits' => $none], 'no_access' => ['stays' => $one, 'visits' => $none]], $counts($this->host));
    }

    private function visit(int $since = 0, BookingStatusEnum $status = BookingStatusEnum::ACCEPTED): Booking
    {
        return Booking::factory()->for($this->offer)->for($this->guest)->visit()->status($status)->create(['check_in' => today()->subDays($since)]);
    }

    #[DataProvider('members')]
    public function test_a_visit_is_declared_from_its_day_to_two_days_after_even_completed(string $member): void
    {
        $user = $this->{$member};
        $cases = [[-1, BookingStatusEnum::ACCEPTED, false], [0, BookingStatusEnum::ACCEPTED, true], [1, BookingStatusEnum::ACCEPTED, true], [1, BookingStatusEnum::COMPLETED, true],
            [2, BookingStatusEnum::COMPLETED, true], [3, BookingStatusEnum::COMPLETED, false], [0, BookingStatusEnum::PENDING, false], [1, BookingStatusEnum::REFUSED, false], [0, BookingStatusEnum::CANCELLED, false]];
        foreach ($cases as [$since, $status, $open]) {
            $visit = $this->visit($since, $status);
            $this->assertSame($open, ($this->page($visit, $user)['footer']['form'] ?? null) === 'offer.booking.no-stay', "{$since}/{$status->value}");
            $this->send($user, $visit, 'no-stay')->assertStatus($open ? 204 : 403);
            $this->assertSame($open ? BookingStatusEnum::CANCELLED : $status, $visit->refresh()->status);
        }
        // Un séjour terminé, lui, ne se déclare plus.
        $this->send($user, $this->stay(1, 1, BookingStatusEnum::COMPLETED), 'no-stay')->assertForbidden();
    }

    public function test_the_texts_of_a_visit_speak_neither_of_nights_nor_of_reviews(): void
    {
        $visit = $this->visit(1, BookingStatusEnum::COMPLETED);
        $this->assertSame("Le client n'est pas venu", $this->page($visit, $this->host)['footer']['label']);
        $this->assertSame("Je n'ai pas pu visiter", $this->page($visit, $this->guest)['footer']['label']);
        $form = $this->asUser($this->guest)->getJson('/api/v1/forms/offer.booking.no-stay?record='.$visit->getKey())->assertOk()->json('data');
        $this->assertSame("Je n'ai pas pu visiter", $form['submit_label'] ?? $form['submit']['label'] ?? null);
        $this->send($this->guest, $visit, 'no-stay')->assertNoContent();
        $visit->refresh();
        $sent = $this->cancelledMail($this->host);
        $this->assertStringContainsString("{$this->guest->display_name} a indiqué ne pas avoir pu visiter «", $sent['text']);
        $this->assertStringContainsString('ne pas avoir pu visiter', $sent['sms']);
        $texts = [$form['description'], ...$sent, (string) $this->block($visit, $this->host), $this->step($visit, 'no_access', $this->host)];
        $this->assertStringContainsString("Le client n'a pas pu visiter.", $this->step($visit, 'no_access', $this->host));

        Notification::fake();
        $this->send($this->host, $visit, 'contest')->assertNoContent();
        $visit = $this->decide($visit->refresh(), NoStayDecisionEnum::CONFIRMED);
        $texts = [...$texts, ...$this->notices($this->guest), ...$this->notices($this->host), $this->step($visit, 'no_stay_confirmed', $this->guest), (string) $this->block($visit, $this->guest)];
        $this->assertCount(2, $this->notices($this->guest));
        foreach ($texts as $text) {
            $this->assertDoesNotMatchRegularExpression('/nuit|avis|séjour/iu', $text);
        }
    }

    public function test_a_restored_visit_refuses_nobody_and_nothing_prevents_it(): void
    {
        $visit = $this->visit();
        $this->send($this->host, $visit, 'no-stay')->assertNoContent();
        $this->send($this->guest, $visit, 'contest')->assertNoContent();
        // Un séjour accepté et une demande sur le même jour.
        $stay = Booking::factory()->for($this->offer)->for($this->member())->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today(), 'check_out' => today()->addDays(2)]);
        $pending = Booking::factory()->for($this->offer)->for($this->member())->visit()->create(['check_in' => today()]);
        $visit = $this->decide($visit->refresh(), NoStayDecisionEnum::RESTORED);
        $this->assertSame([BookingStatusEnum::ACCEPTED, BookingStatusEnum::ACCEPTED, BookingStatusEnum::PENDING], [$visit->status, $stay->refresh()->status, $pending->refresh()->status]);
        $this->assertFalse($visit->isNoStayDeclarable());

        $over = $this->visit(1, BookingStatusEnum::COMPLETED);
        $this->send($this->host, $over, 'no-stay')->assertNoContent();
        $this->send($this->guest, $over, 'contest')->assertNoContent();
        Notification::fake();
        $over = $this->decide($over->refresh(), NoStayDecisionEnum::RESTORED);
        $this->assertSame(BookingStatusEnum::COMPLETED, $over->status);
        $this->assertStringContainsString('elle est terminée', $this->notices($this->guest)[0]);
        $this->assertStringNotContainsString('avis', $this->notices($this->guest)[0]);
        $this->asUser($this->guest)->putJson("/api/v1/bookings/{$over->getKey()}/review", ['rating' => 5, 'comment' => 'Bien.'])->assertForbidden();
    }

    public function test_the_texts_of_a_visit_are_in_the_three_languages(): void
    {
        $keys = fn (string $locale): array => array_keys(Arr::dot((array) trans('offer::booking.no_visit', [], $locale)));
        $stay = array_keys(Arr::dot((array) trans('offer::booking.no_stay', [], 'fr')));
        $this->assertSame([], array_diff($keys('fr'), $stay));
        foreach (['en', 'de'] as $locale) {
            $this->assertSame($keys('fr'), $keys($locale));
        }
    }
}
