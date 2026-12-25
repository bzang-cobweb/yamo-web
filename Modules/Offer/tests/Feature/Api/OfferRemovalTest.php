<?php

namespace Modules\Offer\Tests\Feature\Api;

use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Filament\Resources\OfferResource\Pages\EditOffer;
use Modules\Offer\Filament\Resources\OfferResource\Pages\ListOffers;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Notifications\BookingRequestRefused;
use Modules\Offer\Services\BookingService;
use Modules\Offer\Services\OfferService;
use Modules\Offer\Support\OfferSpaceMenu;
use Modules\Subscription\Models\SubscriptionPack;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Supprimer, archiver ou repasser en brouillon une annonce (contrat 2026-12-23-supprimer-ou-archiver-une-annonce) : seule
 * une réservation acceptée, pas terminée, l'empêche ; celles en attente sont refusées d'office.
 */
class OfferRemovalTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    private User $owner;

    private Offer $offer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['offer.domain' => 'rental']);
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        $this->owner = $this->member('Paul');
        $this->offer = Offer::factory()->for($this->owner, 'user')->create(['status' => 'published']);
    }

    private function member(string $name, string $locale = 'fr'): User
    {
        $user = User::factory()->create(['name' => $name, 'first_name' => $name, 'locale' => $locale]);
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

    private function booking(BookingStatusEnum $status, int $from = 10, ?User $guest = null): Booking
    {
        return Booking::factory()->for($this->offer)->for($guest ?? $this->member('Awa'.fake()->unique()->numberBetween(1, 9999)))->status($status)
            ->create(['check_in' => today()->addDays($from), 'check_out' => today()->addDays($from + 2)]);
    }

    /** @return array<string, array{0: string}> */
    public static function removals(): array
    {
        return ['supprimer' => ['delete'], 'brouillon' => ['draft'], 'archiver' => ['archived']];
    }

    private function remove(string $how): void
    {
        $how === 'delete' ? app(OfferService::class)->delete($this->offer) : app(OfferService::class)->changeStatus($this->offer, OfferStatusEnum::from($how));
    }

    #[DataProvider('removals')]
    public function test_pending_bookings_are_refused_and_each_guest_told_once(string $how): void
    {
        Notification::fake();
        $awa = $this->member('Awa');
        $john = $this->member('John', 'en');
        $first = $this->booking(BookingStatusEnum::PENDING, 10, $awa);
        $second = $this->booking(BookingStatusEnum::PENDING, 20, $john);
        $over = $this->booking(BookingStatusEnum::ACCEPTED, -10);

        $this->remove($how);

        $this->assertSame([BookingStatusEnum::REFUSED, BookingStatusEnum::REFUSED], [$first->refresh()->status, $second->refresh()->status]);
        $this->assertSame("L'annonce n'est plus disponible.", $first->refusal_message);
        $this->assertSame('The listing is no longer available.', $second->refusal_message);
        $this->assertTrue($over->refresh()->isCompleted());
        Notification::assertSentToTimes($awa, BookingRequestRefused::class, 1);
        Notification::assertSentToTimes($john, BookingRequestRefused::class, 1);
        // Dans le fil, une seule étape « Refusée », sans auteur.
        $this->assertSame(1, ConversationMessage::query()->where('event', 'refused')->whereHas('conversation', fn ($thread) => $thread->where('subject_id', $first->getKey()))->count());
    }

    #[DataProvider('removals')]
    public function test_an_accepted_booking_prevents_it_and_refuses_nothing(string $how): void
    {
        Notification::fake();
        $pending = $this->booking(BookingStatusEnum::PENDING);
        // Acceptée après l'ouverture de la page : la règle est relue sous le verrou.
        $this->booking(BookingStatusEnum::ACCEPTED, 20);

        try {
            $this->remove($how);
            $this->fail('Une réservation acceptée doit empêcher l\'opération.');
        } catch (ValidationException) {
        }

        $this->assertSame(BookingStatusEnum::PENDING, $pending->refresh()->status);
        $this->assertSame(OfferStatusEnum::PUBLISHED, $this->offer->fresh()->status);
        $this->assertNotSoftDeleted($this->offer);
        Notification::assertNothingSent();
    }

    public function test_the_app_follows_the_rule_on_its_routes_and_form(): void
    {
        $offer = $this->offer->getKey();
        $accepted = $this->booking(BookingStatusEnum::ACCEPTED);
        $this->api($this->owner, 'DELETE', "/offers/{$offer}")->assertForbidden();
        $this->api($this->owner, 'POST', "/offers/{$offer}/unpublish")->assertForbidden();

        $accepted->forceFill(['status' => BookingStatusEnum::CANCELLED])->save();
        $pending = $this->booking(BookingStatusEnum::PENDING);
        $this->api($this->owner, 'POST', "/offers/{$offer}/unpublish")->assertNoContent();
        $this->assertSame(BookingStatusEnum::REFUSED, $pending->refresh()->status);
        $this->api($this->owner, 'DELETE', "/offers/{$offer}")->assertNoContent();
        $this->assertSoftDeleted($this->offer);
        // Un autre membre : introuvable.
        $other = Offer::factory()->create(['status' => 'published']);
        $this->api($this->owner, 'DELETE', "/offers/{$other->getKey()}")->assertNotFound();
        $this->api($this->owner, 'GET', "/forms/offer.delete?record={$other->getKey()}")->assertNotFound();
    }

    public function test_an_answer_or_a_change_prepared_before_the_removal_is_refused(): void
    {
        $stale = $this->booking(BookingStatusEnum::PENDING);
        $loaded = Booking::query()->findOrFail($stale->getKey());
        $this->offer->delete();

        $dates = ['check_in' => today()->addDays(12)->toDateString(), 'check_out' => today()->addDays(14)->toDateString(), 'guests' => 1];
        foreach ([fn () => app(BookingService::class)->answer($loaded, true), fn () => app(BookingService::class)->answer($loaded, false, 'Non'), fn () => app(BookingService::class)->update($loaded, $dates), fn () => app(BookingService::class)->cancel($loaded)] as $late) {
            try {
                $late();
                $this->fail('La réservation est déjà refusée.');
            } catch (ValidationException) {
            }
        }
        $this->assertSame([BookingStatusEnum::REFUSED, "L'annonce n'est plus disponible."], [$stale->refresh()->status, $stale->refusal_message]);
    }

    public function test_a_request_arriving_as_the_offer_is_removed_is_not_recorded(): void
    {
        $stale = Offer::query()->findOrFail($this->offer->getKey());
        $this->offer->delete();

        $this->expectException(ValidationException::class);
        app(BookingService::class)->request($this->member('Awa'), $stale, ['check_in' => today()->addDays(3)->toDateString(), 'check_out' => today()->addDays(5)->toDateString(), 'guests' => 1]);
    }

    public function test_the_panel_says_what_will_happen_or_why_it_cannot(): void
    {
        $panel = fn (): array => $this->api($this->owner, 'GET', '/forms/offer.delete?record='.$this->offer->getKey())->assertOk()->json('data');
        $archive = 'Pour la retirer seulement un temps, archivez-la plutôt.';

        $plain = $panel();
        $this->assertStringContainsString($archive, $plain['description']);
        $this->assertStringNotContainsString('en attente', $plain['description']);
        $this->assertStringNotContainsString('mise en avant', $plain['description']);
        $this->assertSame('DELETE', $plain['submit']['method']);

        $this->booking(BookingStatusEnum::PENDING);
        $this->assertStringContainsString('1 réservation en attente sera refusée, et le client prévenu.', $panel()['description']);
        $this->booking(BookingStatusEnum::PENDING, 20);
        $this->assertStringContainsString('2 réservations en attente seront refusées, et les clients prévenus.', $panel()['description']);
        // L'annonce : sous « Statut », et avant de la repasser en brouillon.
        $form = $this->api($this->owner, 'GET', '/forms/offer.offer?record='.$this->offer->getKey())->assertOk()->json('data.fields');
        $this->assertStringContainsString('2 réservations en attente seront refusées', (string) array_column($form, 'help', 'name')['status']);
        $menu = array_column($this->page()['menu'], null, 'key');
        $this->assertStringContainsString('2 réservations en attente seront refusées', $menu['unpublish']['confirm']);

        $pack = SubscriptionPack::query()->forceCreate(['type' => Offer::FEATURED, 'max_items' => 1, 'user_id' => $this->owner->getKey(), 'country_id' => $this->cameroon->getKey(), 'starts_at' => today(), 'expires_at' => '2027-01-17']);
        $this->travelTo('2026-12-23');
        $this->offer->forceFill(['featured_pack_id' => $pack->getKey()])->saveQuietly();
        $this->assertStringContainsString("Sa mise en avant, payée jusqu'au 17 janv. 2027, sera perdue.", $panel()['description']);

        $this->booking(BookingStatusEnum::ACCEPTED, 30);
        $locked = $panel();
        $this->assertSame('Cette annonce a une réservation acceptée : elle ne peut être ni supprimée ni archivée avant la fin du séjour ou de la visite. Pas encore commencée, la réservation peut d\'abord être annulée depuis sa page.', $locked['description']);
        $this->assertTrue($locked['submit']['hidden']);
        $this->assertArrayNotHasKey('endpoint', $locked['submit']);
        // « Supprimer » reste en bas de la page ; « Dépublier » n'y est plus.
        $page = $this->page();
        $this->assertSame('remove', array_last($page['data'])['key']);
        $this->assertNotContains('unpublish', array_column($page['menu'], 'key'));
    }

    /** @return array<string, mixed> */
    private function page(): array
    {
        return $this->api($this->owner, 'GET', '/auth/me/menu/'.OfferSpaceMenu::name($this->offer))->assertOk()->json();
    }

    public function test_the_back_office_follows_the_same_rule_super_administrator_included(): void
    {
        Notification::fake();
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate(RoleEnum::SUPER_ADMIN->value, 'web'));
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getDefaultPanel());
        Filament::setServingStatus();
        $accepted = $this->booking(BookingStatusEnum::ACCEPTED);
        $locked = $this->offer;
        $this->offer = $free = Offer::factory()->create(['status' => 'published']);
        $pending = $this->booking(BookingStatusEnum::PENDING);

        Livewire::test(EditOffer::class, ['record' => $locked->getKey()])->assertActionDisabled(DeleteAction::class);
        // La confirmation dit les demandes qui seront refusées ; par lot, sans celles de l'annonce gardée.
        $this->offer = $locked;
        $this->booking(BookingStatusEnum::PENDING);
        $this->offer = $free;
        $notice = (string) Offer::pendingRefusalText(1);
        Livewire::test(EditOffer::class, ['record' => $free->getKey()])->mountAction(DeleteAction::class)->assertMountedActionModalSee($notice);
        Livewire::test(ListOffers::class)->mountAction(TestAction::make(DeleteAction::class)->table($free))->assertMountedActionModalSee($notice);
        Livewire::test(ListOffers::class)->selectTableRecords([$locked->getKey(), $free->getKey()])
            ->mountAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())->assertMountedActionModalSee($notice);
        // Par lot : l'une est supprimée, l'autre gardée.
        Livewire::test(ListOffers::class)->selectTableRecords([$locked->getKey(), $free->getKey()])->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());
        $this->assertNotSoftDeleted($locked);
        $this->assertSoftDeleted($free);
        $this->assertSame(BookingStatusEnum::ACCEPTED, $accepted->refresh()->status);
        $this->assertSame(BookingStatusEnum::REFUSED, $pending->refresh()->status);

        // Le séjour fini : elle se supprime.
        $accepted->forceFill(['check_in' => today()->subDays(4), 'check_out' => today()->subDay()])->save();
        Livewire::test(EditOffer::class, ['record' => $locked->getKey()])->callAction(DeleteAction::class);
        $this->assertSoftDeleted($locked);
    }

    public function test_the_team_changes_the_status_without_refusing_anything(): void
    {
        $this->booking(BookingStatusEnum::ACCEPTED);
        $pending = $this->booking(BookingStatusEnum::PENDING, 20);

        $this->offer->update(['status' => OfferStatusEnum::ARCHIVED]);

        $this->assertSame(BookingStatusEnum::PENDING, $pending->refresh()->status);
    }
}
