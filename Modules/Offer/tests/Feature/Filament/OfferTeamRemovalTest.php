<?php

namespace Modules\Offer\Tests\Feature\Filament;

use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Filament\Resources\UserResource\Pages\EditUser;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Auth\Services\MemberMeasureService;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\OfferStatusEnum;
use Modules\Offer\Filament\Resources\OfferResource\Pages\EditOffer;
use Modules\Offer\Filament\Resources\OfferResource\Pages\ListOffers;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\OfferModerationService;
use Modules\Offer\Services\OfferService;
use Modules\Subscription\Models\SubscriptionPack;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Une annonce supprimée ou restaurée par l'équipe : l'annonceur est prévenu, une annonce publiée revient en brouillon
 * (contrat 2026-12-24-annonce-supprimee-ou-restauree-par-l-equipe).
 */
class OfferTeamRemovalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        config(['offer.domain' => 'rental']);
        Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
        $this->owner = $this->member('en');
        $this->admin = User::factory()->create(['locale' => 'fr']);
        $this->admin->assignRole(Role::findOrCreate(RoleEnum::SUPER_ADMIN->value, 'web'));
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getDefaultPanel());
        Filament::setServingStatus();
    }

    private function member(string $locale = 'fr'): User
    {
        $user = User::factory()->create(['locale' => $locale]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function offer(string $status = 'published', ?User $owner = null): Offer
    {
        return Offer::factory()->for($owner ?? $this->owner, 'user')->create(['status' => $status, 'title' => ['fr' => 'Studio à Akwa', 'en' => 'Studio in Akwa']]);
    }

    private function promote(Offer $offer): void
    {
        $pack = SubscriptionPack::query()->forceCreate(['type' => Offer::FEATURED, 'max_items' => 1, 'user_id' => $offer->user_id, 'country_id' => $offer->country_id, 'starts_at' => now()->subDay(), 'expires_at' => now()->addDays(20)]);
        $offer->forceFill(['featured_pack_id' => $pack->getKey()])->save();
    }

    /** @return Collection<int, MemberMeasure> */
    private function threads(Offer $offer): Collection
    {
        return MemberMeasure::query()->where('offer_id', $offer->getKey())->where('kind', MemberMeasure::OFFER_DELETED)->oldest('id')->get();
    }

    /** @return list<string> */
    private function lines(MemberMeasure $measure): array
    {
        return $measure->conversationFor()->messages()->orderBy('id')->pluck('body')->all();
    }

    private function deleteByTeam(Offer $offer): void
    {
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->callAction(DeleteAction::class);
        $this->assertSoftDeleted($offer);
    }

    private function restoreByTeam(Offer $offer): Offer
    {
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->callAction(RestoreAction::class);
        $this->assertNotSoftDeleted($offer);

        return $offer->refresh();
    }

    public function test_the_owner_is_told_in_his_language_and_answers_the_team(): void
    {
        $offer = $this->offer();
        $this->promote($offer);
        $end = now()->addDays(20)->locale('en')->isoFormat('ll');
        $this->deleteByTeam($offer);

        $thread = $this->threads($offer)->sole();
        $this->assertSame(["The Stay team has deleted your listing “Studio in Akwa”. It is no longer visible or bookable.\n\nIf you have any questions, reply here.\n\nIts promotion, paid until {$end}, is lost."], $this->lines($thread));
        Notification::assertSentToTimes($this->owner, MemberNotice::class, 1);
        Notification::assertSentTo($this->owner, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->subject === 'Your listing “Studio in Akwa” has been deleted');

        $this->assertTrue($thread->acceptsMessages(MemberMeasure::TOPIC));
        app(MemberMeasureService::class)->write($thread, $this->owner, 'Pourquoi ?');
        Livewire::test(EditUser::class, ['record' => $this->owner->getKey()])->mountAction('measureMessages')->assertMountedActionModalSee('Pourquoi ?');
        Livewire::test(EditUser::class, ['record' => $this->owner->getKey()])->assertSee(__('auth::measure.deleted_offers'));
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->mountAction('measureMessages')->assertMountedActionModalSee('Pourquoi ?');
    }

    public function test_who_is_not_told(): void
    {
        $byOwner = $this->offer();
        app(OfferService::class)->delete($byOwner);
        $own = $this->offer(owner: $this->admin);
        $this->deleteByTeam($own);
        $gone = $this->member();
        $ofGone = $this->offer(owner: $gone);
        $gone->delete();
        $this->deleteByTeam($ofGone);
        $this->restoreByTeam($ofGone);
        // Par lot aussi.
        $more = [$this->offer(owner: $this->admin), $this->offer(owner: $gone)];
        Livewire::test(ListOffers::class)->selectTableRecords(array_map(fn (Offer $offer): int => (int) $offer->getKey(), $more))->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());
        array_map(fn (Offer $offer) => $this->assertSoftDeleted($offer), $more);
        $this->assertSame(0, MemberMeasure::query()->count());
        Notification::assertNothingSentTo($this->owner);
        Notification::assertNothingSentTo($this->admin);

        // Suspendu : dans le fil, lu à son retour, sans alerte.
        $suspended = $this->member();
        $suspended->forceFill(['suspended_at' => now()])->save();
        $offer = $this->offer(owner: $suspended);
        $this->deleteByTeam($offer);
        $this->restoreByTeam($offer);
        $this->assertCount(2, $this->lines($this->threads($offer)->sole()));
        Notification::assertNothingSentTo($suspended);
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> */
    public static function statuses(): array
    {
        return [
            'publiée' => ['published', 'draft', 'It is a draft: check it, then publish it.'],
            'brouillon' => ['draft', 'draft', 'It is a draft: check it, then publish it.'],
            'archivée' => ['archived', 'archived', 'It is archived.'],
            'désactivée' => ['deactivated', 'deactivated', 'It remains deactivated by the team.'],
        ];
    }

    #[DataProvider('statuses')]
    public function test_a_restored_offer_is_never_public_and_its_owner_told_in_the_same_thread(string $before, string $after, string $says): void
    {
        $offer = $this->offer($before);
        $this->promote($offer);
        $this->deleteByTeam($offer);
        $this->restoreByTeam($offer);

        $this->assertSame($after, $offer->status->value);
        $this->assertFalse($offer->isViewableByOthers());
        $this->assertNull($offer->featured_pack_id);
        $thread = $this->threads($offer)->sole();
        $this->assertNotNull($thread->ended_at);
        $this->assertSame('Your listing “Studio in Akwa” has been restored. '.$says, $this->lines($thread)[1]);
        Notification::assertSentToTimes($this->owner, MemberNotice::class, 2);

        // Supprimée de nouveau : un nouveau fil.
        $this->deleteByTeam($offer);
        $this->assertCount(2, $this->threads($offer));
    }

    public function test_an_offer_its_owner_deleted_is_restored_in_a_new_thread(): void
    {
        $offer = $this->offer();
        app(OfferService::class)->delete($offer);
        $this->restoreByTeam($offer);
        $this->assertCount(1, $this->lines($this->threads($offer)->sole()));
    }

    public function test_the_page_saved_after_a_restore_does_not_publish_it_again(): void
    {
        $offer = $this->offer();
        $this->deleteByTeam($offer);
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->callAction(RestoreAction::class)
            ->assertSchemaStateSet(['status' => OfferStatusEnum::DRAFT->value])
            ->call('save');
        $this->assertSame(OfferStatusEnum::DRAFT, $offer->refresh()->status);
    }

    public function test_in_bulk_one_thread_per_offer_and_a_public_one_stays_public(): void
    {
        $free = $this->offer();
        $this->promote($free);
        $other = $this->offer('archived', $this->member());
        $locked = $this->offer();
        Booking::factory()->for($locked)->for($this->member())->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(5), 'check_out' => today()->addDays(7)]);
        $keys = [$free->getKey(), $other->getKey(), $locked->getKey()];

        $delete = TestAction::make(DeleteBulkAction::class)->table()->bulk();
        Livewire::test(ListOffers::class)->selectTableRecords($keys)->mountAction($delete)
            ->assertMountedActionModalSee([__('offer::offer.team.delete_many_title'), trans_choice('offer::offer.team.promotions_lost', 1, ['count' => 1]), __('offer::offer.team.owners_told')], escape: true);
        Livewire::test(ListOffers::class)->selectTableRecords($keys)->callAction($delete);
        $this->assertSoftDeleted($free);
        $this->assertSoftDeleted($other);
        $this->assertNotSoftDeleted($locked);
        $this->assertSame([1, 1, 0], [$this->threads($free)->count(), $this->threads($other)->count(), $this->threads($locked)->count()]);

        // Cochée par erreur avec les supprimées, celle en ligne ne bouge pas.
        $restore = TestAction::make(RestoreBulkAction::class)->table()->bulk();
        Livewire::test(ListOffers::class)->filterTable('trashed', true)->selectTableRecords($keys)->mountAction($restore)
            ->assertMountedActionModalSee(__('offer::offer.team.restore_many_title'))->callMountedAction();
        $this->assertSame(OfferStatusEnum::DRAFT, $free->refresh()->status);
        $this->assertSame(OfferStatusEnum::ARCHIVED, $other->refresh()->status);
        $this->assertSame(OfferStatusEnum::PUBLISHED, $locked->refresh()->status);
        $this->assertCount(0, $this->threads($locked));
    }

    public function test_the_confirmations_say_what_is_lost_and_who_is_told(): void
    {
        $offer = $this->offer();
        $this->promote($offer);
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee([$offer->fresh()->promotionLossNotice(), __('offer::offer.team.owner_told')]);
        $this->deleteByTeam($offer);
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->mountAction(RestoreAction::class)
            ->assertMountedActionModalSee([__('offer::offer.team.restored_draft'), __('offer::offer.team.owner_told')]);
    }

    public function test_a_removal_that_fails_or_comes_twice_tells_nothing_more(): void
    {
        $offer = $this->offer();
        Booking::factory()->for($offer)->for($this->member())->status(BookingStatusEnum::ACCEPTED)->create(['check_in' => today()->addDays(5), 'check_out' => today()->addDays(7)]);
        try {
            app(OfferModerationService::class)->remove($offer, $this->admin);
            $this->fail('Une réservation acceptée bloque la suppression.');
        } catch (ValidationException) {
        }
        $this->assertCount(0, $this->threads($offer));

        $free = $this->offer();
        $stale = $free->fresh();
        app(OfferModerationService::class)->remove($free, $this->admin);
        app(OfferModerationService::class)->remove($stale, $this->admin);
        $this->assertCount(1, $this->threads($free));
    }

    public function test_a_paused_promotion_is_said_to_be_lost_without_a_date(): void
    {
        $offer = $this->offer();
        $this->promote($offer);
        $this->owner->forceFill(['suspended_at' => now()])->save();
        // Sa date passée pendant la pause : il lui restait des jours.
        $this->travel(30)->days();
        Livewire::test(EditOffer::class, ['record' => $offer->getKey()])->mountAction(DeleteAction::class)
            ->assertMountedActionModalSee(__('offer::offer.space.remove_promotion_paused'));
        $this->deleteByTeam($offer);
        $this->assertStringEndsWith('Its promotion, paused while your account is suspended, is lost.', $this->lines($this->threads($offer)->sole())[0]);
    }

    public function test_a_silent_restore_closes_the_thread(): void
    {
        $offer = $this->offer();
        $this->deleteByTeam($offer);
        $this->owner->delete();
        $this->restoreByTeam($offer);
        $thread = $this->threads($offer)->sole();
        $this->assertNotNull($thread->ended_at);
        $this->assertCount(1, $this->lines($thread));
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> */
    public static function languages(): array
    {
        return [
            'fr' => ['fr', "L'équipe Stay a supprimé votre annonce « Studio à Akwa ».", 'Votre annonce « Studio à Akwa » a été restaurée. Elle est en brouillon : vérifiez-la, puis publiez-la.'],
            'de' => ['de', 'Das Stay-Team hat Ihr Inserat', 'wurde wiederhergestellt. Es ist ein Entwurf'],
        ];
    }

    #[DataProvider('languages')]
    public function test_each_owner_reads_it_in_his_language(string $locale, string $deleted, string $restored): void
    {
        $offer = $this->offer(owner: $this->member($locale));
        $this->deleteByTeam($offer);
        $this->restoreByTeam($offer);
        $lines = $this->lines($this->threads($offer)->sole());
        $this->assertStringContainsString($deleted, $lines[0]);
        $this->assertStringContainsString($restored, $lines[1]);
    }

    public function test_in_bulk_one_that_fails_stops_nothing_and_tells_nothing(): void
    {
        [$first, $broken, $last] = [$this->offer(), $this->offer(), $this->offer()];
        Offer::deleting(fn (Offer $offer) => $offer->is($broken) ? throw new RuntimeException('Panne') : null);
        Livewire::test(ListOffers::class)->selectTableRecords([$first->getKey(), $broken->getKey(), $last->getKey()])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());
        $this->assertSoftDeleted($first);
        $this->assertNotSoftDeleted($broken);
        $this->assertSoftDeleted($last);
        $this->assertCount(0, $this->threads($broken));
    }

    public function test_the_thread_stays_readable_once_the_offer_is_erased(): void
    {
        $offer = $this->offer();
        $this->deleteByTeam($offer);
        $thread = $this->threads($offer)->sole();
        $offer->refresh()->forceDelete();
        $thread = $thread->fresh();
        $this->assertStringContainsString('Studio in Akwa', $this->lines($thread)[0]);
        app(MemberMeasureService::class)->reply($thread, $this->admin, 'Bonjour');
        Notification::assertSentTo($this->owner, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->subject === 'Listing deleted');
    }
}
