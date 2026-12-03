<?php

namespace Modules\Subscription\Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Number;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Enums\RoleEnum;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\User;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * Les abonnements (décision 2026-12-03-abonnements) : « Prolonger » une offre ou un partenaire ; gratuit, validé tout de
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

    public function test_free_extending_validates_a_subscription_at_once(): void
    {
        // Sans prix réglé : gratuit, prolongé tout de suite, un abonnement validé de montant 0 garde la trace.
        $owner = $this->member();
        $offer = $this->endingOffer($owner);
        $extend = collect($this->card($owner, $offer)['actions'])->firstWhere('label', 'Prolonger');
        $this->assertSame("Affichage prolongé jusqu'au ".today()->addDays(93)->locale('fr')->isoFormat('LL').'.', $extend['submission']['success']['message']);

        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend")->assertNoContent();

        $this->assertSame(today()->addDays(93)->toDateString(), $offer->fresh()->expires_at->toDateString());
        $subscription = Subscription::query()->sole();
        $this->assertSame([SubscriptionStatusEnum::VALIDATED, 0, 90, $owner->getKey()], [$subscription->status, $subscription->amount, $subscription->days, $subscription->user_id]);
        $this->assertSame(today()->addDays(93)->toDateString(), $subscription->expires_at->toDateString());
        $this->assertMatchesRegularExpression('/^STAY-[A-HJ-NP-Z2-9]{6}$/', $subscription->reference);
        // Gratuit : pas de notification, le message de l'app suffit.
        $this->assertSame(0, DatabaseNotification::query()->where('type', SubscriptionNotification::class)->count());
    }

    public function test_paid_extending_waits_for_the_payment_with_a_reference_and_instructions(): void
    {
        Setting::current()->update([
            'offer_subscription_price' => 5000,
            'payment_instructions' => ['fr' => 'Orange Money : 6 99 00 00 00, au nom de Stay.'],
        ]);
        $owner = $this->member();
        $offer = $this->endingOffer($owner);
        $end = $offer->expires_at->toDateString();

        // Le message dit le montant ; la référence et les instructions arrivent en notification.
        $extend = collect($this->card($owner, $offer)['actions'])->firstWhere('label', 'Prolonger');
        $amount = Number::currency(5000, 'XAF', 'fr');
        $this->assertSame("Demande de prolongation envoyée : {$amount} à payer. La référence et les instructions sont dans vos notifications.", $extend['submission']['success']['message']);
        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend")->assertNoContent();

        // En attente : la période ne bouge pas.
        $subscription = Subscription::query()->sole();
        $this->assertSame([SubscriptionStatusEnum::PENDING, 5000, 'XAF'], [$subscription->status, $subscription->amount, $subscription->currency]);
        $this->assertSame($end, $offer->fresh()->expires_at->toDateString());

        // Son propriétaire reçoit le montant, la référence et les instructions.
        $notification = $owner->notifications()->where('type', SubscriptionNotification::class)->sole();
        $this->assertSame('Prolongation à payer', $notification->data['title']);
        $this->assertStringContainsString($subscription->reference, $notification->data['body']);
        $this->assertStringContainsString($amount, $notification->data['body']);
        $this->assertStringContainsString('Orange Money : 6 99 00 00 00', $notification->data['body']);
        $this->assertSame('/profile/lists/offer.mine', $notification->data['link']);

        // Tant qu'il attend : plus de « Prolonger », un compteur vers la notification ; une deuxième demande est refusée.
        $card = $this->card($owner, $offer);
        $this->assertNotContains('Prolonger', array_column($card['actions'], 'label'));
        $counter = collect($card['counters'])->firstWhere('tone', 'warning');
        $this->assertSame('Prolongation en attente de paiement · '.$subscription->reference, $counter['label']);
        $this->assertSame('/notifications/'.$notification->getKey(), $counter['link']);
        $this->api($owner, 'POST', "/api/v1/offers/{$offer->getKey()}/extend")->assertForbidden();
        $this->assertSame(1, Subscription::query()->count());
    }

    public function test_validating_extends_the_period_and_refusing_tells_the_reason(): void
    {
        Setting::current()->update(['offer_subscription_price' => 5000]);
        $owner = $this->member();
        $admin = User::factory()->create();
        $service = app(SubscriptionService::class);

        // Validé : prolongé après sa fin, qui court encore ; le moyen et la référence du paiement gardés.
        $offer = $this->endingOffer($owner);
        $pending = $service->request($offer, $owner);
        $service->validate($pending, $admin, PaymentMethodEnum::ORANGE_MONEY, 'MP2412.1234');
        $this->assertSame(today()->addDays(93)->toDateString(), $offer->fresh()->expires_at->toDateString());
        $this->assertSame([SubscriptionStatusEnum::VALIDATED, PaymentMethodEnum::ORANGE_MONEY, 'MP2412.1234', $admin->getKey()], [$pending->status, $pending->payment_method, $pending->payment_reference, $pending->processed_by]);
        $titled = fn (string $title): ?DatabaseNotification => $owner->notifications()->where('type', SubscriptionNotification::class)->get()->first(fn (DatabaseNotification $n): bool => $n->data['title'] === $title);
        $validated = $titled('Prolongation validée');
        $this->assertSame('Prolongation validée', $validated->data['title']);
        $this->assertStringContainsString(today()->addDays(93)->locale('fr')->isoFormat('LL'), $validated->data['body']);
        // Traité : ne se traite plus.
        $service->refuse($pending, $admin, 'Trop tard.');
        $this->assertSame(SubscriptionStatusEnum::VALIDATED, $pending->fresh()->status);

        // Finie : prolongée d'aujourd'hui.
        $ended = $this->endingOffer($owner);
        $ended->update(['expires_at' => today()->subDays(5)]);
        $service->validate($service->request($ended, $owner), $admin, PaymentMethodEnum::CASH);
        $this->assertSame([today()->toDateString(), today()->addDays(89)->toDateString()], [$ended->fresh()->starts_at->toDateString(), $ended->fresh()->expires_at->toDateString()]);

        // Refusé : le motif, la période inchangée, « Prolonger » de nouveau proposé.
        $refused = $this->endingOffer($owner);
        $end = $refused->expires_at->toDateString();
        $service->refuse($service->request($refused, $owner), $admin, 'Aucun paiement reçu avec cette référence.');
        $this->assertSame($end, $refused->fresh()->expires_at->toDateString());
        $notification = $titled('Prolongation refusée');
        $this->assertStringContainsString('Aucun paiement reçu avec cette référence.', $notification->data['body']);
        $this->assertContains('Prolonger', array_column($this->card($owner, $refused)['actions'], 'label'));
    }

    public function test_a_partner_admin_extends_a_partner_and_a_member_may_not(): void
    {
        Setting::current()->update(['partner_subscription_price' => 10000]);
        $admin = $this->member();
        $member = $this->member();
        $partner = Partner::factory()->for($this->cameroon)->create(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => today()->subMonth(), 'expires_at' => today()->addDays(2)]);
        $partner->users()->attach($admin->getKey(), ['is_admin' => true]);
        $partner->users()->attach($member->getKey(), ['is_admin' => false]);

        $actions = fn (User $user): array => array_column(collect($this->api($user, 'GET', '/api/v1/lists/partner.mine')->assertOk()->json('data.items.0.actions'))->all(), 'label');
        $this->assertContains('Prolonger', $actions($admin));
        $this->assertNotContains('Prolonger', $actions($member));
        $this->api($member, 'POST', "/api/v1/partners/{$partner->getKey()}/extend")->assertForbidden();

        $this->api($admin, 'POST', "/api/v1/partners/{$partner->getKey()}/extend")->assertNoContent();
        $subscription = Subscription::query()->sole();
        $this->assertSame([SubscriptionStatusEnum::PENDING, 10000, 'XAF', Partner::class], [$subscription->status, $subscription->amount, $subscription->currency, $subscription->subscribable_type]);
        // Ses administrateurs sont prévenus ; pas un simple membre.
        $this->assertSame(1, $admin->notifications()->where('type', SubscriptionNotification::class)->count());
        $this->assertSame(0, $member->notifications()->where('type', SubscriptionNotification::class)->count());
        $this->assertSame('/profile/lists/partner.mine', $admin->notifications()->first()->data['link']);
    }
}
