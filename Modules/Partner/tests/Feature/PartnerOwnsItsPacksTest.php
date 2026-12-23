<?php

namespace Modules\Partner\Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Auth\Database\Seeders\AuthDatabaseSeeder;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Filament\Resources\PartnerResource\Pages\EditPartner;
use Modules\Partner\Filament\Resources\PartnerResource\RelationManagers\UsersRelationManager;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerService;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\Pages\ListSubscriptionPacks;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Pages\ListUserSubscriptions;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** L'abonnement d'un partenaire et sa mise en avant sont à lui (contrat 2026-12-22-abonnement-au-partenaire). */
class PartnerOwnsItsPacksTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    private Partner $partner;

    private User $buyer;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        [$this->buyer, $this->other] = [$this->member(), $this->member()];
        $this->partner = Partner::factory()->for($this->cameroon)->create(['status' => PartnerStatusEnum::PUBLISHED, 'name' => ['fr' => 'Chez Awa'], 'starts_at' => null, 'expires_at' => null]);
        foreach ([$this->buyer, $this->other] as $admin) {
            $this->partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        }
        // Le premier prend l'abonnement, puis « En vedette » ; l'équipe valide les deux.
        $service = app(SubscriptionService::class);
        $service->validate($service->request($this->partner->fresh(), $this->plan('partner'), $this->buyer), null);
        $service->validate($service->requestPromotion($this->partner->fresh(), Partner::FEATURED, $this->plan(Partner::FEATURED)->getKey(), $this->buyer), null);
        $this->partner->refresh();
        foreach ($this->threads() as $thread) {
            app(MessageService::class)->record($thread, $this->buyer, 'requested', 'Bonjour');
        }
    }

    public function test_the_packs_have_no_holder_and_survive_the_erased_account_of_their_buyer(): void
    {
        $this->assertSame([null, null], $this->packs()->pluck('user_id')->all());
        $before = $this->packs()->map(fn (SubscriptionPack $pack): array => [$pack->getKey(), $pack->expires_at->toDateString()])->all();
        $this->assertSame([$this->buyer->getKey()], UserSubscription::query()->distinct()->pluck('user_id')->all());

        $this->buyer->forceDelete();

        $this->partner->refresh();
        $this->assertSame($before, $this->packs()->map(fn (SubscriptionPack $pack): array => [$pack->getKey(), $pack->expires_at->toDateString()])->all());
        $this->assertTrue($this->partner->isShown());
        $this->assertTrue($this->partner->isFeatured());
        // Ses achats restent, sans nom.
        $this->assertSame([null, null], UserSubscription::query()->pluck('user_id')->all());
        // L'autre administrateur les gère et les prolonge.
        $this->assertSame([true, true], $this->manages($this->other));
        $this->travelTo($this->partner->featuredPack->expires_at->copy()->subDay());
        $this->extend($this->other)->assertSuccessful();
        $this->assertNotNull($this->partner->featuredPack->fresh()->pendingSubscription());
    }

    public function test_every_admin_manages_both_packs_and_reads_every_thread(): void
    {
        $this->assertSame([true, true], $this->manages($this->buyer));
        $this->assertSame([true, true], $this->manages($this->other));
        $this->assertSame([true, true, true], $this->reads($this->other));

        // Nommé après l'achat : comme les autres ; simple membre, il lit et écrit sans gérer.
        $late = $this->member();
        $this->partner->users()->attach($late->getKey(), ['is_admin' => false]);
        $this->assertSame([[false, false], [true, true, true]], [$this->manages($late), $this->reads($late)]);
        $this->partner->users()->updateExistingPivot($late->getKey(), ['is_admin' => true]);
        $this->assertSame([[true, true], [true, true, true]], [$this->manages($late), $this->reads($late)]);
    }

    public function test_removed_or_left_an_account_loses_the_threads_and_no_longer_admin_only_the_packs(): void
    {
        $service = app(PartnerService::class);
        foreach ([
            'retiré' => [fn () => $service->removeMember($this->partner, $this->buyer, $this->other), [false, false, false]],
            'parti' => [fn () => $service->leave($this->partner, $this->buyer), [false, false, false]],
            'simple membre' => [fn () => $service->setAdmin($this->partner, $this->buyer, false, $this->other), [true, true, true]],
        ] as $case => [$act, $reads]) {
            DB::beginTransaction();
            $this->assertSame([true, true, true], $this->reads($this->buyer), $case);
            $act();
            $this->assertSame([false, false], $this->manages($this->buyer), $case);
            $this->assertSame($reads, $this->reads($this->buyer), $case);
            // Rien ne change pour l'autre, ni pour les messages écrits.
            $this->assertSame([[true, true], [true, true, true]], [$this->manages($this->other), $this->reads($this->other)], $case);
            foreach ($this->threads() as $thread) {
                $this->assertTrue($thread->messages()->where('body', 'Bonjour')->exists(), $case);
            }
            // Par un appel direct : un simple membre lit encore, un ancien non ; aucun ne prolonge.
            $this->travelTo($this->partner->featuredPack->expires_at->copy()->subDay());
            $this->asUser($this->buyer)->getJson('/api/v1/conversations/'.$this->threads()[2]->uuid)->assertStatus($reads[2] ? 200 : 404);
            $this->assertContains($this->extend($this->buyer)->status(), [403, 404], $case);
            $this->assertSame(0, UserSubscription::query()->where('status', 'pending')->count(), $case);
            $this->travelBack();
            DB::rollBack();
        }
    }

    public function test_the_back_office_closes_the_threads_too(): void
    {
        $this->seed(AuthDatabaseSeeder::class);
        Filament::setCurrentPanel('admin');
        Filament::setServingStatus();
        $team = User::factory()->create();
        $team->givePermissionTo([PermissionEnum::ACCESS_ADMIN, PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS, PermissionEnum::VIEW_SUBSCRIPTIONS]);
        $this->actingAs($team);
        $manager = fn () => Livewire::test(UsersRelationManager::class, ['ownerRecord' => $this->partner, 'pageClass' => EditPartner::class]);

        $manager()->callTableAction('toggleAdmin', $this->buyer);
        $this->assertSame([[false, false], [true, true, true]], [$this->manages($this->buyer), $this->reads($this->buyer)]);
        $manager()->callTableAction('detach', $this->buyer);
        $this->assertSame([[false, false], [false, false, false]], [$this->manages($this->buyer), $this->reads($this->buyer)]);
        $this->assertSame([true, true, true], $this->reads($this->other));

        // La fiche du pack nomme le partenaire, sans membre ; celle de l'achat dit qui l'a demandé.
        $pack = $this->partner->featuredPack;
        $name = $this->buyer->getFilamentName();
        $this->get(SubscriptionPackResource::getUrl('view', ['record' => $pack]))->assertOk()->assertSee('Chez Awa')->assertDontSee($name);
        $this->get(UserSubscriptionResource::getUrl('view', ['record' => $pack->subscriptions()->sole()]))->assertOk()->assertSee($name);
        // Le filtre « Membre » trouve les packs d'un administrateur, dans les deux listes.
        Livewire::test(ListSubscriptionPacks::class)->filterTable('user_id', $this->other->getKey())->assertCanSeeTableRecords($this->packs())->assertCountTableRecords(2);
        Livewire::test(ListUserSubscriptions::class)->filterTable('status', null)->filterTable('member', $this->other->getKey())->assertCountTableRecords(2);
    }

    public function test_a_plan_taken_once_is_not_offered_again_to_another_admin(): void
    {
        $once = Subscription::factory()->create(['type' => Partner::FEATURED, 'country_id' => $this->cameroon->getKey(), 'months' => 2, 'max_items' => 1, 'price' => 0, 'once_per_target' => true]);
        $service = app(SubscriptionService::class);
        $pack = $this->partner->featuredPack;
        $this->assertTrue($service->plansFor($pack)->contains($once));
        $service->requestPromotion($this->partner, Partner::FEATURED, $once->getKey(), $this->buyer);
        $this->assertFalse($service->plansFor($pack->fresh())->contains($once));
        $this->assertFalse($service->promotionPlansFor($this->partner->fresh(), Partner::FEATURED)->contains($once));
    }

    public function test_the_member_filter_finds_the_packs_of_the_partners_they_administer(): void
    {
        $own = SubscriptionPack::query()->create(['type' => 'offer', 'user_id' => $this->other->getKey(), 'country_id' => $this->cameroon->getKey(), 'max_items' => 1]);
        $stranger = $this->member();
        $ids = fn (User $user): array => SubscriptionPack::query()->managedBy($user)->orderBy('id')->pluck('id')->all();
        $this->assertSame([...$this->packs()->modelKeys(), $own->getKey()], $ids($this->other));
        $this->assertSame($this->packs()->modelKeys(), $ids($this->buyer));
        $this->assertSame([], $ids($stranger));
        $this->assertEqualsCanonicalizing([$this->buyer->getKey(), $this->other->getKey()], array_keys(SubscriptionPack::managerOptions()));
    }

    public function test_the_migration_frees_existing_packs_and_closes_the_threads_of_former_members(): void
    {
        $migration = require base_path('Modules/Partner/database/migrations/2026_12_24_102900_give_partner_packs_to_partners.php');
        $former = $this->member();
        $offers = SubscriptionPack::query()->create(['type' => 'offer', 'user_id' => $former->getKey(), 'country_id' => $this->cameroon->getKey(), 'max_items' => 1]);
        $this->packs()->each(fn (SubscriptionPack $pack) => $pack->forceFill(['user_id' => $former->getKey()])->save());
        foreach ($this->threads() as $thread) {
            $thread->participants()->attach($former->getKey(), ['role' => 'owner']);
            $thread->forceFill(['is_group' => false])->save();
        }
        $team = fn (): int => DB::table('conversation_participants')->where('role', 'team')->count();
        $teamBefore = $team();
        $periods = fn (): array => $this->packs()->map(fn (SubscriptionPack $pack): array => [$pack->starts_at->toDateString(), $pack->expires_at->toDateString()])->all();
        $before = $periods();

        $migration->up();

        $this->assertSame([null, null], $this->packs()->pluck('user_id')->all());
        $this->assertSame([$before, 2, $teamBefore], [$periods(), UserSubscription::query()->count(), $team()]);
        $this->assertSame([false, false, false], $this->reads($former));
        $this->assertSame([true, true, true], $this->reads($this->buyer));
        $this->assertSame([true, true], [$this->threads()[1]->is_group, $this->threads()[2]->is_group]);
        $this->assertSame((int) $former->getKey(), (int) $offers->fresh()->user_id);

        $migration->down();
        $this->assertSame([(int) $this->buyer->getKey(), (int) $this->buyer->getKey()], $this->packs()->map(fn (SubscriptionPack $pack): int => (int) $pack->user_id)->all());
    }

    /** @return Collection<int, SubscriptionPack> son abonnement, puis « En vedette » */
    private function packs(): Collection
    {
        return SubscriptionPack::query()->whereIn('type', ['partner', Partner::FEATURED])->orderBy('id')->get();
    }

    /** @return list<Conversation> validation, abonnement, « En vedette » */
    private function threads(): array
    {
        $partner = $this->partner->fresh();
        $for = fn ($subject, string $topic): Conversation => $subject->conversation($topic) ?? app(ConversationService::class)->for($subject, $topic);

        return [
            $for($partner, Conversation::TOPIC_VALIDATION)->fresh(),
            $for($partner->subscriptionPack, Conversation::TOPIC_SUBSCRIPTION)->fresh(),
            $for($partner->featuredPack, Conversation::TOPIC_SUBSCRIPTION)->fresh(),
        ];
    }

    /** @return list<bool> */
    private function manages(User $user): array
    {
        return $this->packs()->map(fn (SubscriptionPack $pack): bool => $user->can('manage', $pack))->all();
    }

    /** @return list<bool> */
    private function reads(User $user): array
    {
        return array_map(fn (Conversation $thread): bool => $user->can('view', $thread) && $user->can('write', $thread), $this->threads());
    }

    private function extend(User $user): TestResponse
    {
        $plan = Subscription::query()->where('type', Partner::FEATURED)->value('id');

        return $this->asUser($user)->postJson('/api/v1/partners/'.$this->partner->getKey().'/promote', ['subscription' => [(string) $plan]]);
    }

    private function plan(string $type): Subscription
    {
        return Subscription::factory()->create(['type' => $type, 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'max_items' => 1, 'price' => 5000]);
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
    }
}
