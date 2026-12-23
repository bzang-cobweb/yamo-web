<?php

namespace Modules\Offer\Tests\Feature;

use App\Models\Setting;
use Filament\Actions\ForceDeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Filament\Resources\OfferResource\Pages\EditOffer;
use Modules\Offer\Filament\Resources\OfferResource\Pages\ListOffers;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferFavorite;
use Modules\Offer\Models\OfferQuestion;
use Modules\Subscription\Models\SubscriptionPack;
use Tests\TestCase;

/** L'effacement définitif d'une annonce supprimée (contrat 2026-12-23-supprimer-ou-archiver-une-annonce). */
class OfferPurgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['offer.domain' => 'rental']);
        $this->seed(OfferDatabaseSeeder::class);
        $this->travelTo('2026-12-23 00:30');
    }

    private function deleted(string $since): Offer
    {
        $offer = Offer::factory()->create(['status' => 'published']);
        $offer->delete();
        $offer->forceFill(['deleted_at' => $since])->saveQuietly();

        return $offer;
    }

    private function exists(Offer $offer): bool
    {
        return DB::table('offers')->where('id', $offer->getKey())->exists();
    }

    public function test_only_offers_deleted_longer_ago_than_the_setting_are_erased(): void
    {
        $live = Offer::factory()->create(['status' => 'archived', 'created_at' => '2020-01-01']);
        $old = $this->deleted('2025-12-22');
        $recent = $this->deleted('2026-01-02');

        $this->artisan('offer:purge-deleted')->expectsOutputToContain('1')->assertSuccessful();
        $this->assertSame([true, false, true], [$this->exists($live), $this->exists($old), $this->exists($recent)]);

        // Le délai raccourci vaut aussi pour celles déjà supprimées.
        Setting::current()->update(['offer_purge_months' => 6]);
        $this->artisan('offer:purge-deleted')->assertSuccessful();
        $this->assertSame([true, false], [$this->exists($live), $this->exists($recent)]);
    }

    public function test_it_erases_what_belongs_to_the_offer_and_keeps_the_rest(): void
    {
        Storage::fake('public');
        $offer = Offer::factory()->create(['status' => 'published']);
        $offer->addMedia(UploadedFile::fake()->image('salon.jpg', 800, 600))->toMediaCollection(Offer::PHOTOS);
        $disk = Storage::disk($offer->getFirstMedia(Offer::PHOTOS)->disk);
        $this->assertNotEmpty($disk->allFiles());
        $offer->blockedDates()->create(['date' => '2026-12-30']);
        OfferFavorite::query()->create(['offer_id' => $offer->getKey(), 'user_id' => User::factory()->create()->getKey()]);
        $question = OfferQuestion::query()->create(['offer_id' => $offer->getKey(), 'user_id' => User::factory()->create()->getKey()]);
        $thread = app(ConversationService::class)->for($question, Conversation::TOPIC_QUESTION);
        $pack = SubscriptionPack::query()->forceCreate(['type' => 'offer', 'max_items' => 1, 'user_id' => $offer->user_id, 'country_id' => $offer->country_id, 'starts_at' => today(), 'expires_at' => today()->addYear()]);
        $offer->forceFill(['subscription_pack_id' => $pack->getKey()])->saveQuietly();
        $booking = Booking::factory()->for($offer)->status(BookingStatusEnum::COMPLETED)->create();
        $bookingThread = app(ConversationService::class)->for($booking, Conversation::TOPIC_BOOKING);
        $report = MemberReport::query()->forceCreate(['reporter_id' => $booking->user_id, 'reported_id' => $offer->user_id, 'offer_id' => $offer->getKey(), 'reason' => 'other', 'handled_at' => now()]);
        $offer->delete();
        $offer->forceFill(['deleted_at' => '2025-01-01'])->saveQuietly();

        $this->artisan('offer:purge-deleted')->assertSuccessful();

        $this->assertFalse($this->exists($offer));
        $this->assertSame([], $disk->allFiles());
        foreach (['offer_blocked_dates', 'offer_favorites', 'offer_questions', 'offer_addresses', 'offer_informations', 'offer_daily_stats', 'wishlist_items'] as $table) {
            $this->assertSame(0, DB::table($table)->where('offer_id', $offer->getKey())->count(), $table);
        }
        $this->assertDatabaseMissing('conversations', ['id' => $thread->getKey()]);
        $this->assertDatabaseMissing('media', ['model_id' => $offer->getKey(), 'model_type' => $offer->getMorphClass()]);

        $this->assertNull($booking->refresh()->offer_id);
        $this->assertNotSame('', $booking->listing()->getTranslation('title', 'fr'));
        $this->assertModelExists($bookingThread);
        $this->assertModelExists($pack);
        $this->assertNull($report->refresh()->offer_id);
    }

    public function test_an_unhandled_report_or_an_open_booking_makes_it_wait(): void
    {
        $reported = $this->deleted('2025-01-01');
        $booked = $this->deleted('2025-01-01');
        $report = MemberReport::query()->forceCreate(['reporter_id' => User::factory()->create()->getKey(), 'reported_id' => $reported->user_id, 'offer_id' => $reported->getKey(), 'reason' => 'other']);
        $booking = Booking::factory()->status(BookingStatusEnum::ACCEPTED)->create(['offer_id' => $booked->getKey(), 'check_in' => today(), 'check_out' => today()->addDays(2)]);

        $this->artisan('offer:purge-deleted')->assertSuccessful();
        $this->assertSame([true, true], [$this->exists($reported), $this->exists($booked)]);

        $report->forceFill(['handled_at' => now()])->save();
        $booking->forceFill(['status' => BookingStatusEnum::CANCELLED])->save();
        $this->artisan('offer:purge-deleted')->assertSuccessful();
        $this->assertSame([false, false], [$this->exists($reported), $this->exists($booked)]);
    }

    public function test_one_failure_does_not_stop_the_others(): void
    {
        Exceptions::fake();
        $failing = $this->deleted('2025-01-01');
        $other = $this->deleted('2025-01-01');
        Offer::deleting(function (Offer $offer) use ($failing): void {
            if ($offer->is($failing)) {
                throw new \RuntimeException('Disque indisponible');
            }
        });

        $this->artisan('offer:purge-deleted')->assertSuccessful();

        $this->assertSame([true, false], [$this->exists($failing), $this->exists($other)]);
        Exceptions::assertReported(\RuntimeException::class);
    }

    public function test_the_team_sees_the_date_and_nobody_erases_by_hand(): void
    {
        $offer = $this->deleted('2026-12-01');
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate(RoleEnum::SUPER_ADMIN->value, 'web'));
        $this->actingAs($admin);
        Filament::setServingStatus();
        app()->setLocale('fr');
        $notice = 'Supprimée le 1 déc. 2026. Effacée pour de bon à partir du 1 déc. 2027, sans retour possible.';

        $this->assertFalse($admin->can('forceDelete', $offer));
        $this->assertFalse($admin->can('forceDeleteAny', Offer::class));
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->assertSee($notice)->assertActionDoesNotExist(ForceDeleteAction::class);
        Livewire::test(ListOffers::class)->filterTable('trashed', false)->assertSee($notice);

        // Restaurée puis supprimée de nouveau : le délai repart entier.
        $offer->restore();
        $this->assertNull($offer->purgeNotice());
        $offer->delete();
        $this->assertSame('2027-12-23', $offer->erasedFrom()->toDateString());
    }

    public function test_it_runs_every_night(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('offer:purge-deleted')->assertSuccessful();
    }
}
