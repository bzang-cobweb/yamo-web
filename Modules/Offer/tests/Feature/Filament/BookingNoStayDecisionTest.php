<?php

namespace Modules\Offer\Tests\Feature\Filament;

use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Offer\Enums\BookingCancellationEnum;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\NoStayDecisionEnum;
use Modules\Offer\Filament\Resources\BookingResource;
use Modules\Offer\Filament\Resources\BookingResource\Pages\ListBookings;
use Modules\Offer\Filament\Resources\BookingResource\Pages\ViewBooking;
use Modules\Offer\Models\Booking;

/** L'équipe décide des séjours contestés (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu). */
class BookingNoStayDecisionTest extends AuthFilamentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['offer.domain' => 'rental']);
        Notification::fake();
    }

    private function contested(): Booking
    {
        return Booking::factory()->status(BookingStatusEnum::CANCELLED)->create([
            'check_in' => today(), 'check_out' => today()->addDays(4), 'cancelled_at' => now(),
            'cancellation_reason' => BookingCancellationEnum::GUEST_ABSENT, 'cancel_message' => 'Personne.',
            'contested_at' => now(), 'contest_message' => "J'y étais.",
        ]);
    }

    public function test_the_menu_counts_them_and_the_list_filters_them(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS);
        $this->assertNull(BookingResource::getNavigationBadge());
        [$contested, $other, $decided] = [$this->contested(), Booking::factory()->create(), $this->contested()];
        $decided->forceFill(['no_stay_decision' => NoStayDecisionEnum::CONFIRMED])->save();
        $this->assertSame('1', BookingResource::getNavigationBadge());
        Livewire::test(ListBookings::class)
            ->filterTable('contest', 'pending')->assertCanSeeTableRecords([$contested])->assertCanNotSeeTableRecords([$other, $decided])
            ->filterTable('contest', 'decided')->assertCanSeeTableRecords([$decided])->assertCanNotSeeTableRecords([$other, $contested]);
    }

    public function test_who_handles_reports_reads_both_messages_and_decides(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::UPDATE_USERS);
        $booking = $this->contested();
        $this->get(BookingResource::getUrl('view', ['record' => $booking]))->assertOk()
            ->assertSee("Par l'annonceur : le client n'est pas venu")->assertSee('Personne.')->assertSee("J'y étais.")->assertSee('Séjour contesté');
        Livewire::test(ViewBooking::class, ['record' => $booking->getKey()])
            ->assertActionVisible('confirm')
            ->callAction('restore', ['note' => 'Vérifié.'])
            ->assertDispatched('refresh-sidebar')
            ->assertActionHidden('confirm')->assertActionHidden('restore');
        $booking->refresh();
        $this->assertSame([BookingStatusEnum::ACCEPTED, NoStayDecisionEnum::RESTORED, 'Vérifié.'], [$booking->status, $booking->no_stay_decision, $booking->no_stay_note]);
        $this->assertSame((int) auth()->id(), (int) $booking->no_stay_decided_by);
    }

    public function test_nights_booked_again_keep_it_undecided(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::UPDATE_USERS);
        $booking = $this->contested();
        Booking::factory()->for($booking->offer)->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDay(), 'check_out' => today()->addDays(2)]);
        Livewire::test(ViewBooking::class, ['record' => $booking->getKey()])->callAction('restore')->assertNotified()->assertActionVisible('restore');
        $this->assertTrue($booking->fresh()->awaitsNoStayDecision());
    }

    public function test_seeing_bookings_is_not_enough_and_the_super_admin_decides(): void
    {
        $booking = $this->contested();
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS);
        Livewire::test(ViewBooking::class, ['record' => $booking->getKey()])->assertActionHidden('confirm')->assertActionHidden('restore');

        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate(RoleEnum::SUPER_ADMIN->value));
        $this->actingAs($admin);
        Livewire::test(ViewBooking::class, ['record' => $booking->getKey()])->callAction('confirm');
        $this->assertSame(NoStayDecisionEnum::CONFIRMED, $booking->refresh()->no_stay_decision);
        // Compté dans l'onglet « Mesures » du client.
        $this->get(UserResource::getUrl('edit', ['record' => $booking->user]))->assertOk()->assertSee("Séjours et visites où il n'est pas venu");
    }

    public function test_an_uncontested_one_has_nothing_to_decide(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::UPDATE_USERS);
        $booking = $this->contested();
        $booking->forceFill(['contested_at' => null])->save();
        Livewire::test(ViewBooking::class, ['record' => $booking->getKey()])->assertActionHidden('confirm')->assertActionHidden('restore');
    }

    public function test_a_contested_visit_is_decided_with_its_own_words(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_OFFERS, PermissionEnum::UPDATE_USERS);
        $visit = Booking::factory()->visit()->status(BookingStatusEnum::CANCELLED)->create([
            'check_in' => today()->subDay(), 'cancelled_at' => now(), 'cancellation_reason' => BookingCancellationEnum::NO_ACCESS, 'cancel_message' => 'Portail fermé.',
            'contested_at' => now(), 'contest_message' => "J'attendais.",
        ]);
        $this->get(BookingResource::getUrl('view', ['record' => $visit]))->assertOk()
            ->assertSee("Par le client : il n'a pas pu visiter")->assertSee('Visite contestée')->assertDontSee('Séjour contesté');
        Livewire::test(ViewBooking::class, ['record' => $visit->getKey()])->mountAction('restore')->assertMountedActionModalSee('La visite redevient acceptée')->callMountedAction();
        $this->assertSame(BookingStatusEnum::COMPLETED, $visit->refresh()->status);
    }
}
