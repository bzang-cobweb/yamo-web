<?php

namespace Modules\Offer\Tests\Feature;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\Channels\SmsChannel;
use Modules\Auth\Sms\SmsSender;
use Modules\Auth\Tests\Concerns\FakeSmsSender;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingStepEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Events\BookingAnswered;
use Modules\Offer\Events\BookingCancelled;
use Modules\Offer\Events\BookingRequested;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingNotification;
use Modules\Offer\Services\BookingService;
use Tests\TestCase;

/**
 * Notifications des réservations (décision 2026-11-19-notifications-reservations) :
 * chaque étape est un événement ; la notification, mise en file après
 * l'enregistrement, part sur les canaux du destinataire, dans sa langue.
 */
class BookingNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private FakeSmsSender $sms;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        $this->sms = new FakeSmsSender;
        $this->app->instance(SmsSender::class, $this->sms);
    }

    private function booking(array $owner = [], array $guest = []): Booking
    {
        $offer = Offer::factory()->for(User::factory()->create(['locale' => 'fr', 'email_verified_at' => now(), ...$owner]), 'user')->create([
            'status' => 'published', 'price' => '45000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished'],
        ]);

        // Son nom d'utilisateur s'affiche, pas « Marie Curie » (décision 2026-12-07-nom-affiche-membre) ; unique : le
        // second membre d'un test garde un nom tiré au hasard.
        $name = User::query()->where('name', 'marie.c')->exists() ? fake()->unique()->userName() : 'marie.c';

        return Booking::factory()->for($offer)->for(User::factory()->create(['name' => $name, 'first_name' => 'Marie', 'last_name' => 'Curie', 'locale' => 'fr', 'email_verified_at' => now(), ...$guest]))
            ->create(['check_in' => '2027-03-03', 'check_out' => '2027-03-06', 'message' => 'Bonjour !']);
    }

    public function test_the_cancellation_names_a_visit_or_a_stay_request(): void
    {
        // Décision 2026-11-22-annulation-visite-sejour.
        $stay = $this->booking();
        $visit = $this->booking();
        $visit->forceFill(['type' => 'visit', 'check_out' => null])->save();
        app()->setLocale('fr');

        foreach (['séjour' => $stay, 'visite' => $visit] as $kind => $booking) {
            $owner = $booking->offer->user;
            $guest = (string) $booking->user->display_name;
            $sent = BookingNotification::for($booking, BookingStepEnum::CANCELLED);

            // L'e-mail et le SMS au propriétaire ; plus de texte enregistré pour le membre (décision
            // 2026-12-09-contrat-sans-notifications).
            $mail = $sent->toMail($owner);
            $this->assertStringStartsWith('Réservation de '.$kind.' annulée : ', $mail->subject);
            $this->assertStringStartsWith("{$guest} a annulé sa réservation de {$kind} pour « ", $mail->introLines[0]);
            $this->assertStringEndsWith(').', $mail->introLines[0]);
            $this->assertStringContainsString("{$guest} a annulé sa réservation de {$kind} pour « ", $sent->toSms($owner));
        }
    }

    public function test_the_answer_names_a_visit_or_a_stay_request(): void
    {
        // Décision 2026-11-22-reponse-visite-sejour.
        $stay = $this->booking();
        $visit = $this->booking();
        $visit->forceFill(['type' => 'visit', 'check_out' => null])->save();
        app()->setLocale('fr');

        foreach (['séjour' => $stay, 'visite' => $visit] as $kind => $booking) {
            foreach ([BookingStepEnum::ACCEPTED->value => 'acceptée', BookingStepEnum::REFUSED->value => 'refusée'] as $step => $done) {
                $sent = BookingNotification::for($booking, BookingStepEnum::from($step));

                // L'e-mail et le SMS au membre ; plus de texte enregistré pour le propriétaire (décision
                // 2026-12-09-contrat-sans-notifications).
                $mail = $sent->toMail($booking->user);
                $this->assertStringStartsWith('Réservation de '.$kind.' '.$done.' : ', $mail->subject);
                $this->assertStringStartsWith("Votre réservation de {$kind} pour « ", $mail->introLines[0]);
                $this->assertStringEndsWith(") a été {$done}.", $mail->introLines[0]);
                $this->assertStringContainsString("votre réservation de {$kind} pour « ", $sent->toSms($booking->user));
            }
        }
    }

    public function test_each_step_is_an_event(): void
    {
        Event::fake([BookingRequested::class, BookingAnswered::class, BookingCancelled::class]);
        $bookingService = app(BookingService::class);
        $booking = $this->booking();

        $requested = $bookingService->request($booking->user, $booking->offer, ['check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(3)->toDateString(), 'guests' => 1]);
        Event::assertDispatched(BookingRequested::class, fn (BookingRequested $event): bool => $event->booking->is($requested));

        $bookingService->answer($booking, true);
        Event::assertDispatched(BookingAnswered::class, fn (BookingAnswered $event): bool => $event->booking->is($booking));

        $bookingService->cancel($booking);
        Event::assertDispatched(BookingCancelled::class);
    }

    public function test_notifications_are_queued_after_commit(): void
    {
        $notification = BookingNotification::for($this->booking(), BookingStepEnum::RECEIVED);

        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertTrue($notification->afterCommit);
    }

    public function test_channels_follow_the_enabled_channels_and_what_is_verified(): void
    {
        $user = User::factory()->make(['email' => 'a@example.test', 'email_verified_at' => now(), 'phone' => '+237690000001', 'phone_verified_at' => now()]);
        $this->assertSame(['mail', SmsChannel::class], $user->notificationChannels());

        $user->phone_verified_at = null;
        $this->assertSame(['mail'], $user->notificationChannels());

        // Le SMS fermé par l'application : plus de SMS, même vérifié.
        $user->phone_verified_at = now();
        config(['auth.channels.phone' => false]);
        $this->assertSame(['mail'], $user->notificationChannels());
    }

    public function test_the_mail_and_sms_read_the_booking_in_the_recipient_language(): void
    {
        $booking = $this->booking();

        app()->setLocale('fr');
        $mail = BookingNotification::for($booking, BookingStepEnum::RECEIVED)->toMail($booking->offer->user);
        $this->assertSame('Réservation de séjour reçue : '.$booking->offer->getTranslation('title', 'fr'), $mail->subject);
        $this->assertStringContainsString('marie.c a envoyé une réservation de séjour pour « ', $mail->introLines[0]);
        $this->assertSame('Message : Bonjour !', $mail->introLines[1]);
        $this->assertStringContainsString('« Réservations reçues »', $mail->introLines[2]);

        app()->setLocale('en');
        $this->assertStringContainsString('your stay booking for', BookingNotification::for($booking, BookingStepEnum::ACCEPTED)->toSms($booking->user));
    }

    public function test_the_real_send_reaches_the_sms_sender_in_the_recipient_language(): void
    {
        // File synchrone en test : la notification part après l'enregistrement.
        $booking = $this->booking(owner: ['locale' => 'en', 'phone' => '+237690000009', 'phone_verified_at' => now()]);

        app(BookingService::class)->request($booking->user, $booking->offer, ['check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(), 'guests' => 1]);

        $this->assertCount(1, $this->sms->messages);
        $this->assertSame('+237690000009', $this->sms->messages[0]['to']);
        $this->assertStringContainsString('marie.c sent a stay booking for', $this->sms->messages[0]['message']);
    }

    public function test_the_notification_keeps_the_status_at_send_time(): void
    {
        $booking = $this->booking();
        $notification = BookingNotification::for($booking, BookingStepEnum::RECEIVED);
        $booking->forceFill(['status' => BookingStatusEnum::ACCEPTED])->save();

        $queued = unserialize(serialize($notification));

        $this->assertSame(BookingStatusEnum::PENDING, $queued->status);
        $this->assertSame(BookingStepEnum::RECEIVED, $queued->step);
    }

    public function test_every_title_names_the_request_type(): void
    {
        // Décision 2026-11-26-titres-type-de-demande : la carte, le suivi et l'e-mail disent « séjour » ou « visite » ; la
        // carte, la demande seule (décision 2026-12-04-carte-type-abonnement).
        $this->assertSame('Réservation de séjour', BookingNotification::title(BookingStepEnum::RECEIVED, false, BookingTypeEnum::STAY));
        $this->assertSame('Réservation de visite', BookingNotification::title(BookingStepEnum::RECEIVED, true, BookingTypeEnum::VISIT));
        $this->assertSame('Réservation de visite', BookingNotification::title(BookingStepEnum::ACCEPTED, false, BookingTypeEnum::VISIT));
        $this->assertSame('Réservation de séjour', BookingNotification::title(BookingStepEnum::UPDATED, false, BookingTypeEnum::STAY));
        $this->assertSame('Réservation de visite refusée', BookingNotification::stepLabel(BookingStepEnum::REFUSED, BookingTypeEnum::VISIT));
        $this->assertSame('Réservation de séjour annulée', BookingNotification::stepLabel(BookingStepEnum::CANCELLED, BookingTypeEnum::STAY));
        // Sans type connu : « Demande ».
        $this->assertSame('Réservation', BookingNotification::title(BookingStepEnum::ACCEPTED, false));

        app()->setLocale('en');
        $this->assertSame('Visit booking', BookingNotification::title(BookingStepEnum::RECEIVED, false, BookingTypeEnum::VISIT));
        $this->assertSame('Stay booking sent', BookingNotification::stepLabel(BookingStepEnum::RECEIVED, BookingTypeEnum::STAY));
        app()->setLocale('de');
        $this->assertSame('Besichtigungsbuchung', BookingNotification::title(BookingStepEnum::ACCEPTED, false, BookingTypeEnum::VISIT));
        app()->setLocale('fr');

        // Une visite : le sujet de l'e-mail.
        $booking = $this->booking();
        $booking->forceFill(['type' => BookingTypeEnum::VISIT, 'check_out' => null, 'guests' => null, 'total' => null])->save();
        $notification = BookingNotification::for($booking->refresh(), BookingStepEnum::ACCEPTED);
        $this->assertSame('Réservation de visite acceptée : '.$booking->offer->getTranslation('title', 'fr'), $notification->toMail($booking->user)->subject);
    }

    public function test_an_accepted_answer_reaches_the_guest(): void
    {
        $booking = $this->booking(guest: ['phone' => '+237690000008', 'phone_verified_at' => now()]);

        app(BookingService::class)->answer($booking, true);

        $this->assertSame(BookingStatusEnum::ACCEPTED, $booking->fresh()->status);
        $this->assertSame('+237690000008', $this->sms->messages[0]['to']);
        $this->assertStringContainsString('a été acceptée', $this->sms->messages[0]['message']);
    }

    public function test_the_owner_answer_is_one_alert_to_the_member(): void
    {
        // Décision 2026-11-24-notifications-fil-de-groupe : une seule alerte, au membre ; le propriétaire en est l'auteur,
        // ni e-mail ni SMS pour lui, et lit l'étape dans la conversation de la demande (décision
        // 2026-12-09-contrat-sans-notifications).
        $booking = $this->booking(owner: ['phone' => '+237690000009', 'phone_verified_at' => now()]);

        app(BookingService::class)->answer($booking, false);

        $this->assertSame([], array_filter($this->sms->messages, fn (array $sms): bool => $sms['to'] === '+237690000009'));
        $conversation = $booking->conversation(Conversation::TOPIC_BOOKING);
        $step = $conversation->messages()->where('event', 'refused')->sole();
        $this->assertSame((int) $booking->offer->user_id, (int) $step->user_id);
        $unread = fn (int|string $id): int => (int) $conversation->participants()->newPivotQuery()->where('user_id', $id)->value('unread_count');
        $this->assertSame([1, 0], [$unread($booking->user_id), $unread($booking->offer->user_id)]);
    }

    public function test_a_request_lands_in_the_owner_conversation_in_their_language(): void
    {
        // Décision 2026-11-19-contrat-centre-notifications : toujours, même sans e-mail ni SMS ; dans la conversation de la
        // demande (décision 2026-12-09-contrat-sans-notifications).
        $booking = $this->booking(owner: ['locale' => 'en', 'email_verified_at' => null]);
        $owner = $booking->offer->user;

        $sent = app(BookingService::class)->request($booking->user, $booking->offer, ['check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(), 'guests' => 1, 'message' => 'Bonjour, je viens pour le travail.']);

        $this->assertSame([$booking->offer_id, BookingStatusEnum::PENDING], [$sent->offer_id, $sent->status]);
        $conversation = $sent->conversation(Conversation::TOPIC_BOOKING);
        $step = $conversation->messages()->sole();
        $this->assertSame(['requested', 'Bonjour, je viens pour le travail.', (int) $booking->user_id], [$step->event, $step->body, (int) $step->user_id]);
        $this->assertSame(1, (int) $conversation->participants()->newPivotQuery()->where('user_id', $owner->getKey())->value('unread_count'));

        $page = $this->withToken($owner->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'en', 'X-Country' => 'CM'])
            ->getJson('/api/v1/conversations/'.$conversation->uuid)->assertOk()->json('data');
        // L'étape, dans sa langue, avec le message du membre.
        $this->assertSame(['Stay booking sent', 'Bonjour, je viens pour le travail.'], [$page['history'][0]['label'], $page['history'][0]['message']]);
        // L'autre partie, en lien vers sa page.
        $this->assertSame('/members/'.$booking->user_id, $page['actor']['link']);
    }
}
