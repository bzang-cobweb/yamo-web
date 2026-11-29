<?php

namespace Modules\Auth\Tests\Feature\Api;

use Bza\Form\Models\FormUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Auth\Models\User;
use Modules\Auth\Support\Masks;
use Modules\Auth\Tests\Concerns\CapturesVerificationCodes;
use Modules\Location\Models\Country;
use Tests\Concerns\MakesFormUploads;
use Tests\TestCase;

/**
 * Les pages du profil (contrat `specs/2026-11-28-profil-pages.md`, décisions 2026-11-28-profil-pages et
 * 2026-11-28-numero-enregistre-avant-le-code) : titres de page, numéro enregistré avant le code, pays de la résidence
 * et de la pièce d'identité parmi tous les pays.
 */
class ProfilePagesApiTest extends TestCase
{
    use CapturesVerificationCodes, MakesFormUploads, RefreshDatabase;

    private const PRIMARY = '+41791112233';

    private const NEW = '+41795556677';

    private Country $switzerland;

    /** Un pays inactif : pas ouvert sur l'application. */
    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();
        $this->captureVerificationCodes();
        Storage::fake(FormUpload::DISK);
        config(['auth.phone.inactive_days' => 180]);
        $this->switzerland = Country::factory()->create(['code' => 'CH', 'dial_code' => '+41', 'name' => ['fr' => 'Suisse', 'en' => 'Switzerland'], 'native_name' => 'Schweiz', 'currency' => 'CHF']);
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'dial_code' => '+237', 'name' => ['fr' => 'Cameroun', 'en' => 'Cameroon'], 'native_name' => 'Cameroun', 'currency' => 'XAF', 'active' => false]);
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeader('Accept-Language', 'fr');
    }

    private function member(array $attributes = []): User
    {
        return User::factory()->create([
            'locale' => 'fr', 'phone' => self::PRIMARY, 'phone_country_id' => $this->switzerland->getKey(),
            'phone_verified_at' => now(), 'last_seen_at' => now(), ...$attributes,
        ]);
    }

    /**
     * @return array{phone: string, phone_country: string}
     */
    private function newNumber(): array
    {
        return ['phone' => '079 555 66 77', 'phone_country' => 'CH'];
    }

    private function verify(User $user, string $challenge): void
    {
        $this->asUser($user)->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $this->smsCode(self::NEW)])
            ->assertOk()->assertJsonPath('data.id', $user->getKey());
    }

    /**
     * Le code du titulaire, parti au numéro actuel vérifié (décision 2026-11-29-changement-numero-securise) : validé,
     * il rend le défi du nouveau numéro.
     */
    private function proveHolder(User $user, string $first): string
    {
        return $this->asUser($user)->postJson('/api/v1/auth/codes/verify', ['challenge' => $first, 'code' => $this->smsCode(self::PRIMARY)])
            ->assertOk()
            ->assertJsonPath('channel', 'sms')
            ->assertJsonPath('destination', '+41 ••• 77')
            ->json('challenge');
    }

    // Titres de page

    public function test_profile_forms_serve_their_page_title(): void
    {
        $user = $this->member();
        $titles = [
            'auth.profile.email' => 'Adresse e-mail',
            'auth.profile.phone' => 'Numéro de téléphone',
            'auth.profile.password' => 'Mot de passe',
            'auth.identity' => __('auth::mobile.profile.identity', [], 'fr'),
            'auth.profile.delete-account' => 'Supprimer mon compte',
        ];

        foreach ($titles as $form => $title) {
            $this->asUser($user)->getJson('/api/v1/forms/'.$form)->assertOk()->assertJsonPath('data.navigation_title', $title);
        }
    }

    // Numéro enregistré avant le code

    public function test_a_new_primary_number_is_saved_unverified_before_the_code_which_verifies_it(): void
    {
        $user = $this->member();
        // Un autre compte le porte comme numéro supplémentaire non vérifié : il le garde jusqu'à la preuve.
        $other = $this->member(['phone' => null]);
        $other->phones()->create(['phone' => self::NEW, 'phone_country_id' => $this->switzerland->getKey(), 'verified_at' => null]);

        // D'abord le code du titulaire, au numéro actuel vérifié : rien n'est encore enregistré.
        $first = $this->asUser($user)->postJson('/api/v1/auth/me/phone', $this->newNumber())
            ->assertAccepted()
            ->assertJsonPath('channel', 'sms')
            ->assertJsonPath('destination', '+41 ••• 33')
            ->json('challenge');
        $this->assertDatabaseHas('verification_codes', ['challenge' => $first, 'purpose' => 'confirm_phone_change']);
        $this->assertSame(self::PRIMARY, $user->refresh()->phone);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertSame([self::PRIMARY], array_column($this->sms->messages, 'to'));

        $challenge = $this->proveHolder($user, $first);
        $this->assertDatabaseMissing('verification_codes', ['challenge' => $first]);
        $this->assertDatabaseHas('verification_codes', ['challenge' => $challenge, 'purpose' => 'verify_phone']);

        $user->refresh();
        $this->assertSame(self::NEW, $user->phone);
        $this->assertNull($user->phone_verified_at);
        // L'ancien principal est perdu.
        $this->assertSame(0, $user->phones()->count());
        $this->assertSame(1, $other->phones()->count());
        // Le formulaire du numéro le note non vérifié, sans le préremplir (décision 2026-11-29-notes-non-verifie) ; le
        // premier code d'un prochain changement partirait à l'e-mail vérifié (décision 2026-11-29-sous-titres-des-codes).
        $this->asUser($user)->getJson('/api/v1/forms/auth.profile.phone')->assertOk()
            ->assertJsonPath('data.subtitle', $user->email_verified_at === null ? null : "Un code de confirmation sera envoyé à l'adresse e-mail actuelle ".Masks::email($user->email))
            ->assertJsonPath('data.notice', "Ce numéro n'est pas encore vérifié.")
            ->assertJsonPath('data.fields.0.default.number', null);

        $this->verify($user, $challenge);

        $this->assertNotNull($user->refresh()->phone_verified_at);
        $this->assertSame(self::NEW, $user->phone);
        $this->assertSame(0, $other->phones()->count());
        // Vérifié : masqué en sous-titre, sans note.
        $this->asUser($user)->getJson('/api/v1/forms/auth.profile.phone')->assertOk()
            ->assertJsonPath('data.subtitle', 'Un code de confirmation sera envoyé par SMS au numéro actuel +41 ••• 77')
            ->assertJsonPath('data.notice', null);
    }

    public function test_a_number_another_account_holds_unverified_as_primary_is_saved_only_once_proven(): void
    {
        $user = $this->member();
        $holder = $this->member(['phone' => self::NEW, 'phone_verified_at' => null]);

        $first = $this->asUser($user)->postJson('/api/v1/auth/me/phone', $this->newNumber())->assertAccepted()->json('challenge');
        $challenge = $this->proveHolder($user, $first);
        $this->assertDatabaseHas('verification_codes', ['challenge' => $challenge, 'purpose' => 'change_phone']);

        // L'index unique de `users.phone` : rien ne change avant le code.
        $this->assertSame(self::PRIMARY, $user->refresh()->phone);
        $this->assertSame(self::NEW, $holder->refresh()->phone);

        $this->verify($user, $challenge);

        $this->assertSame(self::NEW, $user->refresh()->phone);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertNull($holder->refresh()->phone);
    }

    public function test_a_number_another_account_holds_verified_is_still_refused(): void
    {
        $user = $this->member();

        // Comme numéro principal vérifié.
        $holder = $this->member(['phone' => self::NEW]);
        $this->asUser($user)->postJson('/api/v1/auth/me/phone', $this->newNumber())->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->asUser($user)->postJson('/api/v1/auth/me/phones', $this->newNumber())->assertUnprocessable()->assertJsonValidationErrors('phone');

        // Comme numéro supplémentaire vérifié.
        $holder->forceFill(['phone' => null])->save();
        $holder->phones()->create(['phone' => self::NEW, 'phone_country_id' => $this->switzerland->getKey(), 'verified_at' => now()]);
        $this->asUser($user)->postJson('/api/v1/auth/me/phone', $this->newNumber())->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->asUser($user)->postJson('/api/v1/auth/me/phones', $this->newNumber())->assertUnprocessable()->assertJsonValidationErrors('phone');

        $this->assertSame(self::PRIMARY, $user->refresh()->phone);
        $this->assertSame(0, $user->phones()->count());
        $this->assertSame([], $this->sms->messages);
    }

    public function test_sending_the_current_number_again_keeps_it_and_its_state(): void
    {
        $user = $this->member(['phone' => self::NEW, 'phone_verified_at' => null]);

        $challenge = $this->asUser($user)->postJson('/api/v1/auth/me/phone', $this->newNumber())->assertAccepted()->json('challenge');
        $this->assertSame(self::NEW, $user->refresh()->phone);

        $this->verify($user, $challenge);
        $this->assertNotNull($user->refresh()->phone_verified_at);
    }

    public function test_an_extra_number_held_unverified_elsewhere_is_added_unverified_and_taken_once_proven(): void
    {
        $user = $this->member();
        $holder = $this->member(['phone' => self::NEW, 'phone_verified_at' => null]);

        $challenge = $this->asUser($user)->postJson('/api/v1/auth/me/phones', $this->newNumber())->assertAccepted()->json('challenge');

        $extra = $user->phones()->sole();
        $this->assertSame(self::NEW, $extra->phone);
        $this->assertNull($extra->verified_at);
        $this->assertSame(self::NEW, $holder->refresh()->phone);

        $this->verify($user, $challenge);

        $this->assertNotNull($extra->refresh()->verified_at);
        $this->assertNull($holder->refresh()->phone);
    }

    // Résidence et pièce d'identité : tous les pays

    public function test_the_residence_offers_every_country_and_never_changes_the_account_country(): void
    {
        $user = $this->member(['country_id' => $this->switzerland->getKey()]);
        $region = $this->regionOf($this->cameroon);

        $fields = collect($this->asUser($user)->getJson('/api/v1/forms/auth.profile.residence')->assertOk()->json('data.fields'))->keyBy('name');
        $this->assertContains((string) $this->cameroon->getKey(), array_column($fields['country_id']['options'], 'value'));
        $this->assertContains((string) $region, array_column($fields['region']['options'], 'value'));

        $this->asUser($user)->putJson('/api/v1/auth/me/residence', [
            'country_id' => (string) $this->cameroon->getKey(), 'street' => 'Rue 1', 'zip' => '', 'region' => (string) $region,
            'city' => 'Douala', 'indication' => '',
        ])->assertNoContent();

        $this->assertSame($region, $user->residence()->sole()->address->region_id);
        $this->assertSame($this->switzerland->getKey(), $user->refresh()->country_id);
    }

    public function test_the_identity_offers_every_country_in_a_select_without_note_and_keeps_the_account_country(): void
    {
        $user = $this->member(['country_id' => $this->switzerland->getKey()]);

        $fields = $this->asUser($user)->getJson('/api/v1/forms/auth.identity')->assertOk()->json('data.fields');
        $this->assertContains((string) $this->cameroon->getKey(), array_column($fields[0]['options'], 'value'));
        $this->assertNull($fields[0]['notice'] ?? null);
        $this->assertSame('select', $fields[1]['type']);

        $this->asUser($user)->postJson('/api/v1/auth/me/identity', [
            'identity_country_id' => (string) $this->cameroon->getKey(),
            'identity_document_type' => 'passport',
            'documents' => [$this->pendingUpload($user, 'documents', 'auth.identity')],
            'identity_consent' => true,
        ])->assertNoContent();

        $user->refresh();
        $this->assertSame($this->cameroon->getKey(), $user->identity_country_id);
        $this->assertSame($this->switzerland->getKey(), $user->country_id);
    }
}
