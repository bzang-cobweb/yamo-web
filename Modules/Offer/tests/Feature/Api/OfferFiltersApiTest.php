<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Location\Models\Region;
use Modules\Offer\Database\Factories\OfferFactory;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferCategory;
use Tests\TestCase;

/**
 * Filtres de la vitrine (décision 2026-11-19-contrat-filtres-vitrine).
 */
class OfferFiltersApiTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    /** L'id d'une case de « Règles » ou « Caractéristiques », par son nom français. */
    private function flag(string $name): int
    {
        return (int) OfferCategory::query()->whereNotNull('parent_id')->where('name->fr', $name)->value('id');
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function home(string $city, int $price, array $details, array $overrides = []): Offer
    {
        // Une seule région : la recherche en exige une (décision 2026-11-25-region-obligatoire-recherche) ; ces tests portent
        // sur les autres filtres.
        return Offer::factory()->at(Address::factory()->create(['city' => $city, 'region_id' => $this->regionOf($this->cameroon)]))->create([
            'status' => 'published', 'price' => (string) $price,
            'details' => $details,
            ...$overrides,
        ]);
    }

    /**
     * @return list<string>
     */
    private function ids(string $query = ''): array
    {
        return array_column($this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->getJson('/api/v1/lists/offer.browse'.$query)->assertOk()->json('data.items'), 'id');
    }

    public function test_the_region_filter_groups_the_cities_of_a_region(): void
    {
        // Décision 2026-11-25-region-de-l-adresse : la région avant la ville, ses offres de toutes ses villes. Yaoundé
        // d'abord, dans la première région du pays (`home()`).
        $this->home('Yaoundé', 1000, []);
        $littoral = Region::factory()->create(['country_id' => $this->cameroon->getKey(), 'name' => ['fr' => 'Littoral', 'en' => 'Littoral']]);
        $douala = Offer::factory()->at(Address::factory()->for($this->cameroon)->create(['city' => 'Douala', 'region_id' => $littoral->getKey()]))->create(['status' => 'published']);
        $edea = Offer::factory()->at(Address::factory()->for($this->cameroon)->create(['city' => 'Edéa', 'region_id' => $littoral->getKey()]))->create(['status' => 'published']);

        $filters = array_column($this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/offer.browse')->json('data.filters'), null, 'name');
        $this->assertSame('Région', $filters['region']['label']);
        // Dans la recherche, une seule région, sans « Tous » (décision 2026-11-25-region-sans-tous) ; la ville en puces,
        // visible dès qu'une région est choisie (décision 2026-11-26-region-ville-en-puces).
        // La ville en liste déroulante, avec sa recherche (décision 2026-11-27-ville-liste-deroulante).
        // Plus de « Ville » dans la recherche (décision 2026-12-05-recherche-sans-ville).
        $this->assertSame(['select', false], [$filters['region']['type'], $filters['region']['all_option']]);
        $this->assertArrayNotHasKey('city', $filters);
        $this->assertContains('Littoral', array_column($filters['region']['options'], 'label'));

        $this->assertEqualsCanonicalizing([(string) $douala->getKey(), (string) $edea->getKey()], $this->ids('?filter[region]='.$littoral->getKey()));
    }

    public function test_the_price_is_a_slider_from_0_to_the_highest_price(): void
    {
        // Décision 2026-11-27-intervalle-curseur : de 0 au prix le plus haut, arrondi à un pas rond (ici 10 000).
        $this->home('Douala', 45000, []);
        $this->home('Douala', 420000, []);

        $price = collect($this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/offer.browse')->json('data.filters'))->firstWhere('name', 'price');
        $this->assertSame(['range', ['min' => 0, 'max' => 420000, 'step' => 10000]], [$price['type'], $price['range']]);
        $this->assertCount(1, $this->ids('?filter[price][]=0&filter[price][]=100000'));
    }

    public function test_the_highest_price_follows_the_chosen_region_and_rental_type(): void
    {
        // Décision 2026-12-06-prix-max-selon-filtres : le maximum, parmi les offres de la région et du type de location
        // choisis ; aucune offre : celui de toutes.
        $this->home('Douala', 45000, ['rental_type' => 'furnished']);
        $this->home('Douala', 420000, ['rental_type' => 'long_term']);
        $max = fn (string $query): mixed => collect($this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/offer.browse'.$query)->json('data.filters'))->firstWhere('name', 'price')['range']['max'];

        $this->assertSame(420000, $max(''));
        $this->assertSame(45000, $max('?filter[rental_type][]=furnished'));
        $this->assertSame(420000, $max('?filter[rental_type][]=furnished&filter[rental_type][]=long_term'));
        $this->assertSame(420000, $max('?filter[rental_type][]=shared'));
        $this->assertSame(45000, $max('?filter[region]='.$this->regionOf($this->cameroon).'&filter[rental_type][]=furnished'));
    }

    public function test_the_search_finds_sales_by_offer_type_and_the_price_follows(): void
    {
        // Décision 2026-12-06-vente-type-offre : « Vente » est un type d'offre parmi les autres ; le maximum du prix suit
        // les types choisis.
        $rent = $this->home('Douala', 80000, ['rental_type' => 'long_term']);
        $sale = $this->home('Douala', 45000000, ['rental_type' => 'sale', 'property_type' => 'land']);
        $filters = collect($this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/offer.browse?filter[rental_type][]=sale')->json('data.filters'))->keyBy('name');
        $this->assertArrayNotHasKey('transaction', $filters->all());
        $this->assertSame('Transaction', $filters['rental_type']['label']);
        $this->assertSame(['long_term', 'furnished', 'sale', 'shared'], array_column($filters['rental_type']['options'], 'value'));
        $this->assertNull($filters['rental_type']['visible_when']);
        $this->assertSame(45000000, $filters['price']['range']['max']);

        $this->assertSame([(string) $sale->getKey()], $this->ids('?filter[rental_type][]=sale'));
        $this->assertSame([(string) $rent->getKey()], $this->ids('?filter[rental_type][]=long_term'));
        $this->assertSame(80000, collect($this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/offer.browse?filter[rental_type][]=long_term')->json('data.filters'))->firstWhere('name', 'price')['range']['max']);
    }

    public function test_filters_follow_the_property_and_the_transaction(): void
    {
        // Décision 2026-12-06-filtres-selon-bien-transaction : ni chambres, ni salles de bain, ni équipements, ni règles
        // pour un terrain seul ; pas de règles pour une vente seule ; visibles sans bien choisi.
        $land = $this->home('Douala', 100000, ['property_type' => 'land', 'rental_type' => 'long_term', 'surface' => 400]);
        $filters = collect($this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/offer.browse')->json('data.filters'))->keyBy('name');
        foreach (['bedrooms', 'bathrooms', 'feature_flags', 'rule_flags'] as $name) {
            $this->assertSame(['apartment', 'house', 'studio', 'room', ''], $filters[$name]['visible_when']['values'], $name);
        }
        $this->assertSame(['long_term', 'furnished', 'shared', ''], $filters['rule_flags']['visible_when_also'][0]['values']);

        // Une valeur d'un filtre caché ne compte pas : « 3 chambres » avec « Terrain » trouve le terrain.
        $this->assertSame([(string) $land->getKey()], $this->ids('?filter[property_type][]=land&filter[bedrooms][]=3'));
        $this->assertSame([], $this->ids('?filter[property_type][]=house&filter[bedrooms][]=3'));

        // « Transaction » suit les biens cochés, comme le formulaire de l'offre (décision
        // 2026-12-06-filtres-comme-le-formulaire) : un terrain, location ou vente ; « Location meublée » pour un terrain ne
        // compte pas.
        $this->assertSame('property_type', $filters['rental_type']['depends_on']);
        $this->assertSame(['long_term', 'sale'], array_column(array_filter($filters['rental_type']['options'], fn (array $option): bool => in_array('land', $option['parents'], true)), 'value'));
        $this->assertSame([(string) $land->getKey()], $this->ids('?filter[property_type][]=land&filter[rental_type][]=furnished'));
    }

    public function test_the_search_always_has_a_region_the_first_with_offers_by_default(): void
    {
        // Décision 2026-11-25-region-obligatoire-recherche : la première région qui a des offres, dans l'ordre du
        // back-office ; une région sans offre n'est pas proposée.
        $empty = Region::factory()->create(['country_id' => $this->cameroon->getKey(), 'position' => 1]);
        $centre = Region::factory()->create(['country_id' => $this->cameroon->getKey(), 'name' => ['fr' => 'Centre', 'en' => 'Centre'], 'position' => 2]);
        $littoral = Region::factory()->create(['country_id' => $this->cameroon->getKey(), 'name' => ['fr' => 'Littoral', 'en' => 'Littoral'], 'position' => 3]);
        $yaounde = Offer::factory()->at(Address::factory()->for($this->cameroon)->create(['city' => 'Yaoundé', 'region_id' => $centre->getKey()]))->create(['status' => 'published']);
        $douala = Offer::factory()->at(Address::factory()->for($this->cameroon)->create(['city' => 'Douala', 'region_id' => $littoral->getKey()]))->create(['status' => 'published']);

        $definition = $this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/offer.browse')->assertOk()->json('data');
        $region = collect($definition['filters'])->firstWhere('name', 'region');
        $this->assertTrue($region['required']);
        $this->assertSame((string) $centre->getKey(), $region['default']);
        $this->assertNotContains((string) $empty->getKey(), array_column($region['options'], 'value'));

        // Sans région envoyée : celle par défaut ; avec, la sienne.
        $this->assertSame([(string) $yaounde->getKey()], $this->ids());
        $this->assertSame('1 annonce', $definition['heading']['title']);
        $this->assertSame([(string) $douala->getKey()], $this->ids('?filter[region]='.$littoral->getKey()));
    }

    public function test_the_search_has_no_city_filter_and_ignores_an_old_one(): void
    {
        // Décision 2026-12-05-recherche-sans-ville : plus de « Ville » ; un `filter[city]` d'une ancienne app est ignoré,
        // la région choisie fait la liste.
        $centre = Region::factory()->create(['country_id' => $this->cameroon->getKey(), 'name' => ['fr' => 'Centre', 'en' => 'Centre'], 'position' => 1]);
        $littoral = Region::factory()->create(['country_id' => $this->cameroon->getKey(), 'name' => ['fr' => 'Littoral', 'en' => 'Littoral'], 'position' => 2]);
        Offer::factory()->at(Address::factory()->create(['city' => 'Yaoundé', 'region_id' => $centre->getKey()]))->create(['status' => 'published']);
        $douala = Offer::factory()->at(Address::factory()->create(['city' => 'Douala', 'region_id' => $littoral->getKey()]))->create(['status' => 'published']);
        Offer::factory()->at(Address::factory()->create(['city' => 'Edéa', 'region_id' => $littoral->getKey()]))->create(['status' => 'published']);

        $this->assertNull(collect($this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/offer.browse')->json('data.filters'))->firstWhere('name', 'city'));
        // Toute la région, Douala et Edéa, même avec une ville envoyée.
        $this->assertCount(2, $this->ids('?filter[region]='.$littoral->getKey().'&filter[city]=Douala'));
        $this->assertContains((string) $douala->getKey(), $this->ids('?filter[region]='.$littoral->getKey().'&filter[city]=Douala'));
    }

    public function test_my_homes_keep_an_optional_region(): void
    {
        $user = User::factory()->create();

        $region = collect($this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])
            ->getJson('/api/v1/lists/offer.mine')->json('data.filters'))->firstWhere('name', 'region');
        $this->assertFalse($region['required']);
        $this->assertNull($region['default']);
        // Hors de la recherche, en puces (décision 2026-11-26-region-ville-en-puces).
        $this->assertSame('chips', $region['type']);
    }

    public function test_the_list_describes_its_filters(): void
    {
        $this->home('Yaoundé', 1000, ['property_type' => 'studio']);
        $this->home('Douala', 1000, ['property_type' => 'house']);
        Offer::factory()->at(Address::factory()->for($this->cameroon)->create(['city' => 'Kribi']))->create(['status' => 'draft']);

        $filters = array_column($this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/offer.browse')->json('data.filters'), null, 'name');

        // La région avant la ville (décision 2026-11-25-region-de-l-adresse).
        // Les équipements, puis les règles, en puces (décision 2026-11-26-filtres-en-puces) ; « Prix » après « Salles de
        // bain » (décision 2026-12-06-recherche-prix-apres-salles-de-bain).
        // « Je cherche à » louer ou acheter en tête (décision 2026-12-06-contrat-vente).
        $this->assertSame(['region', 'property_type', 'rental_type', 'available_from', 'check_in', 'check_out', 'bedrooms', 'bathrooms', 'price', 'feature_flags', 'rule_flags', 'identified'], array_keys($filters));
        // « Prix », quel que soit le domaine (décision 2026-11-26-filtre-prix-membre-identifie).
        $this->assertSame('Prix', $filters['price']['label']);
        // « Libre dès le » : sans type de location choisi ou pour un non meublé, pas pour la location meublée
        // (décision 2026-11-22-filtre-libre-des-sans-meuble).
        $this->assertSame(['field' => 'rental_type', 'value' => 'long_term', 'values' => ['long_term', 'shared']], $filters['available_from']['visible_when']);
        // Un seul intervalle pour le loyer ; le type et les équipements en puces.
        $this->assertSame('range', $filters['price']['type']);
        $this->assertSame('FCFA', $filters['price']['suffix']);
        $this->assertSame('chips', $filters['property_type']['type']);
        $this->assertSame('chips', $filters['feature_flags']['type']);
        $this->assertSame('Équipements', $filters['feature_flags']['label']);
        $this->assertCount(15, $filters['feature_flags']['options']);
        // Le type d'offre en puces, plusieurs à la fois, « Vente » comprise (décisions 2026-11-26-filtres-en-puces et
        // 2026-12-06-vente-type-offre).
        $this->assertSame('chips', $filters['rental_type']['type']);
        $this->assertSame(['long_term', 'furnished', 'sale', 'shared'], array_column($filters['rental_type']['options'], 'value'));
    }

    public function test_rules_filter_keeps_offers_with_every_chosen_rule(): void
    {
        // Les règles en puces, chaque règle choisie cochée sur l'offre (décision 2026-11-26-filtres-en-puces).
        $filters = array_column($this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/offer.browse')->json('data.filters'), null, 'name');
        $this->assertSame('chips', $filters['rule_flags']['type']);
        $this->assertSame('Règles', $filters['rule_flags']['label']);
        $this->assertSame(['Animaux acceptés', 'Fumeurs acceptés', 'Fêtes et événements autorisés'], array_column($filters['rule_flags']['options'], 'label'));

        $pets = (string) $this->flag('Animaux acceptés');
        $parties = (string) $this->flag('Fêtes et événements autorisés');
        $withPets = $this->home('Douala', 80000, ['property_type' => 'studio', 'rule_flags' => [$pets]]);
        $both = $this->home('Douala', 80000, ['property_type' => 'studio', 'rule_flags' => [$pets, $parties]]);
        $unknown = $this->home('Douala', 80000, ['property_type' => 'studio']);

        $this->assertEqualsCanonicalizing([(string) $withPets->getKey(), (string) $both->getKey()], $this->ids("?filter[rule_flags][]={$pets}"));
        $this->assertSame([(string) $both->getKey()], $this->ids("?filter[rule_flags][]={$pets}&filter[rule_flags][]={$parties}"));
        // Aucune règle choisie : rien n'est filtré.
        $this->assertContains((string) $unknown->getKey(), $this->ids());
    }

    public function test_identified_filter_keeps_offers_by_their_publisher(): void
    {
        // Décision 2026-11-26-filtre-prix-membre-identifie.
        $filters = array_column($this->withHeaders(['X-Country' => 'CM', 'Accept-Language' => 'fr'])->getJson('/api/v1/lists/offer.browse')->json('data.filters'), null, 'name');
        $this->assertSame('segmented', $filters['identified']['type']);
        $this->assertSame('Membre identifié', $filters['identified']['label']);
        $this->assertSame(['Tous', 'Oui', 'Non'], array_column($filters['identified']['options'], 'label'));
        $this->assertSame('any', $filters['identified']['default']);

        $identified = $this->home('Douala', 80000, ['property_type' => 'studio'], ['user_id' => User::factory()->create(['identified_at' => now()])->getKey()]);
        $unidentified = $this->home('Douala', 80000, ['property_type' => 'studio'], ['user_id' => User::factory()->create()->getKey()]);
        $unidentified->user->forceFill(['identified_at' => null])->save();

        // Les offres des membres non identifiés sont visibles aussi (décision 2026-12-19-annonce-auteur-non-identifie) :
        // « Non » les trouve.
        $this->assertSame([(string) $identified->getKey()], $this->ids('?filter[identified]=yes'));
        $this->assertSame([(string) $unidentified->getKey()], $this->ids('?filter[identified]=no'));
        $this->assertEqualsCanonicalizing([(string) $identified->getKey(), (string) $unidentified->getKey()], $this->ids('?filter[identified]=any'));
    }

    public function test_filters_combine_with_each_other_and_the_search(): void
    {
        $match = $this->home('Douala', 80000, ['property_type' => 'studio', 'rental_type' => 'long_term', 'bedrooms' => 1], ['title' => ['fr' => 'Studio Akwa']]);
        $tooExpensive = $this->home('Douala', 200000, ['property_type' => 'studio', 'rental_type' => 'long_term', 'bedrooms' => 1]);
        $otherCity = $this->home('Yaoundé', 80000, ['property_type' => 'studio', 'rental_type' => 'long_term', 'bedrooms' => 1]);
        $house = $this->home('Douala', 80000, ['property_type' => 'house', 'rental_type' => 'long_term', 'bedrooms' => 3, 'bathrooms' => 2, 'available_from' => '2027-01-15']);
        // Une ancienne date sur un meublé ne compte pas (décision 2026-11-20-disponibilite-sans-meuble).
        $furnished = $this->home('Douala', 30000, ['property_type' => 'apartment', 'rental_type' => 'furnished', 'bedrooms' => 2, 'available_from' => '2027-01-15']);

        $this->assertSame([(string) $match->getKey()], $this->ids('?search=Douala&filter[property_type][]=studio&filter[price][]=&filter[price][]=100000'));
        $this->assertEqualsCanonicalizing(array_map('strval', [$house->getKey(), $match->getKey()]), $this->ids('?filter[property_type][]=studio&filter[property_type][]=house&search=Douala&filter[price][]=&filter[price][]=100000'));
        $this->assertSame([(string) $furnished->getKey()], $this->ids('?filter[rental_type][]=furnished'));
        $this->assertNotContains((string) $furnished->getKey(), $this->ids('?filter[rental_type][]=long_term'));
        // Plusieurs types de location à la fois (décision 2026-11-26-filtres-en-puces).
        $this->assertCount(5, $this->ids('?filter[rental_type][]=long_term&filter[rental_type][]=furnished'));
        $this->assertCount(5, $this->ids('?filter[furnished]=any'));
        $this->assertEqualsCanonicalizing(array_map('strval', [$house->getKey(), $furnished->getKey()]), $this->ids('?filter[bedrooms][]=2&filter[bedrooms][]=3'));
        // Les nombres choisis, exacts ; « 4+ » (la dernière puce) : 4 ou plus (décision 2026-11-26-filtres-en-puces).
        $this->assertSame([(string) $furnished->getKey()], $this->ids('?filter[bedrooms][]=2'));
        $this->assertSame([], $this->ids('?filter[bedrooms][]=4'));
        $this->assertSame([(string) $house->getKey()], $this->ids('?filter[bathrooms][]=2&filter[bathrooms][]=3&filter[bedrooms][]=3'));
        // Les salles de bain choisies ; non renseigné : écarté (décision 2026-11-26-filtres-en-puces).
        $this->assertSame([(string) $house->getKey()], $this->ids('?filter[bathrooms][]=2'));
        $this->assertSame([(string) $tooExpensive->getKey()], $this->ids('?filter[price][]=150000&filter[price][]='));
        $this->assertSame([(string) $match->getKey()], $this->ids('?filter[price][]=50000&filter[price][]=90000&filter[property_type][]=studio&search=Douala'));
        // Libre le 1er janvier : pas celui qui se libère le 15 ; seulement une location ou une colocation choisie (décision
        // 2026-11-27-filtre-des-le-location).
        $this->assertNotContains((string) $house->getKey(), $this->ids('?filter[rental_type][]=long_term&filter[available_from]=2027-01-01'));
        $this->assertContains((string) $house->getKey(), $this->ids('?filter[rental_type][]=long_term&filter[available_from]=2027-02-01'));
        // Sans type de location, le filtre est caché : ignoré.
        $this->assertContains((string) $house->getKey(), $this->ids('?filter[available_from]=2027-01-01'));
        // Avec la recherche ; la ville se cherche par son nom (plus de filtre « Ville », décision 2026-12-05-recherche-sans-ville).
        $this->assertSame([(string) $match->getKey()], $this->ids('?search=akwa&filter[property_type][]=studio'));
        $this->assertSame([], $this->ids('?search=akwa&filter[property_type][]=house'));
        $this->assertNotContains((string) $otherCity->getKey(), $this->ids('?search=Douala'));
    }

    public function test_an_invalid_or_unknown_filter_is_ignored(): void
    {
        $this->home('Douala', 1000, ['property_type' => 'studio']);
        $this->home('Yaoundé', 1000, ['property_type' => 'house']);

        $this->assertCount(2, $this->ids('?filter[city]=Paris&filter[price][]=abc&filter[price][]=1&filter[property_type][]=castle&filter[bedrooms]=9&filter[colour]=red&filter=oops'));
        $this->assertCount(2, $this->ids('?filter[available_from]=demain'));
    }

    public function test_a_range_upside_down_is_ignored_and_amenities_must_all_be_there(): void
    {
        // Par id de case « Équipements » (décision 2026-11-25-equipements-en-categories).
        [$wifiId, $parkingId] = [(string) $this->flag('Wifi'), (string) $this->flag('Parking')];
        $both = $this->home('Douala', 1000, ['property_type' => 'studio', 'feature_flags' => [$wifiId, $parkingId]]);
        $wifi = $this->home('Douala', 1000, ['property_type' => 'studio', 'feature_flags' => [$wifiId]]);
        $this->home('Douala', 1000, ['property_type' => 'studio']);

        // Max sous le min : filtre invalide, ignoré.
        $this->assertCount(3, $this->ids('?filter[price][]=5000&filter[price][]=100'));
        $this->assertEqualsCanonicalizing(array_map('strval', [$both->getKey(), $wifi->getKey()]), $this->ids("?filter[feature_flags][]={$wifiId}"));
        $this->assertSame([(string) $both->getKey()], $this->ids("?filter[feature_flags][]={$wifiId}&filter[feature_flags][]={$parkingId}"));
    }

    public function test_featured_offers_and_pages_follow_the_filters(): void
    {
        $featuredInYaounde = OfferFactory::promote($this->home('Yaoundé', 1000, ['property_type' => 'studio']), Offer::FEATURED, now()->addDay())->members()->first();
        $featuredInDouala = OfferFactory::promote($this->home('Douala', 1000, ['property_type' => 'studio']), Offer::FEATURED, now()->addDays(2))->members()->first();
        Offer::factory()->count(22)->at(Address::factory()->state(['city' => 'Douala', 'region_id' => $this->regionOf($this->cameroon)]))->create(['status' => 'published']);

        $first = $this->withHeaders(['X-Country' => 'CM'])->getJson('/api/v1/lists/offer.browse?search=Douala')->json('data');
        $second = $this->withHeaders(['X-Country' => 'CM'])->getJson('/api/v1/lists/offer.browse?search=Douala&cursor='.urlencode($first['next_cursor']))->json('data');
        $ids = [...array_column($first['items'], 'id'), ...array_column($second['items'], 'id')];

        $this->assertSame((string) $featuredInDouala->getKey(), $ids[0]);
        $this->assertNotContains((string) $featuredInYaounde->getKey(), $ids);
        $this->assertCount(23, array_unique($ids));
        $this->assertCount(23, $ids);
    }
}
