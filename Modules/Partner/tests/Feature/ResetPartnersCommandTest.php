<?php

namespace Modules\Partner\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerInvitationStatusEnum;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
use Modules\Partner\Notifications\PartnerMessageReceived;
use Modules\Partner\Notifications\PartnerPublished;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Tests\TestCase;

/**
 * `partner:reset` : vide les fils des partenaires et leurs invitations, puis rouvre le fil de chacun (décision
 * 2026-12-05-reset-partenaire).
 */
class ResetPartnersCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_empties_the_partner_threads_and_invitations_and_reopens_each_thread(): void
    {
        $country = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $admin = User::factory()->create(['locale' => 'fr']);
        $partner = Partner::factory()->for($country)->create(['status' => PartnerStatusEnum::PUBLISHED]);
        $partner->users()->attach($admin, ['is_admin' => true]);
        $alone = Partner::factory()->for($country)->create(['status' => PartnerStatusEnum::PUBLISHED]);
        $thread = $partner->groupThread();
        foreach ([PartnerPublished::class, PartnerMessageReceived::class] as $type) {
            $admin->notifications()->create(['id' => (string) Str::uuid(), 'type' => $type, 'thread' => $thread, 'data' => ['title' => 'T', 'body' => 'Texte']]);
        }
        // Le fil de son abonnement n'est pas touché.
        $admin->notifications()->create(['id' => (string) Str::uuid(), 'type' => SubscriptionNotification::class, 'thread' => 'subscription:partner:'.$partner->getKey(), 'data' => ['title' => 'T', 'body' => 'Texte']]);
        PartnerInvitation::query()->create(['partner_id' => $partner->getKey(), 'invited_by' => $admin->getKey(), 'channel' => 'email', 'contact' => 'invite@example.test', 'status' => PartnerInvitationStatusEnum::PENDING, 'expires_at' => now()->addDays(7)]);

        $this->artisan('partner:reset', ['--force' => true])
            ->expectsOutput('Supprimées : 2 notifications de partenaires et 1 invitations. Fils rouverts : 1.')
            ->assertSuccessful();

        // Un seul fil rouvert : la notification de son statut, déjà lue ; aucun fil pour un partenaire sans compte.
        $reopened = $admin->notifications()->where('thread', $thread)->get();
        $this->assertCount(1, $reopened);
        $this->assertNotNull($reopened->first()->read_at);
        $this->assertSame(0, PartnerInvitation::query()->count());
        $this->assertSame(1, $admin->notifications()->where('type', SubscriptionNotification::class)->count());
        $this->assertSame(0, DatabaseNotification::query()->where('thread', $alone->groupThread())->count());
        // Les partenaires et leurs membres restent.
        $this->assertSame(2, Partner::query()->count());
        $this->assertTrue($partner->users()->whereKey($admin->getKey())->exists());
    }

    public function test_it_is_refused_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('partner:reset', ['--force' => true])->expectsOutput('Refusé en production.')->assertFailed();
    }
}
