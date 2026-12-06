<?php

namespace Modules\Subscription\Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Number;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Permission;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Address;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Lists\OfferCardTitle;
use Modules\Offer\Models\Offer;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionMessageReceived;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * Les abonnements (décisions 2026-12-03-abonnements et 2026-12-04-formules-abonnement) : « Prolonger » une offre ou un
 * partenaire ouvre les abonnements proposés pour son type et son pays ; en choisir un le prend ; gratuit, validé tout de
 * suite ; payant, à payer hors de l'app avec sa référence, validé ou refusé au back-office.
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

    private function plan(string $type, int $months, int $price, ?Country $country = null, bool $active = true): Subscription
    {
        return Subscription::factory()->create(['type' => $type, 'country_id' => ($country ?? $this->cameroon)->getKey(), 'months' => $months, 'price' => $price, 'active' => $active]);
    }

    /** Une offre publiée de `$owner`, qui finit dans 3 jours : « Prolonger » est proposé. */
    private function endingOffer(User $owner): Offer
    {
        return Offer::factory()->for($owner)->create([
            'status' => 'published',
            'country_id' => $this->cameroon->getKey(),
            'starts_at' => today()->subMonth(),
            'expires_at' => today()->addDays(3),
        ]);
    }

    /** @return array<string, mixed>|null */
    private function card(User $owner, Offer $offer): ?array
    {
        return collect($this->api($owner, 'GET', '/api/v1/lists/offer.mine')->assertOk()->json('data.items'))->firstWhere('id', (string) $offer->getKey());
    }

    /** La page de l'offre : « Prolonger » en bas, « Abonnement » parmi ses liens (décision 2026-12-05-page-offre). */
    private function page(User $owner, Offer $offer): array
    {
        return $this->api($owner, 'GET', '/api/v1/auth/me/menu/offer.'.$offer->getKey())->assertOk()->json();
    }

    /** Le lien « Abonnement » de la page de l'offre, s'il y en a un. */
    private function subscriptionEntry(User $owner, Offer $offer): ?array
    {
        return collect($this->page($owner, $offer)['data'])->firstWhere('key', 'subscription');
    }

    public function test_extend_opens_the_offered_subscriptions_one_to_choose(): void
    {
        $owner = $this->member();
        $offer = $this->endingOffer($owner);
        // Sans abonnement proposé pour son type et son pays : pas de « Prolonger ».
        $this->assertNull($this->page($owner, $offer)['footer']);

        $twelve = $this->plan('offer', 12, 45000);
        $one = $this->plan('offer', 1, 5000);
        $three = $this->plan('offer', 3, 0);
        // Ni ceux d'un partenaire, ni ceux d'un autre pays, ni ceux qui ne sont plus proposés.
        $this->plan('partner', 1, 10000);
        $this->plan('offer', 6, 25000, Country::factory()->create(['code' => 'GA']));
        $this->plan('offer', 6, 25000, active: false);

        // « Prolonger », en bas de la page de l'offre, ouvre le formulaire des abonnements, lié à l'offre.
        $extend = $this->page($owner, $offer)['footer'];
        $this->assertSame(['subscription.extend', 'offer.'.$offer->getKey()], [$extend['form'], $extend['record']]);

        $form = $this->api($owner, 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$offer->getKey())->assertOk()->json('data');
        // Le titre : le nom de l'offre ; en note, sa fin d'affichage ; le paiement en description (décision
        // 2026-12-04-prolonger-titre-note).
        // Le panneau « Abonnement », le formulaire au nom de l'offre (décision 2026-12-04-formulaire-abonnement-titres).
        $this->assertSame(['Abonnement', $offer->getTranslation('title', 'fr')], [$form['navigation_title'], $form['title']]);
        // Le titre composé d'une offre en sous-titre (décision 2026-12-04-page-abonnement-sous-titre).
        $this->assertSame(OfferCardTitle::of($offer, 'fr')[1], $form['subtitle']);
        // Dans les mots de son type (décision 2026-12-04-prolonger-note-par-type).
        // « Affichée », celle de la seconde pastille (décision 2026-12-05-deux-pastilles).
        $this->assertSame("Affichée jusqu'au ".today()->addDays(3)->locale('fr')->isoFormat('ll'), $form['notice']);
        $this->assertStringStartsWith('Un abonnement payant se règle hors de', $form['description']);
        $field = collect($form['steps'][0]['fields'] ?? $form['fields'])->firstWhere('name', 'subscription');
        // Un seul à choisir, le plus court d'abord : la durée et le prix.
        $this->assertSame('radio', $field['type']);
        // Sans libellé affiché, lu par l'accessibilité seulement.
        $this->assertTrue($field['label_hidden']);
        $this->assertTrue($field['required']);
        // En cartes : la durée, le prix dessous (décision 2026-12-04-abonnements-en-cartes).
        $this->assertSame('cards', $field['display']);
        $this->assertSame([
            ['value' => (string) $one->getKey(), 'label' => '1 mois', 'hint' => Number::currency(5000, 'XAF', 'fr')],
            ['value' => (string) $three->getKey(), 'label' => '3 mois', 'hint' => 'Gratuit'],
            ['value' => (string) $twelve->getKey(), 'label' => '12 mois', 'hint' => Number::currency(45000, 'XAF', 'fr')],
        ], array_map(fn (array $option): array => ['value' => (string) $option['value'], 'label' => $option['label'], 'hint' => $option['hint']], $field['options']));

        // Un abonnement d'ailleurs, ou aucun : refusé, rien n'est pris.
        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => $twelve->getKey() + 100])->assertUnprocessable()->assertJsonValidationErrors(['subscription']);
        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend")->assertUnprocessable();
        $this->assertSame(0, UserSubscription::query()->count());
        // Pas la sienne : introuvable.
        $this->api($this->member(), 'GET', '/api/v1/forms/subscription.extend?record=offer.'.$offer->getKey())->assertNotFound();
    }

    public function test_a_free_subscription_extends_at_once_by_its_months(): void
    {
        $owner = $this->member();
        $offer = $this->endingOffer($owner);
        $plan = $this->plan('offer', 3, 0);

        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => $plan->getKey()])->assertNoContent();

        $end = today()->addDays(3)->addMonthsNoOverflow(3)->toDateString();
        $this->assertSame($end, $offer->fresh()->expires_at->toDateString());
        $taken = UserSubscription::query()->sole();
        $this->assertSame([SubscriptionStatusEnum::VALIDATED, 0, 3, $plan->getKey(), $owner->getKey()], [$taken->status, $taken->amount, $taken->months, $taken->subscription_id, $taken->user_id]);
        $this->assertSame($end, $taken->expires_at->toDateString());
        $this->assertMatchesRegularExpression('/^STAY-[A-HJ-NP-Z2-9]{6}$/', $taken->reference);
        // Gratuit : pas de notification, le message de l'app suffit.
        $this->assertSame(0, DatabaseNotification::query()->where('type', SubscriptionNotification::class)->count());
    }

    public function test_the_notifications_filter_has_a_subscription_type_and_its_statuses(): void
    {
        // Décision 2026-12-04-filtre-type-abonnement.
        $owner = $this->member();
        $first = $this->endingOffer($owner);
        $second = $this->endingOffer($owner);
        $service = app(SubscriptionService::class);
        $plan = $this->plan('offer', 3, 13500);
        // Une minute entre chaque étape : la carte d'un fil est sa dernière.
        $refused = $service->request($first, $plan, $owner);
        $this->travel(1)->minutes();
        $service->refuse($refused, null, 'Aucun paiement.');
        $this->travel(1)->minutes();
        $service->request($second, $plan, $owner);
        // Les cartes disent « Abonnement » ; leur pastille, le statut (décision 2026-12-04-carte-type-abonnement).
        $ids = fn (array $filter): array => array_map(fn (array $item): string => $item['title'].' · '.$item['tag']['label'], $this->api($owner, 'GET', '/api/v1/notifications?'.http_build_query(['filter' => $filter]))->assertOk()->json('data.items'));

        // Le type, dans « Notifications » et dans celles de « Mes offres », avec ses statuts.
        foreach ([[], ['my_offers' => '1']] as $scope) {
            $fields = collect($this->api($owner, 'GET', '/api/v1/notifications?'.http_build_query(['filter' => $scope]))->json('data.filters'))->keyBy('name');
            $this->assertContains(['value' => 'offer_subscription', 'label' => 'Abonnement'], array_map(fn (array $option): array => ['value' => $option['value'], 'label' => $option['label']], $fields['type']['options']));
            $this->assertEqualsCanonicalizing(['offer_subscription_pending', 'offer_subscription_validated', 'offer_subscription_refused'], array_column(array_filter($fields['status']['options'], fn (array $option): bool => ($option['parent'] ?? null) === 'offer_subscription'), 'value'));
        }

        // La page d'un fil : le titre de l'offre en tête ; la demande, de son auteur ; chaque étape avec l'abonnement
        // (décision 2026-12-04-fil-abonnement-etapes).
        $refusedCard = collect($this->api($owner, 'GET', '/api/v1/notifications?'.http_build_query(['filter' => ['type' => 'offer_subscription', 'status' => ['offer_subscription_refused']]]))->json('data.items'))->sole();
        $page = $this->api($owner, 'GET', '/api/v1/notifications/'.$refusedCard['id'])->assertOk();
        $this->assertSame($first->getTranslation('title', 'fr'), $page->json('data.heading.title'));
        // Son texte dans « Info », sous l'en-tête (décision 2026-12-04-info-texte-abonnement).
        $this->assertTrue($page->json('data.info_text'));
        // Ce texte : toujours les indications de paiement de son pays, à la place du message, quel que soit le statut (ici
        // refusé) ; sans indications, le message reste (décision 2026-12-05-info-abonnement-indications-paiement).
        $this->assertNotSame('Orange Money : 6 99 00 00 00.', $page->json('data.summary'));
        Setting::current()->update(['country_payment_instructions' => [['country_id' => $this->cameroon->getKey(), 'text' => ['fr' => 'Orange Money : 6 99 00 00 00.']]]]);
        $this->assertSame('Orange Money : 6 99 00 00 00.', $this->api($owner, 'GET', '/api/v1/notifications/'.$refusedCard['id'])->json('data.summary'));
        // Dans « Info », dans cet ordre : l'abonnement, la référence (décision 2026-12-04-info-reference-abonnement) ; refusé,
        // pas de « Valable jusqu'au » (décision 2026-12-05-info-abonnement-sans-date-en-attente).
        // En tête, l'offre, en lien vers sa fiche (décision 2026-12-06-info-lien-offre-partout).
        $this->assertSame([
            ['key' => 'offer', 'label' => 'Offre', 'value' => $first->getTranslation('title', 'fr'), 'link' => '/offers/'.$first->getKey()],
            ['key' => 'subscription', 'label' => 'Abonnement', 'value' => '3 mois · '.Number::currency(13500, 'XAF', 'fr')],
            ['key' => 'reference', 'label' => 'Référence', 'value' => UserSubscription::query()->where('status', SubscriptionStatusEnum::REFUSED)->sole()->reference],
        ], $page->json('data.info_lines'));
        // Sous le titre de la barre, le type du fil (décision 2026-12-04-type-sous-le-titre).
        // Avec la durée de l'abonnement.
        $this->assertSame('Abonnement · 3 mois', $page->json('data.type_label'));
        // En tête, l'encadré de son abonnement, centré, sans bordure (décision 2026-12-04-encadre-abonnement).
        // Le statut seul (décision 2026-12-04-encadre-statut-seul).
        $this->assertSame([
            'position' => 'top',
            'title' => '',
            'tag' => ['label' => 'Refusé', 'tone' => 'danger'],
            'text' => null,
            'centered' => true,
            'bordered' => false,
            'attached' => true,
            'fit' => true,
            'filled' => true,
        ], $page->json('data.boxes.0'));
        $this->assertStringStartsWith('Abonnement : 3 mois', $page->json('data.body'));
        $amount = Number::currency(13500, 'XAF', 'fr');
        // La demande, sans date d'expiration (décision 2026-12-05-demande-abonnement-sans-expiration).
        $this->assertSame(["Demande d'abonnement · 3 mois · {$amount}", "Abonnement refusé · 3 mois · {$amount}"], array_column($page->json('data.history'), 'label'));
        $this->assertSame([(string) $owner->getKey(), null], array_map(fn (array $step): ?string => $step['actor']['id'] ?? null, $page->json('data.history')));

        // La pastille du statut annoncé (décision 2026-12-04-pastille-abonnement).
        $tags = collect($this->api($owner, 'GET', '/api/v1/notifications?'.http_build_query(['filter' => ['type' => 'offer_subscription']]))->json('data.items'))->map(fn (array $item): array => [$item['title'], $item['tag']])->all();
        // « Abonnement · Offre » (décision 2026-12-06-carte-abonnement-type).
        $this->assertEqualsCanonicalizing([['Abonnement · Offre', ['label' => 'Refusé', 'tone' => 'danger']], ['Abonnement · Offre', ['label' => 'En attente de paiement', 'tone' => 'warning']]], $tags);

        // Le statut annoncé : un fil par offre, sa dernière étape en carte.
        $this->assertEqualsCanonicalizing(['Abonnement · Offre · Refusé', 'Abonnement · Offre · En attente de paiement'], $ids(['type' => 'offer_subscription']));
        $this->assertSame(['Abonnement · Offre · Refusé'], $ids(['type' => 'offer_subscription', 'status' => ['offer_subscription_refused']]));
        $this->assertSame(['Abonnement · Offre · En attente de paiement'], $ids(['type' => 'offer_subscription', 'status' => ['offer_subscription_pending']]));
    }

    public function test_the_owner_writes_to_the_team_from_the_notification_and_the_team_replies(): void
    {
        // Décision 2026-12-04-messages-abonnement.
        $team = User::factory()->create(['first_name' => '', 'last_name' => '']);
        $team->givePermissionTo(Permission::findOrCreate(PermissionEnum::ACCESS_ADMIN->value, 'web'));
        Setting::current()->update(['subscription_notify_user_id' => $team->getKey()]);
        $owner = $this->member();
        $offer = $this->endingOffer($owner);
        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => $this->plan('offer', 3, 13500)->getKey()])->assertNoContent();
        $taken = UserSubscription::query()->sole();
        $card = $owner->notifications()->where('type', SubscriptionNotification::class)->sole();

        // « Écrire » à la place de « Voir » ; son formulaire, pour lui seul.
        $page = $this->api($owner, 'GET', '/api/v1/notifications/'.$card->getKey())->assertOk();
        $this->assertSame(['/profile/subscription.message?record='.$taken->getKey(), 'Écrire'], [$page->json('data.link'), $page->json('data.link_label')]);
        $this->api($owner, 'GET', '/api/v1/forms/subscription.message?record='.$taken->getKey())->assertOk()->assertJsonPath('data.title', "Écrire à l'équipe");
        $stranger = $this->member();
        $this->api($stranger, 'GET', '/api/v1/forms/subscription.message?record='.$taken->getKey())->assertForbidden();
        $this->api($stranger, 'POST', '/api/v1/subscriptions/'.$taken->getKey().'/messages', ['message' => 'Bonjour'])->assertForbidden();

        // Il écrit : une seule notification, au compte prévenu, dans le fil de l'abonnement, de lui.
        $this->api($owner, 'POST', '/api/v1/subscriptions/'.$taken->getKey().'/messages', ['message' => "J'ai payé par MTN MoMo."])->assertNoContent();
        $sent = DatabaseNotification::query()->where('type', SubscriptionMessageReceived::class)->sole();
        $this->assertSame([(int) $team->getKey(), (int) $owner->getKey(), 'subscription:offer:'.$offer->getKey(), "J'ai payé par MTN MoMo.", false], [(int) $sent->notifiable_id, (int) $sent->getAttribute('user_id'), $sent->thread, $sent->data['message'], $sent->data['from_team']]);

        // L'équipe répond : à lui, « Administrateur » ; les deux messages dans son fil.
        $this->travel(1)->minutes();
        app(SubscriptionService::class)->message($taken, $team, 'Bien reçu, merci.', fromTeam: true);
        $reply = $owner->notifications()->where('type', SubscriptionMessageReceived::class)->sole();
        $replyPage = $this->api($owner, 'GET', '/api/v1/notifications/'.$reply->getKey())->assertOk();
        // Sa carte : « Abonnement » et le statut réel de l'abonnement, en attente (décision 2026-12-04-message-statut-reel).
        $card = collect($this->api($owner, 'GET', '/api/v1/notifications')->json('data.items'))->firstWhere('id', (string) $reply->getKey());
        $this->assertSame(['Abonnement · Offre', 'En attente de paiement'], [$card['title'], $card['tag']['label']]);
        // Un message est du type « Abonnement » : sous le titre, et dans le filtre « Type ».
        $this->assertSame('Abonnement · 3 mois', $replyPage->json('data.type_label'));
        $this->assertContains((string) $reply->getKey(), array_column($this->api($owner, 'GET', '/api/v1/notifications?'.http_build_query(['filter' => ['type' => 'offer_subscription']]))->json('data.items'), 'id'));
        $history = $replyPage->json('data.history');
        $messages = array_values(array_filter($history, fn (array $step): bool => $step['message'] !== null));
        $this->assertSame(["J'ai payé par MTN MoMo.", 'Bien reçu, merci.'], array_column($messages, 'message'));
        $this->assertSame('Administrateur', $messages[1]['actor']['name']);
    }

    public function test_the_payment_instructions_are_those_of_the_country_of_the_offer(): void
    {
        $owner = $this->member();
        $offer = $this->endingOffer($owner);
        // Un autre pays ne compte pas ; plus d'instructions par défaut : une langue vide n'en a pas (décisions
        // 2026-12-04-instructions-par-pays et 2026-12-04-sans-instructions-par-defaut).
        Setting::current()->update([
            'country_payment_instructions' => [
                ['country_id' => $offer->country_id + 1000, 'text' => ['fr' => 'Autre pays.']],
                ['country_id' => $offer->country_id, 'text' => ['fr' => 'MTN MoMo : 6 70 00 00 00.', 'en' => '']],
            ],
        ]);

        $this->assertSame('MTN MoMo : 6 70 00 00 00.', Setting::paymentInstructions('fr', (int) $offer->country_id));
        $this->assertNull(Setting::paymentInstructions('en', (int) $offer->country_id));
        $this->assertNull(Setting::paymentInstructions('fr'));

        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => $this->plan('offer', 6, 25000)->getKey()])->assertNoContent();

        $body = $owner->notifications()->where('type', SubscriptionNotification::class)->sole()->data['body'];
        $this->assertStringEndsWith("\n\nMTN MoMo : 6 70 00 00 00.", $body);
    }

    public function test_a_paid_subscription_waits_for_the_payment_with_a_reference_and_instructions(): void
    {
        Setting::current()->update(['country_payment_instructions' => [['country_id' => $this->cameroon->getKey(), 'text' => ['fr' => 'Orange Money : 6 99 00 00 00, au nom de Stay.']]]]);
        $owner = $this->member();
        $offer = $this->endingOffer($owner);
        $plan = $this->plan('offer', 6, 25000);
        $end = $offer->expires_at->toDateString();

        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => $plan->getKey()])->assertNoContent();

        // En attente : la période ne bouge pas.
        $taken = UserSubscription::query()->sole();
        $this->assertSame([SubscriptionStatusEnum::PENDING, 25000, 'XAF', 6], [$taken->status, $taken->amount, $taken->currency, $taken->months]);
        $this->assertSame($end, $offer->fresh()->expires_at->toDateString());

        // Son propriétaire reçoit la durée, le montant, la référence et les instructions.
        $amount = Number::currency(25000, 'XAF', 'fr');
        $notification = $owner->notifications()->where('type', SubscriptionNotification::class)->sole();
        // Le titre dit l'étape ; l'abonnement en tête du texte (décision 2026-12-04-notification-abonnement).
        // Sur la carte, le type seul ; l'étape gardée dans ses données (décision 2026-12-04-carte-type-abonnement).
        $this->assertSame(['Abonnement · Offre', 'requested'], [$notification->data['title'], $notification->data['step']]);
        $this->assertSame("Abonnement : 6 mois · {$amount}\n\n".'Pour prolonger « '.$offer->getTranslation('title', 'fr')." » de 6 mois, payez {$amount} avec la référence {$taken->reference} en motif. L'affichage sera prolongé dès réception du paiement.\n\nOrange Money : 6 99 00 00 00, au nom de Stay.", $notification->data['body']);
        $this->assertSame('/lists/offer.mine', $notification->data['link']);
        // Avec ses autres notifications dans l'onglet Notifications de « Mes offres » (décision
        // 2026-12-04-abonnements-dans-mes-offres).
        $this->assertSame($offer->getKey(), $notification->data['offer_id']);
        $mine = $this->api($owner, 'GET', '/api/v1/notifications?'.http_build_query(['filter' => ['my_offers' => '1']]))->assertOk()->json('data.items');
        $this->assertContains((string) $notification->getKey(), array_column($mine, 'id'));
        // Le fil des abonnements de l'offre (décision 2026-12-04-fil-des-abonnements).
        $this->assertSame('subscription:offer:'.$offer->getKey(), $notification->thread);

        // Tant qu'il attend : plus de « Prolonger », et plus de compteur « Paiement en attente » (décision
        // 2026-12-04-carte-sans-paiement-en-attente) ; une deuxième demande est refusée.
        $card = $this->card($owner, $offer);
        $this->assertNull($this->page($owner, $offer)['footer']);
        $this->assertNotContains('Paiement en attente', array_column($card['counters'] ?? [], 'label'));
        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => $plan->getKey()])->assertForbidden();
        $this->assertSame(1, UserSubscription::query()->count());
    }

    public function test_validating_extends_by_its_months_and_refusing_tells_the_reason(): void
    {
        $owner = $this->member();
        // Un compte du back-office, sans nom : montré « Administrateur » (décision 2026-12-04-acteur-administrateur).
        $admin = User::factory()->create(['first_name' => '', 'last_name' => '']);
        $admin->givePermissionTo(Permission::findOrCreate(PermissionEnum::ACCESS_ADMIN->value, 'web'));
        $service = app(SubscriptionService::class);
        $plan = $this->plan('offer', 3, 15000);
        // Retrouver une étape par son titre d'étape (la carte ne dit que « Abonnement »).
        $steps = ['Abonnement validé' => 'validated', 'Abonnement refusé' => 'refused', "Demande d'abonnement" => 'requested'];
        $titled = fn (string $title): ?DatabaseNotification => $owner->notifications()->where('type', SubscriptionNotification::class)->get()->first(fn (DatabaseNotification $n): bool => ($n->data['step'] ?? null) === $steps[$title]);

        // Validé : prolongé après sa fin, qui court encore ; le moyen et la référence du paiement gardés.
        $offer = $this->endingOffer($owner);
        $pending = $service->request($offer, $plan, $owner);
        $service->validate($pending, $admin, PaymentMethodEnum::ORANGE_MONEY, 'MP2412.1234');
        $end = today()->addDays(3)->addMonthsNoOverflow(3);
        $this->assertSame($end->toDateString(), $offer->fresh()->expires_at->toDateString());
        $this->assertSame([SubscriptionStatusEnum::VALIDATED, PaymentMethodEnum::ORANGE_MONEY, 'MP2412.1234', $admin->getKey()], [$pending->status, $pending->payment_method, $pending->payment_reference, $pending->processed_by]);
        $this->assertStringContainsString($end->locale('fr')->isoFormat('LL'), $titled('Abonnement validé')->data['body']);
        // Dans le fil, l'étape validée dit jusqu'à quand (décision 2026-12-04-fil-abonnement-etapes).
        $history = $this->api($owner, 'GET', '/api/v1/notifications/'.$titled('Abonnement validé')->getKey())->assertOk()->json('data.history');
        $box = $this->api($owner, 'GET', '/api/v1/notifications/'.$titled('Abonnement validé')->getKey())->json('data.boxes.0');
        // Validé : « Valable jusqu'au » en premier.
        $lines = $this->api($owner, 'GET', '/api/v1/notifications/'.$titled('Abonnement validé')->getKey())->json('data.info_lines');
        $this->assertSame(['offer', 'valid_until', 'subscription', 'reference'], array_column($lines, 'key'));
        $this->assertSame(["Valable jusqu'au", $end->locale('fr')->isoFormat('ll')], [$lines[1]['label'], $lines[1]['value']]);
        // Validé : en tête, la pastille d'affichage de sa carte, pas « Validé » (décision 2026-12-05-fil-abonnement-statut-carte).
        $this->assertSame([$offer->fresh()->displayTag('fr'), null], [$box['tag'], $box['text']]);
        $this->assertSame('success', $box['tag']['tone']);
        // « Info » : le même statut qu'en tête (décision 2026-12-05-info-abonnement-meme-statut).
        $this->assertSame($box['tag'], $this->api($owner, 'GET', '/api/v1/notifications/'.$titled('Abonnement validé')->getKey())->json('data.tag'));
        $validated = collect($history)->first(fn (array $step): bool => str_starts_with($step['label'], 'Abonnement validé'));
        $this->assertSame(['Administrateur', 'A', null, ''], [$validated['actor']['name'], $validated['actor']['initials'], $validated['actor']['photo'], $validated['actor']['link']]);
        $this->assertStringEndsWith("· jusqu'au ".$end->locale('fr')->isoFormat('ll'), $validated['label']);
        // Traité : ne se traite plus.
        $service->refuse($pending, $admin, 'Trop tard.');
        $this->assertSame(SubscriptionStatusEnum::VALIDATED, $pending->fresh()->status);

        // Finie : prolongée d'aujourd'hui.
        $ended = $this->endingOffer($owner);
        $ended->update(['expires_at' => today()->subDays(5)]);
        $service->validate($service->request($ended, $plan, $owner), $admin, PaymentMethodEnum::CASH);
        $this->assertSame([today()->toDateString(), today()->addMonthsNoOverflow(3)->subDay()->toDateString()], [$ended->fresh()->starts_at->toDateString(), $ended->fresh()->expires_at->toDateString()]);

        // Refusé : le motif, la période inchangée, « Prolonger » de nouveau proposé.
        $refused = $this->endingOffer($owner);
        $endBefore = $refused->expires_at->toDateString();
        $service->refuse($service->request($refused, $plan, $owner), $admin, 'Aucun paiement reçu avec cette référence.');
        $this->assertSame($endBefore, $refused->fresh()->expires_at->toDateString());
        $this->assertStringContainsString('Aucun paiement reçu avec cette référence.', $titled('Abonnement refusé')->data['body']);
        // À payer puis validée : le même fil, une carte dans l'onglet (décision 2026-12-04-fil-des-abonnements).
        $this->assertSame(['subscription:offer:'.$offer->getKey()], $owner->notifications()->where('data->subscription_id', $pending->getKey())->pluck('thread')->unique()->values()->all());
        $cards = collect($this->api($owner, 'GET', '/api/v1/notifications')->assertOk()->json('data.items'));
        $this->assertSame(3, $cards->count());
        $this->assertNotNull($this->page($owner, $refused)['footer']);
    }

    public function test_the_subscription_page_of_an_offer_opens_at_any_time_from_its_card(): void
    {
        // Décision 2026-12-04-page-abonnement.
        Setting::current()->update(['country_payment_instructions' => [['country_id' => $this->cameroon->getKey(), 'text' => ['fr' => 'Orange Money : 6 99 00 00 00.']]]]);
        $owner = $this->member();
        $offer = $this->endingOffer($owner);
        $offer->offerAddress()->create(['address_id' => Address::factory()->for($this->cameroon)->create(['street' => 'Rue Njo-Njo 12', 'zip' => '00237', 'city' => 'Douala'])->getKey()]);
        $filter = ['target' => 'offer.'.$offer->getKey()];

        // Un lien de la page de l'offre (décision 2026-12-05-page-offre), avant tout abonnement.
        $action = $this->subscriptionEntry($owner, $offer);
        // Un brouillon : pas d'« Abonnement » (décision 2026-12-04-abonnement-si-publie).
        $draft = Offer::factory()->for($owner)->create(['status' => 'draft', 'country_id' => $this->cameroon->getKey()]);
        $this->assertNull($this->subscriptionEntry($owner, $draft));
        // Aucune formule proposée encore : son historique, comme un partenaire (décision 2026-12-05-page-offre-abonnement-fil).
        $this->assertSame(['subscription.history', $filter], [$action['list'], $action['filter']]);
        $page = $this->api($owner, 'GET', '/api/v1/lists/subscription.history?'.http_build_query(['filter' => $filter]))->assertOk();
        $this->assertSame([], $page->json('data.items'));
        $this->assertSame($offer->subscriptionTitle('fr'), $page->json('data.heading.title'));
        // La fin d'affichage en note (décision 2026-12-04-note-en-tete-liste).
        // L'adresse d'une offre en sous-titre (décision 2026-12-04-page-abonnement-adresse), comme sur sa carte.
        $this->assertSame('Rue Njo-Njo 12, 00237 Douala', $page->json('data.heading.subtitle'));
        // En note, la pastille d'affichage de sa carte (décisions 2026-12-04-page-abonnement-note-statut et
        // 2026-12-05-deux-pastilles).
        $this->assertSame($this->card($owner, $offer)['second_tag']['label'], $page->json('data.heading.note'));
        $this->assertStringContainsString('expire dans 3 jours', $page->json('data.heading.note'));
        // « Prolonger » en bas, les conditions réunies (décision 2026-12-04-page-abonnement-prolonger).
        $plan = $this->plan('offer', 6, 25000);
        // Une formule, aucun abonnement encore : « Abonnement » ajoute le premier.
        $first = $this->subscriptionEntry($owner, $offer);
        $this->assertSame(['subscription.extend', 'offer.'.$offer->getKey()], [$first['form'], $first['record']]);
        $footer = $this->api($owner, 'GET', '/api/v1/lists/subscription.history?'.http_build_query(['filter' => $filter]))->json('data.footer');
        $this->assertSame(['Prolonger', 'subscription.extend', 'offer.'.$offer->getKey()], [$footer['label'], $footer['form'], $footer['record']]);

        // Un abonnement pris : sa carte, en attente, avec la référence et les instructions.
        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend", ['subscription' => $plan->getKey()])->assertNoContent();
        $taken = UserSubscription::query()->sole();
        // En attente : plus de « Prolonger ».
        $this->assertNull($this->api($owner, 'GET', '/api/v1/lists/subscription.history?'.http_build_query(['filter' => $filter]))->json('data.footer'));
        $item = $this->api($owner, 'GET', '/api/v1/lists/subscription.history?'.http_build_query(['filter' => $filter]))->json('data.items.0');
        // Une notification dans son fil : « Abonnement » ouvre le fil (décisions 2026-12-04-abonnement-ouvre-le-fil et
        // 2026-12-05-page-offre-abonnement-fil).
        $menu = $this->subscriptionEntry($owner, $offer);
        $this->assertSame('/notifications/'.$owner->notifications()->where('type', SubscriptionNotification::class)->value('id'), $menu['link']);
        $this->assertSame(['6 mois', 'En attente de paiement', 'warning'], [$item['title'], $item['tag']['label'], $item['tag']['tone']]);
        $this->assertStringContainsString($taken->reference, $item['subtitle']);
        $this->assertStringEndsWith('Orange Money : 6 99 00 00 00.', $item['subtitle']);
        $this->assertStringStartsWith('Référence '.$taken->reference, $item['detail']);
        // Toucher l'abonnement ouvre le fil (décision 2026-12-04-page-abonnement-vers-le-fil).
        $this->assertSame('/notifications/'.$owner->notifications()->where('type', SubscriptionNotification::class)->value('id'), $item['link']);

        // Un autre compte : rien.
        $this->assertSame([], $this->api($this->member(), 'GET', '/api/v1/lists/subscription.history?'.http_build_query(['filter' => $filter]))->json('data.items'));
    }

    public function test_a_partner_admin_takes_a_partner_subscription_and_a_member_may_not(): void
    {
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
        $this->assertSame($heading['note'], $this->api($admin, 'GET', '/api/v1/lists/partner.mine')->json('data.items.0.second_tag.label'));
        $this->api($member, 'POST', "/api/v1/partners/{$partner->getKey()}/extend", ['subscription' => $plan->getKey()])->assertForbidden();
        // Un abonnement d'offre ne prolonge pas un partenaire.
        $this->api($admin, 'POST', "/api/v1/partners/{$partner->getKey()}/extend", ['subscription' => $offerPlan->getKey()])->assertUnprocessable();

        // La note du formulaire, dans les mots d'un partenaire (décision 2026-12-04-prolonger-note-par-type).
        $form = $this->api($admin, 'GET', '/api/v1/forms/subscription.extend?record=partner.'.$partner->getKey())->assertOk()->json('data');
        $this->assertSame("Affiché jusqu'au ".today()->addDays(2)->locale('fr')->isoFormat('ll'), $form['notice']);

        $this->api($admin, 'POST', "/api/v1/partners/{$partner->getKey()}/extend", ['subscription' => $plan->getKey()])->assertNoContent();
        $taken = UserSubscription::query()->sole();
        $this->assertSame([SubscriptionStatusEnum::PENDING, 90000, 'XAF', 12, Partner::class], [$taken->status, $taken->amount, $taken->currency, $taken->months, $taken->subscribable_type]);
        // Dans son fil, « Prolonger » au menu ⋮ seulement quand il est proposé : en attente de paiement, non (décision
        // 2026-12-05-fil-abonnement-prolonger) ; refusé, oui, il ouvre les formules dans un panneau.
        $thread = fn (): array => $this->api($admin, 'GET', '/api/v1/notifications/'.$admin->notifications()->where('type', SubscriptionNotification::class)->latest()->value('id'))->assertOk()->json('data.menu');
        $this->assertNotContains('extend', array_column($thread(), 'key'));
        // Ses administrateurs sont prévenus ; pas un simple membre.
        $this->assertSame(1, $admin->notifications()->where('type', SubscriptionNotification::class)->count());
        $this->assertSame(0, $member->notifications()->where('type', SubscriptionNotification::class)->count());
        // Un deuxième administrateur : pas de notification à lui, mais il lit le fil ; le simple membre, non (décision
        // 2026-12-04-fil-abonnement-partenaire-a-part).
        $second = $this->member();
        $partner->users()->attach($second->getKey(), ['is_admin' => true]);
        $threads = fn (User $user): array => array_column($this->api($user, 'GET', '/api/v1/notifications')->assertOk()->json('data.items'), 'title');
        $this->assertSame(0, $second->notifications()->count());
        // « Abonnement · Partenaire » (décision 2026-12-06-carte-abonnement-type).
        $this->assertContains('Abonnement · Partenaire', $threads($second));
        $this->assertNotContains('Abonnement · Partenaire', $threads($member));
        // Son fil d'abonnement à part, pas celui du partenaire (décision 2026-12-04-fil-abonnement-partenaire-a-part).
        $this->assertSame('subscription:partner:'.$partner->getKey(), $admin->notifications()->where('type', SubscriptionNotification::class)->value('thread'));
        // Sa page : « Écrire » à l'équipe, pas aux autres comptes du partenaire (décision 2026-12-04-messages-abonnement).
        $page = $this->api($admin, 'GET', '/api/v1/notifications/'.$admin->notifications()->where('type', SubscriptionNotification::class)->value('id'))->assertOk();
        $taken = UserSubscription::query()->where('subscribable_type', $partner->getMorphClass())->sole();
        $this->assertSame('/profile/subscription.message?record='.$taken->getKey(), $page->json('data.link'));
        // Le nom du partenaire en titre de la page (décision 2026-12-04-entete-abonnement-partenaire).
        $this->assertSame([$partner->getTranslation('name', 'fr'), '/partners/'.$partner->getKey()], [$page->json('data.heading.title'), $page->json('data.heading.link')]);
        $this->assertSame('/lists/partner.mine', $admin->notifications()->where('type', SubscriptionNotification::class)->first()->data['link']);

        // Refusé : « Prolonger » revient au menu ⋮ de son fil, il ouvre les formules dans un panneau.
        app(SubscriptionService::class)->refuse($taken->fresh(), User::factory()->create(), 'Paiement non reçu.');
        $extend = collect($thread())->firstWhere('key', 'extend');
        $this->assertSame(['Prolonger', '/profile/subscription.extend?record=partner.'.$partner->getKey()], [$extend['label'], $extend['link']]);
    }
}
