<?php

namespace Modules\Auth\Tests\Feature;

use Livewire\Livewire;
use LogicException;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Filament\Resources\UserResource;
use Modules\Auth\Filament\Resources\UserResource\Pages\CreateUser;
use Modules\Auth\Models\User;
use Modules\Auth\Support\AuthChannels;
use Modules\Auth\Tests\Concerns\CapturesVerificationCodes;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Location\Models\Country;

/**
 * Canaux de compte réglés par la configuration (`AUTH_CHANNEL_EMAIL`,
 * `AUTH_CHANNEL_PHONE`) : tout ce qui touche à l'e-mail ou au téléphone suit ce
 * réglage (décision 2026-11-20-canaux-email-telephone).
 */
class AuthChannelsTest extends AuthFilamentTestCase
{
    use CapturesVerificationCodes;

    private const PASSWORD = 'secret-password';

    protected function setUp(): void
    {
        parent::setUp();
        $this->captureVerificationCodes();
        Country::factory()->create(['code' => 'CH', 'dial_code' => '+41']);
    }

    private function channels(bool $email, bool $phone): void
    {
        config(['auth.channels' => ['email' => $email, 'phone' => $phone]]);
    }

    private function form(string $name): array
    {
        return $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/'.$name)->assertOk()->json('data');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function fieldsOf(array $form): array
    {
        return collect($form['fields'])->keyBy('name')->all();
    }

    public function test_both_channels_keep_today_behaviour(): void
    {
        // L'inscription demande l'autre moyen de contact que celui prouvé par le code (décision 2026-11-28-connexion-panneau).
        $this->assertSame(['first_name', 'last_name', 'phone', 'accept_terms'], array_keys($this->fieldsOf($this->form('auth.register?channel=email'))));
        $this->assertSame(['first_name', 'last_name', 'email', 'accept_terms'], array_keys($this->fieldsOf($this->form('auth.register?channel=phone'))));
        $this->assertSame([], $this->form('auth.register')['steps']);

        $login = $this->fieldsOf($this->form('auth.login'));
        // Sélecteur « E-mail | Téléphone », puis le champ choisi, puis le mot de passe (décision
        // 2026-11-30-connexion-et-inscription-separees).
        $this->assertSame(['channel', 'email', 'phone', 'password'], array_keys($login));
        $this->assertSame('segmented', $login['channel']['type']);
        $this->assertSame(['field' => 'channel', 'value' => 'email', 'values' => ['email']], $login['email']['visible_when']);
        $this->assertSame(['field' => 'channel', 'value' => 'phone', 'values' => ['phone']], $login['phone']['visible_when']);

        $this->getJson('/api/v1/app')->assertJsonPath('data.channels', ['email' => true, 'phone' => true]);
    }

    public function test_email_only(): void
    {
        $this->channels(email: true, phone: false);

        // Pas de téléphone à proposer à l'inscription.
        $this->assertSame(['first_name', 'last_name', 'accept_terms'], array_keys($this->fieldsOf($this->form('auth.register?channel=email'))));

        $login = $this->fieldsOf($this->form('auth.login'));
        $this->assertSame(['email', 'password'], array_keys($login));
        $this->assertSame('email', $login['email']['type']);
        $this->assertNull($login['email']['visible_when']);
        $this->assertSame(['email'], array_keys($this->fieldsOf($this->form('auth.password.forgot'))));
        $this->assertStringNotContainsString('téléphone', $this->form('auth.password.forgot')['subtitle']);

        $this->getJson('/api/v1/app')->assertJsonPath('data.channels', ['email' => true, 'phone' => false]);
    }

    public function test_phone_only(): void
    {
        $this->channels(email: false, phone: true);

        // Pas d'e-mail à proposer à l'inscription.
        $this->assertSame(['first_name', 'last_name', 'accept_terms'], array_keys($this->fieldsOf($this->form('auth.register?channel=phone'))));

        // Le pays et le numéro, sur une ligne (champ téléphone), sans aide sur le format.
        $login = $this->fieldsOf($this->form('auth.login'));
        $this->assertSame(['phone', 'password'], array_keys($login));
        $this->assertSame('phone', $login['phone']['type']);
        $this->assertContains('CH', array_column($login['phone']['options'], 'value'));
        $this->assertSame(['phone'], array_keys($this->fieldsOf($this->form('auth.password.forgot'))));
    }

    public function test_phone_only_signs_in_with_the_country_and_the_national_number(): void
    {
        $this->channels(email: false, phone: true);
        User::factory()->create([
            'email' => null, 'phone' => '+41791234567', 'phone_verified_at' => now(),
            'phone_country_id' => Country::query()->where('code', 'CH')->value('id'), 'password' => self::PASSWORD,
        ]);

        $this->postJson('/api/v1/auth/login', ['phone' => '079 123 45 67', 'phone_country' => 'CH', 'password' => self::PASSWORD])
            ->assertAccepted()
            ->assertJsonPath('channel', 'sms');
        $this->postJson('/api/v1/auth/password/code', ['phone' => '079 123 45 67', 'phone_country' => 'CH'])
            ->assertAccepted()
            ->assertJsonPath('channel', 'sms');

        // Sans pays, le champ téléphone est incomplet.
        $this->postJson('/api/v1/auth/login', ['phone' => '079 123 45 67', 'password' => self::PASSWORD])
            ->assertUnprocessable()->assertJsonValidationErrors('phone_country');
    }

    public function test_email_only_refuses_an_identifier_that_is_not_an_email(): void
    {
        $this->channels(email: true, phone: false);

        $this->postJson('/api/v1/auth/login', ['email' => '+41 79 123 45 67'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_a_disabled_channel_cannot_be_added_or_changed(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->channels(email: true, phone: false);
        $this->withToken($token)->getJson('/api/v1/forms/auth.profile.phone')->assertForbidden();
        $this->withToken($token)->postJson('/api/v1/auth/me/phone', ['phone' => '079 123 45 67', 'phone_country' => 'CH'])->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/forms/auth.profile.email')->assertOk();

        $this->channels(email: false, phone: true);
        $this->withToken($token)->getJson('/api/v1/forms/auth.profile.email')->assertForbidden();
        $this->withToken($token)->postJson('/api/v1/auth/me/email', ['email' => 'new@example.com'])->assertForbidden();
    }

    public function test_an_existing_account_keeps_its_data_when_a_channel_is_disabled(): void
    {
        // Le compte n'est ni bloqué ni modifié : réactiver le canal suffit à ce qu'il
        // se connecte de nouveau avec son numéro.
        $this->channels(email: true, phone: true);
        User::factory()->create([
            'email' => null, 'phone' => '+41791234567', 'phone_verified_at' => now(),
            'phone_country_id' => Country::query()->where('code', 'CH')->value('id'), 'password' => self::PASSWORD,
        ]);

        $this->postJson('/api/v1/auth/login', ['channel' => 'phone', 'phone' => '079 123 45 67', 'phone_country' => 'CH', 'password' => self::PASSWORD])
            ->assertAccepted()
            ->assertJsonPath('channel', 'sms');
    }

    public function test_at_least_one_channel_is_required(): void
    {
        $this->channels(email: false, phone: false);

        $this->expectException(LogicException::class);
        AuthChannels::enabled();
    }

    public function test_the_back_office_user_form_follows_the_channels(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_USERS, PermissionEnum::CREATE_USERS);
        $this->channels(email: true, phone: false);

        Livewire::test(CreateUser::class)
            ->assertFormFieldVisible('email')
            ->assertFormFieldHidden('phone')
            ->fillForm(['name' => 'marie', 'first_name' => 'Marie', 'last_name' => 'Curie', 'email' => '', 'password' => 'Secret-password-1'])
            ->call('create')
            ->assertHasFormErrors(['email' => 'required']);
    }

    public function test_the_back_office_global_search_follows_the_channels(): void
    {
        $this->assertSame(['name', 'first_name', 'last_name', 'email', 'phone'], UserResource::getGloballySearchableAttributes());

        $this->channels(email: false, phone: true);
        $this->assertSame(['name', 'first_name', 'last_name', 'phone'], UserResource::getGloballySearchableAttributes());

        $this->channels(email: true, phone: false);
        $this->assertSame(['name', 'first_name', 'last_name', 'email'], UserResource::getGloballySearchableAttributes());
    }

    public function test_a_single_active_country_is_chosen_and_locked_everywhere(): void
    {
        // Seul pays actif : la Suisse (créée dans setUp). L'inscription reprend le pays
        // choisi à la connexion (champ caché).
        $phone = $this->fieldsOf($this->form('auth.login'))['phone'];
        $this->assertTrue($phone['locked']);
        $this->assertSame(['country' => 'CH', 'number' => null], $phone['default']);

        $user = User::factory()->create(['country_id' => null]);
        // Le pays de la résidence (décision 2026-12-07-pays-region-de-la-residence).
        $residence = $this->fieldsOf($this->withToken($user->createToken('t')->plainTextToken)->getJson('/api/v1/forms/auth.profile.residence')->json('data'));
        $this->assertTrue($residence['country_id']['locked']);
        $this->assertSame((string) Country::query()->value('id'), $residence['country_id']['default']);
        $this->assertFalse($residence['region']['locked']);

        // Un second pays actif : plus rien n'est verrouillé.
        Country::factory()->create(['code' => 'FR', 'dial_code' => '+33']);
        $this->assertFalse($this->fieldsOf($this->form('auth.login'))['phone']['locked']);
    }

    public function test_the_back_office_locks_a_single_active_country_and_saves_it(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_USERS, PermissionEnum::CREATE_USERS);
        $switzerland = Country::query()->where('code', 'CH')->value('id');

        // Verrouillée sans être désactivée (décision 2026-11-19-pays-obligatoire-visible) : pré-remplie avec le seul pays
        // actif. Le pays du compte peut être n'importe lequel (décision 2026-11-30-pays-du-compte-tous-les-pays).
        // Plus de pays du compte : celui de la résidence (décision 2026-12-07-pays-region-de-la-residence).
        Livewire::test(CreateUser::class)
            ->assertFormFieldEnabled('phone_country_id');

        Livewire::test(CreateUser::class)
            ->assertSchemaStateSet(['phone_country_id' => $switzerland])
            ->fillForm(['name' => 'marie', 'first_name' => 'Marie', 'last_name' => 'Curie', 'email' => 'marie@example.com', 'phone' => '079 123 45 67', 'password' => 'Secret-password-1'])
            ->call('create')
            ->assertHasNoFormErrors();

        $marie = User::query()->where('name', 'marie')->sole();
        $this->assertSame($switzerland, $marie->phone_country_id);
        $this->assertSame('+41791234567', $marie->phone);
    }

    public function test_the_create_user_command_follows_the_channels(): void
    {
        $this->channels(email: true, phone: false);

        $this->artisan('auth:create-user', [
            '--name' => 'marie', '--first-name' => 'Marie', '--last-name' => 'Curie',
            '--phone' => '079 123 45 67', '--phone-country' => 'CH', '--password' => 'secret', '--locale' => 'fr',
        ])->assertFailed();

        $this->assertFalse(User::query()->where('name', 'marie')->exists());
    }
}
