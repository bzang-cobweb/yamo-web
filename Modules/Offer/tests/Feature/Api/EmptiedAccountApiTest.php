<?php

namespace Modules\Offer\Tests\Feature\Api;

use App\Models\Setting;
use Bza\Form\Models\FormUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Contracts\EmptiesAccount;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\BlockedIdentifier;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Auth\Services\AccountClosureService;
use Modules\Auth\Services\AccountDeletionService;
use Modules\Auth\Services\AccountEmptyingService;
use Modules\Auth\Services\SuspensionService;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferAddress;
use Modules\Offer\Models\OfferFavorite;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Models\Wishlist;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use RuntimeException;
use Tests\TestCase;

/**
 * Un compte supprimé est vidé, plus effacé (contrat 2026-12-22-compte-vide-au-lieu-d-efface) : ses données personnelles
 * partent, son nom d'utilisateur et ce qui concerne les autres membres restent ; un séjour en cours retarde le vidage.
 */
class EmptiedAccountApiTest extends TestCase
{
    use RefreshDatabase;

    private User $host;

    private User $guest;

    private Offer $offer;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental', 'auth.account_deletion.grace_days' => 30]);
        app()->setLocale('fr');
        Notification::fake();
        Storage::fake('public');
        Storage::fake('local');
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF', 'name' => ['fr' => 'Cameroun', 'en' => 'Cameroon']]);
        $this->seed(OfferDatabaseSeeder::class);
        Setting::current()->update(['partner_notify_user_id' => User::factory()->create(['locale' => 'fr'])->getKey()]);
        $this->host = User::factory()->create(['locale' => 'fr', 'name' => 'paul.etoa', 'first_name' => 'Paul', 'last_name' => 'Etoa', 'email' => 'paul@example.com', 'phone' => '+237699112233', 'description' => 'Bonjour']);
        $this->guest = User::factory()->create(['locale' => 'fr', 'name' => 'awa.ngono']);
        $this->offer = Offer::factory()->for($this->host, 'user')->create(['status' => 'published', 'title' => ['fr' => 'Studio à Akwa'], 'description' => ['fr' => 'Chez Paul'], 'phone' => '+237677000000', 'email' => 'studio@example.com', 'details' => ['rental_type' => 'furnished', 'arrival_instructions' => 'Code 1234']]);
    }

    private function api(User $user, string $uri): TestResponse
    {
        $this->app['auth']->forgetGuards();
        MemberBlock::forget();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1'.$uri);
    }

    private function stay(BookingStatusEnum $status, int $from, int $to): Booking
    {
        return Booking::factory()->for($this->guest)->for($this->offer)->create(['status' => $status, 'check_in' => today()->addDays($from), 'check_out' => today()->addDays($to)]);
    }

    private function thread(Booking $booking): Conversation
    {
        return app(ConversationService::class)->for($booking, Conversation::TOPIC_BOOKING);
    }

    /** @return array<string, mixed> */
    private function hostBlock(Booking $booking): array
    {
        return (array) collect($this->api($this->guest, '/auth/me/menu/booking.'.$booking->getKey())->assertOk()->json('data'))->firstWhere('key', 'group-host');
    }

    private function deleteAccount(User $user, int $daysAgo = 0): void
    {
        $this->travelTo(now()->subDays($daysAgo), fn () => app(AccountDeletionService::class)->delete($user));
    }

    public function test_deleting_ones_account_cancels_what_has_not_started_and_tells_each_member_once(): void
    {
        $pending = $this->stay(BookingStatusEnum::PENDING, 10, 12);
        $upcoming = $this->stay(BookingStatusEnum::ACCEPTED, 5, 7);
        $today = $this->stay(BookingStatusEnum::ACCEPTED, 0, 2);
        $past = $this->stay(BookingStatusEnum::ACCEPTED, -9, -7);

        // L'écran de suppression l'annonce.
        $notice = $this->api($this->host, '/forms/auth.profile.delete-account')->assertOk()->json('data.notice');
        $this->assertStringContainsString('Vos 2 réservations à venir seront annulées pour de bon', $notice);
        $this->assertStringContainsString('Votre séjour en cours continue', $notice);

        $this->deleteAccount($this->host);

        $this->assertSame([BookingStatusEnum::CANCELLED, BookingStatusEnum::CANCELLED, BookingStatusEnum::ACCEPTED, BookingStatusEnum::ACCEPTED], array_map(fn (Booking $booking): BookingStatusEnum => $booking->fresh()->status, [$pending, $upcoming, $today, $past]));
        $last = fn (Booking $booking): string => (string) $booking->conversations()->first()->messages()->reorder()->latest('id')->first()->body;
        $this->assertStringStartsWith('Votre réservation de séjour « Studio à Akwa » est annulée : paul.etoa a supprimé son compte.', $last($pending));
        $this->assertStringContainsString('Ne versez rien.', $last($upcoming));
        $this->assertStringStartsWith("paul.etoa n'est plus joignable dans l'app.", $last($today));
        Notification::assertSentToTimes($this->guest, MemberNotice::class, 3);
        Notification::assertNotSentTo($this->host, MemberNotice::class);

        // Récupéré : les annulées ne reviennent pas ; le client du séjour en cours l'apprend.
        $this->host->fresh()->restore();
        $this->assertSame(BookingStatusEnum::CANCELLED, $upcoming->fresh()->status);
        $this->assertStringStartsWith("paul.etoa est de nouveau joignable dans l'app.", $last($today));
        $this->assertSame('paul@example.com', $this->host->fresh()->email);
    }

    public function test_a_suspended_then_deleted_account_tells_an_ongoing_stay_only_once(): void
    {
        $this->stay(BookingStatusEnum::ACCEPTED, 0, 2);
        app(SuspensionService::class)->suspend($this->host, 'Motif', null);
        $this->deleteAccount($this->host->fresh());

        Notification::assertSentToTimes($this->guest, MemberNotice::class, 1);
    }

    public function test_the_username_stays_without_photo_nor_link_and_the_phone_only_during_the_stay(): void
    {
        $today = $this->stay(BookingStatusEnum::ACCEPTED, 0, 2);
        $past = $this->stay(BookingStatusEnum::ACCEPTED, -9, -7);
        foreach ([$today, $past] as $booking) {
            app(MessageService::class)->send($this->thread($booking), $this->host, 'Bienvenue');
        }
        $this->deleteAccount($this->host);

        $profile = '/members/'.$this->host->getKey();
        $this->assertSame(['paul.etoa', $profile.'?booking='.$today->getKey()], [$this->hostBlock($today)['description'], $this->hostBlock($today)['link']]);
        $this->assertSame(['paul.etoa', null], [$this->hostBlock($past)['description'], $this->hostBlock($past)['link'] ?? null]);
        $panel = $this->api($this->guest, $profile.'?panel=1&booking='.$today->getKey())->assertOk()->json('data');
        $this->assertNotEmpty(array_filter($panel['facts'], fn (array $fact): bool => str_starts_with((string) ($fact['link'] ?? ''), 'tel:')));
        $this->assertSame([], $panel['links']);
        $this->api($this->guest, $profile)->assertNotFound();
        $this->api($this->guest, $profile.'?booking='.$past->getKey())->assertNotFound();

        foreach ([[$today, true], [$past, false]] as [$booking, $phone]) {
            $thread = $this->api($this->guest, '/conversations/'.$this->thread($booking)->uuid)->assertOk()->json('data');
            $message = collect($thread['history'])->firstWhere('message', 'Bienvenue');
            $this->assertSame(['paul.etoa', '', null, 'paul.etoa'], [$message['actor']['name'], $message['actor']['link'], $message['actor']['photo'], $thread['actor']['name']]);
            $this->assertSame($phone, str_contains(json_encode($thread, JSON_UNESCAPED_SLASHES), 'tel:+237677000000'));
        }
        // Dans « Messages », la carte aussi.
        $this->assertStringContainsString('paul.etoa', json_encode($this->api($this->guest, '/lists/conversations')->assertOk()->json('data.items')));

        // Ses annonces ne sont plus dans les listes et ne se réservent plus.
        $this->assertFalse(Offer::query()->visibleToOthers()->whereKey($this->offer->getKey())->exists());
        $this->assertFalse($this->offer->fresh()->isVisibleToOthers());
    }

    public function test_an_emptied_account_keeps_what_concerns_others_and_loses_every_personal_data(): void
    {
        $past = $this->stay(BookingStatusEnum::COMPLETED, -9, -7);
        app(MessageService::class)->send($this->thread($past), $this->host, 'Bienvenue');
        OfferReview::query()->forceCreate(['user_id' => $this->guest->getKey(), 'booking_id' => $past->getKey(), 'rating' => 4, 'comment' => 'Très bien']);
        GuestReview::query()->forceCreate(['user_id' => $this->host->getKey(), 'booking_id' => $past->getKey(), 'rating' => 5, 'comment' => 'Parfait']);
        MemberReport::query()->create(['reporter_id' => $this->guest->getKey(), 'reported_id' => $this->host->getKey(), 'reason' => MemberReportReasonEnum::FRAUD, 'message' => 'x']);
        MemberBlock::query()->forceCreate(['blocker_id' => $this->host->getKey(), 'blocked_id' => User::factory()->create()->getKey()]);
        MemberBlock::query()->forceCreate(['blocker_id' => User::factory()->create()->getKey(), 'blocked_id' => $this->host->getKey()]);
        OfferFavorite::query()->forceCreate(['user_id' => $this->host->getKey(), 'offer_id' => $this->offer->getKey()]);
        Wishlist::query()->forceCreate(['user_id' => $this->host->getKey(), 'name' => 'Vacances']);
        DB::table('user_phones')->insert(['user_id' => $this->host->getKey(), 'phone' => '+237655000000']);
        DB::table('emergency_contacts')->insert(['user_id' => $this->host->getKey(), 'name' => 'Marie', 'phone' => '+237655111111', 'locale' => 'fr']);
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $this->host->getKey(), 'payload' => '', 'last_activity' => 0]);
        $address = OfferAddress::factory()->create(['offer_id' => $this->offer->getKey()]);
        DB::table('user_addresses')->insert(['user_id' => $this->host->getKey(), 'address_id' => $address->address_id, 'gender' => 'male', 'first_name' => 'Paul', 'last_name' => 'Etoa', 'indication' => 'Derrière le marché', 'is_residence' => true]);
        // Un pack payé, et une demande en attente.
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->offer->country_id]);
        $pack = SubscriptionPack::query()->create(['type' => 'offer', 'user_id' => $this->host->getKey(), 'country_id' => $this->offer->country_id, 'subscription_id' => $plan->getKey(), 'max_items' => 1, 'starts_at' => today(), 'expires_at' => today()->addYear()]);
        $paid = UserSubscription::factory()->for($pack, 'pack')->create(['user_id' => $this->host->getKey(), 'status' => SubscriptionStatusEnum::VALIDATED]);
        $waiting = UserSubscription::factory()->for($pack, 'pack')->create(['user_id' => $this->host->getKey()]);
        // Des fichiers : sa photo, celle de son annonce, un envoi en attente.
        $this->host->addMedia(UploadedFile::fake()->image('moi.webp'))->toMediaCollection('avatar');
        $this->offer->addMedia(UploadedFile::fake()->image('studio.jpg', 800, 600))->toMediaCollection(Offer::PHOTOS);
        Storage::disk(FormUpload::DISK)->put('form-uploads/x', 'x');
        FormUpload::query()->create(['uuid' => 'x', 'user_id' => $this->host->getKey(), 'form' => 'f', 'field' => 'f', 'path' => 'form-uploads/x', 'mime_type' => 'image/jpeg', 'size' => 1]);
        // Un partenaire dont il est le seul administrateur.
        $partner = Partner::factory()->create(['country_id' => $this->offer->country_id]);
        $member = User::factory()->create();
        $partner->users()->attach($this->host->getKey(), ['is_admin' => true]);
        $partner->users()->attach($member->getKey(), ['is_admin' => false]);

        $kept = ['offers', 'bookings', 'offer_reviews', 'guest_reviews', 'member_reports', 'subscription_packs', 'user_subscriptions', 'conversation_messages', 'conversations', 'addresses', 'offer_addresses', 'user_addresses', 'users'];
        $counts = fn (): array => array_map(fn (string $table): int => DB::table($table)->count(), array_combine($kept, $kept));
        $rating = $this->offer->fresh()->only(['reviews_avg_rating', 'reviews_count']);
        $this->deleteAccount($this->host, daysAgo: 31);
        $before = $counts();

        $this->artisan('auth:purge-deleted-accounts')->assertSuccessful();

        // Le refus de la demande en attente ajoute une ligne au fil du pack, rien d'autre ne bouge.
        $after = $counts();
        unset($before['conversation_messages'], $after['conversation_messages'], $before['conversations'], $after['conversations']);
        $this->assertSame($before, $after);
        $this->assertSame($rating, $this->offer->fresh()->only(['reviews_avg_rating', 'reviews_count']));

        $row = (array) DB::table('users')->find($this->host->getKey());
        $this->assertSame(['paul.etoa', '', ''], [$row['name'], $row['first_name'], $row['last_name']]);
        foreach (['gender', 'birth_date', 'description', 'email', 'phone', 'password', 'remember_token', 'last_seen_at', 'privacy_settings', 'notification_settings'] as $column) {
            $this->assertNull($row[$column], $column);
        }
        foreach (['user_phones', 'emergency_contacts', 'verification_codes', 'offer_favorites', 'wishlists', 'sessions', 'form_uploads'] as $table) {
            $this->assertSame(0, DB::table($table)->where('user_id', $this->host->getKey())->count(), $table);
        }
        // Son adresse reste la sienne, sans destinataire ni indications.
        $saved = DB::table('user_addresses')->where('user_id', $this->host->getKey())->sole();
        $this->assertSame([$address->address_id, null, '', '', null, 1], [(int) $saved->address_id, $saved->gender, $saved->first_name, $saved->last_name, $saved->indication, (int) $saved->is_residence]);
        $this->assertSame([0, 1], [MemberBlock::query()->where('blocker_id', $this->host->getKey())->count(), MemberBlock::query()->where('blocked_id', $this->host->getKey())->count()]);
        $offer = $this->offer->fresh();
        $this->assertSame([null, null, ''], [$offer->phone, $offer->email, (string) $offer->getTranslation('description', 'fr')]);
        $this->assertSame(['Studio à Akwa', ['rental_type' => 'furnished']], [$offer->getTranslation('title', 'fr'), $offer->details]);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk(FormUpload::DISK)->allFiles());
        $this->assertSame([SubscriptionStatusEnum::VALIDATED, SubscriptionStatusEnum::REFUSED], [$paid->fresh()->status, $waiting->fresh()->status]);
        $this->assertSame([[$member->getKey(), 1]], DB::table('partner_users')->get()->map(fn (object $pivot): array => [(int) $pivot->user_id, (int) $pivot->is_admin])->all());

        // L'autre membre ouvre toujours sa réservation, son fil et son reçu, au nom d'utilisateur.
        $this->assertSame('paul.etoa', $this->hostBlock($past)['description']);
        $thread = $this->api($this->guest, '/conversations/'.$this->thread($past)->uuid)->assertOk()->json('data');
        $this->assertSame('paul.etoa', collect($thread['history'])->firstWhere('message', 'Bienvenue')['actor']['name']);
        $this->assertStringNotContainsString('tel:', json_encode($thread));

        // Son e-mail et son numéro sont libres ; relancée, la tâche ne refait rien.
        $this->assertFalse(BlockedIdentifier::isBlocked('email', 'paul@example.com'));
        User::factory()->create(['email' => 'paul@example.com', 'phone' => '+237699112233']);
        $this->artisan('auth:purge-deleted-accounts')->expectsOutputToContain('0 compte(s) vidé(s).')->assertSuccessful();
    }

    public function test_an_ongoing_stay_made_or_received_delays_the_emptying(): void
    {
        $stay = $this->stay(BookingStatusEnum::ACCEPTED, -40, 3);
        foreach ([$this->host, $this->guest] as $user) {
            $this->deleteAccount($user, daysAgo: 35);
        }

        $this->artisan('auth:purge-deleted-accounts')->assertSuccessful();
        $this->assertFalse($this->host->fresh()->isEmptied());
        $this->assertFalse($this->guest->fresh()->isEmptied());
        $this->assertSame(today()->addDays(3)->toDateString(), app(MemberModeration::class)->lastStayDay($this->host)?->toDateString());
        $this->assertSame(today()->addDays(4)->toDateString(), AccountDeletionService::emptyingDate($this->host->fresh())->toDateString());

        // La nuit qui suit la fin du séjour.
        $this->travelTo($stay->check_out->copy()->addDay()->startOfDay());
        $this->artisan('auth:purge-deleted-accounts')->assertSuccessful();
        $this->assertTrue($this->host->fresh()->isEmptied());
        $this->assertTrue($this->guest->fresh()->isEmptied());
    }

    public function test_a_closed_or_suspended_account_keeps_its_identifiers_blocked_once_emptied(): void
    {
        $suspended = User::factory()->create(['email' => 'suspendu@example.com']);
        app(SuspensionService::class)->suspend($suspended, 'Motif', null);
        $this->deleteAccount($suspended->fresh());
        app(AccountClosureService::class)->close($this->host, null);

        foreach ([$suspended, $this->host] as $user) {
            $this->assertTrue(app(AccountEmptyingService::class)->empty($user));
        }
        $this->assertTrue(BlockedIdentifier::isBlocked('email', 'suspendu@example.com'));
        $this->assertTrue(BlockedIdentifier::isBlocked('email', 'paul@example.com'));
        $this->assertTrue(BlockedIdentifier::isBlocked('phone', '+237699112233'));
    }

    public function test_an_error_leaves_the_account_whole_and_does_not_stop_the_others(): void
    {
        $other = User::factory()->create();
        $this->deleteAccount($this->host, daysAgo: 31);
        $this->deleteAccount($other, daysAgo: 31);
        $broken = new class((int) $this->host->getKey()) implements EmptiesAccount
        {
            public function __construct(private readonly int $id) {}

            public function emptyAccount(User $user): void
            {
                throw_if((int) $user->getKey() === $this->id, new RuntimeException('Coupure'));
            }

            public function deleteFiles(User $user): void {}
        };
        $this->app->instance('broken-emptier', $broken);
        $this->app->tag('broken-emptier', EmptiesAccount::TAG);

        $this->artisan('auth:purge-deleted-accounts')->assertSuccessful();

        $host = $this->host->fresh();
        $this->assertSame([false, 'Paul', 'paul@example.com', '+237677000000'], [$host->isEmptied(), $host->first_name, $host->email, $this->offer->fresh()->phone]);
        $this->assertTrue($other->fresh()->isEmptied());
    }
}
