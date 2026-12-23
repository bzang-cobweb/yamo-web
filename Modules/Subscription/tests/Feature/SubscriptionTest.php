<?php

namespace Modules\Subscription\Tests\Feature;

use App\Models\Setting;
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
        $this->assertSame(['label' => 'Choisir un abonnement', 'form' => 'subscription.extend', 'record' => 'partner.'.$partner->getKey(), 'opens_in' => 'sheet'], $footer($admin));
        $this->assertNull($footer($member));
        $this->assertSame([], $this->api($admin, 'GET', '/api/v1/lists/partner.mine')->json('data.items.0.actions'));
        // Sa page « Abonnement » : son nom, la pastille d'affichage de sa carte en note (décisions
        // 2026-12-04-page-abonnement-note-statut et 2026-12-05-deux-pastilles).
        $heading = $this->api($admin, 'GET', '/api/v1/lists/subscription.history?'.http_build_query(['filter' => ['target' => 'partner.'.$partner->getKey()]]))->assertOk()->json('data.heading');
        $this->assertSame([$partner->getTranslation('name', 'fr'), null], [$heading['title'], $heading['subtitle']]);
        $this->assertSame('Expire dans 2 jours', $heading['note']);
        $this->assertSame($heading['note'], $this->api($admin, 'GET', '/api/v1/lists/partner.mine')->json('data.items.0.tag.label'));
        $this->api($member, 'POST', "/api/v1/partners/{$partner->getKey()}/extend", ['subscription' => $plan->getKey()])->assertForbidden();
        // Un abonnement d'offre ne prolonge pas un partenaire.
        $this->api($admin, 'POST', "/api/v1/partners/{$partner->getKey()}/extend", ['subscription' => $offerPlan->getKey()])->assertUnprocessable();

        // Sans note : son affichage est en pastille sur sa page (décision 2026-12-16-abonnement-partenaire-sans-note).
        $form = $this->api($admin, 'GET', '/api/v1/forms/subscription.extend?record=partner.'.$partner->getKey())->assertOk()->json('data');
        $this->assertNull($form['notice']);
        // « Choisir un abonnement » en titre du panneau, son nom dessous, plus dans le contenu ; ses formules dans une liste,
        // une seule, sans recherche (décision 2026-12-16-partenaire-choisir-un-abonnement).
        // Sans titre dans le contenu (décision 2026-12-17-abonnement-partenaire-sans-titre).
        $this->assertSame(['Abonnement', $partner->getTranslation('name', 'fr'), null, null], [$form['navigation_title'], $form['navigation_subtitle'], $form['title'], $form['subtitle']]);
        $field = collect($form['fields'])->firstWhere('name', 'subscription');
        $this->assertSame(['multiselect', 'list', 1, false], [$field['type'], $field['display'], $field['max_selected'], $field['searchable'] ?? false]);
        $this->assertContains((string) $plan->getKey(), array_column($field['options'], 'value'));

        // Choisi : l'étape suivante, servie (suite `next`, décisions 2026-12-16-abonnement-partenaire-confirmation et
        // 2026-12-17-etape-apres-envoi).
        $this->assertSame('next', $form['submit']['success']['action']);
        Setting::current()->update(['country_payment_instructions' => [['country_id' => $partner->country_id, 'text' => ['fr' => 'Orange Money : 6 99 00 00 00.']]]]);
        // Envoyée par la liste, dans un tableau ; la réponse donne le lien de l'étape suivante.
        $next = $this->api($admin, 'POST', "/api/v1/partners/{$partner->getKey()}/extend", ['subscription' => [(string) $plan->getKey()]])->assertOk()->json('next');
        $taken = UserSubscription::query()->sole();
        $this->assertSame('/forms/subscription.confirmation?record='.$taken->getKey(), $next);
        // L'étape de confirmation de cet achat : d'abord le succès, en titre et en texte ; ensuite les informations de
        // paiement, en lecture seule ; sans bouton. Un simple membre, non.
        $confirm = $this->api($admin, 'GET', '/api/v1/forms/subscription.confirmation?record='.$taken->getKey())->assertOk()->json('data');
        $this->assertSame(['Abonnement', $partner->getTranslation('name', 'fr'), 'Confirmation', 'start'], [$confirm['navigation_title'], $confirm['navigation_subtitle'], $confirm['title'], $confirm['title_align']]);
        $this->assertStringStartsWith('Votre demande est enregistrée.', (string) $confirm['description']);
        $this->assertSame(['plan', 'reference', 'status', 'payment'], array_column($confirm['fields'], 'name'));
        $this->assertSame(['12 mois · 90 000 FCFA', $taken->reference, 'Paiement en attente', 'Orange Money : 6 99 00 00 00.'], array_map(fn (array $field): string => preg_replace('/\s/u', ' ', (string) $field['default']), $confirm['fields']));
        $this->assertSame([true, null, true], [$confirm['fields'][3]['readonly'] ?? false, $confirm['fields'][3]['max_length'] ?? null, $confirm['submit']['hidden']]);
        // Les deux à la hauteur maximale : le panneau garde sa hauteur en passant à la confirmation.
        $this->assertSame([false, false], [$form['fit_content'], $confirm['fit_content']]);
        $this->api($member, 'GET', '/api/v1/forms/subscription.confirmation?record='.$taken->getKey())->assertNotFound();
        // Un abonnement pris : « Abonnement » ouvre sa page, son détail et son statut (décision
        // 2026-12-17-page-abonnement-partenaire) ; un simple membre, non.
        $menu = '/api/v1/auth/me/menu/partner.'.$partner->getKey();
        $this->assertSame('partner.'.$partner->getKey().'.subscription', collect($this->api($admin, 'GET', $menu)->json('data'))->firstWhere('key', 'subscription')['menu']);
        $detail = $this->api($admin, 'GET', $menu.'.subscription')->assertOk()->json();
        // Les pastilles de sa page : son affichage, « Paiement en attente » (décision 2026-12-17-page-abonnement-pastilles-du-partenaire).
        $this->assertSame(['Abonnement', $partner->getTranslation('name', 'fr'), [$partner->fresh()->displayTag(), ['label' => 'Paiement en attente', 'tone' => 'warning']]], [$detail['title'], $detail['subtitle'], $detail['header']['tags']]);
        // « Paiement » comme sur la page d'un pack, la même icône de billets : son prix, son panneau (sa formule, sa référence,
        // comment payer) ; plus de ligne « Abonnement » (décision 2026-12-17-paiement-abonnement-comme-pack).
        $this->assertSame(['payment', 'messages', 'cancel_extension'], array_column($detail['data'], 'key'));
        $payment = $detail['data'][0];
        $this->assertSame(['subscription.pack.payment', (string) $partner->fresh()->subscription_pack_id, 'sheet', ['ios' => 'banknote', 'android' => 'payments']], [$payment['form'], $payment['record'], $payment['opens_in'], $payment['icon']]);
        $this->assertSame('12 mois · 90 000 FCFA', preg_replace('/\s/u', ' ', (string) $payment['description']));
        $panel = $this->api($admin, 'GET', '/api/v1/forms/subscription.pack.payment?record='.$partner->fresh()->subscription_pack_id)->assertOk()->json('data');
        $this->assertSame(['Abonnement', '12 mois · 90 000 FCFA', $taken->reference], [$panel['fields'][0]['label'], preg_replace('/\s/u', ' ', (string) $panel['fields'][0]['default']), $panel['fields'][1]['default']]);
        $this->assertSame('Orange Money : 6 99 00 00 00.', $panel['description']);
        // Le nom du partenaire sous « Paiement », la date dans le contenu (décision 2026-12-18-paiement-sous-titre-et-date).
        $this->assertSame([(string) $partner->name, 'Demandé le'], [$panel['navigation_subtitle'], $panel['fields'][3]['label']]);
        // Dans « Paiement » du fil : « Abonnement », les mois et le prix, pas « Pack » (décision
        // 2026-12-17-paiement-partenaire-abonnement).
        $line = $this->conversationPage($admin, $partner)->assertOk()->json('data.info_lines.0');
        $this->assertSame(['Abonnement', '12 mois · 90 000 FCFA'], [$line['label'], preg_replace('/\s/u', ' ', (string) $line['value'])]);
        // En attente : pas de « Prolonger ».
        $this->assertNull($detail['footer']);
        // Un simple membre la lit aussi (contrat 2026-12-23-ce-que-peut-un-membre-d-un-partenaire).
        $this->assertNull($this->api($member, 'GET', $menu.'.subscription')->assertOk()->json('footer'));
        // Sur sa page, « Paiement en attente » en pastille (décision 2026-12-16-page-partenaire-pastilles).
        // Après son affichage, comme sa carte (décision 2026-12-17-page-partenaire-pastilles-comme-la-carte).
        $this->assertSame([$partner->fresh()->displayTag(), ['label' => 'Paiement en attente', 'tone' => 'warning']], $this->api($admin, 'GET', '/api/v1/auth/me/menu/partner.'.$partner->getKey())->assertOk()->json('header.tags'));
        // La deuxième ligne de « Abonnement » le dit aussi (décision 2026-12-17-expire-masque-si-paiement-en-attente).
        $this->assertSame($partner->fresh()->displayTag()['label'].' · Paiement en attente', collect($this->api($admin, 'GET', '/api/v1/auth/me/menu/partner.'.$partner->getKey())->json('data'))->firstWhere('key', 'subscription')['description']);
        // Par son pack d'une place (décision 2026-12-16-pack-partenaire).
        $this->assertSame([SubscriptionStatusEnum::PENDING, 90000, 'XAF', 12, (int) $partner->fresh()->subscription_pack_id], [$taken->status, $taken->amount, $taken->currency, $taken->months, (int) $taken->subscription_pack_id]);
        // Dans sa conversation, « Prolonger » au menu ⋮ seulement quand il est proposé : en attente de paiement, non
        // (décision 2026-12-05-fil-abonnement-prolonger) ; refusé, oui, il ouvre les formules dans un panneau.
        $thread = fn (): array => $this->conversationPage($admin, $partner)->assertOk()->json('data.menu');
        $this->assertNotContains('extend', array_column($thread(), 'key'));
        // « Voir le partenaire » en premier, puis « Paiement », le même panneau que sur sa page (décisions
        // 2026-12-18-fil-voir-le-partenaire et 2026-12-18-fil-paiement-comme-la-page).
        $this->assertSame(['partner_page', 'Voir le partenaire', '/pages/partner.'.$partner->getKey()], [$thread()[0]['key'], $thread()[0]['label'], $thread()[0]['link']]);
        $this->assertSame('/forms/subscription.pack.payment?record='.$partner->fresh()->subscription_pack_id, collect($thread())->firstWhere('key', 'info')['link']);
        // Ses administrateurs sont prévenus ; pas un simple membre.
        Notification::assertSentToTimes($admin, SubscriptionNotification::class, 1);
        Notification::assertNotSentTo($member, SubscriptionNotification::class);
        // Un deuxième administrateur : pas d'alerte à lui, mais il lit la conversation ; le simple membre, non (décision
        // 2026-12-04-fil-abonnement-partenaire-a-part).
        $second = $this->member();
        $partner->users()->attach($second->getKey(), ['is_admin' => true]);
        Notification::assertNotSentTo($second, SubscriptionNotification::class);
        $this->conversationPage($second, $partner)->assertOk();
        $this->conversationPage($member, $partner)->assertOk();
        // Sa conversation d'abonnement à part, pas celle du partenaire (décision 2026-12-04-fil-abonnement-partenaire-a-part).
        $this->assertNotSame($partner->conversation(Conversation::TOPIC_VALIDATION)?->getKey(), $partner->fresh()->subscriptionPack->conversation(Conversation::TOPIC_SUBSCRIPTION)->getKey());
        // Sa page : « Écrire » à l'équipe, pas aux autres comptes du partenaire (décision 2026-12-04-messages-abonnement).
        $page = $this->conversationPage($admin, $partner)->assertOk();
        $taken = $partner->fresh()->subscriptions()->sole();
        $this->assertSame('/forms/subscription.message?record='.$taken->getKey(), $page->json('data.link'));
        // Le nom du partenaire en titre de la page (décision 2026-12-04-entete-abonnement-partenaire).
        $this->assertSame([$partner->getTranslation('name', 'fr'), '/partners/'.$partner->getKey()], [$page->json('data.heading.title'), $page->json('data.heading.link')]);

        // Refusé : « Prolonger » revient au menu ⋮ de son fil, il ouvre les formules dans un panneau.
        app(SubscriptionService::class)->refuse($taken->fresh(), User::factory()->create(), 'Paiement non reçu.');
        $extend = collect($thread())->firstWhere('key', 'extend');
        $this->assertSame(['Prolonger', '/forms/subscription.extend?record=partner.'.$partner->getKey()], [$extend['label'], $extend['link']]);
    }
}
