<?php

namespace Modules\Partner\Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Services\SuspensionService;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Notifications\MessageReceived;
use Modules\Conversation\Services\ConversationService;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Filament\Resources\PartnerResource\Pages\EditPartner;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\Pages\ViewSubscriptionPack;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\PackReminder;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\PackReminderService;
use Modules\Subscription\Services\SubscriptionService;
use Spatie\Permission\Models\Role;

/** Un simple membre lit tout et écrit, sans rien décider (contrat 2026-12-23-ce-que-peut-un-membre-d-un-partenaire). */
class PartnerMemberRightsTest extends AuthFilamentTestCase
{
    private Country $country;

    private Partner $partner;

    private User $admin;

    private User $helper;

    /** @var array<string, Subscription> */
    private array $plans = [];

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('fr');
        Notification::fake();
        $this->country = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        [$this->admin, $this->helper] = [$this->account('Paul', 'Etoa'), $this->account('Awa', 'Ngono')];
        $this->partner = Partner::factory()->for($this->country)->create([
            'status' => PartnerStatusEnum::PUBLISHED, 'name' => ['fr' => 'Chez Awa'], 'slogan' => ['fr' => 'Le goût du Wouri'], 'description' => ['fr' => 'Cuisine du pays.'],
            'website' => ['fr' => 'https://awa.test'], 'contact_email' => 'awa@example.test', 'contact_phone' => null, 'starts_at' => null, 'expires_at' => null,
        ]);
        $this->partner->users()->attach($this->admin->getKey(), ['is_admin' => true]);
        foreach (['partner', Partner::FEATURED] as $type) {
            $this->plans[$type] = Subscription::factory()->create(['type' => $type, 'country_id' => $this->country->getKey(), 'months' => 1, 'max_items' => 1, 'price' => 5000, 'active' => true]);
        }
        // Le compte de l'équipe, à qui vont les messages.
        User::factory()->create()->assignRole(Role::findOrCreate(RoleEnum::SUPER_ADMIN->value, 'web'));
        // Les deux abonnements, validés, avant l'arrivée du simple membre.
        $service = app(SubscriptionService::class);
        $service->validate($service->request($this->partner->fresh(), $this->plans['partner'], $this->admin), null);
        $service->validate($service->requestPromotion($this->partner->fresh(), Partner::FEATURED, $this->plans[Partner::FEATURED]->getKey(), $this->admin), null);
        $this->partner->users()->attach($this->helper->getKey(), ['is_admin' => false]);
        $this->partner->refresh();
    }

    public function test_a_member_reads_the_same_pages_as_an_admin_without_any_action(): void
    {
        // Dans ses derniers jours : un administrateur peut prolonger les deux, puis une prolongation attend son paiement.
        $this->travelTo($this->partner->expires_at->copy()->subDay());
        foreach (['subscription', 'featured'] as $page) {
            $this->assertNotNull($this->page($this->admin, $page)['footer'], $page);
            $this->assertNull($this->page($this->helper, $page)['footer'], $page);
        }
        $service = app(SubscriptionService::class);
        $service->request($this->partner->fresh(), $this->plans['partner'], $this->admin);
        $service->requestPromotion($this->partner->fresh(), Partner::FEATURED, $this->plans[Partner::FEATURED]->getKey(), $this->admin);

        $this->threads();
        $home = array_column($this->page($this->helper)['data'], 'key');
        $this->assertSame(['information', 'members', 'validation', 'subscription', 'featured', 'history', 'statistics'], $home);

        foreach (['subscription', 'featured'] as $page) {
            [$admin, $member] = [$this->page($this->admin, $page), $this->page($this->helper, $page)];
            // Les mêmes lignes, moins l'action de l'administrateur ; « Messages » compte les non lus de chacun.
            $rows = fn (array $data): array => array_map(fn (array $row): array => $row['key'] === 'messages' ? [...$row, 'description' => null] : $row, $data);
            $this->assertContains('cancel_extension', array_column($admin['data'], 'key'), $page);
            $this->assertSame($rows(array_values(array_filter($admin['data'], fn (array $row): bool => $row['key'] !== 'cancel_extension'))), $rows($member['data']), $page);
            $this->assertSame([$admin['header'], null], [$member['header'], $member['footer']], $page);
            // « Paiement » : les mêmes valeurs.
            $payment = collect($member['data'])->firstWhere('key', 'payment');
            $form = 'forms/'.$payment['form'].'?record='.$payment['record'];
            $this->assertSame($this->api($this->admin, 'GET', $form)->assertOk()->json('data'), $this->api($this->helper, 'GET', $form)->assertOk()->json('data'), $page);
        }
        // Les abonnements passés, sans « Prolonger ».
        $list = 'lists/subscription.history?filter[target]=partner.'.$this->partner->getKey();
        $this->assertCount(2, $this->api($this->helper, 'GET', $list)->assertOk()->json('data.items'));
    }

    public function test_a_member_reads_the_information_and_cannot_change_it(): void
    {
        $page = $this->page($this->helper, 'info');
        $rows = collect($page['data'])->keyBy('key');
        $this->assertSame(
            ['Chez Awa', 'Le goût du Wouri', 'Cuisine du pays.', 'Non renseigné', 'awa@example.test', 'https://awa.test'],
            array_map(fn (string $key): string => $rows[$key]['description'], ['name', 'slogan', 'description', 'contact_phone', 'contact_email', 'website']),
        );
        // Aucune ligne ne s'ouvre ; un administrateur ouvre toujours ses étapes.
        $this->assertSame([true], $rows->pluck('info')->unique()->values()->all());
        $this->assertSame(['partner.partner'], collect($this->page($this->admin, 'info')['data'])->pluck('form')->unique()->values()->all());

        $uri = 'partners/'.$this->partner->getKey();
        $this->api($this->helper, 'GET', 'forms/partner.partner?record='.$this->partner->getKey().'.contact')->assertForbidden();
        $this->api($this->helper, 'PATCH', $uri.'/presentation', ['name' => 'Chez Moi', 'slogan' => 'x', 'description' => 'y'])->assertForbidden();
        $this->assertSame('Chez Awa', $this->partner->fresh()->getTranslation('name', 'fr'));
    }

    public function test_every_action_called_directly_is_refused(): void
    {
        $this->travelTo($this->partner->expires_at->copy()->subDay());
        $uri = 'partners/'.$this->partner->getKey();
        $pending = app(SubscriptionService::class)->request($this->partner->fresh(), $this->plans['partner'], $this->admin);
        $before = [UserSubscription::query()->count(), $this->partner->users()->count(), SubscriptionPack::query()->count()];

        foreach ([
            ['POST', $uri.'/extend', ['subscription' => (string) $this->plans['partner']->getKey()]],
            ['POST', $uri.'/promote', ['subscription' => (string) $this->plans[Partner::FEATURED]->getKey()]],
            ['POST', 'subscriptions/'.$pending->getKey().'/cancel', []],
            ['DELETE', $uri, []],
            ['POST', $uri.'/invitations', ['contact' => 'ami@example.test']],
            ['PATCH', $uri.'/members/'.$this->helper->getKey(), ['is_admin' => true]],
            ['DELETE', $uri.'/members/'.$this->admin->getKey(), []],
            ['GET', 'forms/subscription.extend?record=partner.'.$this->partner->getKey(), []],
            ['GET', 'forms/subscription.extension.cancel?record='.$pending->getKey(), []],
            ['GET', 'forms/subscription.confirmation?record='.$pending->getKey(), []],
        ] as [$method, $path, $data]) {
            $this->assertContains($this->api($this->helper, $method, $path, $data)->status(), [403, 404], $method.' '.$path);
        }

        $this->assertSame($before, [UserSubscription::query()->count(), $this->partner->users()->count(), SubscriptionPack::query()->count()]);
        $this->assertTrue($pending->fresh()->isPending());
        $this->assertFalse($this->partner->hasAdmin($this->helper->getKey()));
        $this->assertFalse($this->helper->can('delete', $this->partner->featuredPack));
        // Quitter le partenaire : il le peut, et ne lit plus rien.
        $threads = $this->threads();
        $this->api($this->helper, 'DELETE', $uri.'/membership')->assertSuccessful();
        foreach ($threads as $thread) {
            $this->api($this->helper, 'GET', 'conversations/'.$thread->uuid)->assertNotFound();
        }
    }

    public function test_a_member_writes_in_the_three_threads_and_the_team_sees_who_decides(): void
    {
        $team = SubscriptionService::team() ?? $this->fail('Pas de compte de l\'équipe.');
        foreach ($this->threads() as $index => $thread) {
            $page = $this->api($this->helper, 'GET', 'conversations/'.$thread->uuid)->assertOk()->json('data');
            $this->assertStringStartsWith('/forms/', (string) $page['link']);
            // Ni « Prolonger » ni autre action dans son menu.
            $this->assertNotContains('extend', array_column($page['menu'], 'key'));
            $uri = $index === 0 ? 'partners/'.$this->partner->getKey().'/messages' : 'subscriptions/'.$thread->subject->latestSubscription()->getKey().'/messages';
            $this->api($this->helper, 'POST', $uri, ['message' => 'Une question '.$index])->assertNoContent();
            $this->assertSame([(int) $this->helper->getKey()], $thread->messages()->where('body', 'Une question '.$index)->pluck('user_id')->map(fn ($key): int => (int) $key)->all());
        }
        // Les fils d'abonnement et de mise en vedette préviennent l'équipe et l'autre membre, jamais l'auteur.
        Notification::assertSentToTimes($team, MessageReceived::class, 2);
        Notification::assertSentToTimes($this->admin, MessageReceived::class, 3);
        Notification::assertNotSentTo($this->helper, MessageReceived::class);

        Filament::setServingStatus();
        $this->app['auth']->forgetGuards();
        Auth::shouldUse('web');
        app()->setLocale('fr');
        $this->actingAsUserWith(PermissionEnum::VIEW_PARTNERS, PermissionEnum::UPDATE_PARTNERS, PermissionEnum::VIEW_SUBSCRIPTIONS, PermissionEnum::UPDATE_SUBSCRIPTIONS);
        Livewire::test(EditPartner::class, ['record' => $this->partner->getKey()])->mountAction('messages')->assertMountedActionModalSee('Awa Ngono (Membre)');
        $pack = $this->partner->subscriptionPack;
        Livewire::test(ViewSubscriptionPack::class, ['record' => $pack->getKey()])->mountAction('messages')
            ->assertMountedActionModalSee($this->helper->getFilamentName().' (Membre)')->assertMountedActionModalSee($this->admin->getFilamentName().' (Administrateur)');

        // L'équipe répond : tous ceux qui lisent le fil sont avertis.
        Livewire::test(ViewSubscriptionPack::class, ['record' => $pack->getKey()])->callAction('messages', ['reply' => 'Voici la réponse.'])->assertHasNoFormErrors();
        $thread = $this->threads()[1];
        $this->assertContains('Voici la réponse.', array_column($this->api($this->helper, 'GET', 'conversations/'.$thread->uuid)->assertOk()->json('data.history'), 'message'));
        Notification::assertSentToTimes($this->admin, MessageReceived::class, 4);
        Notification::assertSentToTimes($this->helper, MessageReceived::class, 1);
    }

    public function test_a_payment_and_a_reminder_tell_everyone_who_reads_the_thread(): void
    {
        $this->travelTo($this->partner->expires_at->copy()->subDay());
        $service = app(SubscriptionService::class);
        $pending = $service->request($this->partner->fresh(), $this->plans['partner'], $this->admin);
        $this->page($this->helper, 'subscription');
        Notification::fake();
        $service->validate($pending, null);

        Notification::assertSentToTimes($this->admin, SubscriptionNotification::class, 1);
        Notification::assertSentToTimes($this->helper, SubscriptionNotification::class, 1);
        // La demande et la validation.
        $unread = fn (User $user): int => (int) $this->threads()[1]->participants()->newPivotQuery()->where('user_id', $user->getKey())->value('unread_count');
        $this->assertSame(2, $unread($this->helper));

        // Un rappel : chacun le reçoit ; seul l'administrateur lit qu'il peut prolonger.
        $this->travelTo($this->partner->fresh()->subscriptionPack->expires_at);
        app(PackReminderService::class)->run();
        $text = fn (User $user): string => Notification::sent($user, PackReminder::class)->sole()->text;
        $this->assertStringEndsWith("Vous pouvez le prolonger depuis l'application.", $text($this->admin));
        $this->assertStringNotContainsString('prolonger', $text($this->helper));

        // L'administrateur suspendu : le membre est averti, lui le lira dans son fil.
        app(SuspensionService::class)->suspend($this->admin->fresh(), 'Motif', null);
        Notification::fake();
        $before = $unread($this->admin);
        $service->message($this->partner->fresh()->subscriptionPack->latestSubscription(), SubscriptionService::team(), 'Bonjour', fromTeam: true);
        Notification::assertSentToTimes($this->helper, MessageReceived::class, 1);
        Notification::assertNothingSentTo($this->admin);
        $this->assertSame($before + 1, $unread($this->admin));
    }

    public function test_a_stranger_finds_nothing(): void
    {
        $stranger = $this->account('Jean', 'Mbarga');
        $menu = 'auth/me/menu/partner.'.$this->partner->getKey();
        foreach (['', '.info', '.subscription', '.featured'] as $page) {
            $this->api($stranger, 'GET', $menu.$page)->assertNotFound();
        }
        $this->api($stranger, 'GET', 'forms/subscription.pack.payment?record='.$this->partner->subscription_pack_id)->assertNotFound();
        $this->assertSame([], $this->api($stranger, 'GET', 'lists/subscription.history?filter[target]=partner.'.$this->partner->getKey())->json('data.items'));
        foreach ($this->threads() as $thread) {
            $this->api($stranger, 'GET', 'conversations/'.$thread->uuid)->assertNotFound();
        }
    }

    public function test_a_member_does_not_see_featured_before_an_admin_takes_it(): void
    {
        $partner = Partner::factory()->for($this->country)->create(['status' => PartnerStatusEnum::PUBLISHED]);
        $partner->users()->attach([$this->admin->getKey() => ['is_admin' => true], $this->helper->getKey() => ['is_admin' => false]]);
        $keys = fn (User $user): array => array_column($this->page($user, partner: $partner)['data'], 'key');
        $this->assertContains('featured', $keys($this->admin));
        $this->assertNotContains('featured', $keys($this->helper));
        $this->assertContains('subscription', $keys($this->helper));
    }

    /** @return array<string, mixed> sa page, ou celle de `$page` */
    private function page(User $user, ?string $page = null, ?Partner $partner = null): array
    {
        $data = $this->api($user, 'GET', 'auth/me/menu/partner.'.($partner ?? $this->partner)->getKey().($page === null ? '' : '.'.$page))->assertOk()->json();

        return [...$data, 'footer' => $data['footer'] ?? null];
    }

    /** @return list<Conversation> validation, abonnement, « En vedette » */
    private function threads(): array
    {
        $partner = $this->partner->fresh();

        return [
            app(ConversationService::class)->for($partner, Conversation::TOPIC_VALIDATION),
            $partner->subscriptionPack->conversation(Conversation::TOPIC_SUBSCRIPTION),
            $partner->featuredPack->conversation(Conversation::TOPIC_SUBSCRIPTION),
        ];
    }

    private function account(string $first, string $last): User
    {
        $user = User::factory()->create(['locale' => 'fr', 'first_name' => $first, 'last_name' => $last]);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    /** @param array<string, mixed> $data */
    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        Filament::setServingStatus(false);
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->json($method, '/api/v1/'.$uri, $data);
    }
}
