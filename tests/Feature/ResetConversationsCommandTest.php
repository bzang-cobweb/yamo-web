<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Modules\Auth\Models\User;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\Offer;
use Modules\Offer\Models\OfferQuestion;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\SubscriptionService;
use Tests\TestCase;

/**
 * `conversations:reset` : toutes les conversations et les échanges sur une offre supprimés, puis recréés (décision
 * 2026-12-08-conversations-remises-a-zero) ; plus de table `notifications` à vider (contrat 2026-12-09-sans-notifications).
 */
class ResetConversationsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_deletes_every_conversation_and_offer_exchange_then_recreates_them(): void
    {
        config(['offer.domain' => 'rental']);
        $cameroon = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->seed(OfferDatabaseSeeder::class);
        Storage::fake('public');
        Notification::fake();

        $team = User::factory()->create();
        Setting::current()->update(['subscription_notify_user_id' => $team->getKey()]);
        $offer = Offer::factory()->create(['status' => 'published', 'country_id' => $cameroon->getKey()]);
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $cameroon->getKey(), 'months' => 1, 'price' => 25000]);
        $subscriptionService = app(SubscriptionService::class);
        // Les abonnements d'offres sont ceux de packs (contrat 2026-12-14-acheter-un-pack).
        $subscription = $subscriptionService->buyPack((int) $offer->user_id, $plan, $offer->user);
        $pack = $subscription->pack;
        $subscriptionService->refuse($subscription, $team, 'Paiement introuvable');
        $subscription->forceFill(['created_at' => now()->subDays(3), 'processed_at' => now()->subDays(2)])->save();
        $subscriptionService->message($subscription->refresh(), $offer->user, 'Je renvoie le reçu', false);
        $exchange = OfferQuestion::query()->create(['offer_id' => $offer->getKey(), 'user_id' => User::factory()->create()->getKey()]);
        // Un second abonnement, validé, d'un autre compte.
        $other = Offer::factory()->create(['status' => 'published', 'country_id' => $cameroon->getKey()]);
        $otherSubscription = $subscriptionService->buyPack((int) $other->user_id, $plan, $other->user);
        $subscriptionService->validate($otherSubscription, $team);
        $alerts = Notification::sentNotifications();
        $this->assertGreaterThan(0, collect($alerts)->flatten()->filter(fn ($sent) => $sent instanceof SubscriptionNotification)->count());

        $this->artisan('conversations:reset', ['--force' => true])->assertSuccessful();

        $this->assertModelMissing($exchange);
        // Les demandes de démonstration recréées avec leurs conversations (pas les séjours des avis, semés sans fil).
        $this->assertGreaterThan(0, Booking::query()->count());
        $this->assertSame(33, Conversation::query()->where('topic', Conversation::TOPIC_BOOKING)->count());
        // L'abonnement : ses deux étapes à leurs dates, sans le message d'avant, déjà lues.
        $conversation = $pack->conversation(Conversation::TOPIC_SUBSCRIPTION);
        $this->assertNotNull($conversation);
        $steps = $conversation->messages()->orderBy('created_at')->get();
        $this->assertSame(['requested', 'refused'], $steps->pluck('event')->all());
        $this->assertSame([now()->subDays(3)->toDateString(), now()->subDays(2)->toDateString()], $steps->map(fn ($step) => $step->created_at->toDateString())->all());
        $this->assertSame('Paiement introuvable', $steps->last()->body);
        $this->assertSame(0, (int) $conversation->participants()->newPivotQuery()->sum('unread_count'));
        $this->assertSame(now()->subDays(2)->toDateString(), $conversation->refresh()->last_message_at->toDateString());
        $this->assertSame(['requested', 'validated'], $otherSubscription->pack->conversation(Conversation::TOPIC_SUBSCRIPTION)->messages()->orderBy('id')->pluck('event')->all());
        // Rejouer les étapes ne prévient personne.
        $this->assertSame(
            collect($alerts)->flatten()->filter(fn ($sent) => $sent instanceof SubscriptionNotification)->count(),
            collect(Notification::sentNotifications())->flatten()->filter(fn ($sent) => $sent instanceof SubscriptionNotification)->count(),
        );
    }

    public function test_it_is_refused_in_production_and_does_nothing_without_confirmation(): void
    {
        $conversation = Conversation::query()->create(['topic' => Conversation::TOPIC_BOOKING, 'subject_type' => Booking::class, 'subject_id' => 1]);

        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('conversations:reset', ['--force' => true])->assertFailed();
        $this->app->detectEnvironment(fn () => 'testing');
        $this->artisan('conversations:reset')->expectsConfirmation('Supprimer 1 conversations, puis les recréer ?', 'no')->assertSuccessful();

        $this->assertModelExists($conversation);
    }
}
