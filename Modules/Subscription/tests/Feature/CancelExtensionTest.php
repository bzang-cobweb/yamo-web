<?php

namespace Modules\Subscription\Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Models\ConversationMessage;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Pages\ViewUserSubscription;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\PackReminder;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\PackReminderService;
use Modules\Subscription\Services\SubscriptionService;
use Spatie\Permission\Models\Role;

/** Le membre annule sa prolongation impayée (contrat 2026-12-23-annuler-une-prolongation-impayee). */
class CancelExtensionTest extends AuthFilamentTestCase
{
    private User $member;

    private User $team;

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
        $this->team = User::factory()->create();
        $this->team->assignRole(RoleEnum::SUPER_ADMIN->value);
        $this->member = $this->account();
    }

    private function account(): User
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function api(User $user, string $method, string $uri): TestResponse
    {
        Filament::setServingStatus(false);
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->json($method, '/api/v1/'.$uri);
    }

    private function plan(string $type = 'offer', int $months = 1): Subscription
    {
        return Subscription::factory()->create(['type' => $type, 'country_id' => $this->country->getKey(), 'months' => $months, 'price' => 5000 * $months, 'max_items' => $type === 'offer' ? 5 : 1]);
    }

    /** Un pack validé, qui se termine dans `$endsIn` jours, et sa prolongation en attente. */
    private function extended(int $endsIn, Subscription $plan, string $type = 'offer', ?User $holder = null): UserSubscription
    {
        $pack = SubscriptionPack::query()->create([
            'type' => $type, 'name' => 'Mes maisons', 'user_id' => $holder?->getKey(), 'country_id' => $this->country->getKey(), 'max_items' => $type === 'offer' ? 5 : 1,
            'subscription_id' => $plan->getKey(), 'starts_at' => today()->subMonth(), 'expires_at' => today()->addDays($endsIn),
        ]);
        UserSubscription::factory()->for($pack, 'pack')->create([
            'user_id' => $this->member->getKey(), 'subscription_id' => $plan->getKey(), 'status' => SubscriptionStatusEnum::VALIDATED,
            'starts_at' => $pack->starts_at, 'expires_at' => $pack->expires_at, 'processed_at' => now()->subMonth(),
        ]);

        return app(SubscriptionService::class)->request($pack, $plan, $this->member);
    }

    /** @return array<string, mixed>|null */
    private function link(User $user, string $page): ?array
    {
        return collect($this->api($user, 'GET', 'auth/me/menu/'.$page)->assertOk()->json('data'))->firstWhere('key', 'cancel_extension');
    }

    private function cancel(User $user, UserSubscription $subscription): TestResponse
    {
        return $this->api($user, 'POST', 'subscriptions/'.$subscription->getKey().'/cancel');
    }

    public function test_a_member_cancels_an_unpaid_extension_and_keeps_the_pack_as_it_was(): void
    {
        [$plan, $other] = [$this->plan(), $this->plan(months: 3)];
        $pending = $this->extended(3, $plan, holder: $this->member);
        $pack = $pending->pack;
        $offer = Offer::factory()->for($this->member)->create(['status' => 'published', 'country_id' => $this->country->getKey()]);
        $offer->joinPack($pack);
        $before = [$pack->fresh()->getAttributes(), $pack->subscriptions()->where('status', SubscriptionStatusEnum::VALIDATED)->sole()->getAttributes()];
        $conversation = $pack->conversation(Conversation::TOPIC_SUBSCRIPTION);
        $unread = fn (): array => $conversation->participants()->newPivotQuery()->orderBy('user_id')->pluck('unread_count', 'user_id')->map(fn ($count): int => (int) $count)->all();
        $waiting = $unread();
        Notification::fake();

        $link = $this->link($this->member, 'pack.'.$pack->getKey());
        $this->assertSame(['Annuler la prolongation', 'subscription.extension.cancel', (string) $pending->getKey(), 'sheet', true], [$link['label'], $link['form'], $link['record'], $link['opens_in'], $link['destructive']]);
        $form = $this->api($this->member, 'GET', 'forms/subscription.extension.cancel?record='.$pending->getKey())->assertOk()->json('data');
        $this->assertSame(['Annuler la prolongation', 'Mes maisons'], [$form['navigation_title'], $form['navigation_subtitle']]);
        $this->assertStringContainsString("Votre pack ne change pas. Si vous avez déjà payé, n'annulez pas", $form['description']);
        $this->assertStringContainsString($pending->reference, (string) json_encode($form['fields'], JSON_UNESCAPED_UNICODE));

        $this->cancel($this->member, $pending)->assertNoContent();

        $cancelled = $pending->fresh();
        $this->assertSame([SubscriptionStatusEnum::CANCELLED, (int) $this->member->getKey()], [$cancelled->status, (int) $cancelled->processed_by]);
        $this->assertSame($before, [$pack->fresh()->getAttributes(), $pack->subscriptions()->where('status', SubscriptionStatusEnum::VALIDATED)->sole()->getAttributes()]);
        $this->assertSame((int) $pack->getKey(), (int) $offer->fresh()->subscription_pack_id);
        $this->assertNull($this->link($this->member, 'pack.'.$pack->getKey()));
        // Une étape dans le fil ; l'équipe, qui le lit, est avertie, pas celui qui annule (décision 2026-12-23-tout-lecteur-du-fil-averti).
        $step = $conversation->messages()->reorder()->latest('id')->first();
        $this->assertSame(['cancelled', 'Prolongation annulée · 1 mois', (int) $this->member->getKey()], [$step->event, $pack->fresh()->conversationStepLabel($step), (int) $step->user_id]);
        Notification::assertSentTo($this->team, SubscriptionNotification::class, fn (SubscriptionNotification $sent): bool => str_contains($sent->toSms($this->team), 'La prolongation impayée de « Pack 5 annonces » (référence '.$pending->reference.') a été annulée.'));
        Notification::assertCount(1);
        $this->assertSame($waiting[$this->team->getKey()] + 1, $unread()[$this->team->getKey()]);
        // Son fil et sa carte parlent de l'abonnement qui court.
        $this->assertStringEndsWith('· Validé', $pack->fresh()->subscriptionCardLine());
        $thread = (string) json_encode($this->api($this->member, 'GET', 'conversations/'.$conversation->uuid)->assertOk()->json('data'), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Prolongation annulée', $thread);
        $this->assertStringNotContainsString($pending->reference, $thread);

        // Une autre formule, avec une nouvelle référence ; la validation de l'ancienne ne fait plus rien.
        $this->assertTrue($pack->fresh()->canExtendDisplay());
        $next = app(SubscriptionService::class)->request($pack->fresh(), $other, $this->member);
        $this->assertTrue($next->isPending());
        $this->assertNotSame($pending->reference, $next->reference);
        app(SubscriptionService::class)->validate($pending, $this->team);
        $this->assertSame(SubscriptionStatusEnum::CANCELLED, $pending->fresh()->status);
        $this->assertSame($before[0]['expires_at'], $pack->fresh()->getAttributes()['expires_at']);
    }

    public function test_the_team_is_told_of_a_request_with_the_payment_to_expect(): void
    {
        $pending = $this->extended(3, $this->plan(), holder: $this->member);

        Notification::assertSentTo($this->member, SubscriptionNotification::class, fn (SubscriptionNotification $sent): bool => ! $sent->forTeam);
        Notification::assertSentTo($this->team, SubscriptionNotification::class, fn (SubscriptionNotification $sent): bool => str_starts_with($sent->toSms($this->team), 'Paiement à recevoir de '.$this->member->full_name.' pour « Pack 5 annonces »')
            && str_contains($sent->toSms($this->team), $pending->reference));
    }

    public function test_only_a_pending_extension_is_cancelled(): void
    {
        $plan = $this->plan();
        $pending = $this->extended(3, $plan, holder: $this->member);
        $service = app(SubscriptionService::class);

        // L'équipe vient de la valider : la prolongation est gardée.
        $service->validate($pending->fresh(), $this->team);
        $end = $pending->pack->fresh()->expires_at->toDateString();
        $this->cancel($this->member, $pending)->assertUnprocessable()->assertJsonFragment(['message' => 'Cette demande est déjà traitée : elle ne peut plus être annulée.']);
        $this->assertSame([SubscriptionStatusEnum::VALIDATED, $end], [$pending->fresh()->status, $pending->pack->fresh()->expires_at->toDateString()]);
        $this->api($this->member, 'GET', 'forms/subscription.extension.cancel?record='.$pending->getKey())->assertForbidden();

        // Refusée, puis annulée deux fois.
        $refused = $this->extended(3, $plan, holder: $this->member);
        $service->refuse($refused->fresh(), $this->team, 'Rien reçu');
        $this->cancel($this->member, $refused)->assertUnprocessable();
        $twice = $this->extended(3, $plan, holder: $this->member);
        $this->cancel($this->member, $twice)->assertNoContent();
        $this->cancel($this->member, $twice)->assertUnprocessable();
        $this->assertSame(1, ConversationMessage::query()->where('event', 'cancelled')->count());

        // Un premier pack jamais payé : « Supprimer », pas « Annuler ».
        $first = $service->buyPack((int) $this->member->getKey(), $plan, $this->member);
        $this->assertNull($this->link($this->member, 'pack.'.$first->subscription_pack_id));
        $this->cancel($this->member, $first)->assertUnprocessable();
        // Un autre compte, l'équipe comprise, ne la trouve pas.
        $mine = $this->extended(3, $plan, holder: $this->member);
        foreach ([$this->account(), $this->team] as $stranger) {
            $this->cancel($stranger, $mine)->assertNotFound();
            $this->api($stranger, 'GET', 'forms/subscription.extension.cancel?record='.$mine->getKey())->assertNotFound();
        }
        $this->assertTrue($mine->fresh()->isPending());
    }

    public function test_an_ended_pack_stays_ended_with_its_history(): void
    {
        $pending = $this->extended(-4, $this->plan(), holder: $this->member);
        $page = 'pack.'.$pending->pack->getKey();
        // Au-dessus de « Supprimer ».
        $this->assertSame(['cancel_extension', 'remove'], array_slice(array_column($this->api($this->member, 'GET', 'auth/me/menu/'.$page)->json('data'), 'key'), -2));

        $this->cancel($this->member, $pending)->assertNoContent();

        $pack = $pending->pack->fresh();
        $this->assertSame([false, 2, 'Expiré le 19 déc. 2026'], [$pack->isRunning(), $pack->subscriptions()->count(), $pack->stateTags('fr')[0]['label']]);
        $this->assertTrue($pack->canExtendDisplay());
    }

    public function test_any_administrator_of_the_partner_cancels_and_a_plain_member_does_not(): void
    {
        $partner = Partner::factory()->for($this->country)->create(['status' => PartnerStatusEnum::PUBLISHED]);
        [$admin, $plain] = [$this->account(), $this->account()];
        $partner->users()->attach([$this->member->getKey() => ['is_admin' => true], $admin->getKey() => ['is_admin' => true], $plain->getKey() => ['is_admin' => false]]);
        foreach (['partner' => ['subscription_pack_id', 'subscription'], Partner::FEATURED => ['featured_pack_id', 'featured']] as $type => [$column, $page]) {
            $pending = $this->extended(3, $this->plan($type), $type);
            $partner->newQuery()->whereKey($partner->getKey())->update([$column => $pending->pack->getKey()]);

            $this->cancel($plain, $pending)->assertNotFound();
            $this->assertSame((string) $pending->getKey(), $this->link($admin, 'partner.'.$partner->getKey().'.'.$page)['record'] ?? null, $type);
            $form = $this->api($admin, 'GET', 'forms/subscription.extension.cancel?record='.$pending->getKey())->assertOk()->json('data');
            $this->assertStringContainsString('Votre abonnement actuel ne change pas', $form['description']);
            Notification::fake();
            $this->cancel($admin, $pending)->assertNoContent();
            // Tous ceux qui lisent le fil, l'équipe comprise, sauf celui qui annule (décision 2026-12-23-tout-lecteur-du-fil-averti).
            Notification::assertSentTo([$this->member, $plain, $this->team], SubscriptionNotification::class);
            Notification::assertNotSentTo($admin, SubscriptionNotification::class);
            $this->assertNull($this->link($admin, 'partner.'.$partner->getKey().'.'.$page), $type);
        }
    }

    public function test_a_promotion_page_has_the_link(): void
    {
        $offer = Offer::factory()->for($this->member)->create(['status' => 'published', 'country_id' => $this->country->getKey()]);
        foreach ([Offer::FEATURED => 'featured_pack_id', Offer::BOOSTED => 'boosted_pack_id'] as $type => $column) {
            $pending = $this->extended(3, $this->plan($type), $type, $this->member);
            $offer->newQuery()->withoutGlobalScopes()->whereKey($offer->getKey())->update([$column => $pending->pack->getKey()]);
            $page = 'offer.'.$offer->getKey().'.'.$type;
            $this->assertSame((string) $pending->getKey(), $this->link($this->member, $page)['record'] ?? null, $type);
            $this->cancel($this->member, $pending)->assertNoContent();
            $this->assertNull($this->link($this->member, $page), $type);
        }
    }

    public function test_reminders_and_the_team_forget_a_cancelled_request(): void
    {
        $pending = $this->extended(3, $this->plan(), holder: $this->member);
        $offer = Offer::factory()->for($this->member)->create(['status' => 'published', 'country_id' => $this->country->getKey()]);
        $offer->joinPack($pending->pack);
        $reminders = app(PackReminderService::class);
        $this->assertStringContainsString($pending->reference, $reminders->preview($pending->pack->fresh()));
        $this->assertSame(1, UserSubscription::query()->where('status', SubscriptionStatusEnum::PENDING)->count());

        $this->cancel($this->member, $pending)->assertNoContent();

        $this->assertSame(PackReminder::ENDING, $reminders->manualEvent($pending->pack->fresh()));
        $this->assertStringNotContainsString($pending->reference, $reminders->preview($pending->pack->fresh()));
        $this->app['auth']->forgetGuards();
        Auth::shouldUse('web');
        Filament::setServingStatus();
        $this->actingAsSuperAdmin();
        app()->setLocale('fr');
        $this->assertNull(UserSubscriptionResource::getNavigationBadge());
        Livewire::test(ViewUserSubscription::class, ['record' => $pending->getKey()])
            ->assertSee('Annulé')->assertActionHidden('validate')->assertActionHidden('refuse');
    }
}
