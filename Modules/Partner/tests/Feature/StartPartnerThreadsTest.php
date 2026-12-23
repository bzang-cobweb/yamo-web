<?php

namespace Modules\Partner\Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Conversation\Services\MessageService;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Partner\Services\PartnerNotifierService;
use Tests\TestCase;

/**
 * Chaque partenaire a son fil dès son premier compte : toucher sa carte de « Mes partenaires » ouvre toujours sa page de
 * gestion (décision 2026-12-03-partenaire-fil-des-le-depart).
 */
class StartPartnerThreadsTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cameroon = Country::factory()->create(['code' => 'CM']);
    }

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    private function unread(Conversation $conversation, User $user): int
    {
        return (int) $conversation->participants()->newPivotQuery()->where('user_id', $user->getKey())->value('unread_count');
    }

    public function test_partners_without_thread_get_one_read_in_the_tab_only_and_the_card_opens_it(): void
    {
        Mail::fake();
        $admin = $this->member();
        $helper = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create(['status' => PartnerStatusEnum::PUBLISHED]);
        $partner->users()->attach($helper->getKey(), ['is_admin' => false]);
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $alone = Partner::factory()->for($this->cameroon)->create();

        $this->artisan('partner:start-threads')->expectsOutput('1 fil ouvert.')->assertSuccessful();

        // À son administrateur d'abord, déjà lue, sans alerte : l'étape de son statut dans sa conversation de validation
        // (décision 2026-12-09-contrat-sans-notifications).
        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        $this->assertSame([PartnerStatusEnum::PUBLISHED->value], $conversation->messages()->pluck('event')->all());
        $this->assertSame(0, $this->unread($conversation, $admin));
        $this->assertSame(0, $this->unread($conversation, $helper));
        Mail::assertNothingOutgoing();
        // Une seule fois ; un partenaire sans compte : rien.
        $this->artisan('partner:start-threads')->expectsOutput('Aucun fil ouvert.')->assertSuccessful();
        $this->assertSame(1, $conversation->messages()->count());
        $this->assertFalse(app(PartnerNotifierService::class)->startThread($alone));

        // Chaque compte lit le fil : sa carte ouvre la page du partenaire, dont « Validation » ouvre le fil (décision
        // 2026-12-05-page-partenaire).
        foreach ([$admin, $helper] as $reader) {
            $this->app['auth']->forgetGuards();
            $client = $this->withToken($reader->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);
            $link = $client->getJson('/api/v1/lists/partner.mine')->assertOk()->json('data.items.0.link');
            $this->assertSame('/pages/partner.'.$partner->getKey(), $link);
            $links = collect($client->getJson('/api/v1/auth/me/menu/partner.'.$partner->getKey())->assertOk()->json('data'))->keyBy('key');
            // Sa conversation de validation (chantier 2026-12-08-conversations).
            $this->assertSame($partner->conversation(Conversation::TOPIC_VALIDATION)->appLink(), $links['validation']['link']);
            // Son statut, ouvert par l'équipe sans auteur : « Administrateur » en tête (décision
            // 2026-12-05-fil-equipe-administrateur).
            $history = $client->getJson('/api/v1/conversations/'.$partner->conversation(Conversation::TOPIC_VALIDATION)->uuid)->assertOk()->json('data.history');
            $this->assertSame('Stay', $history[0]['actor']['name'] ?? null);
        }

        // Sa conversation a déjà une ligne : pas de second fil.
        $this->assertFalse(app(PartnerNotifierService::class)->startThread($partner->fresh()));
        $this->assertSame(1, $partner->conversation(Conversation::TOPIC_VALIDATION)->messages()->count());
    }

    public function test_a_pending_partner_opens_on_its_first_members_request_for_the_team(): void
    {
        // Décision 2026-12-09-validation-par-le-membre : en validation, c'est la demande de son premier membre.
        $team = $this->member();
        Setting::current()->update(['partner_notify_user_id' => $team->getKey()]);
        $admin = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create(['status' => PartnerStatusEnum::PENDING]);
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);

        $this->assertTrue(app(PartnerNotifierService::class)->startThread($partner));

        $conversation = $partner->conversation(Conversation::TOPIC_VALIDATION);
        $step = $conversation->messages()->sole();
        $this->assertSame([PartnerStatusEnum::PENDING->value, (int) $admin->getKey()], [$step->event, (int) $step->user_id]);
        // Non lue chez l'équipe, qui la reçoit ; pas chez son auteur.
        $this->assertSame([1, 0], [$this->unread($conversation, $team), $this->unread($conversation, $admin)]);
        $card = collect($this->actingAs($team, 'sanctum')->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/lists/conversations')->assertOk()->json('data.items'))->firstWhere('id', $conversation->uuid);
        $this->assertStringStartsWith((string) $admin->full_name.' : ', (string) $card['subtitle']);
    }

    public function test_the_card_shows_the_unread_messages_of_its_reader(): void
    {
        // Décision 2026-12-03-mes-partenaires-non-lus.
        $admin = $this->member();
        $helper = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create();
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partner->users()->attach($helper->getKey(), ['is_admin' => false]);
        Notification::fake();
        app(PartnerNotifierService::class)->startThread($partner);
        // Un fil ouvert au back-office avertit ses membres (décision 2026-12-23-tout-lecteur-du-fil-averti).
        Notification::assertSentTo([$admin, $helper], $partner->status->notification());
        $card = function (User $reader): array {
            $this->app['auth']->forgetGuards();

            return $this->withToken($reader->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])
                ->getJson('/api/v1/lists/partner.mine')->assertOk()->json('data.items.0');
        };

        // Non lue chez tous ses membres : leur pastille.
        // Le nombre en pastille (décision 2026-12-16-mes-partenaires-non-lus-pastille-chiffre).
        $this->assertSame(1, $card($admin)['unread_count'] ?? 0);
        $this->assertSame(1, $card($helper)['unread_count'] ?? 0);
        // Ouverte : lue.
        app(MessageService::class)->markRead($partner->conversation(Conversation::TOPIC_VALIDATION), $admin);
        $this->assertSame(0, $card($admin)['unread_count'] ?? 0);
    }
}
