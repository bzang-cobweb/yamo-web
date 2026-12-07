<?php

namespace Modules\Auth\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Tests\TestCase;

/**
 * « Adresse de résidence » dans « Informations personnelles » (décision 2026-11-27-adresse-de-residence) : une seule
 * par compte, une adresse du compte marquée, absente de « Mes adresses ».
 */
class ResidenceApiTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        // L'espace pays des tests : la Suisse (décision 2026-11-18-espace-pays).
        $this->country = Country::factory()->create(['code' => 'CH', 'name' => ['fr' => 'Suisse', 'en' => 'Switzerland'], 'native_name' => 'Schweiz', 'currency' => 'CHF']);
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
        return ['country_id' => (string) $this->country->getKey(), 'street' => 'Rue du Lac 12', 'zip' => '1200', 'region' => (string) $this->regionOf($this->country), 'city' => 'Genève', 'indication' => 'Portail bleu', ...$overrides];
    }

    public function test_the_personal_submenu_links_to_the_residence_after_the_password(): void
    {
        $menu = $this->asUser(User::factory()->create(['locale' => 'fr']))->getJson('/api/v1/auth/me/menu/personal')->assertOk()->json('data');
        $keys = array_column($menu, 'key');
        $link = $menu[array_search('residence', $keys, true)];

        $this->assertSame(array_search('password', $keys, true) + 1, array_search('residence', $keys, true));
        $this->assertSame('Adresse de résidence', $link['label']);
        $this->assertSame('auth.profile.residence', $link['form']);
        $this->assertNull($link['icon']);
    }

    public function test_the_form_asks_for_the_address_without_a_recipient(): void
    {
        $fields = $this->asUser(User::factory()->create(['locale' => 'fr']))->getJson('/api/v1/forms/auth.profile.residence')
            ->assertOk()
            ->assertJsonPath('data.title', null)
            ->assertJsonPath('data.navigation_title', __('auth::residence.title', [], 'fr'))
            // Le texte en sous-titre, plus de note (décision 2026-11-29-residence-sous-titre).
            ->assertJsonPath('data.subtitle', "L'adresse où vous habitez. Elle n'est pas montrée aux autres membres.")
            ->assertJsonPath('data.notice', null)
            ->assertJsonPath('data.submit.method', 'PUT')
            ->assertJsonPath('data.submit.endpoint', '/v1/auth/me/residence')
            ->json('data.fields');

        // Le pays d'abord, le pays courant d'office ; la région dépend de lui et n'apparaît qu'avec lui ; le NPA est
        // facultatif (décision 2026-11-28-residence-avec-pays).
        $this->assertSame(['country_id', 'street', 'zip', 'region', 'city', 'indication'], array_column($fields, 'name'));
        $this->assertSame((string) $this->country->getKey(), $fields[0]['default']);
        $this->assertTrue($fields[0]['required']);
        $this->assertNull($fields[1]['default']);
        $this->assertFalse($fields[2]['required']);
        $this->assertSame('country_id', $fields[3]['depends_on']);
        $this->assertSame(['field' => 'country_id', 'value' => (string) $this->country->getKey(), 'values' => [(string) $this->country->getKey()]], $fields[3]['visible_when']);
    }

    public function test_the_residence_is_created_then_updated_and_shown_again(): void
    {
        $user = User::factory()->create(['locale' => 'fr', 'first_name' => 'Awa', 'last_name' => 'Diallo']);

        $this->asUser($user)->putJson('/api/v1/auth/me/residence', $this->input())->assertNoContent();
        $this->asUser($user)->putJson('/api/v1/auth/me/residence', $this->input(['street' => 'Rue du Rhône 3', 'indication' => '']))->assertNoContent();

        $this->assertSame(1, $user->addresses()->count());
        $residence = $user->residence()->with('address')->firstOrFail();
        $this->assertTrue($residence->is_residence);
        $this->assertSame('Rue du Rhône 3', $residence->address->street);
        $this->assertNull($residence->indication);
        $this->assertSame('Awa', $residence->first_name);

        $fields = collect($this->asUser($user)->getJson('/api/v1/forms/auth.profile.residence')->json('data.fields'))->keyBy('name');
        $this->assertSame('Rue du Rhône 3', $fields['street']['default']);
        $this->assertSame('1200', $fields['zip']['default']);
        $this->assertSame((string) $this->regionOf($this->country), $fields['region']['default']);
    }

    public function test_editing_a_residence_of_another_country_prefills_every_field(): void
    {
        // La résidence est au Cameroun ; l'app navigue dans l'espace suisse (deux pays actifs).
        $cameroon = Country::factory()->create(['code' => 'CM', 'name' => ['fr' => 'Cameroun', 'en' => 'Cameroon'], 'native_name' => 'Cameroun', 'currency' => 'XAF']);
        $user = User::factory()->create(['locale' => 'fr']);
        $this->asUser($user)->putJson('/api/v1/auth/me/residence', $this->input([
            'country_id' => (string) $cameroon->getKey(), 'region' => (string) $this->regionOf($cameroon), 'zip' => '', 'city' => 'Douala',
        ]))->assertNoContent();

        $fields = collect($this->asUser($user)->withHeader('X-Country', 'CH')->getJson('/api/v1/forms/auth.profile.residence')->assertOk()->json('data.fields'))->keyBy('name');

        $this->assertSame((string) $cameroon->getKey(), $fields['country_id']['default']);
        $this->assertSame('Rue du Lac 12', $fields['street']['default']);
        $this->assertNull($fields['zip']['default']);
        $this->assertSame((string) $this->regionOf($cameroon), $fields['region']['default']);
        // La région enregistrée fait partie des options, rattachée à son pays.
        $region = collect($fields['region']['options'])->firstWhere('value', (string) $this->regionOf($cameroon));
        $this->assertSame((string) $cameroon->getKey(), $region['parent']);
        $this->assertSame('Douala', $fields['city']['default']);
        $this->assertSame('Portail bleu', $fields['indication']['default']);
        $this->assertSame('', $user->residence()->with('address')->firstOrFail()->address->zip);
    }

    public function test_a_region_of_another_country_is_refused(): void
    {
        $cameroon = Country::factory()->create(['code' => 'CM']);
        $user = User::factory()->create(['locale' => 'fr']);

        $this->asUser($user)->putJson('/api/v1/auth/me/residence', $this->input(['region' => (string) $this->regionOf($cameroon)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('region');
    }

    public function test_the_residence_is_not_in_my_addresses(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $this->asUser($user)->putJson('/api/v1/auth/me/residence', $this->input())->assertNoContent();

        $this->asUser($user)->getJson('/api/v1/lists/auth.addresses')->assertOk()->assertJsonCount(0, 'data.items');
        // Ni ouverte par le formulaire d'une adresse.
        $this->asUser($user)->getJson('/api/v1/forms/auth.address?record='.$user->residence()->value('id'))->assertNotFound();
    }

    public function test_the_address_fields_are_required(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);

        $this->asUser($user)->putJson('/api/v1/auth/me/residence', ['street' => '', 'region' => '999999'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['country_id', 'street', 'city'])
            ->assertJsonMissingValidationErrors('zip');
        // La région n'est demandée qu'avec un pays.
        $this->asUser($user)->putJson('/api/v1/auth/me/residence', $this->input(['region' => '999999']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('region');
        $this->assertNull($user->residence()->first());
    }

    public function test_the_region_is_optional_and_the_country_is_kept(): void
    {
        // Décision 2026-12-07-adresse-pays-region-facultative.
        $user = User::factory()->create(['locale' => 'fr']);
        $region = collect($this->asUser($user)->getJson('/api/v1/forms/auth.profile.residence')->json('data.fields'))->firstWhere('name', 'region');
        $this->assertFalse((bool) ($region['required'] ?? false));

        $this->asUser($user)->putJson('/api/v1/auth/me/residence', $this->input(['region' => null]))->assertSuccessful();

        $address = $user->residence()->sole()->address;
        $this->assertNull($address->region_id);
        $this->assertSame($this->country->getKey(), $address->country_id);
        // Le pays revient dans le formulaire, sans région.
        $fields = collect($this->asUser($user)->getJson('/api/v1/forms/auth.profile.residence')->json('data.fields'));
        $this->assertSame((string) $this->country->getKey(), $fields->firstWhere('name', 'country_id')['default']);
        $this->assertNull($fields->firstWhere('name', 'region')['default']);
    }

    public function test_requires_authentication(): void
    {
        $this->putJson('/api/v1/auth/me/residence', $this->input())->assertUnauthorized();
    }
}
