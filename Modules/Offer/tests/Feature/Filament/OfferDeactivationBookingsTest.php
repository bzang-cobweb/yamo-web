<?php

namespace Modules\Offer\Tests\Feature\Filament;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Filament\Resources\MemberReportResource\Pages\ViewMemberReport;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Auth\Services\MemberMeasureService;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Events\BookingCancelled;
use Modules\Offer\Filament\Resources\OfferResource\Pages\EditOffer;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\BookingNotifierService;
use Modules\Offer\Services\BookingService;
use RuntimeException;

/**
 * Les réservations d'une annonce que l'équipe désactive : gardées, ou annulées si elles n'ont pas commencé (contrat
 * 2026-12-25-reservations-d-une-annonce-desactivee).
 */
class OfferDeactivationBookingsTest extends AuthFilamentTestCase
{
    private Offer $offer;

    /** @var array<string, Booking> */
    private array $bookings;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CH', 'currency' => 'CHF']);
        app()->setLocale('fr');
        $this->offer = $this->offer();
        $accepted = ['status' => BookingStatusEnum::ACCEPTED];
        $this->bookings = [
            'pending' => $this->booking(),
            'accepted' => $this->booking($accepted + ['check_in' => today()->addDays(20), 'check_out' => today()->addDays(22)]),
            'today' => $this->booking($accepted + ['check_in' => today(), 'check_out' => today()->addDays(2)]),
            'over' => $this->booking($accepted + ['check_in' => today()->subDays(9), 'check_out' => today()->subDays(5)]),
            'elsewhere' => $this->booking($accepted, $this->offer($this->offer->user)),
        ];
        Notification::fake();
        $this->actingAsSuperAdmin();
    }

    private function offer(?User $owner = null): Offer
    {
        return Offer::factory()->at(Address::factory()->create())->create([
            'status' => 'published', 'title' => ['fr' => 'Studio'], 'price' => '1000',
            'user_id' => $owner?->getKey() ?? User::factory()->create(['locale' => 'fr'])->getKey(),
            'details' => ['property_type' => 'studio', 'rental_type' => 'long_term', 'bedrooms' => 0],
        ]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function booking(array $attributes = [], ?Offer $offer = null): Booking
    {
        return Booking::factory()->for($offer ?? $this->offer)->for(User::factory()->create(['locale' => 'fr']))->create($attributes);
    }

    private function report(): MemberReport
    {
        return MemberReport::query()->create(['reporter_id' => User::factory()->create()->getKey(), 'reported_id' => $this->offer->user_id, 'offer_id' => $this->offer->getKey(), 'reason' => MemberReportReasonEnum::FRAUD, 'message' => 'Arnaque.']);
    }

    /** @param  list<string>  $cancelled */
    private function assertCancelled(array $cancelled): void
    {
        foreach ($this->bookings as $name => $booking) {
            $this->assertSame(in_array($name, $cancelled, true), $booking->fresh()->status === BookingStatusEnum::CANCELLED, $name);
            Notification::assertSentToTimes($booking->user, MemberNotice::class, in_array($name, $cancelled, true) ? 1 : 0);
        }
    }

    private function ownerText(): string
    {
        return (string) MemberMeasure::query()->where('kind', MemberMeasure::OFFER_DEACTIVATED)->sole()->conversationFor()->messages()->reorder()->latest('id')->first()->body;
    }

    public function test_by_default_the_bookings_are_kept_and_no_guest_is_told(): void
    {
        Livewire::test(EditOffer::class, ['record' => $this->offer->getKey()])
            ->mountAction('deactivate')
            ->assertMountedActionModalSee('1 acceptée pas commencée, 1 en attente. 1 réservation commencée ou prévue aujourd\'hui est gardée.')
            ->assertActionDataSet(['bookings' => 'keep'])
            ->setActionData(['rule' => 'false_info'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertSame(OfferStatusEnum::DEACTIVATED, $this->offer->fresh()->status);
        $this->assertCancelled([]);
        $this->assertStringEndsWith('Ses réservations en cours sont maintenues.', $this->ownerText());
    }

    public function test_the_team_cancels_what_has_not_started(): void
    {
        Livewire::test(EditOffer::class, ['record' => $this->offer->getKey()])
            ->callAction('deactivate', data: ['rule' => 'fraud', 'bookings' => 'cancel'])
            ->assertHasNoActionErrors()
            ->assertActionHidden('cancelBookings');

        $this->assertCancelled(['pending', 'accepted']);
        $this->assertStringEndsWith("Ses 2 réservations pas commencées sont annulées, et les clients prévenus. Une réservation commencée ou prévue aujourd'hui est maintenue.", $this->ownerText());
        // Un seul message à l'annonceur, le fil de ses réservations à part.
        Notification::assertSentToTimes($this->offer->user, MemberNotice::class, 1);

        // Stay signe le fil : l'équipe n'y est nommée que dans l'alerte (décision 2026-12-26-stay-ne-se-nomme-pas-dans-le-fil).
        $text = "Votre réservation de séjour « Studio » est annulée : l'annonce n'est plus disponible. Nous sommes désolés pour ce contretemps.";
        $step = fn (string $name) => $this->bookings[$name]->conversations()->first()->messages()->reorder()->latest('id')->first();
        $this->assertSame($text, $step('pending')->body);
        $this->assertSame('Ne versez rien. '.$text.' Les paiements se font entre membres : Stay ne peut pas les rembourser.', $step('accepted')->body);
        Notification::assertSentTo($this->bookings['pending']->user, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->text === str_replace('est annulée', "a été annulée par l'équipe Stay", $text));
        $this->assertSame("Annulée par l'équipe", $this->bookings['accepted']->fresh()->conversationStepLabel($step('accepted')));
        $this->assertTrue($this->bookings['accepted']->fresh()->isCancelledByStay());
    }

    /** Un SMS est coupé à 140 caractères : la consigne vient en premier, même avec le titre le plus long. */
    public function test_the_text_message_of_every_cancellation_by_stay_says_not_to_pay(): void
    {
        $booking = $this->bookings['accepted'];
        $rules = ['fr' => 'Ne versez rien.', 'en' => 'Do not pay anything.', 'de' => 'Zahlen Sie nichts.'];
        $title = str_repeat('Très long titre ', 20);
        $this->offer->forceFill(['title' => array_fill_keys(array_keys($rules), $title)])->save();

        foreach ($rules as $locale => $rule) {
            $booking->user->forceFill(['locale' => $locale])->save();
            foreach ([BookingCancellationEnum::OFFER_DEACTIVATED, BookingCancellationEnum::ACCOUNT_SUSPENDED, BookingCancellationEnum::ACCOUNT_DELETED] as $reason) {
                $text = app(BookingNotifierService::class)->textAbout($booking->fresh(), $this->offer->user, $reason->textKey(toGuest: true, accepted: true));
                $this->assertStringContainsString($rule, (new MemberNotice('Sujet', $text))->toSms($booking->user), $locale.' '.$reason->value);
            }
        }
    }

    public function test_a_report_offers_the_same_choice_only_for_a_deactivation(): void
    {
        $report = $this->report();
        Livewire::test(ViewMemberReport::class, ['record' => $report->getKey()])
            ->mountAction('handle')
            ->assertMountedActionModalDontSee('Les garder')
            ->setActionData(['action' => 'suspended'])
            ->assertMountedActionModalDontSee('Les garder')
            ->setActionData(['action' => 'offer_deactivated'])
            ->assertMountedActionModalSee('Les garder')
            ->setActionData(['bookings' => 'cancel'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertNotNull($report->fresh()->handled_at);
        $this->assertCancelled(['pending', 'accepted']);
        $this->assertStringContainsString('Ses 2 réservations pas commencées sont annulées', $this->ownerText());
    }

    public function test_a_suspension_says_nothing_of_the_bookings_in_the_offer_thread(): void
    {
        Livewire::test(ViewMemberReport::class, ['record' => $this->report()->getKey()])
            ->callAction('handle', data: ['action' => 'suspended'])->assertHasNoActionErrors();

        $this->assertStringNotContainsString('éservation', $this->ownerText());
        // La suspension annule aussi celles de ses autres annonces.
        $this->assertSame(BookingStatusEnum::CANCELLED, $this->bookings['elsewhere']->fresh()->status);
    }

    public function test_the_bookings_can_be_cancelled_later(): void
    {
        Livewire::test(EditOffer::class, ['record' => $this->offer->getKey()])
            ->assertActionHidden('cancelBookings')
            ->callAction('deactivate', data: ['rule' => 'fraud'])
            ->assertActionVisible('cancelBookings')
            ->callAction('cancelBookings')
            ->assertHasNoActionErrors()
            ->assertActionHidden('cancelBookings');

        $this->assertCancelled(['pending', 'accepted']);
        $this->assertStringStartsWith('Ses 2 réservations pas commencées sont annulées', $this->ownerText());
        $this->assertSame(OfferStatusEnum::DEACTIVATED, $this->offer->fresh()->status);
    }

    public function test_only_started_bookings_are_told_without_a_choice(): void
    {
        $this->bookings['pending']->delete();
        $this->bookings['accepted']->delete();
        $page = Livewire::test(EditOffer::class, ['record' => $this->offer->getKey()])
            ->mountAction('deactivate')
            ->assertMountedActionModalSee('1 réservation commencée ou prévue aujourd\'hui est gardée.')
            ->assertMountedActionModalDontSee('Les garder');

        $this->bookings['today']->delete();
        $page->unmountAction()->mountAction('deactivate')
            ->assertMountedActionModalDontSee('Ses réservations')
            ->setActionData(['rule' => 'other'])->callMountedAction()->assertHasNoActionErrors();
        $this->assertStringNotContainsString('éservations', $this->ownerText());
    }

    public function test_a_failing_cancellation_leaves_the_offer_online(): void
    {
        Booking::saving(function (Booking $booking): void {
            if ($booking->is($this->bookings['accepted'])) {
                throw new RuntimeException('Panne.');
            }
        });
        try {
            Livewire::test(EditOffer::class, ['record' => $this->offer->getKey()])
                ->callAction('deactivate', data: ['rule' => 'fraud', 'bookings' => 'cancel']);
            $this->fail('La panne devait remonter.');
        } catch (RuntimeException) {
            // Attendu.
        }

        $this->assertSame(OfferStatusEnum::PUBLISHED, $this->offer->fresh()->status);
        $this->assertSame(BookingStatusEnum::PENDING, $this->bookings['pending']->fresh()->status);
        $this->assertSame(0, MemberMeasure::query()->count());
    }

    public function test_a_booking_cancelled_meanwhile_is_not_cancelled_twice(): void
    {
        $stale = Booking::query()->find($this->bookings['accepted']->getKey());
        app(BookingService::class)->cancel($this->bookings['accepted'], 'Changement de programme');

        app(BookingService::class)->cancelForOffer($stale);

        $this->assertSame('Changement de programme', $stale->fresh()->cancel_message);
        Notification::assertNotSentTo($stale->user, MemberNotice::class);
        $this->assertSame(1, app(MemberMeasureService::class)->cancelOfferBookings((int) $this->offer->getKey(), null));
    }

    public function test_the_guest_and_the_team_dispatch_the_same_event(): void
    {
        Event::fake([BookingCancelled::class]);
        $service = app(BookingService::class);
        $host = $this->offer->user;
        $service->cancel($this->bookings['pending']);
        $service->cancelForOffer($this->bookings['accepted']);
        $service->cancelForSuspension($this->bookings['elsewhere'], $host);
        $service->cancelForDeletion($this->booking(), $host);
        // Déjà annulée : ni évènement, ni message.
        $service->cancelForOffer($this->bookings['accepted']);

        $this->assertSame([
            [BookingCancellationEnum::GUEST, false], [BookingCancellationEnum::OFFER_DEACTIVATED, true],
            [BookingCancellationEnum::ACCOUNT_SUSPENDED, true], [BookingCancellationEnum::ACCOUNT_DELETED, false],
        ], Event::dispatched(BookingCancelled::class)->map(fn (array $call): array => [$call[0]->reason, $call[0]->accepted])->all());
        // Prévenir revient à l'évènement seul.
        Notification::assertNothingSent();
    }

    public function test_each_member_reads_a_text_written_for_them(): void
    {
        [$booking, $host] = [$this->bookings['accepted'], $this->offer->user];
        $step = function (Booking $booking) {
            return $booking->conversations()->first()->messages()->reorder()->latest('id')->first();
        };
        app(BookingService::class)->cancelForOffer($booking);
        $line = $step($booking);

        $this->assertStringContainsString('Ne versez rien.', (string) $booking->conversationStepText($line, $booking->user));
        $this->assertSame('La réservation de séjour de '.$booking->user->display_name.' est annulée : votre annonce est désactivée.', $booking->conversationStepText($line, $host));
        // Dans la langue du lecteur, pas celle du client ; l'équipe lit ce que le client a reçu.
        app()->setLocale('de');
        $this->assertSame('Die Aufenthaltsbuchung von '.$booking->user->display_name.' ist storniert: Ihr Inserat ist deaktiviert.', $booking->conversationStepText($line, $host));
        $this->assertSame($line->body, $booking->conversationStepText($line));
        app()->setLocale('fr');

        // Servi ainsi dans le fil et sur la carte de « Messages ».
        $uuid = $booking->conversations()->first()->uuid;
        $this->app['auth']->forgetGuards();
        $api = fn (User $reader, string $uri): string => (string) json_encode($this->withToken($reader->createToken('t')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CH'])->getJson('/api/v1'.$uri)->assertOk()->json(), JSON_UNESCAPED_UNICODE);
        foreach (['/conversations/'.$uuid, '/lists/conversations'] as $uri) {
            $served = $api($host, $uri);
            $this->assertStringContainsString('votre annonce est désactivée.', $served, $uri);
            $this->assertStringNotContainsString('Ne versez rien', $served, $uri);
        }

        // Une suspension : le même principe, à son retour.
        app(BookingService::class)->cancelForSuspension($this->bookings['elsewhere'], $host);
        $this->assertSame('Cette réservation est annulée : votre compte était suspendu.', $this->bookings['elsewhere']->conversationStepText($step($this->bookings['elsewhere']), $host));

        // Un séjour commencé : l'autre lit qu'il n'est plus joignable, puis de nouveau ; lui, ce que l'équipe a dit de lui.
        $today = $this->bookings['today'];
        $guest = $today->user->display_name;
        app(BookingService::class)->tellUnreachable($today, $host);
        $this->assertStringContainsString($host->display_name." n'est plus joignable dans l'app.", (string) $today->conversationStepText($step($today), $today->user));
        $this->assertSame("Nous avons prévenu {$guest} que vous n'étiez plus joignable dans l'app. Cette réservation n'est pas annulée.", $today->conversationStepText($step($today), $host));
        app(BookingService::class)->tellReachable($today, $host);
        $this->assertStringContainsString($host->display_name." est de nouveau joignable dans l'app.", (string) $today->conversationStepText($step($today), $today->user));
        $this->assertSame("Nous avons prévenu {$guest} que vous êtes de nouveau joignable dans l'app. La réservation continue normalement.", $today->conversationStepText($step($today), $host));
    }
}
