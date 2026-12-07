<?php

namespace Modules\Auth\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Modules\Auth\Mail\PersonalDataMail;
use Modules\Auth\Mail\VerificationCodeMail;
use Modules\Auth\Models\User;
use Modules\Auth\Support\Masks;
use Tests\TestCase;

/**
 * « Confidentialité » : visibilité du profil, lieu sous ses avis, demander ses données (décision
 * 2026-11-27-confidentialite).
 */
class PrivacyApiTest extends TestCase
{
    use RefreshDatabase;

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeader('Accept-Language', 'fr');
    }

    public function test_the_visibility_form_offers_five_exclusive_choices_anyone_by_default(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);

        $field = $this->asUser($user)->getJson('/api/v1/forms/auth.profile.privacy.visibility')->assertOk()
            ->assertJsonPath('data.title', 'Visibilité')
            ->assertJsonPath('data.submit.endpoint', '/v1/auth/me/privacy/visibility')
            ->json('data.fields.0');

        $this->assertSame('radio', $field['type']);
        $this->assertSame('profile_visibility', $field['name']);
        $this->assertSame('anyone', $field['default']);
        // « Les membres identifiés » (décision 2026-11-29-identifies-et-photo-de-profil).
        $this->assertSame(['anyone', 'identified', 'connections'], array_column($field['options'], 'value'));
        $this->assertSame('Tout le monde sur '.config('app.name'), $field['options'][0]['label']);
    }

    public function test_showing_the_profile_photo_is_on_by_default_and_saved(): void
    {
        // Décision 2026-11-29-identifies-et-photo-de-profil.
        $user = User::factory()->create(['locale' => 'fr']);
        $photo = fn (): array => collect($this->asUser($user)->getJson('/api/v1/forms/auth.profile.privacy.visibility')->json('data.fields'))->firstWhere('name', 'show_photo');

        $this->assertSame(['switch', 'Afficher ma photo de profil', true], [$photo()['type'], $photo()['label'], $photo()['default']]);
        $this->asUser($user)->patchJson('/api/v1/auth/me/privacy/visibility', ['profile_visibility' => 'anyone', 'show_photo' => false])->assertOk();
        $this->assertFalse($user->fresh()->privacySettings()['show_photo']);
        // Sa description : oui par défaut, enregistrée comme la photo (décision 2026-12-07-afficher-ma-description).
        $this->assertTrue($user->fresh()->privacySettings()['show_description']);
        $this->asUser($user)->patchJson('/api/v1/auth/me/privacy/visibility', ['profile_visibility' => 'anyone', 'show_description' => false])->assertOk();
        $this->assertFalse($user->fresh()->privacySettings()['show_description']);
        // Ses biens : oui par défaut (décision 2026-12-07-afficher-mes-biens).
        $this->assertTrue($user->fresh()->privacySettings()['show_offers']);
        $this->asUser($user)->patchJson('/api/v1/auth/me/privacy/visibility', ['profile_visibility' => 'anyone', 'show_offers' => false])->assertOk();
        $this->assertFalse($user->fresh()->privacySettings()['show_offers']);
        $this->assertSame('Afficher ma description', collect($this->asUser($user)->getJson('/api/v1/forms/auth.profile.privacy.visibility')->json('data.fields'))->firstWhere('name', 'show_description')['label']);
        $this->assertFalse($photo()['default']);
    }

    public function test_the_visibility_is_saved_and_shown_again(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);

        $this->asUser($user)->patchJson('/api/v1/auth/me/privacy/visibility', ['profile_visibility' => 'connections'])->assertOk();
        $this->assertSame('connections', $user->fresh()->privacySettings()['profile_visibility']);
        $this->asUser($user)->getJson('/api/v1/forms/auth.profile.privacy.visibility')->assertJsonPath('data.fields.0.default', 'connections');

        $this->asUser($user)->patchJson('/api/v1/auth/me/privacy/visibility', ['profile_visibility' => 'nobody'])
            ->assertUnprocessable()->assertJsonValidationErrors('profile_visibility');
        // Plus de choix « propriétaires » (décision 2026-12-07-visibilite-du-profil).
        $this->asUser($user)->patchJson('/api/v1/auth/me/privacy/visibility', ['profile_visibility' => 'owners'])
            ->assertUnprocessable()->assertJsonValidationErrors('profile_visibility');
        // Le lieu sous les avis ne bouge pas.
        $this->assertFalse($user->fresh()->privacySettings()['review_location']);
    }

    public function test_the_review_location_is_a_switch_off_by_default_in_the_profile_visibility(): void
    {
        // Venu de l'ancienne page « Avis », qui n'existe plus (décision 2026-11-30-avis-dans-visibilite).
        $user = User::factory()->create(['locale' => 'fr']);

        $field = collect($this->asUser($user)->getJson('/api/v1/forms/auth.profile.privacy.visibility')->assertOk()->json('data.fields'))
            ->firstWhere('name', 'review_location');
        $this->assertSame(['switch', 'Afficher mon pays, ma région et ma ville', false], [$field['type'], $field['label'], $field['default']]);

        $this->asUser($user)->patchJson('/api/v1/auth/me/privacy/visibility', ['profile_visibility' => 'anyone', 'review_location' => true])->assertOk();
        $this->assertTrue($user->fresh()->privacySettings()['review_location']);
        $this->asUser($user)->patchJson('/api/v1/auth/me/privacy/visibility', ['profile_visibility' => 'anyone', 'review_location' => false])->assertOk();
        $this->assertFalse($user->fresh()->privacySettings()['review_location']);

        $this->asUser($user)->getJson('/api/v1/forms/auth.profile.privacy.reviews')->assertNotFound();
        $this->asUser($user)->patchJson('/api/v1/auth/me/privacy/reviews', ['review_location' => true])->assertNotFound();
    }

    public function test_personal_data_are_sent_as_json_to_the_verified_email(): void
    {
        Mail::fake();
        $user = User::factory()->create(['locale' => 'fr', 'first_name' => 'Awa', 'email_verified_at' => now()]);

        $this->asUser($user)->getJson('/api/v1/forms/auth.profile.privacy.data')->assertOk()
            // « Mes données » dans la barre, l'explication en sous-titre (décision 2026-11-30-mes-donnees-sous-titre).
            ->assertJsonPath('data.navigation_title', 'Mes données')
            ->assertJsonPath('data.title', null)
            ->assertJsonPath('data.subtitle', __('auth::privacy.data.subtitle', [], 'fr'))
            ->assertJsonPath('data.fields', [])
            ->assertJsonPath('data.submit.label', 'Demander mes données');

        // D'abord un code à l'adresse vérifiée ; rien ne part avant sa validation (décision 2026-11-28-mes-donnees-par-code).
        $challenge = $this->asUser($user)->postJson('/api/v1/auth/me/personal-data')->assertAccepted()
            ->assertJsonPath('channel', 'email')
            ->assertJsonPath('destination', Masks::email($user->email))
            ->json('challenge');
        Mail::assertNotSent(PersonalDataMail::class);
        $code = Mail::sent(VerificationCodeMail::class, fn (VerificationCodeMail $mail): bool => $mail->hasTo($user->email))->last()->code;

        // Le code d'un autre compte ne l'envoie pas.
        $this->asUser(User::factory()->create())->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $code])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        Mail::assertNotSent(PersonalDataMail::class);

        $this->asUser($user)->postJson('/api/v1/auth/codes/verify', ['challenge' => $challenge, 'code' => $code])
            ->assertOk()->assertJsonPath('data.email', $user->email);
        $this->assertDatabaseMissing('verification_codes', ['challenge' => $challenge]);

        Mail::assertSent(PersonalDataMail::class, function (PersonalDataMail $mail) use ($user): bool {
            $data = json_decode($mail->json, true);

            return $mail->hasTo($user->email)
                && $data['account']['first_name'] === 'Awa'
                && $data['account']['email'] === $user->email
                && ! array_key_exists('password', $data['account'])
                && $data['privacy_settings']['profile_visibility'] === 'anyone'
                && count($mail->attachments()) === 1;
        });
    }

    public function test_personal_data_are_refused_without_a_verified_email(): void
    {
        Mail::fake();
        $user = User::factory()->create(['locale' => 'fr', 'email_verified_at' => null]);

        $this->asUser($user)->postJson('/api/v1/auth/me/personal-data')->assertUnprocessable()
            ->assertJsonPath('errors.email.0', "Vérifiez d'abord votre adresse e-mail : vos données ne sont envoyées qu'à une adresse vérifiée.");
        Mail::assertNothingSent();
    }

    public function test_a_guest_reaches_none_of_it(): void
    {
        $this->patchJson('/api/v1/auth/me/privacy/visibility', ['profile_visibility' => 'owners'])->assertUnauthorized();
        $this->postJson('/api/v1/auth/me/personal-data')->assertUnauthorized();
    }
}
