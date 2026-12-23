<?php

namespace Modules\Subscription\Tests\Feature;

use App\Models\Setting;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Conversation\Models\Conversation;
use Modules\Location\Models\Country;
use Modules\Offer\Database\Seeders\OfferDatabaseSeeder;
use Modules\Offer\Models\Offer;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\SubscriptionPackResource\Pages\ViewSubscriptionPack;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Pages\ViewUserSubscription;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\PackReminder;
use Modules\Subscription\Services\PackReminderService;
use Modules\Subscription\Services\SubscriptionService;
use Modules\Subscription\Support\PackReminderText;
use Modules\Subscription\Support\SubscriptionMessages;

/** Les rappels d'un pack : bientôt terminé, dernier jour, premier achat impayé (contrat 2026-12-22-rappels-de-fin-de-pack). */
class PackRemindersTest extends AuthFilamentTestCase
{
    private User $member;

    private Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        config(['offer.domain' => 'rental']);
        $this->seed(OfferDatabaseSeeder::class);
        Notification::fake();
        app()->setLocale('fr');
        $this->travelTo('2026-12-22 10:00:00');
        $this->country = Country::factory()->create(['code' => 'CM', 'currency' => 'XAF']);
        $this->member = User::factory()->create(['locale' => 'fr']);
    }

    /** @param array<string, mixed> $attributes */
    private function pack(?int $endsIn, array $attributes = []): SubscriptionPack
    {
        return SubscriptionPack::query()->create([
            'type' => 'offer', 'name' => 'Mes maisons', 'user_id' => $this->member->getKey(), 'country_id' => $this->country->getKey(), 'max_items' => 5,
            'starts_at' => $endsIn === null ? null : today()->subMonth(), 'expires_at' => $endsIn === null ? null : today()->addDays($endsIn), ...$attributes,
        ]);
    }

    private function pending(SubscriptionPack $pack, int $daysAgo = 0, string $reference = 'STAY-1'): UserSubscription
    {
        $purchase = UserSubscription::factory()->for($pack, 'pack')->create(['user_id' => $pack->user_id, 'reference' => $reference, 'amount' => 2000]);
        $purchase->forceFill(['created_at' => now()->subDays($daysAgo)])->save();

        return $purchase;
    }

    private function plan(string $type = 'offer', int $places = 5): void
    {
        Subscription::factory()->create(['type' => $type, 'country_id' => $this->country->getKey(), 'months' => 1, 'max_items' => $places, 'price' => 2000]);
    }

    private function offerIn(SubscriptionPack $pack, string $status = 'published'): Offer
    {
        $offer = Offer::factory()->for($this->member)->create(['status' => $status, 'country_id' => $this->country->getKey()]);
        $offer->joinPack($pack);

        return $offer;
    }

    /** @return list<string> les rappels du matin : « ending: … » */
    private function morning(): array
    {
        Notification::fake();
        $this->artisan('pack:remind')->assertSuccessful();

        return Notification::sent($this->member, PackReminder::class)->map(fn (PackReminder $reminder): string => $reminder->event.': '.$reminder->text)->values()->all();
    }

    public function test_a_pack_is_reminded_three_days_before_its_end_and_on_its_last_day_once_each(): void
    {
        $this->plan();
        $pack = $this->pack(4);
        $this->offerIn($pack);
        $this->offerIn($pack);
        $this->offerIn($pack, 'draft');
        $this->assertSame([], $this->morning());

        $this->travel(1)->days();
        $this->assertSame(["ending: « Mes maisons » se termine le 26 décembre 2026. Ses 2 annonces ne seront plus affichées. Vous pouvez le prolonger depuis l'application."], $this->morning());
        $this->assertSame([], $this->morning());

        // Le dernier jour, il court encore.
        $this->travel(2)->days();
        $this->assertSame([], $this->morning());
        $this->travel(1)->days();
        $this->assertSame(["last_day: « Mes maisons » se termine aujourd'hui, le 26 décembre 2026. Ses 2 annonces ne seront plus affichées. Vous pouvez le prolonger depuis l'application."], $this->morning());
        $this->assertSame([], $this->morning());
        $this->travel(1)->days();
        // Terminé : plus de message.
        $this->assertSame([], $this->morning());

        // Prolongé : tous repartent pour la nouvelle fin.
        $pack->fresh()->extend(1);
        $this->travelTo($pack->fresh()->expires_at->copy()->subDays(3)->setTime(10, 0));
        $this->assertStringStartsWith('ending: ', $this->morning()[0]);

        // Dans sa conversation, sans non lu pour l'équipe.
        $conversation = $pack->conversation(Conversation::TOPIC_SUBSCRIPTION);
        $steps = $conversation->messages()->reorder()->oldest('id')->get();
        $this->assertSame(['Bientôt terminé', "Se termine aujourd'hui", 'Bientôt terminé'], $steps->map(fn ($step): string => $pack->conversationStepLabel($step))->all());
        $this->assertStringContainsString('26 décembre 2026', (string) $steps[0]->body);
        $this->assertSame(0, SubscriptionMessages::unread($pack));
        $this->assertSame(3, (int) $conversation->participants()->whereKey($this->member->getKey())->first()->pivot->unread_count);
    }

    public function test_the_delay_is_set_in_the_application_settings(): void
    {
        $this->assertSame(3, Setting::packEndingDays());
        Setting::current()->update(['pack_ending_days' => 10]);
        $this->pack(10);
        // Aucune formule proposée : sans inviter à prolonger ; vide : sans parler d'annonces.
        $this->assertSame(['ending: « Mes maisons » se termine le 1 janvier 2027.'], $this->morning());
        // 0 : seulement le message du jour même.
        Setting::current()->update(['pack_ending_days' => 0]);
        $this->travel(9)->days();
        $this->assertSame([], $this->morning());
        $this->travel(1)->days();
        $this->assertSame(["last_day: « Mes maisons » se termine aujourd'hui, le 1 janvier 2027."], $this->morning());
    }

    public function test_an_unpaid_extension_is_reminded_with_its_amount_and_reference(): void
    {
        $this->plan();
        $ending = $this->pack(2);
        $this->pending($ending);
        $sent = $this->morning();
        $this->assertCount(1, $sent);
        $this->assertStringContainsString("Le paiement de la prolongation n'est pas encore confirmé", $sent[0]);
        $this->assertStringContainsString('avec la référence STAY-1 en motif. Si vous avez déjà payé', $sent[0]);
        $this->assertStringNotContainsString('Vous pouvez', $sent[0]);
    }

    public function test_a_first_unpaid_purchase_is_reminded_once_three_days_after(): void
    {
        $pack = $this->pack(null);
        $purchase = $this->pending($pack, 2);
        $this->assertSame([], $this->morning());

        $this->travel(1)->days();
        $sent = $this->morning();
        $this->assertCount(1, $sent);
        $this->assertStringStartsWith("payment: Le paiement de « Mes maisons » n'est pas encore confirmé", $sent[0]);
        $this->assertNotNull($purchase->fresh()->payment_reminded_at);
        $this->travel(1)->days();
        $this->assertSame([], $this->morning());

        // Refusé, ou demandé depuis trop longtemps : rien.
        $purchase->forceFill(['status' => SubscriptionStatusEnum::REFUSED, 'payment_reminded_at' => null])->save();
        $this->pending($this->pack(null), 30, 'STAY-2');
        $this->assertSame([], $this->morning());
    }

    public function test_a_promotion_says_the_offer_stays_displayed_only_when_it_does(): void
    {
        $this->plan('offer_featured', 1);
        $displayed = $this->offerIn($this->pack(60));
        $displayed->joinPack($this->pack(3, ['type' => 'offer_featured', 'max_items' => 1]));
        $this->assertSame(["ending: La mise en avant « À la une » de « {$displayed->subscriptionTitle('fr')} » se termine le 25 décembre 2026. L'annonce restera affichée, mais ne sera plus à la une. Vous pouvez la prolonger depuis l'application."], $this->morning());

        // Une annonce peut avoir les deux : chacune dit laquelle, impayée comprise.
        foreach (['fr' => 'En vedette dans la région', 'en' => null, 'de' => null] as $locale => $kind) {
            $unpaid = $this->pack(null, ['type' => 'offer_boosted', 'max_items' => 1]);
            $displayed->fresh()->joinPack($unpaid);
            $this->pending($unpaid, 0, 'STAY-'.$locale);
            $this->assertStringContainsString($kind ?? $unpaid->kindLabel($locale), PackReminderText::body($unpaid, PackReminder::PAYMENT, $locale));
            foreach (['offer_featured', 'offer_boosted', 'partner_featured'] as $type) {
                $this->assertTrue(Lang::hasForLocale('subscription::subscription.reminder.ending.effect_kept.'.$type, $locale));
            }
        }

        // Son pack d'affichage finit avant : rien de promis.
        $displayed->fresh()->subscriptionPack->forceFill(['expires_at' => today()->addDays(3), 'ending_reminded_for' => today()->addDays(3)])->save();
        $displayed->fresh()->featuredPack->forceFill(['ending_reminded_for' => null])->save();
        $this->assertStringNotContainsString('restera', $this->morning()[0]);

        // Sans son annonce : rien.
        SubscriptionPack::query()->whereNotNull('ending_reminded_for')->update(['ending_reminded_for' => today()->addDays(3)]);
        $this->pack(3, ['type' => 'offer_featured', 'max_items' => 1]);
        $this->assertSame([], $this->morning());
    }

    public function test_the_promotion_of_an_archived_or_deactivated_offer_is_not_reminded_until_it_returns(): void
    {
        // Elle garde sa mise en avant (décision 2026-12-22-statut-sans-effet-sur-les-packs), sans rappel.
        $promotion = $this->pack(3, ['type' => 'offer_featured', 'max_items' => 1]);
        $offer = $this->offerIn($promotion);
        foreach (['archived', 'deactivated'] as $status) {
            $offer->forceFill(['status' => $status])->save();
            $this->assertSame((int) $promotion->getKey(), (int) $offer->fresh()->featured_pack_id);
            $this->assertSame([], $this->morning());
            $this->assertNull(app(PackReminderService::class)->manualEvent($promotion->fresh()));
        }
        $offer->forceFill(['status' => 'published'])->save();
        $this->assertCount(1, $this->morning());
    }

    public function test_a_partner_reminds_everyone_who_reads_its_thread(): void
    {
        $pack = $this->pack(3, ['type' => 'partner', 'name' => null, 'max_items' => 1]);
        $partner = Partner::factory()->create(['name' => ['fr' => 'Éclair'], 'country_id' => $this->country->getKey(), 'subscription_pack_id' => $pack->getKey()]);
        $partner->users()->syncWithoutDetaching([$this->member->getKey() => ['is_admin' => true]]);
        $other = User::factory()->create();
        $partner->users()->syncWithoutDetaching([$other->getKey() => ['is_admin' => true]]);
        UserSubscription::factory()->for($pack, 'pack')->create(['user_id' => $this->member->getKey(), 'status' => SubscriptionStatusEnum::VALIDATED]);
        // `Partner::factory()` pose ses propres dates sur le pack.
        $pack->refresh()->forceFill(['expires_at' => today()->addDays(3)])->save();

        $this->assertSame(["ending: L'abonnement de « Éclair » se termine le 25 décembre 2026. Le partenaire ne sera plus affiché."], $this->morning());
        Notification::assertSentToTimes($other, PackReminder::class, 1);
    }

    public function test_the_messages_card_says_it_is_a_reminder_until_another_line_follows(): void
    {
        $pack = $this->pack(3);
        $purchase = UserSubscription::factory()->for($pack, 'pack')->create(['user_id' => $this->member->getKey(), 'status' => SubscriptionStatusEnum::VALIDATED, 'months' => 1]);
        $promotion = $this->pack(3, ['type' => 'offer_featured', 'max_items' => 1]);
        $this->offerIn($this->pack(60))->joinPack($promotion);
        UserSubscription::factory()->for($promotion, 'pack')->create(['user_id' => $this->member->getKey(), 'status' => SubscriptionStatusEnum::VALIDATED, 'months' => 1]);
        $partnerPack = $this->pack(3, ['type' => 'partner', 'max_items' => 1]);
        $partner = Partner::factory()->create(['country_id' => $this->country->getKey(), 'subscription_pack_id' => $partnerPack->getKey()]);
        $partner->users()->syncWithoutDetaching([$this->member->getKey() => ['is_admin' => true]]);
        UserSubscription::factory()->for($partnerPack, 'pack')->create(['user_id' => $this->member->getKey(), 'status' => SubscriptionStatusEnum::VALIDATED, 'months' => 1]);
        $partnerPack->refresh()->forceFill(['expires_at' => today()->addDays(3)])->save();
        $card = fn (SubscriptionPack $pack): array => $pack->fresh()->conversationCard(Conversation::TOPIC_SUBSCRIPTION, $this->member);
        $this->assertStringNotContainsString('Rappel', $card($pack)['context']);
        $this->assertCount(3, $this->morning());

        $this->assertSame("Abonnement · Rappel\nMes maisons\nPack 5 annonces · 1 mois · Validé", $card($pack)['context']);
        $this->assertSame("Abonnement · Rappel\nÀ la une · 1 mois · Validé", $card($promotion)['context']);
        $this->assertSame("Abonnement · Rappel\n1 mois · Validé", $card($partnerPack)['line']);

        // Il répond : la carte habituelle.
        $this->travel(1)->minutes();
        app(SubscriptionService::class)->message($purchase, $this->member, 'Merci', fromTeam: false);
        $this->assertSame("Mes maisons\nPack 5 annonces · 1 mois · Validé", $card($pack)['context']);
    }

    public function test_a_suspended_account_and_ended_packs_receive_nothing(): void
    {
        $this->pack(-1);
        $this->pack(2);
        $this->member->forceFill(['suspended_at' => now()])->save();
        $this->assertSame([], $this->morning());

        $this->member->forceFill(['suspended_at' => null])->save();
        $this->assertCount(1, $this->morning());
    }

    public function test_the_reminder_follows_the_channels_kept_for_reminders(): void
    {
        $this->member->forceFill(['notification_settings' => ['reminders' => []]])->save();
        $reminder = new PackReminder($this->pack(3), PackReminder::ENDING, 'Texte');
        $this->assertSame([], $reminder->via($this->member->fresh()));
        $this->member->forceFill(['notification_settings' => ['account_activity' => []]])->save();
        $this->assertContains('mail', $reminder->via($this->member->fresh()));
        $mail = $reminder->toMail($this->member);
        $this->assertSame('Bientôt terminé', $mail->subject);
        $this->assertStringContainsString('pack.'.$reminder->pack->getKey(), $mail->actionUrl);
    }

    public function test_the_team_sends_a_reminder_from_the_pack_or_the_pending_subscription(): void
    {
        $unpaid = $this->pack(null);
        $purchase = $this->pending($unpaid);
        $running = $this->pack(20);
        $ending = $this->pack(2, ['name' => 'Mes villas']);
        $view = fn (SubscriptionPack $pack) => Livewire::test(ViewSubscriptionPack::class, ['record' => $pack->getKey()]);

        // Sans la permission de traiter les abonnements : pas de bouton.
        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS);
        $view($unpaid)->assertActionHidden('remind');

        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS, PermissionEnum::UPDATE_SUBSCRIPTIONS);
        $view($running)->assertActionHidden('remind');
        $view($unpaid)->mountAction('remind')->assertMountedActionModalSee('Aucun rappel envoyé')->assertMountedActionModalSee('avec la référence STAY-1');
        Livewire::test(ViewUserSubscription::class, ['record' => $purchase->getKey()])->callAction('remind')->assertNotified('Rappel envoyé.');
        Notification::assertSentToTimes($this->member, PackReminder::class, 1);

        // Un par jour et par pack : grisé, refusé aussi par le serveur ; le lendemain, de nouveau, avec la date du dernier.
        $view($unpaid)->assertActionVisible('remind')->assertActionDisabled('remind')->assertActionHasLabel('remind', "Déjà rappelé aujourd'hui");
        $this->assertFalse(app(PackReminderService::class)->remind($unpaid));
        $this->travel(1)->days();
        $view($unpaid)->mountAction('remind')->assertMountedActionModalSee('Dernier rappel')->callMountedAction()->assertNotified('Rappel envoyé.');
        Notification::assertSentToTimes($this->member, PackReminder::class, 2);

        // Il vaut celui du matin.
        $view($ending)->callAction('remind');
        $this->assertSame([], $this->morning());

        // Fini : seulement s'il attend un paiement.
        $ended = $this->pack(-10);
        $view($ended)->assertActionHidden('remind');
        $this->pending($ended, 0, 'STAY-9');
        $view($ended)->mountAction('remind')->assertMountedActionModalSee('avec la référence STAY-9');

        // Traité : plus rien à rappeler depuis l'abonnement.
        $purchase->forceFill(['status' => SubscriptionStatusEnum::REFUSED])->save();
        Livewire::test(ViewUserSubscription::class, ['record' => $purchase->getKey()])->assertActionHidden('remind');
    }
}
