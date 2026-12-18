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
use Modules\Subscription\Models\UserSubscription;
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
        $plan = fn (string $type, int $months, int $price, ?Country $country = null, bool $active = true, int $items = 1): Subscription => Subscription::factory()->create(['type' => $type, 'country_id' => ($country ?? $this->cameroon)->getKey(), 'months' => $months, 'max_items' => $items, 'price' => $price, 'active' => $active]);
        // Des packs d'un mois, qui diffèrent par leur nombre d'offres (décision 2026-12-14-packs-mensuels).
        $five = $plan('offer', 1, 15000, items: 5);
        // Un pack à 0 dit ses mois (décision 2026-12-14-pack-gratuit-en-mois).
        $free = $plan('offer', 2, 0);
        $three = $plan('offer', 1, 12000, items: 3);
        $partner = $plan('partner', 3, 27000);
        // Ni ceux qui ne sont plus proposés, ni ceux d'un autre pays, ni une formule d'offre de plusieurs mois.
        $plan('offer', 1, 25000, active: false, items: 10);
        $plan('offer', 1, 13500, Country::factory()->create(['code' => 'GA']));
        $plan('offer', 12, 45000);

        // Visiteur compris ; une liste par type.
        $offers = $this->pricing('offer')->json('data');
        // « Packs » pour les offres (« renommer titre tarifs par packs »).
        $this->assertSame('Packs', $offers['title']);
        // En tête, à quoi sert un pack (« afficher un message qui indique à quoi sert un pack ») ; les partenaires gardent leur
        // ligne.
        // Sans le type « Offres » au-dessus (« ne plus afficher le type de l'abonnement »).
        $this->assertSame([null, (string) __('subscription::subscription.pricing.offer_intro')], [$offers['heading']['title'], $offers['heading']['subtitle']]);
        $this->assertStringStartsWith('Un pack permet de regrouper et d\'afficher vos annonces', $offers['heading']['subtitle']);
        $this->assertSame([], $offers['filters']);
        // Un seul type par page, sans barre du bas (décision 2026-12-14-tarifs-un-seul-type).
        $this->assertEmpty($offers['section_tabs'] ?? []);
        // Du plus petit pack au plus grand : le nombre d'offres en titre, « 12 000 FCFA par mois » dessous, puis le prix par
        // offre ; l'économie par offre sur le plus cher par offre (4 000 → 3 000 : −25 %).
        $this->assertSame([(string) $free->getKey(), (string) $three->getKey(), (string) $five->getKey()], array_column($offers['items'], 'id'));
        $money = fn (int $amount): string => UserSubscription::formatAmount($amount, $this->cameroon->currency, 'fr');
        $this->assertSame([
            ['1 annonce', 'Essai gratuit pendant 2 mois', null, null],
            ['3 annonces', $money(12000).' par mois', 'Soit '.$money(4000).' par annonce', null],
            ['5 annonces', $money(15000).' par mois', 'Soit '.$money(3000).' par annonce', '−25 %'],
        ], array_map(fn (array $item): array => [$item['title'], $item['subtitle'], $item['detail'] ?? null, $item['tag']['label'] ?? null], $offers['items']));
        // Le pack gratuit mis en avant, en vert ; les autres non (décision 2026-12-14-carte-mise-en-avant).
        $this->assertSame(['success', null, null], array_map(fn (array $item): ?string => $item['emphasis'] ?? null, $offers['items']));

        // Les partenaires.
        $partners = $this->pricing('partner')->json('data');
        // « Abonnements », et en tête à quoi sert un abonnement, sans le type, comme « Packs » (décision
        // 2026-12-17-tarifs-partenaires-abonnements).
        $this->assertSame('Abonnements', $partners['title']);
        $this->assertNull($partners['heading']['title'] ?? null);
        $this->assertStringStartsWith("Un abonnement permet d'afficher votre partenaire", $partners['heading']['subtitle']);
        $this->assertEmpty($partners['section_tabs'] ?? []);
        $this->assertSame([(string) $partner->getKey()], array_column($partners['items'], 'id'));

        // Une formule d'un mois plus chère par mois : la pastille verte de l'économie, à droite (10 000 → 9 000 : −10 %).
        $plan('partner', 1, 10000);
        $items = $this->pricing('partner')->json('data.items');
        $this->assertSame([null, ['label' => '−10 %', 'tone' => 'success']], array_map(fn (array $item): ?array => isset($item['tag']) ? ['label' => $item['tag']['label'], 'tone' => $item['tag']['tone']] : null, $items));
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
