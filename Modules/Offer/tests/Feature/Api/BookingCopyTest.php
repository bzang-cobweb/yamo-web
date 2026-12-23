<?php

namespace Modules\Offer\Tests\Feature\Api;

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Filament\Resources\BookingResource\Pages\ListBookings;
use Modules\Offer\Filament\Resources\BookingResource\Pages\ViewBooking;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Notifications\BookingReviewInvitation;
use Modules\Offer\Notifications\GuestReviewInvitation;
use Modules\Offer\Services\MemberProfile;
use Modules\Offer\Support\BookingLinks;
use Modules\Offer\Support\BookingSpaceMenu;
use Tests\TestCase;

/**
 * La copie de l'annonce gardée par la réservation (contrat 2026-12-23-supprimer-ou-archiver-une-annonce) : elle suit
 * l'annonce tant que la réservation est ouverte, puis ne bouge plus ; l'annonce effacée, la réservation se lit toujours.
 */
class BookingCopyTest extends TestCase
{
    use RefreshDatabase;

    private User $host;

    private User $guest;

    private Offer $offer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['offer.domain' => 'rental']);
        $cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        $this->host = $this->member('Paul');
        $this->guest = $this->member('Awa');
        $this->offer = Offer::factory()->for($this->host, 'user')->create([
            'status' => 'published', 'country_id' => $cameroon->getKey(), 'title' => ['fr' => 'Studio du port', 'en' => 'Harbour studio'], 'price' => '20000',
            'details' => ['property_type' => 'studio', 'rental_type' => 'furnished', 'bedrooms' => 0, 'deposit' => 50000, 'arrival_instructions' => 'Clé chez la voisine'],
        ]);
        $this->offer->offerAddress()->create(['address_id' => Address::factory()->create(['street' => 'Rue Joss', 'zip' => '', 'city' => 'Douala', 'country_id' => $cameroon->getKey()])->getKey()]);
    }

    private function member(string $name): User
    {
        $user = User::factory()->create(['name' => $name, 'first_name' => $name, 'locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    /** @param  array<string, mixed>  $data */
    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        app('auth')->forgetGuards();
        $this->flushHeaders();

        return $this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
            ->withToken($user->createToken('iPhone')->plainTextToken)->json($method, '/api/v1'.$uri, $data);
    }

    private function stay(BookingStatusEnum $status, int $from): Booking
    {
        return Booking::factory()->for($this->offer)->for($this->guest)->status($status)->create(['check_in' => today()->addDays($from), 'check_out' => today()->addDays($from + 2), 'unit_price' => '20000']);
    }

    public function test_an_open_booking_follows_its_offer_and_a_finished_one_does_not(): void
    {
        $open = $this->stay(BookingStatusEnum::ACCEPTED, 5);
        $over = $this->stay(BookingStatusEnum::ACCEPTED, -10);
        $refused = $this->stay(BookingStatusEnum::REFUSED, 20);

        $offer = Offer::query()->findOrFail($this->offer->getKey());
        $offer->update(['title' => ['fr' => 'Loft de la gare'], 'price' => '99000', 'details' => [...$offer->details, 'property_type' => 'apartment', 'deposit' => 1]]);
        $moved = Address::factory()->create(['street' => 'Avenue Kennedy', 'zip' => '', 'city' => 'Yaoundé']);
        $offer->offerAddress->update(['address_id' => $moved->getKey()]);

        $title = fn (Booking $booking): string => $booking->refresh()->listing()->getTranslation('title', 'fr');
        $this->assertSame(['Loft de la gare', 'Studio du port', 'Studio du port'], [$title($open), $title($over), $title($refused)]);
        $this->assertSame(['Yaoundé', 'Douala', 'Douala'], [$open->address->city, $over->address->city, $refused->address->city]);
        $this->assertSame(['apartment', 'studio'], [$open->listing()->detail('property_type'), $over->listing()->detail('property_type')]);
        // Les montants restent ceux de la demande, même ouverte.
        $this->assertSame([20000.0, 50000], [(float) $open->listing()->price, (int) $open->listing()->detail('deposit')]);
        // Ni le téléphone ni les instructions d'arrivée ne sont copiés.
        $this->assertArrayNotHasKey('arrival_instructions', $open->details);
    }

    public function test_a_finished_stay_is_reviewed_whatever_became_of_the_offer(): void
    {
        Notification::fake();
        $states = [
            'brouillon' => fn (Offer $offer) => $offer->update(['status' => 'draft']),
            'archivée' => fn (Offer $offer) => $offer->update(['status' => 'archived']),
            'hors période' => fn (Offer $offer) => $offer->forceFill(['expires_at' => today()->subMonth()])->save(),
            'supprimée' => fn (Offer $offer) => $offer->delete(),
            'effacée' => fn (Offer $offer) => $offer->forceDelete(),
        ];
        foreach ($states as $state => $change) {
            $this->offer = Offer::factory()->for($this->host, 'user')->create(['status' => 'published', 'title' => ['fr' => 'Annonce '.$state]]);
            $stay = $this->stay(BookingStatusEnum::ACCEPTED, -4);
            $change($this->offer);
            $pending = $this->api($this->guest, 'GET', '/lists/offer.my_reviews?filter[role]=client&filter[view]=pending')->assertOk()->json('data.items');
            $this->assertStringContainsString('Annonce '.$state, json_encode($pending, JSON_UNESCAPED_UNICODE), $state);
            $this->artisan('booking:invite-reviews')->assertSuccessful();
            Notification::assertSentTo($this->guest, BookingReviewInvitation::class, fn (BookingReviewInvitation $sent): bool => $sent->booking->is($stay));
            Notification::assertSentTo($this->host, GuestReviewInvitation::class, fn (GuestReviewInvitation $sent): bool => $sent->booking->is($stay));
            $this->api($this->guest, 'GET', '/forms/offer.review?record='.$stay->getKey())->assertOk();
            $this->api($this->guest, 'PUT', "/bookings/{$stay->getKey()}/review", ['rating' => 5, 'comment' => 'Bien'])->assertNoContent();
            $this->api($this->host, 'PUT', "/bookings/{$stay->getKey()}/guest-review", ['rating' => 5, 'comment' => 'Bien'])->assertNoContent();
            // « Voir l'annonce » seulement si elle s'ouvre ; en brouillon, archivée, supprimée : non.
            $link = $this->api($this->guest, 'GET', '/auth/me/menu/'.BookingSpaceMenu::name($stay))->assertOk()->json('header.link');
            $this->assertSame($state === 'hors période', $link !== null, $state);
            if ($link !== null) {
                $this->api($this->guest, 'GET', $link['link'])->assertOk();
            }
        }

        // La note de l'annonceur compte les cinq, l'annonce effacée comprise.
        $profile = app(MemberProfile::class);
        $facts = json_encode($profile->show($this->host->fresh(), 'fr', $this->guest), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('5,0 (5)', $facts);
    }

    public function test_people_limits_still_apply_to_reviews_and_invitations(): void
    {
        Notification::fake();
        $stay = $this->stay(BookingStatusEnum::ACCEPTED, -4);
        $this->host->forceFill(['suspended_at' => now()])->save();
        $this->artisan('booking:invite-reviews')->assertSuccessful();
        Notification::assertNothingSent();
        $this->api($this->guest, 'PUT', "/bookings/{$stay->getKey()}/review", ['rating' => 5, 'comment' => 'Bien'])->assertNotFound();

        $this->host->forceFill(['suspended_at' => null])->save();
        MemberBlock::query()->create(['blocker_id' => $this->host->getKey(), 'blocked_id' => $this->guest->getKey()]);
        $this->artisan('booking:invite-reviews')->assertSuccessful();
        Notification::assertNothingSent();
        $this->api($this->guest, 'PUT', "/bookings/{$stay->getKey()}/review", ['rating' => 5, 'comment' => 'Bien'])->assertNotFound();
    }

    public function test_once_the_offer_is_erased_both_sides_and_the_team_still_read_the_booking(): void
    {
        $booking = $this->stay(BookingStatusEnum::ACCEPTED, -10);
        OfferReview::factory()->create(['booking_id' => $booking->getKey(), 'user_id' => $this->guest->getKey(), 'rating' => 4, 'comment' => 'Très bien']);
        GuestReview::query()->create(['booking_id' => $booking->getKey(), 'user_id' => $this->host->getKey(), 'rating' => 5, 'comment' => 'Parfaite']);
        $this->offer->forceDelete();
        $this->assertNull($booking->refresh()->offer_id);

        foreach ([$this->guest->getKey() => 'offer.bookings', $this->host->getKey() => 'offer.bookings.received'] as $key => $list) {
            $reader = $key === $this->guest->getKey() ? $this->guest : $this->host;
            foreach (['', '?filter[period]=past', '?search=port', '?filter[region]=Douala'] as $query) {
                $this->api($reader, 'GET', "/lists/{$list}{$query}")->assertOk();
            }
            $items = $this->api($reader, 'GET', "/lists/{$list}?search=".($reader->is($this->host) ? 'Awa' : 'port').'&filter[period]=past')->json('data.items');
            $this->assertCount(1, $items, $list);
            $this->assertStringContainsString('Studio du port', json_encode($items, JSON_UNESCAPED_UNICODE));
            $page = $this->api($reader, 'GET', '/auth/me/menu/'.BookingSpaceMenu::name($booking))->assertOk();
            $this->assertStringContainsString('Studio du port', $page->getContent());
            $this->assertNull($page->json('header.link'));
            $reviews = $this->api($reader, 'GET', '/lists/offer.my_reviews?filter[role]='.($reader->is($this->host) ? 'advertiser' : 'client').'&filter[view]=received')->assertOk();
            $this->assertStringContainsString('Studio du port', json_encode($reviews->json(), JSON_UNESCAPED_UNICODE));
        }
        $this->get(BookingLinks::receipt($booking, 'fr'))->assertOk()->assertSee('Studio du port');
        $this->get(BookingLinks::calendar($booking, 'fr'))->assertOk()->assertSee('Studio du port');

        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate(RoleEnum::SUPER_ADMIN->value, 'web'));
        app('auth')->forgetGuards();
        $this->flushHeaders()->actingAs($admin, 'web');
        Filament::setCurrentPanel(Filament::getDefaultPanel());
        Filament::setServingStatus();
        Livewire::test(ListBookings::class)->assertOk()->assertSee('Studio du port')->searchTable('Awa')->assertCanSeeTableRecords([$booking]);
        Livewire::test(ViewBooking::class, ['record' => $booking->getKey()])->assertOk()->assertSee('Studio du port');
    }
}
