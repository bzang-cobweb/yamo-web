<?php

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Notifications\BookingReviewInvitation;
use Modules\Offer\Notifications\GuestReviewInvitation;
use Tests\TestCase;

/**
 * `booking:reset` : vide les demandes et leurs notifications, puis remet les demandes de
 * démonstration (décision 2026-11-20-reset-booking).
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

    public function test_it_empties_the_bookings_and_notifications_and_puts_back_the_demo_requests(): void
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
        // Une demande hors démo : effacée aussi. Une notification d'un autre type (un partenaire, un message) : gardée
        // (décision 2026-11-26-reset-booking-notifications-des-demandes).
        $other = Booking::factory()->for(Offer::factory()->create())->create();
        $member->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'Autre', 'data' => ['title' => 'Autre', 'body' => 'Texte']]);

        // Son avis sur Bastos, donné en essayant la démo : retiré, pour qu'il soit de nouveau invité.
        $bastos = Offer::query()->where('title->fr', 'Maison meublée à Bastos')->firstOrFail();
        OfferReview::factory()->forOffer($bastos)->for($member)->create(['rating' => 4, 'comment' => 'Essai.']);

        $this->artisan('booking:reset', ['--force' => true])->assertSuccessful();

        $this->assertSame(48, Booking::query()->count());
        $this->assertSame([], array_intersect([...$demo, $other->getKey()], Booking::query()->pluck('id')->all()));
        // Des réponses du propriétaire lues par leur visiteur (décision 2026-11-20-demo-reponses-lues),
        // pas toutes : on voit les coches vertes et les grises.
        $answers = DatabaseNotification::query()->whereNotNull('user_id')
            ->whereIn('notifiable_id', Booking::query()->pluck('user_id'))
            ->whereColumn('user_id', '!=', 'notifiable_id')->get();
        $this->assertGreaterThanOrEqual(3, $answers->whereNotNull('read_at')->count());
        $this->assertNotEmpty($answers->whereNull('read_at'));
        $this->assertSame(1, DatabaseNotification::query()->where('type', 'Autre')->count());
        // Chaque demande recréée a ses notifications, au membre (propriétaire) et aux visiteurs.
        $this->assertGreaterThan(33, DatabaseNotification::query()->count());
        // Les 16 demandes reçues, plus les réponses à deux des siennes (le séjour accepté, et le séjour terminé à noter,
        // décision 2026-12-02-demo-sejour-termine).
        // Plus deux : les visites du studio meublé (décision 2026-12-06-contrat-vente).
        // Plus trois : son séjour plus ancien chez un visiteur, et deux séjours terminés chez lui (décision
        // 2026-12-07-demo-avis-et-notes).
        $this->assertSame(23, $member->notifications()->distinct()->count('thread'));
        // Ses invitations d'avis : donner son avis sur Bastos, noter le visiteur de son séjour récent ; et sa note de
        // voyageur.
        $this->assertSame(1, $member->notifications()->where('type', BookingReviewInvitation::class)->count());
        $this->assertSame(1, $member->notifications()->where('type', GuestReviewInvitation::class)->count());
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
            ->expectsConfirmation('Supprimer 48 demandes et leurs '.DatabaseNotification::query()->count().' notifications, puis remettre les demandes de démonstration ?', 'no')
            ->assertSuccessful();

        $this->assertSame(48, Booking::query()->count());
    }

    public function test_refused_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('booking:reset', ['--force' => true])->assertFailed();
        $this->assertSame(48, Booking::query()->count());
    }
}
