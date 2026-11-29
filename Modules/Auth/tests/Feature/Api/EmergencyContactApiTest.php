<?php

namespace Modules\Auth\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\EmergencyContact;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Tests\TestCase;

/**
 * « Contact d'urgence » dans « Informations personnelles » (décision 2026-11-27-contact-d-urgence) : nom, téléphone
 * et langue obligatoires, lien de parenté et e-mail facultatifs ; un seul par compte, créé puis modifié.
 */
class EmergencyContactApiTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        $this->country = Country::factory()->create(['code' => 'CH', 'name' => ['fr' => 'Suisse', 'en' => 'Switzerland'], 'native_name' => 'Schweiz', 'dial_code' => '+41']);
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeader('Accept-Language', 'fr');
    }

    /**
     * @return array<string, string>
     */
    private function input(array $overrides = []): array
    {
        return ['name' => 'Mariam Diallo', 'relationship' => 'Mère', 'email' => 'mariam@example.com', 'phone' => '079 123 45 67', 'phone_country' => 'CH', 'locale' => 'en', ...$overrides];
    }

    public function test_the_personal_submenu_links_to_the_emergency_contact_after_the_residence(): void
    {
        $menu = $this->asUser(User::factory()->create(['locale' => 'fr']))->getJson('/api/v1/auth/me/menu/personal')->assertOk()->json('data');
        $keys = array_column($menu, 'key');
        $link = $menu[array_search('emergency-contact', $keys, true)];

        $this->assertSame(array_search('residence', $keys, true) + 1, array_search('emergency-contact', $keys, true));
        $this->assertSame("Contact d'urgence", $link['label']);
        $this->assertSame('auth.profile.emergency-contact', $link['form']);
        // Les liens de ce sous-menu n'ont pas d'icône (décision 2026-11-28-profil-pages).
        $this->assertNull($link['icon']);
    }

    public function test_the_form_describes_its_fields_and_defaults(): void
    {
        $fields = collect($this->asUser(User::factory()->create(['locale' => 'en']))->getJson('/api/v1/forms/auth.profile.emergency-contact')
            ->assertOk()
            // Le titre dans la barre du haut, le texte en sous-titre, plus de note (décision
            // 2026-11-29-contact-urgence-sous-titre).
            ->assertJsonPath('data.title', null)
            ->assertJsonPath('data.navigation_title', 'Emergency contact')
            ->assertJsonPath('data.subtitle', 'The person to contact in an emergency. They are not shown to other members.')
            ->assertJsonPath('data.notice', null)
            ->assertJsonPath('data.submit.method', 'PUT')
            ->assertJsonPath('data.submit.endpoint', '/v1/auth/me/emergency-contact')
            ->json('data.fields'))->keyBy('name');

        $this->assertSame(['name', 'relationship', 'email', 'phone', 'locale'], $fields->keys()->all());
        $this->assertSame([true, false, false, true, true], $fields->pluck('required')->all());
        $this->assertSame('phone', $fields['phone']['type']);
        $this->assertSame(['country' => 'CH', 'number' => null], $fields['phone']['default']);
        // La langue du compte d'office.
        $this->assertSame('en', $fields['locale']['default']);
    }

    public function test_the_contact_is_created_then_updated_and_shown_again(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);

        $this->asUser($user)->putJson('/api/v1/auth/me/emergency-contact', $this->input())->assertNoContent();
        $this->asUser($user)->putJson('/api/v1/auth/me/emergency-contact', $this->input(['email' => '', 'relationship' => '', 'locale' => 'fr']))->assertNoContent();

        $this->assertSame(1, EmergencyContact::query()->count());
        $contact = $user->emergencyContact()->firstOrFail();
        $this->assertSame('Mariam Diallo', $contact->name);
        $this->assertNull($contact->email);
        $this->assertNull($contact->relationship);
        $this->assertSame('+41791234567', $contact->phone);
        $this->assertSame($this->country->getKey(), $contact->phone_country_id);
        $this->assertSame('fr', $contact->locale);

        $fields = collect($this->asUser($user)->getJson('/api/v1/forms/auth.profile.emergency-contact')->json('data.fields'))->keyBy('name');
        $this->assertSame('Mariam Diallo', $fields['name']['default']);
        $this->assertSame('CH', $fields['phone']['default']['country']);
        $this->assertSame('079 123 45 67', $fields['phone']['default']['number']);
        $this->assertSame('fr', $fields['locale']['default']);
    }

    public function test_editing_the_contact_from_another_country_space_prefills_every_field(): void
    {
        // Deux pays actifs ; l'app navigue dans l'espace camerounais, le contact est en Suisse.
        Country::factory()->create(['code' => 'CM', 'dial_code' => '+237']);
        $user = User::factory()->create(['locale' => 'fr']);
        $this->asUser($user)->withHeader('X-Country', 'CH')->putJson('/api/v1/auth/me/emergency-contact', $this->input())->assertNoContent();

        $fields = collect($this->asUser($user)->withHeader('X-Country', 'CM')->getJson('/api/v1/forms/auth.profile.emergency-contact')->assertOk()->json('data.fields'))->keyBy('name');

        $this->assertSame('Mariam Diallo', $fields['name']['default']);
        $this->assertSame('Mère', $fields['relationship']['default']);
        $this->assertSame('mariam@example.com', $fields['email']['default']);
        $this->assertSame(['country' => 'CH', 'number' => '079 123 45 67'], $fields['phone']['default']);
        $this->assertSame('en', $fields['locale']['default']);
    }

    public function test_name_phone_and_language_are_required_and_checked(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);

        $this->asUser($user)->putJson('/api/v1/auth/me/emergency-contact', ['email' => 'pas-un-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone', 'phone_country', 'locale', 'email']);
        $this->asUser($user)->putJson('/api/v1/auth/me/emergency-contact', $this->input(['phone' => '12', 'locale' => 'xx']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'locale']);
        $this->assertNull($user->emergencyContact()->first());
    }

    public function test_requires_authentication(): void
    {
        $this->putJson('/api/v1/auth/me/emergency-contact', $this->input())->assertUnauthorized();
    }
}
