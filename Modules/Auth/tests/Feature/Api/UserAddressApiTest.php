<?php

namespace Modules\Auth\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Modules\Auth\Models\UserAddress;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Tests\TestCase;

/**
 * « Mes adresses » dans l'app : la liste, le formulaire (vide ou lié à une
 * `UserAddress`) et les envois qu'ils décrivent ; pas de coordonnées, réservées au back-office ; la rue propose les adresses connues ;
 * la liste est servie par pages de 20 (décisions
 * 2026-11-18-contrat-liste-infinie-role-admin, 2026-11-18-adresses-liste-generique,
 * 2026-11-18-adresse-du-compte-modele et 2026-11-18-adresse-app-simplifiee).
 */
class UserAddressApiTest extends TestCase
{
    use RefreshDatabase;

    private function asUser(User $user): static
    {
        // Les textes suivent la langue du compte.
        $user->forceFill(['locale' => 'fr'])->save();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeader('Accept-Language', 'fr');
    }

    protected function setUp(): void
    {
        parent::setUp();

        // L'espace pays des tests : la Suisse, seul pays actif (décision 2026-11-18-espace-pays).
        $this->switzerland();
    }

    private function switzerland(): Country
    {
        return Country::query()->where('code', 'CH')->first()
            ?? Country::factory()->create(['code' => 'CH', 'name' => ['fr' => 'Suisse', 'en' => 'Switzerland'], 'native_name' => 'Schweiz', 'currency' => 'CHF']);
    }

    /**
     * @return array<string, mixed>
     */
    private function input(Country $country, array $overrides = []): array
    {
        return [
            'first_name' => 'Jeanne', 'last_name' => 'Dupont',
            'region' => (string) $this->regionOf($country), 'street' => 'Rue du Lac 4', 'zip' => '1200', 'city' => 'Genève',
            ...$overrides,
        ];
    }

    public function test_an_address_without_region_is_in_the_current_country(): void
    {
        // Décision 2026-12-07-adresse-pays-region-facultative.
        $user = User::factory()->create();
        $this->asUser($user)->postJson('/api/v1/auth/me/addresses', $this->input($this->switzerland(), ['region' => null]))->assertSuccessful();

        $address = $user->addresses()->sole()->address;
        $this->assertNull($address->region_id);
        $this->assertSame($this->switzerland()->getKey(), $address->country_id);
        // Saisie à nouveau, la même adresse.
        $this->asUser($user)->postJson('/api/v1/auth/me/addresses', $this->input($this->switzerland(), ['region' => null]))->assertSuccessful();
        $this->assertSame(1, $user->addresses()->distinct()->count('address_id'));
    }

    public function test_the_list_requires_authentication_and_unknown_lists_are_404(): void
    {
        $this->getJson('/api/v1/lists/auth.addresses')->assertUnauthorized();
        $this->asUser(User::factory()->create())->getJson('/api/v1/lists/nothing.here')->assertNotFound();
    }

    public function test_an_empty_list_describes_its_title_text_and_create_button(): void
    {
        $this->asUser(User::factory()->create())
            ->getJson('/api/v1/lists/auth.addresses')
            ->assertOk()
            ->assertExactJson(['data' => [
                'name' => 'auth.addresses',
                'title' => 'Mes adresses',
                'heading' => null,
                'empty' => "Aucune adresse pour l'instant.",
                // « Ajouter une adresse » en bouton dans la barre du bas (décision 2026-11-21-ajout-adresse-barre-du-bas).
                'create' => null,
                'footer' => ['label' => 'Ajouter une adresse', 'form' => 'auth.address', 'link' => null, 'opens_in' => 'modal'],
                'menu' => false,
                // À la hauteur maximale dans un panneau, par défaut (décision 2026-12-01-panneau-hauteur-servie).
                'fit_content' => false,
                // La croix du panneau, par défaut (décision 2026-12-01-sans-croix-servi).
                'closable' => true,
                'search' => 'Rechercher…',
                'filters' => [],
                'next_cursor' => null,
                'items' => [],
            ]]);
    }

    public function test_lists_only_the_account_addresses_with_recipient_edit_and_remove(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($this->switzerland())->create(['street' => 'Rue du Lac 4', 'zip' => '1200', 'city' => 'Genève']);
        $mine = UserAddress::factory()->for($user)->for($address)->create(['first_name' => 'Jeanne', 'last_name' => 'Dupont']);
        UserAddress::factory()->for($address)->create();

        $items = $this->asUser($user)->getJson('/api/v1/lists/auth.addresses')->assertOk()->json('data.items');

        $this->assertSame([[
            'id' => (string) $mine->getKey(),
            'title' => 'Jeanne Dupont',
            'subtitle' => 'Rue du Lac 4, 1200 Genève, Suisse',
            'image' => null,
            'rating' => null,
            'highlight' => null,
            'quote' => null,
            'favorite' => null,
            'link' => null,
            'edit' => ['form' => 'auth.address', 'record' => (string) $mine->getKey(), 'opens_in' => 'modal'],
            'actions' => [],
            'tag' => null,
            'second_tag' => null,
            'counter' => null,
            'counters' => [],
            'delete' => [
                'label' => 'Retirer',
                'confirm' => 'Retirer cette adresse ?',
                'method' => 'DELETE',
                'endpoint' => "/v1/auth/me/addresses/{$mine->getKey()}",
                'destructive' => true,
                'success' => ['action' => 'back', 'message' => 'Adresse retirée.'],
            ],
        ]], $items);
    }

    public function test_45_addresses_are_served_20_at_a_time_each_once_in_order(): void
    {
        $user = User::factory()->create();
        // Une même adresse peut figurer plusieurs fois sur un compte.
        $address = Address::factory()->for($this->switzerland())->create();
        $entries = UserAddress::factory()->count(45)->for($user)->for($address)->create();
        $this->asUser($user);

        $pages = [];
        $cursor = null;

        do {
            $data = $this->getJson('/api/v1/lists/auth.addresses'.($cursor === null ? '' : '?cursor='.urlencode($cursor)))->assertOk()->json('data');
            $pages[] = array_column($data['items'], 'id');
            $cursor = $data['next_cursor'];
        } while ($cursor !== null && count($pages) < 10);

        $this->assertSame([20, 20, 5], array_map('count', $pages));
        $this->assertSame($entries->map(fn (UserAddress $entry): string => (string) $entry->getKey())->all(), array_merge(...$pages));
    }

    /**
     * @return array<string, UserAddress>
     */
    private function variedAddresses(User $user): array
    {
        $country = $this->switzerland();
        $geneva = Address::factory()->for($country)->create(['street' => 'Rue du Lac 4', 'zip' => '1200', 'city' => 'Genève']);
        $lausanne = Address::factory()->for($country)->create(['street' => 'Avenue de la Gare 10', 'zip' => '1003', 'city' => 'Lausanne']);
        $percent = Address::factory()->for($country)->create(['street' => 'Rue 100% Bio', 'zip' => '2000', 'city' => 'Neuchâtel']);

        return [
            'jeanne' => UserAddress::factory()->for($user)->for($geneva)->create(['first_name' => 'Jeanne', 'last_name' => 'Dupont']),
            'paul' => UserAddress::factory()->for($user)->for($lausanne)->create(['first_name' => 'Paul', 'last_name' => 'Martin']),
            'bio' => UserAddress::factory()->for($user)->for($percent)->create(['first_name' => 'Léa', 'last_name' => 'Roux']),
        ];
    }

    /**
     * @return list<string>
     */
    private function searchIds(string $search): array
    {
        return array_column($this->getJson('/api/v1/lists/auth.addresses?search='.urlencode($search))->assertOk()->json('data.items'), 'id');
    }

    public function test_searching_matches_recipient_street_zip_and_city_of_the_account_only(): void
    {
        $user = User::factory()->create();
        $entries = $this->variedAddresses($user);
        // Une adresse d'un autre compte, qui correspondrait.
        UserAddress::factory()->for($entries['jeanne']->address)->create(['first_name' => 'Jeanne']);
        $this->asUser($user);
        $ids = fn (string ...$names): array => array_map(fn (string $name): string => (string) $entries[$name]->getKey(), $names);

        $this->assertSame($ids('jeanne'), $this->searchIds('genè'));
        $this->assertSame($ids('jeanne'), $this->searchIds('  GENÈVE '));
        $this->assertSame($ids('jeanne'), $this->searchIds('1200'));
        $this->assertSame($ids('paul'), $this->searchIds('paul'));
        $this->assertSame($ids('paul'), $this->searchIds('MARTIN'));
        $this->assertSame($ids('jeanne', 'bio'), $this->searchIds('rue'));
        $this->assertSame([], $this->searchIds('Zurich'));
    }

    public function test_percent_and_underscore_are_plain_characters_and_an_empty_search_serves_all(): void
    {
        $user = User::factory()->create();
        $entries = $this->variedAddresses($user);
        $this->asUser($user);

        $this->assertSame([(string) $entries['bio']->getKey()], $this->searchIds('100%'));
        $this->assertSame([], $this->searchIds('%'.'%'.'_'));
        $this->assertSame([], $this->searchIds('_'));
        $this->assertCount(3, $this->searchIds(''));
        $this->assertCount(3, $this->searchIds('   '));
        $this->getJson('/api/v1/lists/auth.addresses?search[]=x')->assertOk()->assertJsonCount(3, 'data.items');
    }

    public function test_cursors_follow_the_search_to_the_last_result(): void
    {
        $user = User::factory()->create();
        $country = $this->switzerland();
        $match = Address::factory()->for($country)->create(['street' => 'Rue du Lac 4', 'zip' => '1200', 'city' => 'Genève']);
        $other = Address::factory()->for($country)->create(['street' => 'Avenue de la Gare 10', 'zip' => '1003', 'city' => 'Lausanne']);
        $expected = [];
        foreach (range(1, 50) as $i) {
            // Destinataire fixé : un nom tiré au hasard (« Lacroix ») correspondrait aussi.
            $entry = UserAddress::factory()->for($user)->for($i % 2 === 0 ? $match : $other)->create(['first_name' => 'Jo', 'last_name' => 'Doe']);
            if ($i % 2 === 0) {
                $expected[] = (string) $entry->getKey();
            }
        }
        $this->asUser($user);

        $pages = [];
        $cursor = null;
        do {
            $data = $this->getJson('/api/v1/lists/auth.addresses?search=lac'.($cursor === null ? '' : '&cursor='.urlencode($cursor)))->assertOk()->json('data');
            $pages[] = array_column($data['items'], 'id');
            $cursor = $data['next_cursor'];
        } while ($cursor !== null && count($pages) < 10);

        $this->assertSame([20, 5], array_map('count', $pages));
        $this->assertSame($expected, array_merge(...$pages));
    }

    public function test_the_empty_form_starts_with_the_account_as_recipient_without_coordinates_with_street_suggestions(): void
    {
        $user = User::factory()->create(['gender' => 'male', 'first_name' => 'Paul', 'last_name' => 'Martin']);

        $data = $this->asUser($user)
            ->getJson('/api/v1/forms/auth.address')
            ->assertOk()
            ->assertJsonPath('data.title', 'Ajouter une adresse')
            ->assertJsonPath('data.submit', [
                'label' => 'Enregistrer', 'method' => 'POST', 'endpoint' => '/v1/auth/me/addresses',
                'destructive' => false, 'success' => ['action' => 'back', 'message' => 'Adresse enregistrée.'],
            ])
            ->json('data.fields');

        $fields = array_column($data, null, 'name');
        // Latitude et longitude sont réservées au back-office ; la rue propose les adresses
        // connues, comme pour une offre (décision 2026-11-19-carnet-adresses-recherche).
        // La région avant la ville, à la place du pays (décisions 2026-11-25-adresse-sans-pays et 2026-11-25-region-avant-ville).
        $this->assertSame(['first_name', 'last_name', 'street', 'zip', 'region', 'city', 'indication'], array_keys($fields));
        $this->assertSame(['textarea', false, null], [$fields['indication']['type'], $fields['indication']['required'], $fields['indication']['default']]);
        $this->assertSame(['Paul', 'Martin', null], [$fields['first_name']['default'], $fields['last_name']['default'], $fields['street']['default']]);
        $this->assertSame('/v1/addresses/suggestions', $fields['street']['suggestions']);
    }

    public function test_the_form_for_one_of_its_addresses_is_prefilled_and_sent_to_its_route(): void
    {
        $user = User::factory()->create();
        $address = Address::factory()->for($this->switzerland())->create(['street' => 'Rue du Lac 4', 'latitude' => '46.2043907']);
        $entry = UserAddress::factory()->for($user)->for($address)->create(['gender' => 'female', 'first_name' => 'Léa', 'last_name' => 'Roux']);

        $definition = $this->asUser($user)
            ->getJson("/api/v1/forms/auth.address?record={$entry->getKey()}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Modifier une adresse')
            ->assertJsonPath('data.submit.method', 'PATCH')
            ->assertJsonPath('data.submit.endpoint', "/v1/auth/me/addresses/{$entry->getKey()}")
            ->json('data.fields');

        $defaults = array_column($definition, 'default', 'name');
        $this->assertSame(['Léa', 'Roux'], [$defaults['first_name'], $defaults['last_name']]);
        $this->assertArrayNotHasKey('gender', $defaults);
        $this->assertSame((string) $address->region_id, $defaults['region']);
        $this->assertSame('Rue du Lac 4', $defaults['street']);
        $this->assertArrayNotHasKey('latitude', $defaults);
    }

    public function test_the_form_for_another_account_address_is_404(): void
    {
        $entry = UserAddress::factory()->create();

        $this->asUser(User::factory()->create())
            ->getJson("/api/v1/forms/auth.address?record={$entry->getKey()}")
            ->assertNotFound();
    }

    public function test_other_forms_ignore_record(): void
    {
        $this->asUser(User::factory()->create())
            ->getJson('/api/v1/forms/auth.profile.preferences?record=12')
            ->assertOk();
    }

    public function test_adding_a_new_address_creates_it_with_its_recipient_and_no_coordinates(): void
    {
        $user = User::factory()->create();

        // Des coordonnées envoyées par l'app sont ignorées : elles se saisissent au back-office.
        $this->asUser($user)->postJson('/api/v1/auth/me/addresses', $this->input($this->switzerland(), ['latitude' => '46.2', 'longitude' => '6.1']))
            ->assertNoContent();

        $entry = $user->addresses()->sole();
        $this->assertSame('Jeanne Dupont', $entry->recipient());
        $this->assertSame('Rue du Lac 4', $entry->address->street);
        $this->assertNull($entry->address->latitude);
        $this->assertNull($entry->address->longitude);
    }

    public function test_the_indication_belongs_to_the_account_entry_and_is_prefilled(): void
    {
        $country = $this->switzerland();
        $user = User::factory()->create();

        $this->asUser($user)->postJson('/api/v1/auth/me/addresses', $this->input($country, ['indication' => '  Derrière le marché, portail bleu ']))
            ->assertNoContent();

        $entry = $user->addresses()->sole();
        $this->assertSame('Derrière le marché, portail bleu', $entry->indication);

        $defaults = array_column($this->asUser($user)->getJson("/api/v1/forms/auth.address?record={$entry->getKey()}")->json('data.fields'), 'default', 'name');
        $this->assertSame('Derrière le marché, portail bleu', $defaults['indication']);

        // Une autre entrée sur la même adresse partagée garde la sienne ; vider l'indication la retire.
        $partner = UserAddress::factory()->for($entry->address)->create(['indication' => 'Sonnez deux fois']);
        $this->asUser($user)->patchJson("/api/v1/auth/me/addresses/{$entry->getKey()}", $this->input($country, ['indication' => '']))
            ->assertNoContent();

        $this->assertNull($entry->fresh()->indication);
        $this->assertSame('Sonnez deux fois', $partner->fresh()->indication);
    }

    public function test_adding_an_existing_address_reuses_it(): void
    {
        $country = $this->switzerland();
        $existing = Address::factory()->for($country)->create(['street' => 'Rue du Lac 4', 'zip' => '1200', 'city' => 'Genève']);
        $user = User::factory()->create();

        $this->asUser($user)->postJson('/api/v1/auth/me/addresses', $this->input($country, ['street' => 'rue du lac 4']))
            ->assertNoContent();

        $this->assertSame(1, Address::query()->count());
        $this->assertTrue($user->addresses()->sole()->address->is($existing));
    }

    public function test_invalid_input_is_reported_under_the_fields(): void
    {
        $this->asUser(User::factory()->create())
            ->postJson('/api/v1/auth/me/addresses', ['region' => '999', 'street' => '', 'zip' => '1200', 'city' => 'Genève', 'gender' => 'other'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['first_name', 'last_name', 'region', 'street'])
            ->assertJsonMissingValidationErrors(['gender']);
    }

    public function test_changing_an_address_leaves_the_shared_one_intact(): void
    {
        $country = $this->switzerland();
        $user = User::factory()->create();
        $shared = Address::factory()->for($country)->create(['street' => 'Rue du Lac 4', 'zip' => '1200', 'city' => 'Genève']);
        $entry = UserAddress::factory()->for($user)->for($shared)->create();
        $partner = UserAddress::factory()->for($shared)->create();

        $this->asUser($user)->patchJson("/api/v1/auth/me/addresses/{$entry->getKey()}", $this->input($country, ['street' => 'Rue du Rhône 10', 'first_name' => 'Léa']))
            ->assertNoContent();

        $this->assertSame('Rue du Lac 4', $shared->fresh()->street);
        $this->assertSame('Rue du Rhône 10', $entry->fresh()->address->street);
        $this->assertSame('Léa', $entry->fresh()->first_name);
        $this->assertTrue($partner->fresh()->address->is($shared));
    }

    public function test_removing_an_address_only_deletes_the_entry(): void
    {
        $user = User::factory()->create();
        $entry = UserAddress::factory()->for($user)->create();

        $this->asUser($user)->deleteJson("/api/v1/auth/me/addresses/{$entry->getKey()}")->assertNoContent();

        $this->assertSame(0, $user->addresses()->count());
        $this->assertNotNull($entry->address->fresh());
    }

    public function test_another_account_address_cannot_be_changed_or_removed(): void
    {
        $entry = UserAddress::factory()->create();
        $intruder = User::factory()->create();

        $this->asUser($intruder)->patchJson("/api/v1/auth/me/addresses/{$entry->getKey()}", $this->input($entry->address->country))->assertNotFound();
        $this->asUser($intruder)->deleteJson("/api/v1/auth/me/addresses/{$entry->getKey()}")->assertNotFound();

        $this->assertNotNull($entry->fresh());
        $this->assertSame(0, $intruder->addresses()->count());
    }
}
