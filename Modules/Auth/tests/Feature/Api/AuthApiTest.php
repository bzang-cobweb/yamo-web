<?php

namespace Modules\Auth\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use Modules\Auth\Models\User;
use Modules\Auth\Services\SuspensionService;
use Modules\Auth\Support\Masks;
use Modules\Auth\Tests\Concerns\CapturesVerificationCodes;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use CapturesVerificationCodes;
    use RefreshDatabase;

    private const PASSWORD = 'Le-bon-mot-2026';

    protected function setUp(): void
    {
        parent::setUp();
        $this->captureVerificationCodes();
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create([
            'email' => 'jeanne@example.com',
            'password' => self::PASSWORD,
            ...$attributes,
        ]);
    }

    /**
     * Se connecter : identifiant et mot de passe, sur la même page (décision 2026-11-30-connexion-et-inscription-separees).
     */
    private function login(array $overrides = []): TestResponse
    {
        return $this->postJson('/api/v1/auth/login', [
            'password' => self::PASSWORD,
            'channel' => 'email', 'email' => 'jeanne@example.com',
            ...$overrides,
        ]);
    }

    /**
     * Connexion complète : identifiant et mot de passe, puis le code reçu par e-mail, qui ouvre la session (décision
     * 2026-11-30-connexion-et-inscription-separees, qui remplace en partie 2026-11-28-connexion-panneau).
     */
    private function signIn(string $deviceName = 'iPhone de Jeanne'): TestResponse
    {
        $challenge = $this->login()->assertAccepted()->assertJsonMissingPath('token')->json('challenge');

        return $this->postJson('/api/v1/auth/codes/verify', [
            'challenge' => $challenge,
            'code' => $this->emailCode(User::query()->sole()->email),
            'device_name' => $deviceName,
        ]);
    }

    public function test_login_returns_a_token_and_the_user_without_sensitive_data(): void
    {
        $user = $this->user([
            'name' => 'jeanne', 'first_name' => 'Jeanne', 'last_name' => 'Dupont', 'locale' => 'en',
            'gender' => 'female', 'birth_date' => '1990-04-12',
        ]);

        $response = $this->signIn()->assertOk();

        $response->assertExactJson([
            'data' => [
                'id' => $user->id,
                'name' => 'jeanne',
                'first_name' => 'Jeanne',
                'last_name' => 'Dupont',
                'full_name' => 'Jeanne Dupont',
                'initials' => 'JD',
                'gender' => 'female',
                'birth_date' => '1990-04-12',
                'country' => null,
                'region' => null,
                'description' => null,
                'email' => 'jeanne@example.com',
                'phone' => null,
                'phone_international' => null,
                'phone_country' => null,
                // Masqués pour l'affichage (décision 2026-11-27-email-telephone-masques) ; le code reçu par e-mail
                // vérifie l'adresse (décision 2026-11-27-verifier-email-telephone).
                'email_masked' => Masks::email($user->email),
                'phone_masked' => null,
                'email_verified' => true,
                'phone_verified' => false,
                'last_seen_at' => null,
                'is_online' => false,
                'locale' => 'en',
                'appearance' => 'system',
                'avatar_url' => null,
            ],
            'token' => $response->json('token'),
        ]);
        $response->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.roles')
            ->assertJsonMissingPath('data.remember_token');

        $this->assertSame(1, $user->tokens()->count());
        $this->assertSame('iPhone de Jeanne', $user->tokens()->first()->name);
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_login_with_a_wrong_password_or_an_unknown_email_is_refused_with_the_same_message(): void
    {
        $this->user();

        // Un seul refus, sur `password`, sans code (aucun e-mail) ni jeton : l'existence du compte n'est pas révélée (décision
        // 2026-11-30-connexion-et-inscription-separees).
        $wrong = $this->withHeader('Accept-Language', 'fr')->login(['password' => 'pas-le-bon-1'])
            ->assertUnprocessable()->assertOnlyJsonValidationErrors(['password'])->json('errors.password.0');
        $unknown = $this->withHeader('Accept-Language', 'fr')->login(['email' => '  personne@example.com '])
            ->assertUnprocessable()->assertOnlyJsonValidationErrors(['password'])->json('errors.password.0');

        $this->assertSame('Identifiant ou mot de passe incorrect.', $wrong);
        $this->assertSame($wrong, $unknown);
        Mail::assertNothingSent();
        $this->assertSame(1, User::count());
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_an_account_without_password_cannot_sign_in_with_one(): void
    {
        // Compte d'avant les mots de passe (inscrit sans, le 2026-11-27) : même refus ; il en choisit un par l'inscription
        // ou le mot de passe oublié.
        $this->user(['password' => null]);

        $this->withHeader('Accept-Language', 'fr')->login(['password' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->withHeader('Accept-Language', 'fr')->login(['password' => 'nimporte-quoi-1'])
            ->assertUnprocessable()->assertJsonPath('errors.password.0', 'Identifiant ou mot de passe incorrect.');
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_login_validates_its_fields(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['channel', 'password']);

        $this->login(['email' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_error_is_translated_from_accept_language(): void
    {
        // Le client de test de Symfony envoie « en-us » par défaut : chaque langue est demandée.
        $fr = $this->withHeader('Accept-Language', 'fr-CH,fr;q=0.9')->login(['email' => 'pas-un-e-mail'])->assertUnprocessable()->json('errors.email.0');
        $en = $this->withHeader('Accept-Language', 'en')->login(['email' => 'pas-un-e-mail'])->assertUnprocessable()->json('errors.email.0');

        $this->assertNotEmpty($fr);
        $this->assertNotEmpty($en);
        $this->assertNotSame($fr, $en);
    }

    public function test_sixth_attempt_within_a_minute_is_throttled(): void
    {
        $this->user();

        // Limite par identifiant (et adresse), refus compris : un autre identifiant passe encore.
        for ($i = 0; $i < 5; $i++) {
            $this->login(['email' => 'inconnu@example.com'])->assertUnprocessable();
        }

        $this->login(['email' => 'INCONNU@example.com'])->assertTooManyRequests();
        $this->login()->assertAccepted();
    }

    public function test_me_returns_the_authenticated_user(): void
    {
        $user = $this->user(['name' => 'jeanne']);
        $token = $this->signIn()->json('token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', 'jeanne')
            ->assertJsonMissingPath('data.password');
    }

    public function test_me_without_token_returns_401(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_me_answers_in_the_user_locale(): void
    {
        $this->user(['locale' => 'en']);
        $token = $this->signIn()->json('token');

        $this->withToken($token)->withHeader('Accept-Language', 'fr')->getJson('/api/v1/auth/me')->assertOk();

        $this->assertSame('en', app()->getLocale());
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = $this->user();
        $phone = $this->signIn()->json('token');
        $this->travel(61)->seconds();
        $tablet = $this->signIn('iPad')->json('token');

        $this->withToken($phone)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertSame(['iPad'], $user->tokens()->pluck('name')->all());

        // Le garde mémorise l'utilisateur entre deux appels d'un même test.
        $this->app['auth']->forgetGuards();
        $this->withToken($phone)->getJson('/api/v1/auth/me')->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->withToken($tablet)->getJson('/api/v1/auth/me')->assertOk();
    }

    public function test_logout_without_token_returns_401(): void
    {
        $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
    }

    public function test_the_former_default_user_route_is_gone(): void
    {
        $user = $this->user();
        $token = $this->signIn()->json('token');

        $this->withToken($token)->getJson('/api/user')->assertNotFound();
        $this->assertNotNull($user);
    }

    public function test_a_suspended_account_loses_its_sessions_and_cannot_sign_in_until_reactivated(): void
    {
        // Contrat 2026-12-20-suspension-et-suite-des-signalements.
        $user = $this->user(['locale' => 'fr']);
        $token = $this->signIn()->assertOk()->json('token');
        $service = app(SuspensionService::class);

        $service->suspend($user, 'Fraude avérée.', null);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
        // Le mot de passe : refusé, sans code envoyé.
        $this->withHeader('Accept-Language', 'fr')->login()->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'Votre compte est suspendu. Contactez-nous pour en savoir plus.']);

        // Suspendu après l'envoi du code : la session ne s'ouvre pas non plus.
        $service->reactivate($user);
        $challenge = $this->login()->assertAccepted()->json('challenge');
        $service->suspend($user->fresh(), 'Encore.', null);
        $this->withHeader('Accept-Language', 'fr')->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode($user->email), 'device_name' => 'app'])
            ->assertUnprocessable()->assertJsonValidationErrors(['code']);

        // Réactivé : il se connecte de nouveau.
        $service->reactivate($user->fresh());
        $this->assertFalse($user->fresh()->isSuspended());
        $this->login()->assertAccepted();
    }
}
