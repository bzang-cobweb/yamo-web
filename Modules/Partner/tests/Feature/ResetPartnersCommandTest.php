<?php

namespace Modules\Partner\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\ConversationService;
use Modules\Conversation\Services\MessageService;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerInvitationStatusEnum;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Models\PartnerInvitation;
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
        // Sa conversation de validation : son statut et un message (chantier 2026-12-08-conversations).
        $validation = app(ConversationService::class)->for($partner, Conversation::TOPIC_VALIDATION);
        app(MessageService::class)->record($validation, null, PartnerStatusEnum::PUBLISHED->value, null, null, [$admin]);
        app(MessageService::class)->send($validation, $admin, 'Bonjour', [], alert: false);
        // La conversation de son abonnement n'est pas touchée.
        $subscription = app(ConversationService::class)->for($partner, Conversation::TOPIC_SUBSCRIPTION);
        app(MessageService::class)->send($subscription, $admin, 'Abonnement', [], alert: false);
        PartnerInvitation::query()->create(['partner_id' => $partner->getKey(), 'invited_by' => $admin->getKey(), 'channel' => 'email', 'contact' => 'invite@example.test', 'status' => PartnerInvitationStatusEnum::PENDING, 'expires_at' => now()->addDays(7)]);

        $this->artisan('partner:reset', ['--force' => true])
            ->expectsOutput('Supprimées : 1 conversations de validation et 1 invitations. Rouvertes : 1.')
            ->assertSuccessful();

        // Une seule rouverte : l'étape de son statut, déjà lue ; aucune pour un partenaire sans compte.
        $reopened = $partner->conversation(Conversation::TOPIC_VALIDATION);
        $this->assertNotSame($validation->getKey(), $reopened->getKey());
        $this->assertSame([PartnerStatusEnum::PUBLISHED->value], $reopened->messages()->pluck('event')->all());
        $this->assertSame(0, (int) $reopened->participants()->newPivotQuery()->where('user_id', $admin->getKey())->value('unread_count'));
        $this->assertSame(0, PartnerInvitation::query()->count());
        $this->assertSame(['Abonnement'], $partner->conversation(Conversation::TOPIC_SUBSCRIPTION)->messages()->pluck('body')->all());
        $this->assertNull($alone->conversation(Conversation::TOPIC_VALIDATION));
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
