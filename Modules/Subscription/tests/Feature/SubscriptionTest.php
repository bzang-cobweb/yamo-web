<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * Les abonnements d'un partenaire (décisions 2026-12-03-abonnements et 2026-12-04-formules-abonnement) : « Prolonger »
 * ouvre les abonnements proposés pour son type et son pays ; en choisir un le prend. Les offres s'abonnent par leur pack :
 * `PackPurchaseTest` (contrat 2026-12-14-acheter-un-pack).
 */
class SubscriptionTest extends TestCase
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

    private function plan(string $type, int $months, int $price, ?Country $country = null, bool $active = true, int $maxItems = 1): Subscription
    {
        return Subscription::factory()->create(['type' => $type, 'country_id' => ($country ?? $this->cameroon)->getKey(), 'months' => $months, 'price' => $price, 'active' => $active, 'max_items' => $maxItems]);
    }

    /** La page de la conversation d'abonnement de `$target` (offre ou partenaire), lue par `$user`. */
    private function conversationPage(User $user, Offer|Partner $target): TestResponse
    {
        // Celle d'un partenaire est celle de son pack (décision 2026-12-16-pack-partenaire).
        $subject = $target instanceof Partner ? $target->fresh()->subscriptionPack : $target;

        return $this->api($user, 'GET', '/api/v1/conversations/'.$subject->conversation(Conversation::TOPIC_SUBSCRIPTION)->uuid);
    }

    public function test_a_partner_admin_takes_a_partner_subscription_and_a_member_may_not(): void
    {
        Notification::fake();
        $offerPlan = $this->plan('offer', 1, 5000);
        $plan = $this->plan('partner', 12, 90000);
        $admin = $this->member();
        $member = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => today()->subMonth(), 'expires_at' => today()->addDays(2)]);
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partner->users()->attach($member->getKey(), ['is_admin' => false]);

        // Le fil d'abonnement, sans demande encore : rien à tester ici ; « Prolonger » y est quand il est proposé (plus bas).
        // « Prolonger » : le bouton du bas de la page du partenaire, pour un administrateur ; plus sur la carte (décision
        // 2026-12-05-page-partenaire-prolonger).
        $footer = fn (User $user): ?array => $this->api($user, 'GET', '/api/v1/auth/me/menu/partner.'.$partner->getKey())->assertOk()->json('footer');
        // Aucun abonnement encore : « Choisir un abonnement » (décision 2026-12-05-page-offre-abonnement-fil).
        $this->assertSame(['label' => 'Choisir un abonnement', 'form' => 'subscription.extend', 'record' => 'partner.'.$partner->getKey()], $footer($admin));
        $this->assertNull($footer($member));
        $this->assertSame([], $this->api($admin, 'GET', '/api/v1/lists/partner.mine')->json('data.items.0.actions'));
        // Sa page « Abonnement » : son nom, la pastille d'affichage de sa carte en note (décisions
        // 2026-12-04-page-abonnement-note-statut et 2026-12-05-deux-pastilles).
        $heading = $this->api($admin, 'GET', '/api/v1/lists/subscription.history?'.http_build_query(['filter' => ['target' => 'partner.'.$partner->getKey()]]))->assertOk()->json('data.heading');
        $this->assertSame([$partner->getTranslation('name', 'fr'), null], [$heading['title'], $heading['subtitle']]);
        $this->assertSame('Affiché, expire dans 2 jours', $heading['note']);
        $this->assertSame($heading['note'], $this->api($admin, 'GET', '/api/v1/lists/partner.mine')->json('data.items.0.tag.label'));
        $this->api($member, 'POST', "/api/v1/partners/{$partner->getKey()}/extend", ['subscription' => $plan->getKey()])->assertForbidden();
        // Un abonnement d'offre ne prolonge pas un partenaire.
        $this->api($admin, 'POST', "/api/v1/partners/{$partner->getKey()}/extend", ['subscription' => $offerPlan->getKey()])->assertUnprocessable();

        // La note du formulaire, dans les mots d'un partenaire (décision 2026-12-04-prolonger-note-par-type).
        $form = $this->api($admin, 'GET', '/api/v1/forms/subscription.extend?record=partner.'.$partner->getKey())->assertOk()->json('data');
        $this->assertSame("Affiché jusqu'au ".today()->addDays(2)->locale('fr')->isoFormat('ll'), $form['notice']);
        // « Choisir un abonnement » en titre du panneau, son nom dessous, plus dans le contenu ; ses formules dans une liste,
        // une seule, sans recherche (décision 2026-12-16-partenaire-choisir-un-abonnement).
        $this->assertSame(['Choisir un abonnement', $partner->getTranslation('name', 'fr'), null, null], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'], $form['subtitle']]);
        $field = collect($form['fields'])->firstWhere('name', 'subscription');
        $this->assertSame(['multiselect', 'list', 1, false], [$field['type'], $field['display'], $field['max_selected'], $field['searchable'] ?? false]);
        $this->assertContains((string) $plan->getKey(), array_column($field['options'], 'value'));

        // Envoyée par la liste, dans un tableau.
        $this->api($admin, 'POST', "/api/v1/partners/{$partner->getKey()}/extend", ['subscription' => [(string) $plan->getKey()]])->assertNoContent();
        $taken = UserSubscription::query()->sole();
        // Par son pack d'une place (décision 2026-12-16-pack-partenaire).
        $this->assertSame([SubscriptionStatusEnum::PENDING, 90000, 'XAF', 12, (int) $partner->fresh()->subscription_pack_id], [$taken->status, $taken->amount, $taken->currency, $taken->months, (int) $taken->subscription_pack_id]);
        // Dans sa conversation, « Prolonger » au menu ⋮ seulement quand il est proposé : en attente de paiement, non
        // (décision 2026-12-05-fil-abonnement-prolonger) ; refusé, oui, il ouvre les formules dans un panneau.
        $thread = fn (): array => $this->conversationPage($admin, $partner)->assertOk()->json('data.menu');
        $this->assertNotContains('extend', array_column($thread(), 'key'));
        // Ses administrateurs sont prévenus ; pas un simple membre.
        Notification::assertSentToTimes($admin, SubscriptionNotification::class, 1);
        Notification::assertNotSentTo($member, SubscriptionNotification::class);
        // Un deuxième administrateur : pas d'alerte à lui, mais il lit la conversation ; le simple membre, non (décision
        // 2026-12-04-fil-abonnement-partenaire-a-part).
        $second = $this->member();
        $partner->users()->attach($second->getKey(), ['is_admin' => true]);
        Notification::assertNotSentTo($second, SubscriptionNotification::class);
        $this->conversationPage($second, $partner)->assertOk();
        $this->conversationPage($member, $partner)->assertNotFound();
        // Sa conversation d'abonnement à part, pas celle du partenaire (décision 2026-12-04-fil-abonnement-partenaire-a-part).
        $this->assertNotSame($partner->conversation(Conversation::TOPIC_VALIDATION)?->getKey(), $partner->fresh()->subscriptionPack->conversation(Conversation::TOPIC_SUBSCRIPTION)->getKey());
        // Sa page : « Écrire » à l'équipe, pas aux autres comptes du partenaire (décision 2026-12-04-messages-abonnement).
        $page = $this->conversationPage($admin, $partner)->assertOk();
        $taken = $partner->fresh()->subscriptions()->sole();
        $this->assertSame('/profile/subscription.message?record='.$taken->getKey(), $page->json('data.link'));
        // Le nom du partenaire en titre de la page (décision 2026-12-04-entete-abonnement-partenaire).
        $this->assertSame([$partner->getTranslation('name', 'fr'), '/partners/'.$partner->getKey()], [$page->json('data.heading.title'), $page->json('data.heading.link')]);

        // Refusé : « Prolonger » revient au menu ⋮ de son fil, il ouvre les formules dans un panneau.
        app(SubscriptionService::class)->refuse($taken->fresh(), User::factory()->create(), 'Paiement non reçu.');
        $extend = collect($thread())->firstWhere('key', 'extend');
        $this->assertSame(['Prolonger', '/profile/subscription.extend?record=partner.'.$partner->getKey()], [$extend['label'], $extend['link']]);
    }
}
