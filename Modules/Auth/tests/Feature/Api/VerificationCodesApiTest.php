<?php

namespace Modules\Auth\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use Modules\Auth\Enums\VerificationPurpose;
use Modules\Auth\Mail\EmailChangedMail;
use Modules\Auth\Mail\VerificationCodeMail;
use Modules\Auth\Models\User;
use Modules\Auth\Models\VerificationCode;
use Modules\Auth\Support\Masks;
use Modules\Auth\Support\PhoneNumbers;
use Modules\Auth\Tests\Concerns\CapturesVerificationCodes;
use Modules\Location\Models\Country;
use Tests\TestCase;

/**
 * Connexion par téléphone, codes (faux, expirés, épuisés, renvoyés) et
 * changements d'e-mail ou de téléphone vérifiés par code.
 */
class VerificationCodesApiTest extends TestCase
{
    use CapturesVerificationCodes;
    use RefreshDatabase;

    private const PASSWORD = 'secret-password';

    private Country $switzerland;

    protected function setUp(): void
    {
        parent::setUp();
        $this->captureVerificationCodes();
        $this->switzerland = Country::factory()->create(['code' => 'CH', 'dial_code' => '+41']);
    }

    private function jeanne(array $attributes = []): User
    {
        return User::factory()->create([
            'email' => 'jeanne@example.com',
            'password' => self::PASSWORD,
            ...$attributes,
        ]);
    }

    private function verify(string $challenge, string $code, array $extra = []): TestResponse
    {
        return $this->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $code, ...$extra]);
    }

    private function wrong(string $code): string
    {
        return str_pad((string) (((int) $code + 1) % 1000000), 6, '0', STR_PAD_LEFT);
    }

    // Connexion

    public function test_the_right_password_alone_gives_no_access_until_the_code(): void
    {
        $this->jeanne();

        // Le bon mot de passe envoie un code ; seul le code ouvre la session (décision
        // 2026-11-30-connexion-et-inscription-separees).
        $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => 'jeanne@example.com', 'password' => self::PASSWORD])
            ->assertAccepted()
            ->assertJsonStructure(['challenge', 'channel', 'destination'])
            ->assertJsonPath('channel', 'email')
            ->assertJsonPath('destination', 'j•••@example.com')
            ->assertJsonMissingPath('token');

        $this->assertSame(0, PersonalAccessToken::count());
        $this->assertSame(1, VerificationCode::count());
        $this->assertNotSame($this->emailCode('jeanne@example.com'), VerificationCode::first()->code_hash);
    }

    public function test_login_with_a_verified_phone_sends_the_code_by_sms(): void
    {
        $user = $this->jeanne(['phone' => '+41791234567', 'phone_country_id' => $this->switzerland->id, 'phone_verified_at' => now()]);

        $challenge = $this->postJson('/api/v1/auth/login', ['channel' => 'phone', 'phone' => '079 123 45 67', 'phone_country' => 'CH', 'password' => self::PASSWORD])
            ->assertAccepted()
            ->assertJsonPath('channel', 'sms')
            ->assertJsonPath('destination', '+41 ••• 67')
            ->json('challenge');

        Mail::assertNothingSent();

        // Le code ouvre la session (décision 2026-11-30-connexion-et-inscription-separees) ; le défi est clos.
        $this->verify($challenge, $this->smsCode('+41791234567'), ['device_name' => 'Pixel'])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonStructure(['token']);
        $this->assertSame(['Pixel'], $user->tokens()->pluck('name')->all());
        $this->assertSame(0, VerificationCode::count());
    }

    public function test_a_code_received_by_sms_marks_the_phone_as_verified(): void
    {
        $user = $this->jeanne(['phone' => '+41791234567', 'phone_country_id' => $this->switzerland->id, 'phone_verified_at' => now()]);

        $challenge = $this->postJson('/api/v1/auth/login', ['channel' => 'phone', 'phone' => '079 123 45 67', 'phone_country' => 'CH', 'password' => self::PASSWORD])
            ->assertAccepted()->json('challenge');
        // La vérification retirée pendant que le code attendait : le code SMS la rend.
        $user->forceFill(['phone_verified_at' => null])->save();

        $this->verify($challenge, $this->smsCode('+41791234567'), ['device_name' => 'Pixel'])->assertOk();

        $this->assertNotNull($user->fresh()->phone_verified_at);
    }

    public function test_a_code_received_by_email_leaves_the_phone_unverified(): void
    {
        $user = $this->jeanne(['phone' => '+41791234567', 'phone_country_id' => $this->switzerland->id]);

        $challenge = $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => $user->email, 'password' => self::PASSWORD])->assertAccepted()->json('challenge');
        $this->verify($challenge, $this->emailCode($user->email), ['device_name' => 'iPhone'])->assertOk();

        $this->assertNull($user->fresh()->phone_verified_at);
    }

    public function test_an_unverified_phone_leads_to_registration_by_sms(): void
    {
        $user = $this->jeanne(['phone' => '+41791234567', 'phone_country_id' => $this->switzerland->id]);

        // Numéro jamais vérifié (autre contact d'une inscription, back-office) : il ne trouve pas le compte, le code SMS
        // mène à l'inscription (décision 2026-11-28-numero-non-verifie).
        // Avec le mot de passe, le numéro est refusé comme un identifiant inconnu, sans code (décision
        // 2026-11-30-connexion-et-inscription-separees).
        $this->postJson('/api/v1/auth/login', ['channel' => 'phone', 'phone' => '0791234567', 'phone_country' => 'CH', 'password' => self::PASSWORD])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertSame([], $this->sms->messages);

        $challenge = $this->postJson('/api/v1/auth/register/code', ['channel' => 'phone', 'phone' => ' 079 123 45 67', 'phone_country' => 'CH'])
            ->assertAccepted()->json('challenge');
        $this->verify($challenge, $this->smsCode('+41791234567'), ['device_name' => 'Pixel'])
            ->assertOk()->assertJsonPath('mode', 'register');

        $this->assertSame(VerificationPurpose::REGISTER, VerificationCode::query()->ofChallenge($challenge)->sole()->purpose);
        $this->assertNull($user->fresh()->phone_verified_at);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_a_national_phone_without_its_country_is_incomplete(): void
    {
        $this->jeanne(['phone' => '+41 79 123 45 67', 'phone_country_id' => $this->switzerland->id, 'phone_verified_at' => now()]);

        $this->postJson('/api/v1/auth/login', ['channel' => 'phone', 'phone' => '079 123 45 67', 'password' => self::PASSWORD])
            ->assertUnprocessable()->assertJsonValidationErrors(['phone_country']);
        $this->assertSame([], $this->sms->messages);
    }

    public function test_a_wrong_code_is_refused_and_five_wrong_codes_exhaust_it(): void
    {
        $this->jeanne();
        $challenge = $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => 'jeanne@example.com', 'password' => self::PASSWORD])->json('challenge');
        $code = $this->emailCode('jeanne@example.com');

        for ($i = 1; $i <= 4; $i++) {
            $this->verify($challenge, $this->wrong($code))
                ->assertUnprocessable()
                ->assertJsonPath('errors.code.0', trans('auth::verification.errors.wrong', [], 'en'));
        }

        $this->verify($challenge, $this->wrong($code))->assertJsonPath('errors.code.0', trans('auth::verification.errors.exhausted', [], 'en'));
        $this->verify($challenge, $code)->assertUnprocessable()->assertJsonPath('errors.code.0', trans('auth::verification.errors.exhausted', [], 'en'));
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_an_expired_code_is_refused(): void
    {
        $this->jeanne();
        $challenge = $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => 'jeanne@example.com', 'password' => self::PASSWORD])->json('challenge');
        $code = $this->emailCode('jeanne@example.com');

        $this->travel(11)->minutes();

        $this->verify($challenge, $code)->assertUnprocessable()->assertJsonPath('errors.code.0', trans('auth::verification.errors.expired', [], 'en'));
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_code_limits_come_from_the_auth_config(): void
    {
        $this->assertSame(10, config('auth.verification_codes.minutes'));
        $this->assertSame(5, config('auth.verification_codes.max_attempts'));
        $this->assertSame(60, config('auth.verification_codes.resend_seconds'));

        config(['auth.verification_codes.max_attempts' => 2, 'auth.verification_codes.minutes' => 1, 'auth.verification_codes.resend_seconds' => 5]);
        $this->jeanne();
        $login = fn () => $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => 'jeanne@example.com', 'password' => self::PASSWORD])->json('challenge');

        $challenge = $login();
        $code = $this->emailCode('jeanne@example.com');
        $this->verify($challenge, $this->wrong($code))->assertJsonPath('errors.code.0', trans('auth::verification.errors.wrong', [], 'en'));
        $this->verify($challenge, $this->wrong($code))->assertJsonPath('errors.code.0', trans('auth::verification.errors.exhausted', [], 'en'));

        $this->travel(6)->seconds();
        $this->postJson('/api/v1/auth/codes/resend', ['challenge' => $challenge])->assertNoContent();

        $this->travel(61)->seconds();
        $this->verify($challenge, $this->emailCode('jeanne@example.com'))
            ->assertJsonPath('errors.code.0', trans('auth::verification.errors.expired', [], 'en'));
    }

    public function test_an_unknown_challenge_is_refused(): void
    {
        $this->verify('9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d', '123456')
            ->assertUnprocessable()->assertJsonPath('errors.code.0', trans('auth::verification.errors.unknown', [], 'en'));
        $this->postJson('/api/v1/auth/codes/verify', [])->assertUnprocessable()->assertJsonValidationErrors(['challenge', 'code']);
    }

    public function test_a_code_can_be_resent_after_a_minute_and_replaces_the_old_one(): void
    {
        $this->jeanne();
        $challenge = $this->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => 'jeanne@example.com', 'password' => self::PASSWORD])->json('challenge');
        $first = $this->emailCode('jeanne@example.com');

        $this->postJson('/api/v1/auth/codes/resend', ['challenge' => $challenge])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', trans('auth::verification.errors.too_soon', [], 'en'));

        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/codes/resend', ['challenge' => $challenge])->assertNoContent();
        Mail::assertSent(VerificationCodeMail::class, 2);
        $second = $this->emailCode('jeanne@example.com');

        if ($first !== $second) {
            $this->verify($challenge, $first)->assertUnprocessable();
        }
        $this->verify($challenge, $second, ['device_name' => 'iPhone'])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_the_code_email_is_in_the_request_language(): void
    {
        $this->jeanne();
        $this->withHeader('Accept-Language', 'fr')
            ->postJson('/api/v1/auth/login', ['channel' => 'email', 'email' => 'jeanne@example.com', 'password' => self::PASSWORD])
            ->assertAccepted();

        Mail::assertSent(VerificationCodeMail::class, fn (VerificationCodeMail $mail): bool => $mail->locale === 'fr');
    }

    // Changer d'e-mail ou de téléphone

    private function token(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    private const NEW_EMAIL = 'nouvelle@example.test';

    private const MASKED_NEW_EMAIL = 'n•••@example.test';

    private const PHONE = '+41791234567';

    public function test_changing_a_verified_email_needs_a_code_at_the_current_address_then_at_the_new_one(): void
    {
        $user = $this->jeanne(['email_verified_at' => now()->subYear(), 'locale' => 'fr']);
        $old = $user->email;
        $token = $this->token($user);

        // D'abord prouver qu'on est le titulaire : le code part à l'adresse actuelle vérifiée (décision
        // 2026-11-29-changement-email-securise).
        $first = $this->withToken($token)->postJson('/api/v1/auth/me/email', ['email' => self::NEW_EMAIL])
            ->assertAccepted()
            ->assertJsonPath('channel', 'email')
            ->assertJsonPath('destination', Masks::email($old))
            ->json('challenge');
        $this->assertDatabaseHas('verification_codes', ['challenge' => $first, 'purpose' => 'confirm_email_change']);
        Mail::assertNotSent(VerificationCodeMail::class, fn (VerificationCodeMail $mail): bool => $mail->hasTo(self::NEW_EMAIL));

        // Le code d'un autre compte n'y fait rien.
        $code = $this->emailCode($old);
        $this->app['auth']->forgetGuards();
        $this->withToken($this->token(User::factory()->create()))->postJson('/api/v1/auth/codes/verify', ['challenge' => $first, 'code' => $code])
            ->assertUnprocessable();
        $this->app['auth']->forgetGuards();

        // Le code du titulaire validé : rien ne change encore, un nouveau défi vers la nouvelle adresse ; l'ancien est clos.
        $second = $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $first, 'code' => $code])
            ->assertOk()
            ->assertJsonPath('channel', 'email')
            ->assertJsonPath('destination', self::MASKED_NEW_EMAIL)
            ->assertJsonMissingPath('data')
            ->json('challenge');
        // La page du code : d'abord l'adresse actuelle, masquée ; puis la nouvelle, en clair (décision
        // 2026-11-29-sous-titres-des-codes).
        $this->withToken($token)->getJson('/api/v1/forms/auth.code?challenge='.$second)->assertOk()
            ->assertJsonPath('data.subtitle', 'Saisir le code de confirmation envoyé à la nouvelle adresse e-mail '.self::NEW_EMAIL);
        $this->assertNotSame($first, $second);
        $this->assertSame($old, $user->fresh()->email);
        $this->assertDatabaseMissing('verification_codes', ['challenge' => $first]);
        $this->assertDatabaseHas('verification_codes', ['challenge' => $second, 'purpose' => 'change_email']);
        Mail::assertNotSent(EmailChangedMail::class);

        // Le code de la nouvelle adresse validé : enregistrée, vérifiée ; l'ancienne adresse est prévenue, en français.
        $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $second, 'code' => $this->emailCode(self::NEW_EMAIL)])
            ->assertOk()
            ->assertJsonPath('data.email', self::NEW_EMAIL)
            ->assertJsonMissingPath('token');
        $user->refresh();
        $this->assertSame(self::NEW_EMAIL, $user->email);
        $this->assertNotNull($user->email_verified_at);
        Mail::assertSent(EmailChangedMail::class, 1);
        Mail::assertSent(EmailChangedMail::class, fn (EmailChangedMail $mail): bool => $mail->hasTo($old)
            && $mail->maskedEmail === self::MASKED_NEW_EMAIL
            && $mail->locale === 'fr');
    }

    public function test_the_email_changed_mail_names_the_new_address_masked(): void
    {
        $body = (new EmailChangedMail(self::MASKED_NEW_EMAIL))->locale('fr')->render();

        $this->assertStringContainsString(self::MASKED_NEW_EMAIL, $body);
        $this->assertStringContainsString('ancienne adresse', $body);
    }

    public function test_changing_an_unverified_email_needs_a_code_by_sms_when_the_phone_is_verified(): void
    {
        $user = $this->jeanne([
            'locale' => 'fr', 'email_verified_at' => null, 'phone' => self::PHONE, 'phone_country_id' => $this->switzerland->id, 'phone_verified_at' => now(),
        ]);
        $old = $user->email;
        $token = $this->token($user);

        $first = $this->withToken($token)->postJson('/api/v1/auth/me/email', ['email' => self::NEW_EMAIL])
            ->assertAccepted()
            ->assertJsonPath('channel', 'sms')
            ->assertJsonPath('destination', '+41 ••• 67')
            ->json('challenge');
        $this->assertDatabaseHas('verification_codes', ['challenge' => $first, 'purpose' => 'confirm_email_change']);
        Mail::assertNotSent(VerificationCodeMail::class);
        // Le formulaire et la page du code le disent : le numéro actuel, masqué (décision 2026-11-29-sous-titres-des-codes).
        $this->withToken($token)->getJson('/api/v1/forms/auth.profile.email')->assertOk()
            ->assertJsonPath('data.subtitle', 'Un code de confirmation sera envoyé par SMS au numéro actuel +41 ••• 67');
        $this->withToken($token)->getJson('/api/v1/forms/auth.code?challenge='.$first)->assertOk()
            ->assertJsonPath('data.subtitle', 'Saisir le code de confirmation envoyé par SMS au numéro actuel +41 ••• 67');

        $second = $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $first, 'code' => $this->smsCode(self::PHONE)])
            ->assertOk()
            ->assertJsonPath('channel', 'email')
            ->assertJsonPath('destination', self::MASKED_NEW_EMAIL)
            ->json('challenge');
        $this->assertSame($old, $user->fresh()->email);
        // Le second code part par e-mail à la nouvelle adresse, nommée en clair.
        Mail::assertSent(VerificationCodeMail::class, fn (VerificationCodeMail $mail): bool => $mail->hasTo(self::NEW_EMAIL));
        $this->withToken($token)->getJson('/api/v1/forms/auth.code?challenge='.$second)->assertOk()
            ->assertJsonPath('data.subtitle', 'Saisir le code de confirmation envoyé à la nouvelle adresse e-mail '.self::NEW_EMAIL);

        $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $second, 'code' => $this->emailCode(self::NEW_EMAIL)])
            ->assertOk()->assertJsonPath('data.email', self::NEW_EMAIL);
        $this->assertSame(self::NEW_EMAIL, $user->fresh()->email);
        // L'ancienne adresse, même non vérifiée, est prévenue.
        Mail::assertSent(EmailChangedMail::class, fn (EmailChangedMail $mail): bool => $mail->hasTo($old));
    }

    public function test_an_email_is_added_or_changed_directly_when_nothing_is_verified(): void
    {
        // Ni adresse ni numéro : rien à protéger, le code part tout de suite à la nouvelle adresse.
        $user = $this->jeanne(['email' => null, 'email_verified_at' => null, 'phone' => null]);
        $token = $this->token($user);

        $challenge = $this->withToken($token)->postJson('/api/v1/auth/me/email', ['email' => self::NEW_EMAIL])
            ->assertAccepted()
            ->assertJsonPath('channel', 'email')
            ->assertJsonPath('destination', self::MASKED_NEW_EMAIL)
            ->json('challenge');
        $this->assertDatabaseHas('verification_codes', ['challenge' => $challenge, 'purpose' => 'change_email']);
        $this->assertSame([], $this->sms->messages);

        $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode(self::NEW_EMAIL)])
            ->assertOk()->assertJsonPath('data.email', self::NEW_EMAIL);
        $this->assertSame(self::NEW_EMAIL, $user->fresh()->email);
        $this->assertNotNull($user->fresh()->email_verified_at);
        // Pas d'ancienne adresse : personne à prévenir.
        Mail::assertNotSent(EmailChangedMail::class);

        // Adresse et numéro non vérifiés : pas de preuve possible, le code part aussi à la nouvelle adresse.
        $unverified = $this->jeanne([
            'email' => 'ancienne@example.test', 'email_verified_at' => null,
            'phone' => self::PHONE, 'phone_country_id' => $this->switzerland->id, 'phone_verified_at' => null,
        ]);
        $this->app['auth']->forgetGuards();
        $this->withToken($this->token($unverified))->postJson('/api/v1/auth/me/email', ['email' => 'autre@example.test'])
            ->assertAccepted()
            ->assertJsonPath('channel', 'email')
            ->assertJsonPath('destination', 'a•••@example.test');
        $this->assertDatabaseHas('verification_codes', ['user_id' => $unverified->getKey(), 'purpose' => 'change_email', 'destination' => 'autre@example.test']);
        $this->assertSame([], $this->sms->messages);
    }

    public function test_the_current_unverified_email_sent_again_gets_the_code_that_verifies_it(): void
    {
        // Même avec un numéro vérifié : l'adresse actuelle, quelle que soit sa casse, reçoit directement son code.
        $user = $this->jeanne([
            'email' => 'jeanne@example.test', 'email_verified_at' => null,
            'phone' => self::PHONE, 'phone_country_id' => $this->switzerland->id, 'phone_verified_at' => now(),
        ]);
        $token = $this->token($user);

        $challenge = $this->withToken($token)->postJson('/api/v1/auth/me/email', ['email' => 'Jeanne@Example.test'])
            ->assertAccepted()
            ->assertJsonPath('channel', 'email')
            ->assertJsonPath('destination', 'j•••@example.test')
            ->json('challenge');
        $this->assertDatabaseHas('verification_codes', ['challenge' => $challenge, 'purpose' => 'verify_email']);
        $this->assertSame([], $this->sms->messages);

        $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode('jeanne@example.test')])
            ->assertOk()->assertJsonPath('data.email_verified', true);
        $this->assertSame('jeanne@example.test', $user->fresh()->email);
        Mail::assertNotSent(EmailChangedMail::class);
    }

    public function test_a_change_code_is_only_valid_for_its_own_account(): void
    {
        // Adresse non vérifiée, sans numéro : le code part tout de suite à la nouvelle adresse.
        $user = $this->jeanne(['email_verified_at' => null]);
        $other = User::factory()->create();
        $challenge = $this->withToken($this->token($user))->postJson('/api/v1/auth/me/email', ['email' => 'jeanne@new.example.com'])->json('challenge');
        $code = $this->emailCode('jeanne@new.example.com');

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->verify($challenge, $code)->assertUnprocessable()->assertJsonPath('errors.code.0', trans('auth::verification.errors.unknown', [], 'en'));

        $this->app['auth']->forgetGuards();
        $this->withToken($this->token($other))->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $code])->assertUnprocessable();

        $this->assertSame('jeanne@example.com', $user->fresh()->email);
    }

    public function test_a_value_taken_while_the_code_was_pending_is_refused_cleanly(): void
    {
        $user = $this->jeanne(['email_verified_at' => null]);
        $token = $this->token($user);
        $challenge = $this->withToken($token)->postJson('/api/v1/auth/me/email', ['email' => 'jeanne@new.example.com'])->json('challenge');
        User::factory()->create(['email' => 'jeanne@new.example.com']);

        $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->emailCode('jeanne@new.example.com')])
            ->assertUnprocessable()->assertJsonValidationErrors(['code']);
        $this->assertSame('jeanne@example.com', $user->fresh()->email);
    }

    public function test_an_email_taken_by_someone_else_is_refused(): void
    {
        $user = $this->jeanne();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->withToken($this->token($user))->postJson('/api/v1/auth/me/email', ['email' => 'taken@example.com'])
            ->assertUnprocessable()->assertJsonValidationErrors(['email']);
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/me/email', ['email' => 'x@example.com'])->assertUnauthorized();
    }

    public function test_adding_a_phone_needs_the_sms_code(): void
    {
        // Ni numéro ni e-mail vérifié : pas de code du titulaire d'abord (décision 2026-11-29-changement-numero-securise).
        $user = $this->jeanne(['email_verified_at' => null]);
        $token = $this->token($user);

        $challenge = $this->withToken($token)->postJson('/api/v1/auth/me/phone', ['phone' => '079 123 45 67', 'phone_country' => 'CH'])
            ->assertAccepted()->assertJsonPath('channel', 'sms')->json('challenge');
        // Enregistré tout de suite, non vérifié ; le code le vérifie (décision 2026-11-28-numero-enregistre-avant-le-code).
        $this->assertSame('+41791234567', $user->fresh()->phone);
        $this->assertNull($user->fresh()->phone_verified_at);

        $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->smsCode('+41791234567')])
            ->assertOk()
            ->assertJsonPath('data.phone', '+41791234567')
            ->assertJsonPath('data.phone_international', '+41 79 123 45 67')
            ->assertJsonPath('data.phone_country', 'CH');

        $user->refresh();
        $this->assertSame('+41791234567', $user->phone);
        $this->assertNotNull($user->phone_verified_at);
    }

    private const NEW_PHONE = '+41795556677';

    public function test_changing_a_verified_phone_needs_a_code_at_the_current_number_then_at_the_new_one(): void
    {
        $user = $this->jeanne(['locale' => 'fr', 'phone' => self::PHONE, 'phone_country_id' => $this->switzerland->id, 'phone_verified_at' => now()]);
        $token = $this->token($user);

        // D'abord prouver qu'on est le titulaire : le code part par SMS au numéro actuel vérifié (décision
        // 2026-11-29-changement-numero-securise) ; rien n'est enregistré.
        $first = $this->withToken($token)->postJson('/api/v1/auth/me/phone', ['phone' => '0795556677', 'phone_country' => 'CH'])
            ->assertAccepted()
            ->assertJsonPath('channel', 'sms')
            ->assertJsonPath('destination', '+41 ••• 67')
            ->json('challenge');
        $this->assertDatabaseHas('verification_codes', ['challenge' => $first, 'purpose' => 'confirm_phone_change']);
        $user->refresh();
        $this->assertSame(self::PHONE, $user->phone);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertSame([self::PHONE], array_column($this->sms->messages, 'to'));
        Mail::assertNotSent(VerificationCodeMail::class);
        // La page du code le dit : le numéro actuel, masqué (décision 2026-11-29-sous-titres-des-codes).
        $this->withToken($token)->getJson('/api/v1/forms/auth.code?challenge='.$first)->assertOk()
            ->assertJsonPath('data.subtitle', 'Saisir le code de confirmation envoyé par SMS au numéro actuel +41 ••• 67');

        // Le code du titulaire validé : le nouveau numéro est enregistré, non vérifié, et un nouveau défi part vers lui ;
        // l'ancien est clos.
        $second = $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $first, 'code' => $this->smsCode(self::PHONE)])
            ->assertOk()
            ->assertJsonPath('channel', 'sms')
            ->assertJsonPath('destination', '+41 ••• 77')
            ->assertJsonMissingPath('data')
            ->json('challenge');
        $this->assertNotSame($first, $second);
        $this->assertDatabaseMissing('verification_codes', ['challenge' => $first]);
        $this->assertDatabaseHas('verification_codes', ['challenge' => $second, 'purpose' => 'verify_phone']);
        $user->refresh();
        $this->assertSame(self::NEW_PHONE, $user->phone);
        $this->assertNull($user->phone_verified_at);
        // Le second code : le nouveau numéro, en clair (décision 2026-11-29-sous-titres-des-codes).
        $this->withToken($token)->getJson('/api/v1/forms/auth.code?challenge='.$second)->assertOk()
            ->assertJsonPath('data.subtitle', 'Saisir le code de confirmation envoyé par SMS au nouveau numéro '.PhoneNumbers::international(self::NEW_PHONE));

        // Le code du nouveau numéro le vérifie.
        $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $second, 'code' => $this->smsCode(self::NEW_PHONE)])
            ->assertOk()->assertJsonPath('data.phone', self::NEW_PHONE);
        $user->refresh();
        $this->assertSame(self::NEW_PHONE, $user->phone);
        $this->assertNotNull($user->phone_verified_at);
    }

    public function test_changing_an_unverified_phone_needs_a_code_by_email_when_the_email_is_verified(): void
    {
        $user = $this->jeanne(['locale' => 'fr', 'phone' => self::PHONE, 'phone_country_id' => $this->switzerland->id, 'phone_verified_at' => null]);
        $token = $this->token($user);

        $first = $this->withToken($token)->postJson('/api/v1/auth/me/phone', ['phone' => '0795556677', 'phone_country' => 'CH'])
            ->assertAccepted()
            ->assertJsonPath('channel', 'email')
            ->assertJsonPath('destination', Masks::email($user->email))
            ->json('challenge');
        $this->assertDatabaseHas('verification_codes', ['challenge' => $first, 'purpose' => 'confirm_phone_change']);
        $this->assertSame(self::PHONE, $user->fresh()->phone);
        $this->assertSame([], $this->sms->messages);
        // Le formulaire et la page du code le disent : l'adresse actuelle, masquée (décision 2026-11-29-sous-titres-des-codes).
        $this->withToken($token)->getJson('/api/v1/forms/auth.profile.phone')->assertOk()
            ->assertJsonPath('data.subtitle', "Un code de confirmation sera envoyé à l'adresse e-mail actuelle ".Masks::email($user->email));
        $this->withToken($token)->getJson('/api/v1/forms/auth.code?challenge='.$first)->assertOk()
            ->assertJsonPath('data.subtitle', "Saisir le code de confirmation envoyé à l'adresse e-mail actuelle ".Masks::email($user->email));

        $second = $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $first, 'code' => $this->emailCode($user->email)])
            ->assertOk()
            ->assertJsonPath('channel', 'sms')
            ->assertJsonPath('destination', '+41 ••• 77')
            ->json('challenge');
        $this->assertSame(self::NEW_PHONE, $user->fresh()->phone);
        $this->assertNull($user->fresh()->phone_verified_at);
        // Le second code part par SMS au nouveau numéro, nommé en clair.
        $this->assertSame([self::NEW_PHONE], array_column($this->sms->messages, 'to'));
        $this->withToken($token)->getJson('/api/v1/forms/auth.code?challenge='.$second)->assertOk()
            ->assertJsonPath('data.subtitle', 'Saisir le code de confirmation envoyé par SMS au nouveau numéro '.PhoneNumbers::international(self::NEW_PHONE));

        $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $second, 'code' => $this->smsCode(self::NEW_PHONE)])->assertOk();
        $this->assertNotNull($user->fresh()->phone_verified_at);
    }

    public function test_a_phone_is_changed_directly_when_nothing_is_verified(): void
    {
        $user = $this->jeanne(['email_verified_at' => null, 'phone' => self::PHONE, 'phone_country_id' => $this->switzerland->id, 'phone_verified_at' => null]);

        // Rien à protéger : enregistré tout de suite, non vérifié, et le code part au nouveau numéro.
        $challenge = $this->withToken($this->token($user))->postJson('/api/v1/auth/me/phone', ['phone' => '0795556677', 'phone_country' => 'CH'])
            ->assertAccepted()
            ->assertJsonPath('channel', 'sms')
            ->assertJsonPath('destination', '+41 ••• 77')
            ->json('challenge');
        $this->assertDatabaseHas('verification_codes', ['challenge' => $challenge, 'purpose' => 'verify_phone']);
        $this->assertSame(self::NEW_PHONE, $user->fresh()->phone);
        $this->assertNull($user->fresh()->phone_verified_at);
        $this->assertSame([self::NEW_PHONE], array_column($this->sms->messages, 'to'));
        Mail::assertNotSent(VerificationCodeMail::class);
    }

    public function test_the_current_unverified_phone_sent_again_gets_the_code_that_verifies_it(): void
    {
        // Même avec l'e-mail vérifié : son propre numéro reçoit directement son code.
        $user = $this->jeanne(['phone' => self::PHONE, 'phone_country_id' => $this->switzerland->id, 'phone_verified_at' => null]);
        $token = $this->token($user);

        $challenge = $this->withToken($token)->postJson('/api/v1/auth/me/phone', ['phone' => '0791234567', 'phone_country' => 'CH'])
            ->assertAccepted()
            ->assertJsonPath('channel', 'sms')
            ->assertJsonPath('destination', '+41 ••• 67')
            ->json('challenge');
        $this->assertDatabaseHas('verification_codes', ['challenge' => $challenge, 'purpose' => 'verify_phone']);
        Mail::assertNotSent(VerificationCodeMail::class);

        $this->withToken($token)->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->smsCode(self::PHONE)])
            ->assertOk()->assertJsonPath('data.phone_verified', true);
        $this->assertSame(self::PHONE, $user->fresh()->phone);
    }

    public function test_an_invalid_or_taken_phone_is_refused(): void
    {
        $user = $this->jeanne();
        User::factory()->create(['phone_verified_at' => now(), 'phone' => '+41791234567']);
        $token = $this->token($user);

        $this->withToken($token)->postJson('/api/v1/auth/me/phone', ['phone' => '123', 'phone_country' => 'CH'])
            ->assertUnprocessable()->assertJsonValidationErrors(['phone']);
        $this->withToken($token)->postJson('/api/v1/auth/me/phone', ['phone' => '079 123 45 67', 'phone_country' => 'CH'])
            ->assertUnprocessable()->assertJsonValidationErrors(['phone']);
        $this->assertSame([], $this->sms->messages);
    }

    // Formulaires

    public function test_register_and_code_forms_are_public(): void
    {
        $this->getJson('/api/v1/forms/auth.register')->assertOk()
            ->assertJsonPath('data.fields.0.name', 'first_name');
        $this->getJson('/api/v1/forms/auth.code')->assertOk()
            ->assertJsonPath('data.fields.0.type', 'code');
    }

    public function test_change_forms_have_a_page_title_and_the_email_form_the_masked_address(): void
    {
        $user = $this->jeanne(['phone' => '+41791234567', 'phone_country_id' => $this->switzerland->id, 'locale' => 'fr', 'email_verified_at' => now()]);
        $token = $this->token($user);

        // Sans titre, plus de champ en lecture seule (décision 2026-11-28-formulaires-profil-simplifies) ; le titre de
        // page ; en sous-titre, l'e-mail qui partira aussi vers l'adresse actuelle, masquée (décision
        // 2026-11-29-email-sous-titre-ancienne-adresse) ; le numéro non vérifié, pas de sous-titre mais une note (décision
        // 2026-11-29-notes-non-verifie).
        $this->withToken($token)->getJson('/api/v1/forms/auth.profile.email')->assertOk()
            ->assertJsonPath('data.title', null)
            ->assertJsonPath('data.navigation_title', 'Adresse e-mail')
            ->assertJsonPath('data.subtitle', "Un code de confirmation sera envoyé à l'adresse e-mail actuelle ".Masks::email($user->email))
            ->assertJsonPath('data.fields.*.name', ['email']);

        $this->withToken($token)->getJson('/api/v1/forms/auth.profile.phone')->assertOk()
            ->assertJsonPath('data.title', null)
            ->assertJsonPath('data.navigation_title', 'Numéro de téléphone')
            // Numéro non vérifié, e-mail vérifié : le premier code partirait à l'e-mail (décision
            // 2026-11-29-sous-titres-des-codes).
            ->assertJsonPath('data.subtitle', "Un code de confirmation sera envoyé à l'adresse e-mail actuelle ".Masks::email($user->email))
            ->assertJsonPath('data.notice', "Ce numéro n'est pas encore vérifié.")
            ->assertJsonPath('data.fields.*.name', ['phone']);
    }
}
