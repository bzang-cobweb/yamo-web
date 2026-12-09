<?php

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Conversation\Services\ConversationService;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferMessage;
use Modules\Offer\Models\OfferReview;
use Tests\TestCase;

/**
 * `booking:reset` : vide les demandes et leurs conversations, puis remet les demandes de
 * démonstration (décisions 2026-11-20-reset-booking et 2026-12-09-contrat-sans-notifications).
 */
class ResetBookingsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
    }

    public function test_it_empties_the_bookings_and_conversations_and_puts_back_the_demo_requests(): void
    {
        $member = User::query()->where('email', DemoSeeder::EMAIL)->sole();
        $demo = Booking::query()->pluck('id')->all();
        // 27 demandes : des chevauchements pour chaque type de location (décision 2026-11-24-demo-chevauchements-par-type),
        // le séjour terminé du membre, à noter (décision 2026-12-02-demo-sejour-termine),
        // celles du membre chez un autre propriétaire, et celles d'autres visiteurs qui chevauchent les siennes
        // (décision 2026-11-25-demo-chevauchements-du-membre).
        // et celles du membre lui-même chez un autre propriétaire (décision 2026-11-24-demo-reservations-du-membre).
        // Trente : plus deux visites du studio meublé et la visite d'une maison à vendre (décision 2026-12-06-contrat-vente).
        // Trente-trois : plus trois séjours terminés, pour les avis et les notes (décision 2026-12-07-demo-avis-et-notes).
        // Quarante-huit : plus le séjour terminé de chacun des quinze avis des visiteurs, sans notification (décision
        // 2026-12-08-avis-offre-par-sejour).
        $this->assertCount(48, $demo);
        // Une demande hors démo, et sa conversation : effacées aussi. Une conversation d'un autre sujet (un message sur une
        // offre) : gardée (décisions 2026-11-26-reset-booking-notifications-des-demandes et
        // 2026-12-09-contrat-sans-notifications).
        $other = Booking::factory()->for(Offer::factory()->create())->create();
        $otherConversation = app(ConversationService::class)->for($other, Conversation::TOPIC_BOOKING);
        $exchange = OfferMessage::query()->create(['offer_id' => $other->offer_id, 'user_id' => $member->getKey()]);
        $kept = app(ConversationService::class)->for($exchange, Conversation::TOPIC_OFFER_MESSAGE);

        // Son avis sur Bastos, donné en essayant la démo : retiré, pour qu'il soit de nouveau invité.
        $bastos = Offer::query()->where('title->fr', 'Maison meublée à Bastos')->firstOrFail();
        OfferReview::factory()->forOffer($bastos)->for($member)->create(['rating' => 4, 'comment' => 'Essai.']);

        $this->artisan('booking:reset', ['--force' => true])->assertSuccessful();

        $this->assertSame(48, Booking::query()->count());
        $this->assertSame([], array_intersect([...$demo, $other->getKey()], Booking::query()->pluck('id')->all()));
        $this->assertNull(Conversation::query()->find($otherConversation->getKey()));
        $this->assertNotNull(Conversation::query()->find($kept->getKey()));
        // Chaque demande recréée a sa conversation, sauf les quinze séjours des avis des visiteurs (décision
        // 2026-12-08-avis-offre-par-sejour) : 33.
        $this->assertSame(33, Conversation::query()->where('topic', Conversation::TOPIC_BOOKING)->count());
        // Des réponses du propriétaire lues par leur visiteur (décision 2026-11-20-demo-reponses-lues), pas toutes : on
        // voit les coches vertes et les grises.
        $answered = Conversation::query()->where('topic', Conversation::TOPIC_BOOKING)
            ->whereHas('messages', fn ($steps) => $steps->whereIn('event', ['accepted', 'refused'])->whereNotNull('user_id'))->get();
        $visitorUnread = $answered->map(fn (Conversation $conversation): int => (int) $conversation->participants()->newPivotQuery()->where('role', 'member')->value('unread_count'));
        $this->assertGreaterThanOrEqual(3, $visitorUnread->filter(fn (int $unread): bool => $unread === 0)->count());
        $this->assertNotEmpty($visitorUnread->filter(fn (int $unread): bool => $unread > 0));
        // Les conversations du membre : celles des demandes reçues sur ses offres (décisions 2026-12-06-contrat-vente et
        // 2026-12-07-demo-avis-et-notes) et celles de chacune de ses propres demandes (décision
        // 2026-12-02-demo-sejour-termine), 27 en tout.
        $mine = fn (string $role): int => Conversation::query()->where('topic', Conversation::TOPIC_BOOKING)->whereHas('participants', fn ($users) => $users->whereKey($member->getKey())->where('role', $role))->count();
        $this->assertSame(Booking::query()->whereRelation('offer', 'user_id', $member->getKey())->has('conversations')->count(), $mine('owner'));
        $this->assertSame(Booking::query()->where('user_id', $member->getKey())->count(), $mine('member'));
        $this->assertSame(27, $mine('owner') + $mine('member'));
        // Ses invitations d'avis, étapes de la conversation des avis (décision 2026-12-09-conversation-avis) : donner son avis sur Bastos, noter le visiteur de son séjour
        // récent ; et sa note de voyageur.
        $steps = fn (string $event, string $role): int => ConversationMessage::query()->where('event', $event)
            ->whereHas('conversation', fn ($conversation) => $conversation->where('topic', Conversation::TOPIC_REVIEW)->whereHas('participants', fn ($users) => $users->whereKey($member->getKey())->where('role', $role)))->count();
        $this->assertSame(1, $steps('review_invited', 'member'));
        $this->assertSame(1, $steps('guest_review_invited', 'owner'));
        $this->assertSame(1, GuestReview::query()->whereHas('booking', fn ($stay) => $stay->where('user_id', $member->getKey()))->count());
        $this->assertSame(1, GuestReview::query()->where('user_id', $member->getKey())->count());
        // Des dates dans l'ordre : l'arrivée avant le départ.
        Booking::query()->whereNotNull('check_out')->get()->each(fn (Booking $booking) => $this->assertTrue($booking->check_in->lt($booking->check_out)));
        // Chaque demande en attente du membre est chevauchée par deux autres, une par type de location.
        // Sans sa visite de la maison à vendre, seule demande sur elle (décision 2026-12-06-contrat-vente).
        $pending = Booking::query()->where('user_id', $member->getKey())->where('status', BookingStatusEnum::PENDING)->whereRelation('offer', 'title->fr', '!=', 'Maison à vendre à Bonapriso')->get();
        $this->assertCount(3, $pending);
        foreach ($pending as $own) {
            $others = Booking::query()->where('offer_id', $own->offer_id)->where('status', BookingStatusEnum::PENDING)->whereKeyNot($own->getKey())->get();
            $this->assertCount(2, $others);
            foreach ($others as $other) {
                // Un séjour : des nuits communes ; une visite : le même jour.
                $this->assertTrue($own->check_out === null ? $other->check_in->isSameDay($own->check_in) : $other->check_in->lt($own->check_out) && $other->check_out->gt($own->check_in));
            }
        }
        // Le reste n'est pas touché.
        // Ses 20 logements et ses quatre ventes (décision 2026-12-06-demo-ventes-du-membre).
        $this->assertSame(24, Offer::query()->where('user_id', $member->getKey())->count());
    }

    public function test_without_confirmation_nothing_changes(): void
    {
        $this->artisan('booking:reset')
            ->expectsConfirmation('Supprimer 48 demandes et leurs '.Conversation::query()->whereIn('topic', [Conversation::TOPIC_BOOKING, Conversation::TOPIC_REVIEW])->count().' conversations, puis remettre les demandes de démonstration ?', 'no')
            ->assertSuccessful();

        $this->assertSame(48, Booking::query()->count());
        $this->assertSame(33, Conversation::query()->where('topic', Conversation::TOPIC_BOOKING)->count());
    }

    public function test_refused_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('booking:reset', ['--force' => true])->assertFailed();
        $this->assertSame(48, Booking::query()->count());
    }
}
