<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Location\Models\Region;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingRequestCancelled;
use Modules\Offer\Services\BookingService;
use Modules\Offer\Services\BookingThreadDetailsService;
use Modules\Offer\Support\BookingSpaceMenu;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Annuler jusqu'à la veille, par le client ou l'annonceur, et le dire quand c'est tard (contrat 2026-12-25-annulation-tardive).
 */
class BookingCancellationApiTest extends TestCase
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

    private function booking(int $days, BookingStatusEnum $status = BookingStatusEnum::ACCEPTED): Booking
    {
        return Booking::factory()->for($this->offer)->for($this->guest)->status($status)
            ->create(['check_in' => today()->addDays($days), 'check_out' => today()->addDays($days + 2)]);
    }

    private function cancel(User $user, Booking $booking, array $data = ['message' => 'Empêchement.']): TestResponse
    {
        return $this->asUser($user)->postJson("/api/v1/bookings/{$booking->getKey()}/cancel", $data);
    }

    /** @return array{subject: string, text: string, sms: string} */
    private function sent(User $user): array
    {
        $sent = null;
        Notification::assertSentTo($user, BookingRequestCancelled::class, function (BookingRequestCancelled $notification) use (&$sent, $user): bool {
            app()->setLocale('fr');
            $mail = $notification->toMail($user);
            $sent = ['subject' => (string) $mail->subject, 'text' => (string) $mail->introLines[0], 'all' => implode("\n", array_map(strval(...), $mail->introLines)), 'sms' => $notification->toSms($user)];

            return true;
        });

        return $sent;
    }

    private function step(Booking $booking, User $reader): string
    {
        $conversation = $booking->conversation(Conversation::TOPIC_BOOKING);
        $step = $conversation->messages()->where('event', 'cancelled')->sole();
        app()->setLocale('fr');

        return (string) $booking->conversationStepText($step, $reader);
    }

    /** La pastille en haut du fil, ce que l'app affiche vraiment. */
    private function badge(Booking $booking, User $reader): string
    {
        app()->setLocale('fr');

        return (string) json_encode(app(BookingThreadDetailsService::class)->forThread((int) $booking->getKey(), [], $reader)['boxes'], JSON_UNESCAPED_UNICODE);
    }

    /** @return array<string, mixed> */
    private function page(Booking $booking, User $user): array
    {
        app()->setLocale('fr');

        return app(BookingSpaceMenu::class)->resolve($user, (string) $booking->getKey());
    }

    /** @return array<string, array{0: string}> */
    public static function members(): array
    {
        return ['le client' => ['guest'], "l'annonceur" => ['host']];
    }

    public function test_the_listing_rule_limits_the_guest_and_not_the_host(): void
    {
        // Décision 2026-12-25-regle-d-annulation-en-jours : 3 jours avant l'arrivée pour le client ; l'annonceur, jusqu'à la veille.
        $this->offer->update(['details' => [...$this->offer->details, 'cancel_days' => 3]]);
        $this->cancel($this->guest, $this->booking(3))->assertNoContent();
        $close = $this->booking(2);
        $this->cancel($this->guest, $close)->assertForbidden();
        $this->assertNotSame('offer.booking.cancel', $this->page($close, $this->guest)['footer']['form'] ?? null);
        $this->assertSame('offer.booking.cancel', $this->page($close, $this->host)['footer']['form'] ?? null);
        $this->cancel($this->host, $close)->assertNoContent();

        // En attente, ou une visite : pas de limite avant la veille.
        $this->cancel($this->guest, $this->booking(1, BookingStatusEnum::PENDING))->assertNoContent();
        $visit = Booking::factory()->for($this->offer)->for($this->guest)->visit()->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDay()]);
        $this->cancel($this->guest, $visit)->assertNoContent();
    }

    public function test_the_rule_of_a_booking_is_the_one_it_was_made_with(): void
    {
        $booking = $this->booking(5);
        $this->offer->update(['details' => [...$this->offer->details, 'cancel_days' => 14]]);
        $this->offer->refresh();
        $booking->refresh()->followOffer($this->offer);
        $this->assertSame(1, $booking->refresh()->cancelDays());
        $this->cancel($this->guest, $booking)->assertNoContent();
        $this->assertSame(14, $this->booking(20)->cancelDays());
    }

    #[DataProvider('members')]
    public function test_each_member_cancels_until_the_eve_and_never_on_the_day(string $member): void
    {
        $user = $this->{$member};
        $this->cancel($user, $this->booking(10))->assertNoContent();

        // La veille, jusqu'à minuit : possible ; tardif pour l'annonceur seulement (décision
        // 2027-01-01-tardive-pour-l-annonceur-seulement).
        $eve = $this->booking(1);
        $this->travelTo(today()->setTime(23, 59));
        $this->cancel($user, $eve)->assertNoContent();
        $this->assertSame($member === 'host', $eve->refresh()->cancelled_late);
        $this->assertSame($member === 'host' ? BookingCancellationEnum::HOST : BookingCancellationEnum::GUEST, $eve->cancellation_reason);

        // Le jour même, ou pendant : non.
        foreach ([$this->booking(0), $this->booking(-1)] as $started) {
            $this->cancel($user, $started)->assertForbidden();
            $this->assertSame(BookingStatusEnum::ACCEPTED, $started->fresh()->status);
            $this->assertNotSame('offer.booking.cancel', $this->page($started, $user)['footer']['form'] ?? null);
        }
    }

    public function test_the_guest_who_respects_the_listing_is_never_late(): void
    {
        // Il est 10 h : après-demain commence dans 38 heures, dans trois jours dans 62.
        [$soon, $later] = [$this->booking(2), $this->booking(3)];
        $form = fn (Booking $booking): ?string => $this->asUser($this->guest)->getJson('/api/v1/forms/offer.booking.cancel?record='.$booking->getKey())->assertOk()->json('data.description');
        $this->assertNull($form($soon));
        $this->assertNull($form($later));

        $this->cancel($this->guest, $later)->assertNoContent();
        $sent = $this->sent($this->host);
        $this->assertStringNotContainsStringIgnoringCase('tardive', implode(' ', $sent));
        $this->assertSame("Réservation de séjour annulée.\nEmpêchement.", $this->step($later, $this->host));
        $this->assertStringContainsString('"Annulée"', $this->badge($later, $this->host));

        Notification::fake();
        $this->cancel($this->guest, $soon)->assertNoContent();
        $sent = $this->sent($this->host);
        $this->assertStringNotContainsStringIgnoringCase('tardive', implode(' ', $sent));
        $this->assertStringStartsWith($this->guest->display_name.' a annulé', $sent['text']);
        $this->assertStringStartsWith(config('app.name').' : '.$this->guest->display_name.' a annulé', $sent['sms']);
        foreach ([$this->host, $this->guest] as $reader) {
            // Le fil dit l'annulation et son motif (l'humain, 2026-12-25).
            $this->assertSame("Réservation de séjour annulée.\nEmpêchement.", $this->step($soon, $reader));
            $this->assertStringContainsString('"Annulée"', $this->badge($soon, $reader));
            $page = $this->page($soon->refresh(), $reader);
            // La page ne dit rien de plus que son statut (« enlever le bloc annulation », l'humain, 2026-12-25).
            $this->assertNotContains('cancellation', array_column($page['data'], 'key'));
            // Le statut, lui, reste « Annulée ».
            $this->assertSame('Annulée', $page['header']['image_tag']['label']);
        }
        Notification::assertNotSentTo($this->guest, BookingRequestCancelled::class);
    }

    public function test_the_host_cancels_and_the_guest_reads_first_not_to_pay(): void
    {
        [$later, $soon] = [$this->booking(10), $this->booking(2)];
        $footer = $this->page($later, $this->host)['footer'];
        $this->assertSame(['Annuler', 'offer.booking.cancel', 'sheet', true], [$footer['label'], $footer['form'], $footer['opens_in'], $footer['destructive']]);
        $form = fn (Booking $booking): string => $this->asUser($this->host)->getJson('/api/v1/forms/offer.booking.cancel?record='.$booking->getKey())->assertOk()->json('data.description');
        $note = "Une annulation est définitive. Les dates seront de nouveau libres : bloquez-les dans le calendrier si le logement n'est pas disponible.";
        $this->assertSame($note, $form($later));
        $this->assertSame($note."\n\nL'arrivée est dans moins de 48 heures : le client verra que l'annulation est tardive.", $form($soon));

        // La consigne de paiement du client n'est pas pour l'annonceur.
        $this->assertNull($this->asUser($this->host)->getJson('/api/v1/forms/offer.booking.cancel?record='.$later->getKey())->json('data.notice'));

        // Le motif est obligatoire.
        $this->cancel($this->host, $later, [])->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->cancel($this->host, $later, ['message' => 'Fuite d\'eau.'])->assertNoContent();
        $sent = $this->sent($this->guest);
        $this->assertStringStartsWith('Ne versez rien. '.$this->host->display_name.' a annulé votre réservation de séjour', $sent['text']);
        $this->assertStringStartsWith(config('app.name').' : Ne versez rien. '.$this->host->display_name.' a annulé votre', $sent['sms']);
        $this->assertStringContainsString("Fuite d'eau.", $sent['sms']);
        $this->assertStringContainsString("Fuite d'eau.", $sent['all']);
        $this->assertStringNotContainsStringIgnoringCase('tardive', implode(' ', $sent));
        Notification::assertNotSentTo($this->host, BookingRequestCancelled::class);
        $this->assertSame("Réservation de séjour annulée.\nFuite d'eau.", $this->step($later, $this->guest));
        $this->assertStringContainsString('"Annulée"', $this->badge($later, $this->guest));

        Notification::fake();
        $this->cancel($this->host, $soon)->assertNoContent();
        $sent = $this->sent($this->guest);
        $this->assertStringStartsWith('Annulation tardive · ', $sent['subject']);
        $this->assertStringStartsWith('Ne versez rien. Annulation tardive. '.$this->host->display_name, $sent['text']);
        $this->assertStringStartsWith(config('app.name').' : Ne versez rien. Annulation tardive. '.$this->host->display_name, $sent['sms']);
        $this->assertSame("Réservation de séjour annulée.\nEmpêchement.", $this->step($soon, $this->guest));
    }

    public function test_the_host_refuses_a_pending_request_and_strangers_see_nothing(): void
    {
        $pending = $this->booking(1, BookingStatusEnum::PENDING);
        $this->cancel($this->host, $pending)->assertForbidden();
        $this->assertSame(BookingStatusEnum::PENDING, $pending->fresh()->status);
        $this->cancel($this->member(), $this->booking(10))->assertNotFound();

        // En attente, le client annule sans que ce soit tardif, même la veille.
        $this->cancel($this->guest, $pending)->assertNoContent();
        $this->assertFalse($pending->refresh()->cancelled_late);
    }

    public function test_the_notice_comes_from_the_setting_and_the_past_stays(): void
    {
        $setting = Setting::query()->firstOrCreate([]);
        $first = $this->booking(3);
        $setting->update(['cancel_notice_hours' => 72]);
        $this->cancel($this->host, $first)->assertNoContent();
        $this->assertTrue($first->refresh()->cancelled_late);

        // À 0, aucune n'est tardive ; ce qui a été dit avant ne change pas.
        $setting->update(['cancel_notice_hours' => 0]);
        $eve = $this->booking(1);
        $this->cancel($this->host, $eve)->assertNoContent();
        $this->assertFalse($eve->refresh()->cancelled_late);
        $this->assertTrue($first->refresh()->cancelled_late);
    }

    public function test_the_guest_sees_other_offers_when_the_booking_fails_without_him(): void
    {
        // Décision 2026-12-25-autres-annonces-si-l-annonceur-dit-non.
        $entry = function (Booking $booking, User $user): ?array {
            $footer = $this->page($booking->refresh(), $user)['footer'];

            return ($footer['list'] ?? null) === null ? null : $footer;
        };
        $country = Country::query()->where('code', 'CM')->sole();
        $region = Region::factory()->for($country)->create();
        $this->offer = Offer::factory()->for($this->host, 'user')->at(Address::factory()->for($country)->create(['region_id' => $region->getKey()]))->create(['status' => 'published', 'details' => ['property_type' => 'studio', 'rental_type' => 'furnished']]);
        $byHost = $this->booking(10);
        $this->assertNull($entry($byHost, $this->guest));
        $this->cancel($this->host, $byHost)->assertNoContent();

        foreach ([$byHost, $this->booking(20, BookingStatusEnum::REFUSED), $this->booking(-5, BookingStatusEnum::EXPIRED), $this->booking(-5, BookingStatusEnum::PENDING)] as $lost) {
            $this->assertSame(['offer.browse', ['region' => (string) $region->getKey(), 'rental_type' => ['furnished']]], [$entry($lost, $this->guest)['list'] ?? null, $entry($lost, $this->guest)['filter'] ?? null], $lost->status->value);
            $this->assertSame("Voir d'autres annonces", $entry($lost, $this->guest)['label']);
            $this->assertNull($entry($lost, $this->host));
        }

        // Annulée par lui, en attente, acceptée ou terminée : rien.
        $byGuest = $this->booking(30);
        $this->cancel($this->guest, $byGuest)->assertNoContent();
        foreach ([$byGuest, $this->booking(40, BookingStatusEnum::PENDING), $this->booking(50), $this->booking(-9)] as $other) {
            $this->assertNull($entry($other, $this->guest));
        }
    }

    public function test_the_team_is_never_late(): void
    {
        $booking = $this->booking(1);
        app(BookingService::class)->cancelForOffer($booking);

        $this->assertSame([BookingCancellationEnum::OFFER_DEACTIVATED, false], [$booking->refresh()->cancellation_reason, $booking->cancelled_late]);
    }

    #[DataProvider('members')]
    public function test_the_dates_are_free_again_and_the_offer_can_be_deleted(string $member): void
    {
        $booking = $this->booking(10);
        $dates = ['type' => 'stay', 'check_in' => $booking->check_in->toDateString(), 'check_out' => $booking->check_out->toDateString(), 'guests' => 1];
        $other = $this->member();
        $this->asUser($other)->postJson("/api/v1/offers/{$this->offer->getKey()}/bookings", $dates)->assertUnprocessable();

        $this->cancel($this->{$member}, $booking)->assertNoContent();
        $this->assertTrue($this->host->can('delete', $this->offer->fresh()));
        $this->asUser($other)->postJson("/api/v1/offers/{$this->offer->getKey()}/bookings", $dates)->assertNoContent();
    }
}
