<?php

namespace Modules\Auth\Tests\Feature\Api;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Enums\VerificationPurpose;
use Modules\Auth\Forms\SessionNewPasswordForm;
use Modules\Auth\Models\Permission;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Auth\Models\VerificationCode;
use Modules\Auth\Tests\Concerns\CapturesVerificationCodes;
use Modules\Auth\Tests\Concerns\SignsUpWithCode;
use Modules\Location\Models\Country;
use Tests\TestCase;

/**
 * Le panneau de connexion (décision 2026-11-28-connexion-panneau, contrat `specs/2026-11-28-connexion-panneau.md`), séparé
 * en deux pages (décision 2026-11-30-connexion-et-inscription-separees) : « Se connecter » (identifiant et mot de passe →
 * code → session), « S'inscrire » (identifiant → code → mot de passe → inscription) ; le code de « Bon retour ».
 */
class SignInPanelApiTest extends TestCase
{
    use CapturesVerificationCodes;
    use RefreshDatabase;
    use SignsUpWithCode;

    private const NEW_EMAIL = 'nouvelle@example.com';

    private const EMAIL = 'ada@example.com';

    private const PASSWORD = 'Le-vrai-mot-2026';

    private Country $switzerland;

    protected function setUp(): void
    {
        parent::setUp();
        $this->captureVerificationCodes();
        config(['auth.phone.inactive_days' => 180]);
        $this->switzerland = Country::factory()->create(['code' => 'CH', 'dial_code' => '+41']);
    }

    private function member(array $attributes = []): User
    {
        return User::factory()->create(['email' => self::EMAIL, 'password' => self::PASSWORD, 'locale' => 'fr', ...$attributes]);
    }

    /**
     * Identifiant et code validés : le défi, à l'étape du mot de passe.
     *
     * @param  array<string, string>  $identifier
     */
    private function verifiedChallenge(array $identifier = ['email' => self::EMAIL], ?string $mode = null): string
    {
        $challenge = $this->startWith($identifier);
        $response = $this->verifyCodeFor($challenge, $identifier)->assertOk()->assertJsonPath('next', 'password');

        if ($mode !== null) {
            $response->assertJsonPath('mode', $mode);
        }

        return $challenge;
    }

    private function passwordStep(string $challenge, array $data = [])
    {
        return $this->postJson('/api/v1/auth/session', ['challenge' => $challenge, 'device_name' => 'iPhone', ...$data]);
    }

    // 2. POST /auth/register/code : toujours 202, même forme (décision 2026-11-30-connexion-et-inscription-separees)

    public function test_the_sign_up_start_always_answers_202_with_the_same_shape_and_sends_a_code(): void
    {
        $this->member();
        User::factory()->create(['email' => 'ancien@example.com', 'phone' => '+41791234567', 'phone_country_id' => $this->switzerland->id,
            'phone_verified_at' => now()->subYears(2), 'last_seen_at' => now()->subDays(200)]);

        $known = $this->postJson('/api/v1/auth/register/code', ['channel' => 'email', 'email' => self::EMAIL])->assertAccepted();
        $unknown = $this->postJson('/api/v1/auth/register/code', ['channel' => 'email', 'email' => self::NEW_EMAIL])->assertAccepted();
        // Compte inactif par SMS (numéro peut-être recyclé) : traité comme inconnu.
        $recycled = $this->postJson('/api/v1/auth/register/code', ['channel' => 'phone', 'phone' => '+41791234567', 'phone_country' => 'CH'])->assertAccepted();

        foreach ([$known, $unknown, $recycled] as $response) {
            $this->assertSame(['challenge', 'channel', 'destination'], array_keys($response->json()));
        }
        $known->assertJsonPath('channel', 'email')->assertJsonPath('destination', 'a•••@example.com');
        $unknown->assertJsonPath('channel', 'email')->assertJsonPath('destination', 'n•••@example.com');
        $recycled->assertJsonPath('channel', 'sms')->assertJsonPath('destination', '+41 ••• 67');

        $login = VerificationCode::query()->ofChallenge($known->json('challenge'))->sole();
        $this->assertSame(VerificationPurpose::LOGIN, $login->purpose);
        // Le départ de l'inscription (décision 2026-11-30-connexion-et-inscription-separees).
        $this->assertSame(['via' => 'signup'], $login->payload);
        $register = VerificationCode::query()->ofChallenge($unknown->json('challenge'))->sole();
        $this->assertSame(VerificationPurpose::REGISTER, $register->purpose);
        $this->assertNull($register->user_id);
        $this->assertSame(['email' => self::NEW_EMAIL], $register->payload);
        $recycledCode = VerificationCode::query()->ofChallenge($recycled->json('challenge'))->sole();
        $this->assertSame(VerificationPurpose::REGISTER, $recycledCode->purpose);
        $this->assertSame(['phone' => '+41791234567', 'phone_country_id' => $this->switzerland->id], $recycledCode->payload);

        $this->assertNotEmpty($this->emailCode(self::EMAIL));
        $this->assertNotEmpty($this->emailCode(self::NEW_EMAIL));
        $this->assertNotEmpty($this->smsCode('+41791234567'));
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_login_refuses_an_invalid_identifier(): void
    {
        $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => 'pas-un-e-mail'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/v1/auth/login', ['channel' => 'phone', 'phone' => '123', 'phone_country' => 'CH'])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->assertSame(0, VerificationCode::count());
    }

    // 3. POST /auth/codes/verify : next password, trois modes

    public function test_the_sign_up_code_leads_to_the_password_step_or_tells_that_the_account_exists(): void
    {
        $this->member();
        User::factory()->create(['email' => 'sans.mot@example.com', 'password' => null]);

        // Pas de compte : le mot de passe à choisir ; compte d'avant les mots de passe : il le crée. Le défi reste ouvert,
        // marqué vérifié (décision 2026-11-30-connexion-et-inscription-separees).
        foreach (['sans.mot@example.com' => 'create', self::NEW_EMAIL => 'register'] as $email => $mode) {
            $challenge = $this->startWith(['email' => $email]);
            $this->verifyCodeFor($challenge, ['email' => $email])
                ->assertOk()
                ->assertExactJson(['next' => 'password', 'challenge' => $challenge, 'mode' => $mode]);

            $this->assertNotNull(VerificationCode::query()->ofChallenge($challenge)->sole()->verified_at);
        }

        // Un compte qui a déjà un mot de passe : `next: exists`, le défi est clos (il se connecte avec son mot de passe).
        $challenge = $this->startWith(['email' => self::EMAIL]);
        $this->verifyCodeFor($challenge, ['email' => self::EMAIL])
            ->assertOk()
            ->assertExactJson(['next' => 'exists', 'challenge' => $challenge]);
        $this->assertSame(0, VerificationCode::query()->ofChallenge($challenge)->count());
        $this->passwordStep($challenge, ['password' => self::PASSWORD])->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->assertSame(0, PersonalAccessToken::count());
        $this->assertSame(2, User::count());
    }

    public function test_the_code_marks_the_proved_identifier_as_verified(): void
    {
        $byEmail = $this->member(['email_verified_at' => null]);
        $byPhone = User::factory()->create(['email' => 'tel@example.com', 'phone' => '+41791234567', 'phone_country_id' => $this->switzerland->id, 'phone_verified_at' => null, 'email_verified_at' => null]);

        $challenge = $this->startWith(['email' => self::EMAIL]);
        $this->verifyCodeFor($challenge, ['email' => self::EMAIL])->assertOk()->assertJsonPath('next', 'exists');
        $this->verifiedChallenge(['phone' => '+41791234567', 'phone_country' => 'CH'], 'register');

        $this->assertNotNull($byEmail->fresh()->email_verified_at);
        // Un numéro jamais vérifié ne trouve pas son compte : le code mène à l'inscription et ne prouve rien pour ce compte
        // (décision 2026-11-28-numero-non-verifie).
        $this->assertNull($byPhone->fresh()->phone_verified_at);
        $this->assertNull($byPhone->fresh()->email_verified_at);
    }

    public function test_an_account_awaiting_deletion_still_leads_to_restore_and_cannot_open_a_session(): void
    {
        $this->member()->delete();

        $challenge = $this->startWith(['email' => self::EMAIL]);
        $this->verifyCodeFor($challenge, ['email' => self::EMAIL])->assertOk()->assertJsonPath('next', 'restore');

        $this->passwordStep($challenge, ['password' => self::PASSWORD])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertSame(0, PersonalAccessToken::count());
    }

    // POST /auth/login : identifiant et mot de passe, puis un code (décision 2026-11-30-connexion-et-inscription-separees)

    private function login(array $data = []): TestResponse
    {
        return $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => self::EMAIL, 'password' => self::PASSWORD, ...$data]);
    }

    public function test_sign_in_with_the_right_password_sends_a_code_that_opens_the_session_once(): void
    {
        $user = $this->member();

        $response = $this->login()->assertAccepted()->assertJsonMissingPath('token');
        $this->assertSame(['challenge', 'channel', 'destination'], array_keys($response->json()));
        $response->assertJsonPath('channel', 'email')->assertJsonPath('destination', 'a•••@example.com');
        $challenge = $response->json('challenge');
        $code = VerificationCode::query()->ofChallenge($challenge)->sole();
        $this->assertSame(VerificationPurpose::LOGIN, $code->purpose);
        $this->assertSame(['via' => 'code'], $code->payload);
        $this->assertSame(0, PersonalAccessToken::count());

        // Le code ouvre la session, et le défi est clos.
        $this->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode(self::EMAIL), 'device_name' => 'iPhone'])
            ->assertOk()->assertJsonPath('data.id', $user->id)->assertJsonStructure(['token']);
        $this->assertSame(['iPhone'], $user->tokens()->pluck('name')->all());
        $this->assertSame(0, VerificationCode::count());

        // Le défi ne sert qu'une fois, ni au code ni à l'étape du mot de passe.
        $this->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode(self::EMAIL)])->assertUnprocessable();
        $this->passwordStep($challenge, ['password' => self::PASSWORD])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_an_unknown_identifier_and_a_wrong_password_get_the_same_refusal_and_no_code(): void
    {
        $this->member();
        $this->member(['email' => 'supprime@example.com'])->delete();
        User::factory()->create(['email' => 'sans.mot@example.com', 'password' => null]);

        $messages = [];
        foreach ([
            ['password' => 'Pas-le-bon-42'],
            ['email' => self::NEW_EMAIL],
            ['email' => 'sans.mot@example.com'],
            // En attente de suppression, un mot de passe faux ne fait pas partir de code non plus.
            ['email' => 'supprime@example.com', 'password' => 'Pas-le-bon-42'],
        ] as $data) {
            $messages[] = $this->withHeader('Accept-Language', 'fr')->login($data)
                ->assertUnprocessable()->assertOnlyJsonValidationErrors(['password'])->json('errors.password.0');
        }

        $this->assertSame(array_fill(0, 4, __('auth::form.login.failed', [], 'fr')), $messages);
        $this->assertSame(0, VerificationCode::count());
        Mail::assertNothingSent();
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_an_account_awaiting_deletion_signs_in_with_its_password_then_a_code_that_offers_to_restore_it(): void
    {
        $this->member()->delete();

        $challenge = $this->login()->assertAccepted()->json('challenge');
        $this->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode(self::EMAIL), 'device_name' => 'iPhone'])
            ->assertOk()->assertJsonPath('next', 'restore')->assertJsonPath('challenge', $challenge)->assertJsonMissingPath('token');

        $this->postJson('/api/v1/auth/account/restore', ['challenge' => $challenge, 'device_name' => 'iPhone'])->assertOk()->assertJsonStructure(['token']);
        $this->assertNotSoftDeleted(User::query()->where('email', self::EMAIL)->sole());
    }

    public function test_a_phone_that_is_not_verified_cannot_sign_in(): void
    {
        // Seul un numéro principal vérifié trouve son compte (décision 2026-11-28-numero-non-verifie) : même refus qu'un
        // identifiant inconnu, et aucun SMS.
        $this->member(['phone' => '+41791234567', 'phone_country_id' => $this->switzerland->id, 'phone_verified_at' => null]);

        $this->postJson('/api/v1/auth/login', ['channel' => 'phone', 'phone' => '079 123 45 67', 'phone_country' => 'CH', 'password' => self::PASSWORD])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertSame([], $this->sms->messages);
        $this->assertSame(0, VerificationCode::count());
    }

    // POST /auth/login/code : « Bon retour » (décision 2026-11-30-connexion-et-inscription-separees)

    public function test_the_welcome_back_code_opens_the_session(): void
    {
        $user = $this->member();

        $challenge = $this->postJson('/api/v1/auth/login/code', ['channel' => 'email', 'email' => self::EMAIL])
            ->assertAccepted()->assertJsonPath('channel', 'email')->json('challenge');
        $this->assertSame(['via' => 'code'], VerificationCode::query()->ofChallenge($challenge)->sole()->payload);

        $this->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode(self::EMAIL), 'device_name' => 'Pixel'])
            ->assertOk()->assertJsonPath('data.id', $user->id)->assertJsonStructure(['token']);
        $this->assertSame(['Pixel'], $user->tokens()->pluck('name')->all());
        $this->assertSame(0, VerificationCode::count());
    }

    public function test_the_welcome_back_code_of_a_deleted_account_offers_to_restore_it_and_an_unknown_one_leads_to_sign_up(): void
    {
        $this->member()->delete();

        $challenge = $this->postJson('/api/v1/auth/login/code', ['channel' => 'email', 'email' => self::EMAIL])->assertAccepted()->json('challenge');
        $this->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode(self::EMAIL)])
            ->assertOk()->assertJsonPath('next', 'restore')->assertJsonMissingPath('token');

        // Identifiant inconnu : un défi d'inscription, comme au départ de l'inscription.
        $unknown = $this->postJson('/api/v1/auth/login/code', ['channel' => 'email', 'email' => self::NEW_EMAIL])->assertAccepted()->json('challenge');
        $this->assertSame(VerificationPurpose::REGISTER, VerificationCode::query()->ofChallenge($unknown)->sole()->purpose);
        $this->postJson('/api/v1/auth/codes/verify', ['challenge' => $unknown, 'code' => $this->emailCode(self::NEW_EMAIL)])
            ->assertOk()->assertExactJson(['next' => 'password', 'challenge' => $unknown, 'mode' => 'register']);
        $this->assertSame(0, PersonalAccessToken::count());
    }

    // POST /auth/session : le mot de passe choisi après le code de l'inscription

    public function test_an_account_with_a_password_cannot_use_the_password_step(): void
    {
        // Il se connecte avec son mot de passe (`POST /auth/login`) : l'étape ne le remplace pas, même si le mot de passe a
        // été enregistré pendant que le défi attendait (décision 2026-11-30-connexion-et-inscription-separees).
        $user = $this->member(['password' => null]);
        $challenge = $this->verifiedChallenge(mode: 'create');
        $user->forceFill(['password' => self::PASSWORD])->save();

        $this->passwordStep($challenge, ['password' => 'Nouveau-mot-2026', 'password_confirmation' => 'Nouveau-mot-2026'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_a_forgotten_password_is_replaced_on_its_own_page_and_every_device_is_signed_out(): void
    {
        // « Mot de passe oublié ? » : `password/code`, le code, puis `password/reset` ; plus de `reset` à l'étape du mot
        // de passe (décision 2026-11-30-connexion-et-inscription-separees).
        $user = $this->member();
        $user->createToken('iPad');

        $challenge = $this->postJson('/api/v1/auth/password/code', ['channel' => 'email', 'email' => self::EMAIL])->assertAccepted()->json('challenge');
        $this->assertSame(VerificationPurpose::RESET_PASSWORD, VerificationCode::query()->ofChallenge($challenge)->sole()->purpose);
        $this->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode(self::EMAIL)])
            ->assertOk()->assertExactJson(['next' => 'password', 'challenge' => $challenge]);

        $this->postJson('/api/v1/auth/password/reset', ['challenge' => $challenge, 'password' => 'Nouveau-mot-2026', 'password_confirmation' => 'autre-chose-2026'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/v1/auth/password/reset', ['challenge' => $challenge, 'password' => 'Nouveau-mot-2026', 'password_confirmation' => 'Nouveau-mot-2026'])
            ->assertNoContent();

        // Toutes les sessions fermées, pas de connexion automatique : on se connecte avec le nouveau mot de passe.
        $this->assertTrue(Hash::check('Nouveau-mot-2026', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->travel(61)->seconds();
        $this->login()->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->login(['password' => 'Nouveau-mot-2026'])->assertAccepted();
    }

    public function test_an_account_without_password_creates_it(): void
    {
        $user = $this->member(['password' => null]);
        $challenge = $this->verifiedChallenge(mode: 'create');

        // Un seul champ ne suffit pas : mot de passe et confirmation.
        $this->passwordStep($challenge, ['password' => 'Nouveau-mot-2026'])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->passwordStep($challenge, ['password' => 'Nouveau-mot-2026', 'password_confirmation' => 'Nouveau-mot-2026'])
            ->assertOk()->assertJsonPath('data.id', $user->id)->assertJsonStructure(['token']);
        $this->assertTrue(Hash::check('Nouveau-mot-2026', $user->fresh()->password));
    }

    public function test_a_new_account_keeps_the_hashed_password_with_the_challenge(): void
    {
        $challenge = $this->verifiedChallenge(['email' => self::NEW_EMAIL], 'register');

        $this->passwordStep($challenge, ['password' => 'Nouveau-mot-2026', 'password_confirmation' => 'Nouveau-mot-2026'])
            ->assertOk()
            ->assertExactJson(['next' => 'register', 'challenge' => $challenge]);

        $payload = VerificationCode::query()->ofChallenge($challenge)->sole()->payload;
        $this->assertTrue(Hash::check('Nouveau-mot-2026', $payload['password']));
        $this->assertSame(0, User::count());
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_a_challenge_expires_30_minutes_after_its_code(): void
    {
        $this->member(['password' => null]);
        $challenge = $this->verifiedChallenge(mode: 'create');

        $this->travel(31)->minutes();

        $this->passwordStep($challenge, ['password' => 'Nouveau-mot-2026', 'password_confirmation' => 'Nouveau-mot-2026'])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_a_challenge_whose_code_is_not_validated_opens_nothing(): void
    {
        $this->member();
        $challenge = $this->startWith(['email' => self::EMAIL]);

        $this->passwordStep($challenge, ['password' => self::PASSWORD])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->passwordStep('9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d', ['password' => self::PASSWORD])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson('/api/v1/auth/session', [])->assertUnprocessable()->assertJsonValidationErrors(['challenge', 'password']);
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_the_password_step_is_throttled_per_challenge(): void
    {
        $this->member(['password' => null]);
        $challenge = $this->verifiedChallenge(mode: 'create');

        // Mot de passe non confirmé : refusé, et compté.
        for ($i = 0; $i < 5; $i++) {
            $this->passwordStep($challenge, ['password' => 'Nouveau-mot-2026'])->assertUnprocessable();
        }

        $this->passwordStep($challenge, ['password' => 'Nouveau-mot-2026', 'password_confirmation' => 'Nouveau-mot-2026'])->assertTooManyRequests();
    }

    // 7. POST /auth/register

    public function test_register_gives_the_role_set_in_the_application_settings(): void
    {
        // Le rôle réglé dans « Application » (décision 2026-11-29-role-par-defaut).
        $host = Role::findOrCreate('host', 'web');
        Setting::current()->update(['default_role_id' => $host->getKey()]);

        $this->signUp(['email' => self::NEW_EMAIL], ['first_name' => 'Zoé', 'last_name' => "d'Arc", 'phone' => '+41 79 123 45 67', 'phone_country' => 'CH'])
            ->assertCreated();

        $this->assertSame(['host'], User::query()->where('email', self::NEW_EMAIL)->sole()->getRoleNames()->all());
    }

    public function test_a_role_opening_the_back_office_is_never_given_nor_offered(): void
    {
        // Un rôle avec l'accès au back-office, ou le super administrateur : jamais donné d'office, « member » à la place.
        $admin = Role::findOrCreate(RoleEnum::ADMIN->value, 'web');
        $admin->givePermissionTo(Permission::findOrCreate(PermissionEnum::ACCESS_ADMIN->value, 'web'));
        $superAdmin = Role::findOrCreate(RoleEnum::SUPER_ADMIN->value, 'web');
        $host = Role::findOrCreate('host', 'web');

        $this->assertSame(['host'], Setting::assignableRoles()->whereKey([$admin->getKey(), $superAdmin->getKey(), $host->getKey()])->pluck('name')->all());

        Setting::current()->update(['default_role_id' => $admin->getKey()]);
        $this->assertSame(RoleEnum::MEMBER->value, Setting::defaultRole()->name);
        Setting::current()->update(['default_role_id' => $superAdmin->getKey()]);
        $this->assertSame(RoleEnum::MEMBER->value, Setting::defaultRole()->name);
        Setting::current()->update(['default_role_id' => null]);
        $this->assertSame(RoleEnum::MEMBER->value, Setting::defaultRole()->name);
    }

    public function test_register_by_email_creates_the_account_with_an_unverified_phone(): void
    {
        $response = $this->withHeader('Accept-Language', 'en')
            ->signUp(['email' => self::NEW_EMAIL], ['first_name' => 'Zoé', 'last_name' => "d'Arc", 'phone' => '+41791234567', 'phone_country' => 'CH'])
            ->assertCreated();

        $user = User::query()->where('email', self::NEW_EMAIL)->sole();
        $response->assertJsonPath('data.id', $user->id)->assertJsonPath('data.name', 'zoedarc')->assertJsonStructure(['token']);
        $this->assertSame(['Zoé', "d'Arc"], [$user->first_name, $user->last_name]);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('+41791234567', $user->phone);
        $this->assertSame($this->switzerland->id, $user->phone_country_id);
        $this->assertNull($user->phone_verified_at);
        $this->assertSame('en', $user->locale);
        $this->assertSame(['member'], $user->getRoleNames()->all());
        $this->assertTrue(Hash::check($this->newPassword, $user->password));
        $this->assertSame(['iPhone'], $user->tokens()->pluck('name')->all());
        $this->assertSame(0, VerificationCode::count());

        // Ensuite, le compte se connecte avec son mot de passe, puis un code (décision
        // 2026-11-30-connexion-et-inscription-separees).
        $this->travel(61)->seconds();
        $challenge = $this->login(['email' => self::NEW_EMAIL, 'password' => $this->newPassword])->assertAccepted()->json('challenge');
        $this->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode(self::NEW_EMAIL)])
            ->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_register_by_phone_takes_an_optional_email(): void
    {
        // Indicatif d'un pays inactif : tous les pays sont proposés aux champs téléphone.
        $france = Country::factory()->create(['code' => 'FR', 'dial_code' => '+33', 'active' => false]);

        $this->signUp(['phone' => '+33612345678', 'phone_country' => 'FR'])->assertCreated()->assertJsonPath('data.email', null);
        $user = User::query()->where('phone', '+33612345678')->sole();
        $this->assertSame($france->id, $user->phone_country_id);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertNull($user->email_verified_at);

        $this->signUp(['phone' => '+41791234567', 'phone_country' => 'CH'], ['email' => 'autre@example.com'])->assertCreated();
        $other = User::query()->where('phone', '+41791234567')->sole();
        $this->assertSame('autre@example.com', $other->email);
        $this->assertNull($other->email_verified_at);
        $this->assertNotNull($other->phone_verified_at);
    }

    public function test_the_generated_pseudonym_is_unique(): void
    {
        User::factory()->create(['name' => 'adamartin']);

        $this->signUp(['email' => 'un@example.com'])->assertCreated()->assertJsonPath('data.name', 'adamartin2');
        $this->signUp(['email' => 'deux@example.com'])->assertCreated()->assertJsonPath('data.name', 'adamartin3');
        $this->signUp(['email' => 'trois@example.com'], ['first_name' => 'Ève', 'last_name' => '!!'])->assertCreated()->assertJsonPath('data.name', 'eve');
    }

    public function test_the_other_contact_must_be_free_and_valid(): void
    {
        User::factory()->create(['email' => 'prise@example.com', 'phone' => '+41791234567', 'phone_country_id' => $this->switzerland->id]);

        $this->signUp(['email' => self::NEW_EMAIL], ['phone' => '+41791234567', 'phone_country' => 'CH'])
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->signUp(['email' => 'nouvelle2@example.com'], ['phone' => '123', 'phone_country' => 'CH'])
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->signUp(['phone' => '+41781234567', 'phone_country' => 'CH'], ['email' => 'prise@example.com'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertSame(1, User::count());
    }

    public function test_register_needs_a_validated_register_challenge_with_its_password(): void
    {
        $data = ['first_name' => 'Ada', 'last_name' => 'Martin', 'accept_terms' => true];

        // Code validé, mais pas de mot de passe choisi.
        $challenge = $this->verifiedChallenge(['email' => self::NEW_EMAIL], 'register');
        $this->postJson('/api/v1/auth/register', ['challenge' => $challenge, ...$data])
            ->assertUnprocessable()->assertJsonValidationErrors('code');

        // Code pas encore validé.
        $pending = $this->startWith(['email' => 'autre@example.com']);
        $this->postJson('/api/v1/auth/register', ['challenge' => $pending, ...$data])->assertUnprocessable()->assertJsonValidationErrors('code');

        // Défi de connexion d'un compte existant (sans mot de passe, le défi reste ouvert).
        $this->member(['password' => null]);
        $login = $this->verifiedChallenge(['email' => self::EMAIL], 'create');
        $this->postJson('/api/v1/auth/register', ['challenge' => $login, ...$data])->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->assertSame(1, User::count());
    }

    public function test_a_register_challenge_serves_once_and_expires(): void
    {
        $challenge = $this->registerChallenge(['email' => self::NEW_EMAIL]);
        $data = ['challenge' => $challenge, 'first_name' => 'Ada', 'last_name' => 'Martin', 'accept_terms' => true];

        $this->travel(31)->minutes();
        $this->postJson('/api/v1/auth/register', $data)->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertSame(0, User::count());

        $this->travelBack();
        $fresh = $this->registerChallenge(['email' => 'autre@example.com']);
        $this->postJson('/api/v1/auth/register', [...$data, 'challenge' => $fresh])->assertCreated();
        $this->postJson('/api/v1/auth/register', [...$data, 'challenge' => $fresh])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertSame(1, User::count());
    }

    public function test_an_identifier_taken_while_the_code_was_pending_is_refused_at_the_code(): void
    {
        $challenge = $this->startWith(['email' => self::NEW_EMAIL]);
        // Pris puis supprimé : la valeur reste réservée jusqu'à la purge.
        User::factory()->create(['email' => self::NEW_EMAIL])->delete();

        $this->verifyCodeFor($challenge, ['email' => self::NEW_EMAIL])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertSame(0, VerificationCode::count());
    }

    // 1, 4 et 6. Formulaires servis

    public function test_the_new_password_form_is_public_and_translated(): void
    {
        // Le seul formulaire de l'étape du mot de passe : `auth.session.password` n'existe plus (décision
        // 2026-11-30-connexion-et-inscription-separees).
        $this->getJson('/api/v1/forms/auth.session.password')->assertNotFound();

        $new = $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/'.SessionNewPasswordForm::name())->assertOk();
        $this->assertSame(['password', 'password_confirmation'], array_column($new->json('data.fields'), 'name'));
        // Titre remis, contenu à gauche (décision 2026-11-30-connexion-en-haut-a-gauche).
        $new->assertJsonPath('data.title', 'Choisissez votre mot de passe')
            ->assertJsonPath('data.title_align', 'start')
            ->assertJsonPath('data.submit.label', 'Continuer');
    }

    public function test_the_login_form_asks_for_the_identifier_and_the_password_and_links_to_the_other_pages(): void
    {
        $data = $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/auth.login')->assertOk()->json('data');

        // Décision 2026-11-30-connexion-et-inscription-separees : identifiant et mot de passe sur la même page, sans
        // titre de contenu ni sous-titre ; sous le bouton, « Mot de passe oublié ? » puis le bouton « S'inscrire ».
        $this->assertSame(['channel', 'email', 'phone', 'password'], array_column($data['fields'], 'name'));
        $this->assertSame([null, 'Se connecter', null, 'center'], [$data['title'], $data['navigation_title'], $data['subtitle'], $data['title_align']]);
        $this->assertSame(['forgot-password', 'sign-up'], array_column($data['after_submit'], 'key'));
        [$forgot, $signUp] = $data['after_submit'];
        $this->assertSame(['link', __('auth::mobile.auth.forgotPassword', [], 'fr'), ['name' => 'auth.password.forgot', 'params' => []]], [$forgot['type'], $forgot['label'], $forgot['form']]);
        // « S'inscrire » : un bouton détaché, sans texte d'avant.
        $this->assertSame(['button', "S'inscrire", true, ['name' => 'auth.register.start', 'params' => []]],
            [$signUp['type'], $signUp['label'], $signUp['spaced'], $signUp['form']]);
        $this->assertArrayNotHasKey('prefix', $signUp);

        $this->withHeader('Accept-Language', 'en')->getJson('/api/v1/forms/auth.login')->assertOk()
            ->assertJsonPath('data.title', null)
            ->assertJsonPath('data.navigation_title', 'Sign in');
    }

    public function test_the_sign_up_start_form_asks_for_the_identifier_and_links_to_sign_in(): void
    {
        $data = $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/auth.register.start')->assertOk()->json('data');

        // Décision 2026-11-30-connexion-et-inscription-separees : l'identifiant seul, sans libellé ; sous le bouton,
        // « Déjà un compte ? Se connecter ».
        $fields = collect($data['fields'])->keyBy('name');
        $this->assertSame(['channel', 'email', 'phone'], $fields->keys()->all());
        $this->assertTrue($fields['email']['label_hidden']);
        // Ni titre ni sous-titre de contenu : la barre dit « S'inscrire ».
        $this->assertSame([null, "S'inscrire", null, 'center', 'Continuer'],
            [$data['title'], $data['navigation_title'], $data['subtitle'], $data['title_align'], $data['submit']['label']]);
        $this->assertSame(['sign-in'], array_column($data['after_submit'], 'key'));
        $this->assertSame(['link', 'Déjà un compte ?', 'Se connecter', ['name' => 'auth.login', 'params' => []]],
            [$data['after_submit'][0]['type'], $data['after_submit'][0]['prefix'], $data['after_submit'][0]['label'], $data['after_submit'][0]['form']]);
    }

    public function test_the_forgotten_password_forms_belong_to_the_panel(): void
    {
        // Décision 2026-11-30-connexion-et-inscription-separees : identifiant sans libellé, bouton dans le contenu, titre de
        // barre « Mot de passe oublié ».
        $forgot = $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/auth.password.forgot')->assertOk()->json('data');
        $this->assertTrue(collect($forgot['fields'])->firstWhere('name', 'email')['label_hidden']);
        $this->assertSame(['Mot de passe oublié', 'center', true], [$forgot['navigation_title'], $forgot['title_align'], $forgot['submit']['inline']]);
        // Sous le bouton, « Se connecter » : retour à la connexion.
        $this->assertSame([['type' => 'link', 'key' => 'sign-in', 'label' => 'Se connecter', 'form' => ['name' => 'auth.login', 'params' => []]]], $forgot['after_submit']);

        $this->getJson('/api/v1/forms/auth.password.reset')->assertOk()
            ->assertJsonPath('data.navigation_title', 'Mot de passe oublié')
            ->assertJsonPath('data.submit.inline', true);
    }

    public function test_phone_fields_offer_every_country_with_its_dial_code_and_default_to_the_current_one(): void
    {
        Country::factory()->create(['code' => 'FR', 'dial_code' => '+33', 'active' => false]);

        $login = collect($this->getJson('/api/v1/forms/auth.login')->assertOk()->json('data.fields'))->keyBy('name');
        $this->assertSame(['channel', 'email', 'phone', 'password'], $login->keys()->all());
        $options = collect($login['phone']['options'])->keyBy('value');
        $this->assertSame(['CH', 'FR'], $options->keys()->sort()->values()->all());
        $this->assertSame('+33', $options['FR']['hint']);
        // Le pays courant (seul pays actif) d'office.
        $this->assertSame(['country' => 'CH', 'number' => null], $login['phone']['default']);

        $register = collect($this->getJson('/api/v1/forms/auth.register?channel=email')->json('data.fields'))->keyBy('name');
        $this->assertSame(['CH', 'FR'], collect($register['phone']['options'])->pluck('value')->sort()->values()->all());
        $this->assertSame(['country' => 'CH', 'number' => null], $register['phone']['default']);
    }

    public function test_the_sign_in_panel_forms_place_their_button_in_the_content(): void
    {
        // Décision 2026-11-28-bouton-dans-le-contenu : `submit.inline`, le bouton sous les champs.
        foreach (['auth.login', 'auth.register.start', 'auth.password.forgot', SessionNewPasswordForm::name(), 'auth.register?channel=email'] as $form) {
            $this->getJson('/api/v1/forms/'.$form)->assertOk()->assertJsonPath('data.submit.inline', true);
        }

        // Les autres formulaires gardent la barre fixe : pas de clé `inline`.
        $this->getJson('/api/v1/forms/auth.code')->assertOk()->assertJsonMissingPath('data.submit.inline');
    }

    public function test_the_login_channel_email_and_phone_fields_have_no_visible_label(): void
    {
        // Décision 2026-11-28-connexion-champs-sans-libelle : libellé masqué, passé en indication dans le champ.
        $fields = collect($this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/auth.login')->assertOk()->json('data.fields'))->keyBy('name');

        foreach (['email' => 'auth::user.email', 'phone' => 'auth::user.phone'] as $name => $label) {
            $this->assertTrue($fields[$name]['label_hidden']);
            $this->assertSame(__($label, [], 'fr'), $fields[$name]['placeholder']);
        }
        // Le sélecteur « E-mail | Téléphone » aussi.
        $this->assertTrue($fields['channel']['label_hidden']);
    }
}
