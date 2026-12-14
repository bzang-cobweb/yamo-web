<?php

namespace Modules\Offer\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Offer\Services\WishlistService;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * Qui voit une offre (décision 2026-11-19-contrat-paiement-visibilite-avis) : son
 * auteur toujours ; les autres, si elle est publiée, du pays courant et, le paiement
 * appliqué, pas expirée. La même règle pour la fiche, l'accueil, les villes, les
 * favoris, la liste des avis, donner un avis et mettre en favori.
 */
class OfferVisibilityApiTest extends TestCase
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

    private function member(): User
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $user->assignRole(Role::findOrCreate(RoleEnum::MEMBER->value, 'web'));

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function api(?User $user, string $method, string $uri, array $data = []): TestResponse
    {
        app('auth')->forgetGuards();
        $this->flushHeaders();
        $request = $this->withHeaders(['Accept-Language' => 'fr', 'X-Country' => 'CM']);

        if ($user !== null) {
            $request = $request->withToken($user->createToken('iPhone')->plainTextToken);
        }

        return $request->json($method, $uri, $data);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function home(User $owner, string $city, mixed $expiresAt, array $attributes = []): Offer
    {
        // Une seule région : la recherche en exige une (décision 2026-11-25-region-obligatoire-recherche).
        return Offer::factory()->for($owner)->at(Address::factory()->create(['city' => $city, 'region_id' => $this->regionOf($this->cameroon)]))
            ->create(['status' => 'published', 'country_id' => $this->cameroon->getKey(), 'expires_at' => $expiresAt, 'details' => ['property_type' => 'studio'], ...$attributes]);
    }

    /**
     * @return list<string>
     */
    private function browse(?User $user = null): array
    {
        return array_column($this->api($user, 'GET', '/api/v1/lists/offer.browse')->assertOk()->json('data.items'), 'id');
    }

    public function test_an_expired_offer_leaves_the_lists_but_its_page_opens_without_booking(): void
    {
        // Décisions 2026-12-03-periode-affichage-toujours et 2026-12-05-sans-abonnement-gratuit : la période d'affichage
        // compte toujours ; publiée sans dates, elle n'en reçoit plus, seul un abonnement validé l'affiche ; une date
        // vide, ensuite, la rend invalide.
        $owner = $this->member();
        $expired = $this->home($owner, 'Kribi', now()->subDay());
        // Un brouillon sans dates, publié : ses dates restent vides, pas affichée, « Prolonger » s'offre.
        $never = $this->home($owner, 'Limbé', null, ['status' => 'draft', 'starts_at' => null]);
        $never->update(['status' => 'published']);
        $never = $never->fresh();
        $this->assertSame([null, null], [$never->starts_at, $never->expires_at]);
        $this->assertFalse($never->isVisibleToOthers());
        $this->assertTrue($never->canExtendDisplay());
        $undated = $this->home($owner, 'Buéa', now()->addMonth());
        $undated->update(['starts_at' => null, 'expires_at' => null]);

        // Hors des listes ; sa fiche s'ouvre, sans « Réserver » ni « Envoyer un message », « Disponibilité » en tête
        // (décision 2026-12-03-offre-hors-periode-fiche).
        $page = $this->api(null, 'GET', "/api/v1/offers/{$expired->getKey()}")->assertOk()->json('data');
        $this->assertNull($page['booking']);
        $this->assertSame(['availability', "Cette offre n'est plus disponible pour le moment."], [$page['sections'][0]['key'], $page['sections'][0]['text']]);
        $publisher = collect($page['sections'])->firstWhere('key', 'publisher');
        $this->assertNull($publisher['action'] ?? null);
        // Son auteur : ni la mention ni de changement.
        $this->assertNotSame('availability', $this->api($owner, 'GET', "/api/v1/offers/{$expired->getKey()}")->assertOk()->json('data.sections.0.key'));
        // Publiée sans dates : hors des listes, sa fiche s'ouvre sans « Réserver » ; aucune offre dans les listes.
        $this->assertNull($this->api(null, 'GET', "/api/v1/offers/{$never->getKey()}")->assertOk()->json('data.booking'));
        $this->assertSame([], $this->browse());
        // Ses dates vidées : comme hors de sa période, hors des listes, sa fiche sans « Réserver ».
        $this->assertNull($this->api(null, 'GET', "/api/v1/offers/{$undated->getKey()}")->assertOk()->json('data.booking'));
        // « Mes offres » : « Publiée » sur la photo, « Pas affichée » en gris à côté (décision 2026-12-05-deux-pastilles).
        $mine = collect($this->api($owner, 'GET', '/api/v1/lists/offer.mine')->json('data.items'))->keyBy('id');
        foreach ([$never, $undated] as $offer) {
            $this->assertSame('Publiée', $mine[(string) $offer->getKey()]['tag']['label']);
            $this->assertSame(['label' => 'Pas affichée', 'tone' => 'neutral'], $mine[(string) $offer->getKey()]['second_tag']);
        }
    }

    public function test_expired_offers_stay_reachable_but_not_bookable(): void
    {
        $owner = $this->member();
        $visitor = $this->member();
        $paid = $this->home($owner, 'Douala', now()->addMonth());
        $expired = $this->home($owner, 'Kribi', now()->subDay());
        $never = $this->home($owner, 'Limbé', null, ['starts_at' => null]);
        // Dans sa liste de favoris (décision 2026-11-27-listes-de-favoris).
        $list = app(WishlistService::class)->add($visitor, $paid);
        $list->items()->create(['offer_id' => $expired->getKey()]);

        // Fiche : elle s'ouvre, même expirée (décision 2026-12-03-offre-hors-periode-fiche). Publiée sans dates, elle n'a
        // pas de période (décision 2026-12-05-sans-abonnement-gratuit), sa fiche s'ouvre aussi.
        foreach ([$paid, $never, $expired] as $offer) {
            $this->api(null, 'GET', "/api/v1/offers/{$offer->getKey()}")->assertOk();
            $this->api($visitor, 'GET', "/api/v1/offers/{$offer->getKey()}")->assertOk();
        }
        // Le cœur plein du membre qui l'avait rangée, pour la retirer ; pas de « Réserver ».
        $page = $this->api($visitor, 'GET', "/api/v1/offers/{$expired->getKey()}")->json('data');
        $this->assertTrue($page['favorite']['active']);
        $this->assertNull($page['booking']);

        // Accueil, favoris : seulement celles dans leur période, ni expirée ni sans dates (plus de filtre « Ville » dans la
        // recherche, décision 2026-12-05-recherche-sans-ville).
        $this->assertSame([(string) $paid->getKey()], $this->browse());
        $this->assertSame([(string) $paid->getKey()], $this->browse($owner));
        // Ses favoris gardent l'offre expirée, « Plus disponible » en gris.
        $favorites = collect($this->api($visitor, 'GET', '/api/v1/lists/offer.wishlist?filter[wishlist]='.$list->getKey())->assertOk()->json('data.items'))->keyBy('id');
        $this->assertEqualsCanonicalizing([(string) $paid->getKey(), (string) $expired->getKey()], $favorites->keys()->all());
        $this->assertSame(['label' => 'Plus disponible', 'tone' => 'neutral'], $favorites[(string) $expired->getKey()]['tag']);
        $this->assertNull($favorites[(string) $paid->getKey()]['tag'] ?? null);

        // Avis et favori : on lit ses avis, on n'en donne pas, on ne la range pas ; on la retire.
        $this->api(null, 'GET', "/api/v1/offers/{$expired->getKey()}/reviews")->assertOk();
        $this->api(null, 'GET', "/api/v1/offers/{$paid->getKey()}/reviews")->assertOk();
        $this->api($visitor, 'PUT', "/api/v1/offers/{$expired->getKey()}/review", ['rating' => 5, 'comment' => 'Très bien.'])->assertNotFound();
        $this->api($visitor, 'PUT', "/api/v1/offers/{$expired->getKey()}/favorite")->assertNotFound();
        $this->api($visitor, 'PUT', "/api/v1/offers/{$paid->getKey()}/favorite")->assertNoContent();
        $this->api($visitor, 'DELETE', "/api/v1/offers/{$expired->getKey()}/favorite")->assertNoContent();

        // « Mes logements » : l'auteur garde toutes les siennes.
        $this->assertCount(3, $this->api($owner, 'GET', '/api/v1/lists/offer.mine')->assertOk()->json('data.items'));
    }

    public function test_an_offer_is_visible_only_from_its_start_date(): void
    {
        // Décision 2026-11-23-offre-paye-a-partir-du.
        $owner = $this->member();
        $started = $this->home($owner, 'Douala', now()->addMonth());
        $started->update(['starts_at' => now()->subDay()]);
        $upcoming = $this->home($owner, 'Kribi', now()->addMonth());
        $upcoming->update(['starts_at' => now()->addDay()]);

        // À partir du début seulement (décision 2026-12-03-periode-affichage-toujours) ; l'auteur la voit toujours.
        $this->assertSame([(string) $started->getKey()], $this->browse());
        // Pas commencée : hors des listes ; sa fiche s'ouvre, sans « Réserver » (décision 2026-12-03-offre-hors-periode-fiche).
        $this->assertNull($this->api(null, 'GET', "/api/v1/offers/{$upcoming->getKey()}")->assertOk()->json('data.booking'));
        $this->api($owner, 'GET', "/api/v1/offers/{$upcoming->getKey()}")->assertOk();

        // « Mes offres » : la période d'affichage dans la seconde pastille, plus dans la ligne (décisions
        // 2026-12-03-mes-offres-periode-affichage et 2026-12-05-deux-pastilles) ; dans sa période, en vert, jusqu'à sa
        // fin ; pas commencée ou terminée, en gris. La première, son statut seul.
        $ended = $this->home($owner, 'Limbé', now()->subDay());
        $items = collect($this->api($owner, 'GET', '/api/v1/lists/offer.mine')->json('data.items'))->keyBy('id');
        $date = fn ($day): string => $day->copy()->locale('fr')->isoFormat('ll');
        $this->assertSame(['label' => "Affichée jusqu'au ".$date($started->expires_at), 'tone' => 'success'], $items[(string) $started->getKey()]['second_tag']);
        $this->assertSame(['label' => 'Affichée à partir du '.$date($upcoming->starts_at), 'tone' => 'neutral'], $items[(string) $upcoming->getKey()]['second_tag']);
        $this->assertSame(['label' => 'Expirée le '.$date($ended->fresh()->expires_at), 'tone' => 'neutral'], $items[(string) $ended->getKey()]['second_tag']);
        foreach ([$started, $upcoming, $ended] as $offer) {
            $this->assertSame(['label' => 'Publiée', 'tone' => 'success'], array_intersect_key($items[(string) $offer->getKey()]['tag'], ['label' => 1, 'tone' => 1]));
        }
        $this->assertStringNotContainsString('à partir du', (string) $items[(string) $upcoming->getKey()]['highlight']);
    }

    public function test_the_owner_extends_an_offer_ending_soon_ended_or_without_dates(): void
    {
        // Décisions 2026-12-03-prolonger-offre et 2026-12-04-formules-abonnement : « Prolonger » dans le menu de la carte
        // ouvre les abonnements proposés ; en prendre un, gratuit, prolonge de sa durée.
        $owner = $this->member();
        $soon = $this->home($owner, 'Douala', today()->addDays(3));
        $far = $this->home($owner, 'Kribi', today()->addMonth());
        // Déjà abonnée : loin de sa fin, pas de « Prolonger » ; sans abonnement encore, le premier se choisit à tout moment
        // (décision 2026-12-05-premier-abonnement-a-tout-moment).
        $first = $this->home($owner, 'Edéa', today()->addMonth());
        UserSubscription::factory()->for($far, 'subscribable')->create(['status' => SubscriptionStatusEnum::VALIDATED]);
        $ended = $this->home($owner, 'Limbé', today()->subDays(2));
        $undated = $this->home($owner, 'Buéa', null);
        $undated->update(['starts_at' => null, 'expires_at' => null]);
        // La formule gratuite après les offres : publiées avant elle, elles ne l'ont pas prise d'office (décision
        // 2026-12-13-abonnement-gratuit-d-office).
        // Payante, validée par l'équipe : un pack gratuit ne se prend qu'une fois par compte (décision
        // 2026-12-14-pack-gratuit-en-mois).
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->cameroon->getKey(), 'months' => 1, 'price' => 5000]);
        $validate = fn () => app(SubscriptionService::class)->validate(UserSubscription::query()->latest('id')->firstOrFail(), null);
        // « Prolonger » est le bouton du bas de la page de l'offre (décision 2026-12-05-page-offre).
        $actions = fn (Offer $offer): array => $this->api($owner, 'GET', "/api/v1/auth/me/menu/offer.{$offer->getKey()}")->json('footer') === null ? [] : ['Prolonger'];
        $extend = ['subscription' => $plan->getKey()];

        // Proposé dans les 7 derniers jours, fini ou sans dates ; pas loin de sa fin.
        $this->assertContains('Prolonger', $actions($soon));
        $this->assertContains('Prolonger', $actions($ended));
        $this->assertContains('Prolonger', $actions($undated));
        $this->assertNotContains('Prolonger', $actions($far));
        $this->assertContains('Prolonger', $actions($first));
        $this->api($owner, 'POST', "/api/v1/offers/{$far->getKey()}/extend", $extend)->assertForbidden();
        // Pas la sienne : introuvable, comme ses autres actions.
        $this->api($this->member(), 'POST', "/api/v1/offers/{$soon->getKey()}/extend", $extend)->assertNotFound();

        // Qui court encore : sa fin s'allonge d'un mois, la durée d'une formule d'offre (décision
        // 2026-12-14-packs-mensuels), son début gardé.
        $start = $soon->starts_at->toDateString();
        $this->api($owner, 'POST', "/api/v1/offers/{$soon->getKey()}/extend", $extend)->assertNoContent();
        $validate();
        $this->assertSame([$start, today()->addDays(3)->addMonthsNoOverflow(1)->toDateString()], [$soon->fresh()->starts_at->toDateString(), $soon->fresh()->expires_at->toDateString()]);
        // Finie ou sans dates : une nouvelle période d'aujourd'hui, de nouveau visible.
        foreach ([$ended, $undated] as $offer) {
            $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend", $extend)->assertNoContent();
            $validate();
            $this->assertSame([today()->toDateString(), today()->addMonthsNoOverflow(1)->subDay()->toDateString()], [$offer->fresh()->starts_at->toDateString(), $offer->fresh()->expires_at->toDateString()]);
            $this->assertTrue($offer->fresh()->isVisibleToOthers());
        }
    }
}
