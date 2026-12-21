<?php

namespace Modules\Auth\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Database\Seeders\AuthDatabaseSeeder;
use Modules\Auth\Models\User;
use Modules\Auth\Services\AccountClosureService;
use Modules\Auth\Services\SuspensionService;
use Modules\Auth\Tests\Concerns\CapturesVerificationCodes;
use Modules\Auth\Tests\Concerns\SignsUpWithCode;
use Modules\Location\Models\Country;
use Tests\TestCase;

/**
 * Un compte suspendu ou fermé par l'équipe (contrat 2026-12-21-mesures-d-un-signalement) : son e-mail et son numéro ne
 * servent à aucune inscription ; fermé, il ne se connecte plus et ne se récupère pas seul.
 */
class ClosedAndSuspendedIdentifiersApiTest extends TestCase
{
    use CapturesVerificationCodes;
    use RefreshDatabase;
    use SignsUpWithCode;

    private const PASSWORD = 'secret-password';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AuthDatabaseSeeder::class);
        $this->captureVerificationCodes();
        $this->withHeaders(['Accept-Language' => 'fr']);
    }

    public function test_a_closed_account_cannot_sign_in_recover_or_sign_up_again(): void
    {
        $user = User::factory()->create(['email' => 'paul@example.test', 'password' => self::PASSWORD, 'locale' => 'fr']);
        app(AccountClosureService::class)->close($user, null);

        // Plus de connexion, ni de code vers lui.
        $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => 'paul@example.test', 'password' => self::PASSWORD])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertStringContainsString("fermé par l'équipe", (string) $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => 'paul@example.test', 'password' => self::PASSWORD])->json('errors.password.0'));
        // Ni inscription avec son e-mail, même après la purge.
        $this->postJson('/api/v1/auth/register/code', ['channel' => 'email', 'email' => 'paul@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $user->forceDelete();
        $this->assertStringContainsString('Cet identifiant ne peut pas être utilisé.', (string) $this->postJson('/api/v1/auth/register/code', ['channel' => 'email', 'email' => 'Paul@Example.test'])->assertUnprocessable()->json('errors.email.0'));
        // Un autre e-mail s'inscrit normalement.
        $this->startWith(['email' => 'awa@example.test']);
    }

    public function test_a_suspended_account_lends_its_number_to_no_one(): void
    {
        $switzerland = Country::factory()->create(['code' => 'CH', 'dial_code' => '+41']);
        $user = User::factory()->create(['email' => 'paul@example.test', 'phone' => '+41791234567', 'phone_country_id' => $switzerland->getKey(), 'phone_verified_at' => null, 'password' => self::PASSWORD]);
        app(SuspensionService::class)->suspend($user, 'Arnaque', null);

        // Son numéro non vérifié mènerait à une inscription qui le lui retirerait : refusée.
        $this->postJson('/api/v1/auth/register/code', ['channel' => 'phone', 'phone' => '+41791234567', 'phone_country' => 'CH'])
            ->assertUnprocessable()->assertJsonValidationErrors('phone');

        // Réactivé, le numéro redevient le sien comme avant.
        app(SuspensionService::class)->reactivate($user);
        $this->postJson('/api/v1/auth/register/code', ['channel' => 'phone', 'phone' => '+41791234567', 'phone_country' => 'CH'])->assertAccepted();
    }
}
