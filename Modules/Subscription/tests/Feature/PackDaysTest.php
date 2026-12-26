<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Services\SuspensionService;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\Pages\ViewSubscriptionPack;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\RelationManagers\AddedDaysRelationManager;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\SubscriptionPackDays;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\PackDaysAdded;
use Modules\Subscription\Notifications\PackReminder;
use Modules\Subscription\Services\PackDaysService;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\SubscriptionMessages;

/** L'équipe ajoute des jours à un pack (contrat 2026-12-23-ajouter-des-jours-a-un-pack). */
class PackDaysTest extends AuthFilamentTestCase
{
    private User $member;

    private Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
        app()->setLocale('fr');
        $this->travelTo('2026-12-23 09:00:00');
        $this->country = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->member = User::factory()->create(['locale' => 'fr']);
    }

    /** @param array<string, mixed> $attributes */
    private function pack(?int $endsIn, array $attributes = []): SubscriptionPack
    {
        return SubscriptionPack::query()->create([
            'type' => 'offer', 'name' => 'Mes maisons', 'user_id' => $this->member->getKey(), 'country_id' => $this->country->getKey(), 'max_items' => 5,
            'starts_at' => $endsIn === null ? null : today()->subMonths(2), 'expires_at' => $endsIn === null ? null : today()->addDays($endsIn), ...$attributes,
        ]);
    }

    private function add(SubscriptionPack $pack, int $days): bool
    {
        $pack = $pack->fresh();

        return app(PackDaysService::class)->add($pack, $days, 'Motif interne', null, $pack->expires_at ?? today());
    }

    private function endsIn(SubscriptionPack $pack): int
    {
        return (int) today()->diffInDays($pack->fresh()->expires_at);
    }

    /** @return list<string> */
    private function told(User $member): array
    {
        return Notification::sent($member, PackDaysAdded::class)->map(fn (PackDaysAdded $notice): string => $notice->text)->values()->all();
    }

    private function lastStep(SubscriptionPack $pack): string
    {
        return (string) $pack->conversation(Conversation::TOPIC_SUBSCRIPTION)?->messages()->reorder()->latest('id')->first()?->body;
    }

    public function test_a_running_pack_ends_later_without_a_purchase(): void
    {
        $pack = $this->pack(12);
        $offer = Offer::factory()->for($this->member)->create(['status' => 'published', 'country_id' => $this->country->getKey()]);
        $offer->joinPack($pack);
        $paid = UserSubscription::factory()->for($pack, 'pack')->create(['user_id' => $this->member->getKey(), 'status' => SubscriptionStatusEnum::VALIDATED, 'starts_at' => $pack->starts_at, 'expires_at' => $pack->expires_at]);
        $waiting = UserSubscription::factory()->for($pack, 'pack')->create(['user_id' => $this->member->getKey(), 'months' => 1]);
        $before = $paid->fresh()->getAttributes();

        $this->assertTrue($this->add($pack, 10));

        $this->assertSame(22, $this->endsIn($pack));
        $this->assertTrue($offer->fresh()->expires_at->isSameDay(today()->addDays(22)));
        $this->assertTrue($pack->fresh()->starts_at->isSameDay(today()->subMonths(2)));
        $this->assertSame([2, $before], [UserSubscription::query()->count(), $paid->fresh()->getAttributes()]);
        $this->assertSame("Prolongé jusqu'au 14 janv. 2027", $paid->fresh()->extendedUntilLabel('fr'));
        // Une personne, une fois, sans le motif ; dans le fil, sans non lu pour l'équipe.
        $text = "L'équipe Stay a ajouté 10 jours à « Mes maisons ». Il se termine maintenant le 14 janvier 2027.";
        $this->assertSame([$text], $this->told($this->member));
        // Le fil, signé Stay, ne nomme pas l'équipe (décision 2026-12-26-stay-ne-se-nomme-pas-dans-le-fil).
        $this->assertSame('10 jours ajoutés à « Mes maisons ». Il se termine maintenant le 14 janvier 2027.', $this->lastStep($pack));
        $step = $pack->conversation(Conversation::TOPIC_SUBSCRIPTION)->messages()->reorder()->latest('id')->first();
        $this->assertSame('Jours ajoutés', $pack->conversationStepLabel($step));
        $this->assertStringNotContainsString('Motif', json_encode($step->getAttributes()));
        $this->assertSame(0, SubscriptionMessages::unread($pack));

        // La prolongation en attente s'ajoute ensuite à la nouvelle fin.
        $this->assertTrue($waiting->fresh()->isPending());
        app(SubscriptionService::class)->validate($waiting, null);
        $this->assertSame('2027-02-14', $pack->fresh()->expires_at->toDateString());
    }

    public function test_an_ended_pack_starts_again_today(): void
    {
        $pack = $this->pack(-1);
        $offer = Offer::factory()->for($this->member)->create(['status' => 'published', 'country_id' => $this->country->getKey()]);
        $offer->joinPack($pack);
        $visible = fn (): bool => Offer::query()->visibleToOthers()->whereKey($offer->getKey())->exists();
        $this->assertFalse($visible());

        $this->assertTrue($this->add($pack, 10));

        // Aujourd'hui compris : 10 jours.
        $this->assertSame(9, $this->endsIn($pack));
        $this->assertTrue($pack->fresh()->starts_at->isToday());
        $this->assertTrue($visible());
        $this->assertTrue($offer->fresh()->expires_at->isSameDay(today()->addDays(9)));
        $this->assertSame(["L'équipe Stay a ajouté 10 jours à « Mes maisons ». Il court de nouveau, jusqu'au 1 janvier 2027."], $this->told($this->member));
        // Un seul jour : aujourd'hui.
        $short = $this->pack(-5);
        $this->add($short, 1);
        $this->assertSame(0, $this->endsIn($short));
        $this->assertStringContainsString('1 jour ajouté à', $this->lastStep($short));
    }

    public function test_a_suspended_account_gets_its_days_when_it_comes_back_and_no_message_meanwhile(): void
    {
        $running = $this->pack(10);
        $ended = $this->pack(-30);
        app(SuspensionService::class)->suspend($this->member, 'Motif', null);
        $this->travel(20)->days();

        $this->assertTrue($this->add($running, 10));
        $this->assertTrue($this->add($ended, 5));
        $this->assertTrue($running->fresh()->isPaused());
        $this->assertTrue($ended->fresh()->isPaused());
        $this->assertSame([], $this->told($this->member));
        // Dans son fil, sans date : elle bougera.
        $this->assertSame('10 jours ajoutés à « Mes maisons ».', $this->lastStep($running));

        $this->travel(7)->days();
        app(SuspensionService::class)->reactivate($this->member->fresh());
        // Ses 10 jours d'avant, plus 10 ; les 5 jours entiers, le premier compris.
        $this->assertSame([20, 4], [$this->endsIn($running), $this->endsIn($ended)]);
    }

    public function test_promotions_and_partners_get_days_with_their_own_words(): void
    {
        $offer = Offer::factory()->for($this->member)->create(['status' => 'published', 'country_id' => $this->country->getKey()]);
        $featured = $this->pack(3, ['type' => 'offer_featured', 'max_items' => 1]);
        $offer->joinPack($featured);
        $this->assertTrue($this->add($featured, 2));
        $this->assertSame("2 jours ajoutés à la mise en avant « À la une » de « {$offer->subscriptionTitle('fr')} ». Elle se termine maintenant le 28 décembre 2026.", $this->lastStep($featured));

        $partner = Partner::factory()->for($this->country)->create(['status' => PartnerStatusEnum::PUBLISHED, 'name' => ['fr' => 'Chez Awa'], 'starts_at' => null, 'expires_at' => null]);
        $own = $this->pack(3, ['type' => 'partner', 'user_id' => null, 'max_items' => 1]);
        $partner->forceFill(['subscription_pack_id' => $own->getKey()])->save();
        // Personne pour le gérer : les jours comptent quand même.
        $this->assertTrue($this->add($own, 2));
        $this->assertSame([5, null], [$this->endsIn($own), $own->fresh()->contact(suspended: true)]);
        $partner->users()->attach($this->member->getKey(), ['is_admin' => true]);
        $this->assertTrue($this->add($own, 2));
        $this->assertSame("L'équipe Stay a ajouté 2 jours à l'abonnement de « Chez Awa ». Il se termine maintenant le 30 décembre 2026.", last($this->told($this->member)));
    }

    public function test_some_packs_take_no_days(): void
    {
        $refuses = fn (SubscriptionPack $pack): bool => ! app(PackDaysService::class)->accepts($pack->fresh()) && ! $this->add($pack, 5);
        $this->assertTrue($refuses($this->pack(null)));
        $this->assertTrue($refuses($this->pack(3, ['type' => 'offer_featured', 'max_items' => 1])));
        $pack = $this->pack(3);
        foreach ([0, -5, 366] as $days) {
            $this->assertFalse($this->add($pack, $days));
        }
        $this->member->delete();
        $this->assertTrue($refuses($pack));
        // Restauré, il peut en recevoir.
        $this->member->restore();
        $this->assertTrue($this->add($pack, 5));
    }

    public function test_the_same_click_twice_adds_once(): void
    {
        $pack = $this->pack(3);
        $shown = $pack->expires_at->copy();
        $service = app(PackDaysService::class);
        $this->assertTrue($service->add($pack->fresh(), 5, 'Motif', null, $shown));
        $this->assertFalse($service->add($pack->fresh(), 5, 'Motif', null, $shown));
        $this->assertSame([8, 1, 1], [$this->endsIn($pack), SubscriptionPackDays::query()->count(), count($this->told($this->member))]);
    }

    public function test_a_reminder_already_sent_leaves_again_for_the_new_end(): void
    {
        $pack = $this->pack(3);
        $this->artisan('pack:remind');
        Notification::assertSentToTimes($this->member, PackReminder::class, 1);
        $this->add($pack, 10);
        $this->artisan('pack:remind');
        Notification::assertSentToTimes($this->member, PackReminder::class, 1);
        $this->travel(10)->days();
        $this->artisan('pack:remind');
        Notification::assertSentToTimes($this->member, PackReminder::class, 2);
    }

    public function test_the_team_adds_days_from_the_page_and_reads_the_history(): void
    {
        $pack = $this->pack(12);
        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS);
        Livewire::test(ViewSubscriptionPack::class, ['record' => $pack->getKey()])->assertActionHidden('add_days');
        $this->assertFalse(AddedDaysRelationManager::canViewForRecord($pack, ViewSubscriptionPack::class));

        $this->actingAsSuperAdmin();
        $by = auth()->user();
        $page = Livewire::test(ViewSubscriptionPack::class, ['record' => $pack->getKey()])
            ->mountAction('add_days')
            ->assertMountedActionModalSee($this->member->getFilamentName().' sera prévenu')
            ->fillForm(['days' => 10])
            ->assertMountedActionModalSee('4 janv. 2027 → 14 janv. 2027');
        $page->callMountedAction()->assertHasFormErrors(['reason' => 'required']);
        $page->fillForm(['days' => 400, 'reason' => 'x'])->callMountedAction()->assertHasFormErrors(['days']);
        $page->fillForm(['days' => 10, 'reason' => 'Geste commercial'])->callMountedAction()->assertHasNoFormErrors()->assertNotified('Jours ajoutés.');
        $this->assertSame(22, $this->endsIn($pack));

        // Supprimé depuis, l'auteur garde son nom.
        $added = SubscriptionPackDays::query()->sole();
        $by->delete();
        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS);
        $this->assertTrue(AddedDaysRelationManager::canViewForRecord($pack, ViewSubscriptionPack::class));
        $this->assertSame('Jours ajoutés (1)', AddedDaysRelationManager::getTitle($pack, ViewSubscriptionPack::class));
        Livewire::test(AddedDaysRelationManager::class, ['ownerRecord' => $pack->fresh(), 'pageClass' => ViewSubscriptionPack::class])
            ->assertCanSeeTableRecords([$added])
            ->assertSee(['Geste commercial', '4 janv. 2027 → 14 janv. 2027', $by->getFilamentName()]);

        // Un compte supprimé, un pack jamais payé : pas de bouton, même pour le super administrateur.
        $this->actingAsSuperAdmin();
        Livewire::test(ViewSubscriptionPack::class, ['record' => $this->pack(null)->getKey()])->assertActionHidden('add_days');
        $this->member->delete();
        Livewire::test(ViewSubscriptionPack::class, ['record' => $pack->getKey()])->assertActionHidden('add_days');
    }
}
