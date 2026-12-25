<?php

namespace Modules\Offer\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Mockery\MockInterface;
use Modules\Auth\Models\User;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Events\BookingAnswered;
use Modules\Offer\Events\BookingCancelled;
use Modules\Offer\Events\BookingRequested;
use Modules\Offer\Events\BookingUpdated;
use Modules\Offer\Listeners\AddBookingToConversation;
use Modules\Offer\Listeners\NotifyGuestOfBookingAnswer;
use Modules\Offer\Listeners\NotifyOfBookingCancellation;
use Modules\Offer\Listeners\NotifyOwnerOfBookingRequest;
use Modules\Offer\Models\Booking;
use Modules\Offer\Services\BookingNotifierService;
use Modules\Offer\Services\BookingThreadDetailsService;
use Modules\Offer\Support\BookingSpaceMenu;
use Tests\TestCase;

/**
 * Les listeners des demandes ne font que réunir les données de l'évènement et appeler leur service
 * (décision 2026-11-23-listeners-vers-services).
 */
class BookingListenersTest extends TestCase
{
    public function test_each_booking_event_is_heard_by_its_listeners(): void
    {
        Event::fake();

        Event::assertListening(BookingRequested::class, NotifyOwnerOfBookingRequest::class);
        Event::assertListening(BookingUpdated::class, NotifyOwnerOfBookingRequest::class);
        Event::assertListening(BookingAnswered::class, NotifyGuestOfBookingAnswer::class);
        Event::assertListening(BookingCancelled::class, NotifyOfBookingCancellation::class);
        Event::assertListening(ConversationSerializing::class, AddBookingToConversation::class);
    }

    public function test_the_notify_listeners_call_the_notifier_with_the_booking(): void
    {
        $booking = new Booking;
        $this->mock(BookingNotifierService::class, function (MockInterface $bookingNotifierService) use ($booking): void {
            $bookingNotifierService->shouldReceive('ownerOfRequest')->once()->with($booking);
            $bookingNotifierService->shouldReceive('ownerOfUpdate')->once()->with($booking, true);
            $bookingNotifierService->shouldReceive('memberCancellation')->once()->with($booking, BookingCancellationEnum::GUEST);
            $bookingNotifierService->shouldReceive('guestOfAnswer')->once()->with($booking);
        });

        app(NotifyOwnerOfBookingRequest::class)->handle(new BookingRequested($booking));
        app(NotifyOwnerOfBookingRequest::class)->handle(new BookingUpdated($booking, true));
        app(NotifyOfBookingCancellation::class)->handle(new BookingCancelled($booking));
        app(NotifyGuestOfBookingAnswer::class)->handle(new BookingAnswered($booking));
    }

    public function test_the_conversation_listener_passes_the_booking_id_page_and_reader(): void
    {
        $reader = new User;
        $booking = (new Booking)->forceFill(['id' => 12]);
        $conversation = (new Conversation)->forceFill(['topic' => Conversation::TOPIC_BOOKING]);
        $conversation->setRelation('subject', $booking);
        $this->mock(BookingThreadDetailsService::class, function (MockInterface $bookingThreadDetailsService) use ($reader): void {
            $bookingThreadDetailsService->shouldReceive('forThread')->once()->with(12, ['title' => 'Avant'], $reader)->andReturn(['title' => 'Après']);
        });

        $event = new ConversationSerializing($conversation, $reader, ['title' => 'Avant']);
        app(AddBookingToConversation::class)->handle($event);

        $this->assertSame('Après', $event->data['title']);
        // Dans le menu ⋮, la page de la réservation (décision 2026-12-09-avis-lien-reservation).
        $this->assertSame([BookingSpaceMenu::link($booking)], array_column($event->data['menu'], 'link'));
    }

    public function test_the_conversation_listener_ignores_other_conversations(): void
    {
        $this->mock(BookingThreadDetailsService::class, fn (MockInterface $bookingThreadDetailsService) => $bookingThreadDetailsService->shouldNotReceive('forThread'));
        // Une autre conversation, ou une conversation de demande sans sa demande.
        $other = (new Conversation)->forceFill(['topic' => Conversation::TOPIC_QUESTION]);
        $other->setRelation('subject', (new Booking)->forceFill(['id' => 3]));
        $orphan = (new Conversation)->forceFill(['topic' => Conversation::TOPIC_BOOKING]);
        $orphan->setRelation('subject', null);

        foreach ([$other, $orphan] as $conversation) {
            $event = new ConversationSerializing($conversation, new User, ['title' => 'Avis']);
            app(AddBookingToConversation::class)->handle($event);
            $this->assertSame(['title' => 'Avis'], $event->data);
        }
    }
}
