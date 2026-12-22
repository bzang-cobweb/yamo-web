<?php

namespace Modules\Auth\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Auth\Database\Seeders\AuthDatabaseSeeder;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Services\AccountEmptyingService;
use Modules\Auth\Support\Masks;
use Modules\Auth\Tests\Concerns\CapturesVerificationCodes;
use Modules\Auth\Tests\Concerns\SignsUpWithCode;
use Modules\Location\Models\Country;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

/**
 * Suppression de son compte depuis l'app (`DELETE /api/v1/auth/me`) :
 * une raison, puis un code (décision 2026-11-27-confidentialite), récupérable pendant le délai réglé, puis vidé
 * (contrat 2026-12-22-compte-vide-au-lieu-d-efface).
 */
class AccountDeletionApiTest extends TestCase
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
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(['email' => 'jeanne@example.com', 'password' => self::PASSWORD, 'locale' => 'fr', ...$attributes]);
    }

    public function test_the_form_warns_with_the_configured_delay_and_asks_for_a_reason(): void
    {
        config(['auth.account_deletion.grace_days' => 14]);
        $user = $this->user();

        // Une raison obligatoire, plus de mot de passe (décision 2026-11-27-confidentialite).
        $this->withToken($user->createToken('test')->plainTextToken)
            ->withHeader('Accept-Language', 'fr')
            ->getJson('/api/v1/forms/auth.profile.delete-account')
            ->assertOk()
            // Ni titre ni sous-titre ; la note porte l'avertissement entier, la page le libellé du lien (décision
            // 2026-11-28-profil-pages).
            ->assertJsonPath('data.title', null)
            ->assertJsonPath('data.subtitle', null)
            ->assertJsonPath('data.navigation_title', 'Supprimer mon compte')
            ->assertJsonCount(1, 'data.fields')
            ->assertJsonPath('data.fields.0.name', 'reason')
            ->assertJsonPath('data.fields.0.type', 'textarea')
            ->assertJsonPath('data.fields.0.required', true)
            ->assertJsonPath('data.submit.success.action', 'sign-out')
            ->assertJson(fn ($json) => $json->where('data.notice', fn (string $notice) => str_starts_with($notice, 'Votre compte sera désactivé et vos appareils déconnectés.') && str_contains($notice, '14 jours'))->etc());
    }

    public function test_deleting_with_a_reason_and_the_code_deactivates_the_account_and_signs_out_every_device(): void
    {
        $user = $this->user(['email_verified_at' => now()]);
        $token = $user->createToken('phone')->plainTextToken;
        $user->createToken('tablet');

        // La raison, puis un code à l'e-mail vérifié : rien n'est supprimé avant sa validation.
        $challenge = $this->withToken($token)->deleteJson('/api/v1/auth/me', ['reason' => 'Je pars en voyage.'])
            ->assertAccepted()
            ->assertJsonPath('channel', 'email')
            ->assertJsonPath('destination', Masks::email($user->email))
            ->json('challenge');
        $this->assertNotSoftDeleted($user);

        $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode($user->email)])
            ->assertOk()
            ->assertJsonPath('data.id', $user->getKey())
            ->assertJsonMissingPath('token');

        $this->assertSoftDeleted($user);
        $this->assertSame(0, $user->tokens()->count());
        // La raison, gardée pour l'équipe.
        $this->assertDatabaseHas('account_deletion_reasons', ['user_id' => $user->getKey(), 'reason' => 'Je pars en voyage.']);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
        // Se reconnecter avec le bon mot de passe ne rouvre pas la session : un code part, puis l'app propose de récupérer
        // le compte (décision 2026-11-30-connexion-et-inscription-separees).
        $challenge = $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => $user->email, 'password' => self::PASSWORD])
            ->assertAccepted()->json('challenge');
        $this->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode($user->email)])
            ->assertOk()->assertJsonPath('next', 'restore')->assertJsonMissingPath('token');
        $this->assertSoftDeleted($user);
    }

    public function test_the_code_goes_to_the_verified_phone_when_the_email_is_not_verified(): void
    {
        $country = Country::factory()->create(['code' => 'CH', 'dial_code' => '+41']);
        $user = $this->user(['phone' => '+41791234567', 'phone_country_id' => $country->getKey(), 'phone_verified_at' => now(), 'email_verified_at' => null]);

        $this->withToken($user->createToken('test')->plainTextToken)->deleteJson('/api/v1/auth/me', ['reason' => 'Plus besoin.'])
            ->assertAccepted()
            ->assertJsonPath('channel', 'sms')
            ->assertJsonPath('destination', Masks::phone('+41791234567'));
    }

    public function test_the_reason_is_required_and_the_code_must_be_right(): void
    {
        $user = $this->user(['email_verified_at' => now()]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->deleteJson('/api/v1/auth/me', ['reason' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');

        $challenge = $this->withToken($token)->deleteJson('/api/v1/auth/me', ['reason' => 'Trop de messages.'])->assertAccepted()->json('challenge');
        $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode($user->email) === '000000' ? '111111' : '000000'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->assertNotSoftDeleted($user);
        $this->assertDatabaseCount('account_deletion_reasons', 0);
    }

    public function test_another_account_cannot_validate_the_deletion_code(): void
    {
        $user = $this->user(['email_verified_at' => now()]);
        $other = User::factory()->create();

        $challenge = $this->withToken($user->createToken('test')->plainTextToken)->deleteJson('/api/v1/auth/me', ['reason' => 'Au revoir.'])->json('challenge');
        $this->app['auth']->forgetGuards();
        $this->withToken($other->createToken('test')->plainTextToken)
            ->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode($user->email)])
            ->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->assertNotSoftDeleted($user);
    }

    public function test_the_owner_recovers_the_account_after_signing_in(): void
    {
        config(['auth.account_deletion.grace_days' => 30]);
        $user = $this->user();
        $this->travelTo(now()->subDays(10), fn () => $user->delete());

        // Le bon mot de passe : un code (décision 2026-11-30-connexion-et-inscription-separees).
        $challenge = $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => 'jeanne@example.com', 'password' => self::PASSWORD])->json('challenge');
        $this->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode('jeanne@example.com')])
            ->assertOk()
            ->assertJsonPath('next', 'restore')
            ->assertJsonPath('challenge', $challenge)
            ->assertJsonPath('deletion_date', now()->addDays(20)->toDateString());

        $token = $this->postJson('/api/v1/auth/account/restore', ['challenge' => $challenge, 'device_name' => 'iPhone'])
            ->assertOk()
            ->assertJsonPath('data.email', 'jeanne@example.com')
            ->json('token');

        $this->assertNotSoftDeleted($user);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();

        // Le défi est fermé : il ne resservira pas.
        $this->postJson('/api/v1/auth/account/restore', ['challenge' => $challenge])->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_restore_needs_a_validated_login_code_on_a_deleted_account(): void
    {
        $user = $this->user();
        $user->delete();

        // Code non validé.
        $challenge = $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => 'jeanne@example.com', 'password' => self::PASSWORD])->json('challenge');
        $this->postJson('/api/v1/auth/account/restore', ['challenge' => $challenge])->assertUnprocessable()->assertJsonValidationErrors('code');

        // Défi inconnu.
        $this->postJson('/api/v1/auth/account/restore', ['challenge' => (string) Str::uuid()])->assertUnprocessable();

        // Code validé trop tard.
        $this->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode('jeanne@example.com')])->assertOk();
        $this->travel(config('auth.verification_codes.minutes') + 1)->minutes();
        $this->postJson('/api/v1/auth/account/restore', ['challenge' => $challenge])->assertUnprocessable();
        $this->assertSoftDeleted($user);
    }

    public function test_an_emptied_account_cannot_be_recovered_and_its_email_is_free_again(): void
    {
        $user = $this->user();
        $email = $user->email;
        $user->delete();
        $this->assertTrue(app(AccountEmptyingService::class)->empty($user));

        // L'identifiant mène à l'inscription ; le compte vidé ne se restaure plus.
        $challenge = $this->startWith(['email' => $email]);
        $this->verifyCodeFor($challenge, ['email' => $email])->assertOk()->assertJsonPath('mode', 'register');
        $user->refresh()->restore();
        $this->assertSoftDeleted($user);
    }

    public function test_a_guest_cannot_delete_an_account(): void
    {
        $this->deleteJson('/api/v1/auth/me', ['reason' => 'x'])->assertUnauthorized();
    }

    public function test_the_last_super_admin_cannot_delete_their_account(): void
    {
        $admin = $this->user(['email_verified_at' => now()]);
        $admin->assignRole(RoleEnum::SUPER_ADMIN);

        $this->withToken($admin->createToken('test')->plainTextToken)
            ->withHeader('Accept-Language', 'fr')
            ->deleteJson('/api/v1/auth/me', ['reason' => 'Je pars.'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.reason.0', 'Vous êtes le dernier super administrateur : nommez-en un autre avant de supprimer votre compte.');

        $this->assertNotSoftDeleted($admin);
    }

    public function test_a_super_admin_can_delete_their_account_when_another_remains(): void
    {
        $admin = $this->user(['email_verified_at' => now()]);
        $admin->assignRole(RoleEnum::SUPER_ADMIN);
        User::factory()->create()->assignRole(RoleEnum::SUPER_ADMIN);
        $token = $admin->createToken('test')->plainTextToken;

        $challenge = $this->withToken($token)->deleteJson('/api/v1/auth/me', ['reason' => 'Je pars.'])->assertAccepted()->json('challenge');
        $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode($admin->email)])->assertOk();

        $this->assertSoftDeleted($admin);
    }

    public function test_the_email_stays_reserved_until_the_account_is_emptied(): void
    {
        Country::factory()->create(['code' => 'CH', 'dial_code' => '+41']);
        User::factory()->create(['email' => 'partie@example.com'])->delete();

        // Ni comme identifiant (il mène à la récupération du compte), ni comme autre contact d'une inscription.
        $challenge = $this->startWith(['email' => 'partie@example.com']);
        $this->verifyCodeFor($challenge, ['email' => 'partie@example.com'])->assertOk()->assertJsonPath('next', 'restore');
        $this->signUp(['phone' => '+41791234567', 'phone_country' => 'CH'], ['email' => 'partie@example.com'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_the_username_phone_and_email_stay_reserved_until_the_account_is_emptied(): void
    {
        $country = Country::factory()->create(['code' => 'CH', 'dial_code' => '+41']);
        User::factory()->create(['name' => 'adamartin', 'email' => 'partie@example.com', 'phone' => '+41791234567', 'phone_country_id' => $country->getKey()])->delete();
        $other = $this->user();
        $token = $other->createToken('test')->plainTextToken;

        // Le pseudonyme généré passe à côté ; le numéro reste réservé.
        $this->signUp(['email' => 'ada@example.com'], ['phone' => '+41791234567', 'phone_country' => 'CH'])
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->signUp(['email' => 'ada2@example.com'])->assertCreated()->assertJsonPath('data.name', 'adamartin2');

        $this->withToken($token)->postJson('/api/v1/auth/me/email', ['email' => 'partie@example.com'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_only_accounts_past_the_configured_delay_are_emptied(): void
    {
        config(['auth.account_deletion.grace_days' => 30]);
        $old = User::factory()->create();
        $recent = User::factory()->create();
        $active = User::factory()->create();

        $this->travelTo(now()->subDays(31), fn () => $old->delete());
        $this->travelTo(now()->subDays(29), fn () => $recent->delete());

        $this->artisan('auth:purge-deleted-accounts')->assertSuccessful();

        // Vidé, jamais effacé : son nom d'utilisateur reste, personne ne peut le prendre.
        $this->assertSoftDeleted($old);
        $emptied = User::withTrashed()->find($old->getKey());
        $this->assertTrue($emptied->isEmptied());
        $this->assertSame([$old->name, '', '', null, null, null], [$emptied->name, $emptied->first_name, $emptied->last_name, $emptied->email, $emptied->phone, $emptied->password]);
        $this->assertSame([$old->name, $old->name], [$emptied->full_name, $emptied->getFilamentName()]);
        $this->assertFalse(User::withTrashed()->find($recent->getKey())->isEmptied());
        $this->assertNotNull($recent->fresh()->email);
        $this->assertNotSoftDeleted($active);
    }

    public function test_emptying_deletes_the_photo_too(): void
    {
        Storage::fake('public');
        $user = $this->user();
        $this->withToken($user->createToken('test')->plainTextToken)
            ->post('/api/v1/auth/me/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg', 800, 800)], ['Accept' => 'application/json'])
            ->assertOk();
        $this->travelTo(now()->subDays(31), fn () => $user->fresh()->delete());
        $this->assertSame(1, Media::count());

        $this->artisan('auth:purge-deleted-accounts')->assertSuccessful();

        $this->assertSame(0, Media::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_emptying_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('auth:purge-deleted-accounts')->assertSuccessful();
    }
}
