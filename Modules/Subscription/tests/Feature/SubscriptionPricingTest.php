<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Subscription\Models\Subscription;
use Tests\TestCase;

/**
 * « Tarifs » (décision 2026-12-04-page-tarifs) : les abonnements proposés dans le pays courant, par type, la période
 * gratuite en tête ; un lien dans « Mon espace ».
 */
class SubscriptionPricingTest extends TestCase
{
    use RefreshDatabase;

    private Country $cameroon;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
    }

    private function pricing(string $type): TestResponse
    {
        return $this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->getJson('/api/v1/lists/subscription.pricing.'.$type)->assertOk();
    }

    public function test_the_pricing_lists_the_offered_subscriptions_of_each_type_without_a_free_period(): void
    {
        $plan = fn (string $type, int $months, int $price, ?Country $country = null, bool $active = true): Subscription => Subscription::factory()->create(['type' => $type, 'country_id' => ($country ?? $this->cameroon)->getKey(), 'months' => $months, 'price' => $price, 'active' => $active]);
        $twelve = $plan('offer', 12, 45000);
        $one = $plan('offer', 1, 0);
        $partner = $plan('partner', 3, 27000);
        // Ni ceux qui ne sont plus proposés, ni ceux d'un autre pays.
        $plan('offer', 6, 25000, active: false);
        $plan('offer', 3, 13500, Country::factory()->create(['code' => 'GA']));

        // Visiteur compris ; une liste par type, réunies par la barre du bas.
        $offers = $this->pricing('offer')->json('data');
        $this->assertSame('Tarifs', $offers['title']);
        $this->assertSame([], $offers['filters']);
        $this->assertSame([['offer', 'Offres', 'subscription.pricing.offer'], ['partner', 'Partenaires', 'subscription.pricing.partner']], array_map(fn (array $tab): array => [$tab['key'], $tab['label'], $tab['list']], $offers['section_tabs']));
        // Plus de jours gratuits à la publication : un abonnement validé affiche (décision 2026-12-05-sans-abonnement-gratuit).
        $this->assertSame(['title' => 'Offres', 'subtitle' => 'Un abonnement payé et validé pour être affiché.'], $offers['heading']);
        $this->assertSame([(string) $one->getKey(), (string) $twelve->getKey()], array_column($offers['items'], 'id'));
        // La durée en titre, le prix dessous en gris (décision 2026-12-05-tarifs-prix-en-gris).
        $this->assertSame([['1 mois', 'Gratuit', null], ['12 mois', $twelve->priceLabel('fr'), null]], array_map(fn (array $item): array => [$item['title'], $item['subtitle'], $item['highlight'] ?? null], $offers['items']));

        // Les partenaires.
        $partners = $this->pricing('partner')->json('data');
        $this->assertSame('Partenaires', $partners['heading']['title']);
        $this->assertSame('Un abonnement payé et validé pour être affiché.', $partners['heading']['subtitle']);
        $this->assertSame([(string) $partner->getKey()], array_column($partners['items'], 'id'));
    }

    public function test_my_space_no_longer_links_to_the_pricing(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));
        $menu = $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM'])->getJson('/api/v1/auth/me/menu/space')->assertOk()->json('data');

        // « Tarifs » est dans le menu ⋮ de « Mes offres » et de « Mes partenaires » (décision 2026-12-05-tarifs-hors-mon-espace).
        $this->assertNull(collect($menu)->firstWhere('key', 'pricing'));
    }
}
