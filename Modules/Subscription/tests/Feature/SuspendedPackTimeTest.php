<?php

namespace Modules\Subscription\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Auth\Filament\Resources\UserResource\Pages\EditUser;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Auth\Services\SuspensionService;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Location\Models\Country;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Pages\ListUserSubscriptions;
use Modules\Subscription\Filament\Resources\UserSubscriptionResource\Pages\ViewUserSubscription;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\SubscriptionNotification;
use Modules\Subscription\Services\SubscriptionService;

/** Les packs d'un compte suspendu sont en pause, et reprennent à la réactivation (contrat 2026-12-22-suspension-et-packs). */
class SuspendedPackTimeTest extends AuthFilamentTestCase
{
    use RefreshDatabase;

    private User $member;

    private Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        app()->setLocale('fr');
        $this->country = Country::factory()->create(['currency' => 'XAF']);
        $this->member = User::factory()->create(['locale' => 'fr']);
    }

    /** Un pack, ses dates en jours depuis aujourd'hui ; `null` : pas encore de dates. */
    private function pack(?int $from, ?int $to, string $type = 'offer'): SubscriptionPack
    {
        return SubscriptionPack::query()->create([
            'type' => $type, 'user_id' => $this->member->getKey(), 'country_id' => $this->country->getKey(), 'max_items' => 1,
            'starts_at' => $from === null ? null : today()->addDays($from), 'expires_at' => $to === null ? null : today()->addDays($to),
        ]);
    }

    /** Suspendu il y a `$days` jours, en fin de journée : seuls les jours comptent. */
    private function suspendedFor(int $days): void
    {
        app(SuspensionService::class)->suspend($this->member, 'Motif interne', null);
        $this->member->forceFill(['suspended_at' => today()->subDays($days)->setTime(23, 30)])->save();
    }

    private function ends(SubscriptionPack $pack): ?int
    {
        $end = $pack->fresh()->expires_at;

        return $end === null ? null : (int) today()->diffInDays($end);
    }

    private function lastLine(): string
    {
        return (string) MemberMeasure::query()->sole()->conversationFor()->messages()->reorder()->latest('id')->first()->body;
    }

    private function firstLine(): string
    {
        return (string) MemberMeasure::query()->sole()->conversationFor()->messages()->reorder()->oldest('id')->first()->body;
    }

    public function test_the_packs_are_paused_and_resume_with_the_days_they_had_left(): void
    {
        $running = $this->pack(-40, 10);
        $endedMeanwhile = $this->pack(-50, -15, 'offer_boosted');
        $lastDay = $this->pack(-60, -20);
        $boughtMeanwhile = $this->pack(-3, 27);
        $endedBefore = $this->pack(-60, -21);
        $partner = $this->pack(-40, 10, 'partner');
        $awaiting = $this->pack(null, null);
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->country->getKey()]);
        $purchase = UserSubscription::factory()->for($running, 'pack')->create(['subscription_id' => $plan->getKey(), 'starts_at' => today()->subDays(40), 'expires_at' => today()->addDays(10)]);
        $this->suspendedFor(20);

        $this->assertSame([true, true, true, true, false, false, false], array_map(fn (SubscriptionPack $pack): bool => $pack->fresh()->isPaused(), [$running, $endedMeanwhile, $lastDay, $boughtMeanwhile, $endedBefore, $partner, $awaiting]));
        $this->assertSame('En pause', $running->fresh()->subscriptionDisplayTag('fr')['label']);
        app(SuspensionService::class)->reactivate($this->member);

        // 30, 5 et 0 jours restaient à la suspension ; acheté pendant, sa durée entière.
        $this->assertSame([30, 5, 0, 30, -21, 10, null], array_map($this->ends(...), [$running, $endedMeanwhile, $lastDay, $boughtMeanwhile, $endedBefore, $partner, $awaiting]));
        $this->assertTrue($endedMeanwhile->fresh()->isRunning());
        $this->assertFalse($running->fresh()->isPaused());
        $this->assertTrue($purchase->fresh()->expires_at->isSameDay(today()->addDays(10)));
        $text = "Votre compte est de nouveau actif. Vos packs reprennent là où ils s'étaient arrêtés. Merci de respecter les règles de Stay.";
        $this->assertSame($text, $this->lastLine());
        Notification::assertSentTo($this->member, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->text === $text);
    }

    public function test_a_pack_extended_during_the_suspension_keeps_the_days_it_had_left(): void
    {
        // Il lui restait 5 jours ; fini d'après ses dates, il s'allonge quand même.
        $pack = $this->pack(-50, -15);
        $this->suspendedFor(20);
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->country->getKey()]);
        $purchase = UserSubscription::factory()->for($pack, 'pack')->create(['subscription_id' => $plan->getKey(), 'months' => 1]);
        $end = $pack->fresh()->expires_at->addMonthsNoOverflow(1);

        app(SubscriptionService::class)->validate($purchase, null);
        $this->assertTrue($pack->fresh()->expires_at->isSameDay($end));
        $body = implode(' ', (new SubscriptionNotification($purchase->fresh(), SubscriptionNotification::VALIDATED))->toMail($this->member)->introLines);
        $this->assertStringEndsWith('Paiement reçu pour « '.$pack->displayLabel('fr').' ».', $body);

        app(SuspensionService::class)->reactivate($this->member);
        $this->assertTrue($pack->fresh()->expires_at->isSameDay($end->copy()->addDays(20)));
    }

    public function test_the_suspension_does_not_mention_the_packs_and_a_second_one_loses_nothing(): void
    {
        $pack = $this->pack(-40, 10);
        $this->suspendedFor(20);
        // Elle peut être définitive.
        $this->assertDoesNotMatchRegularExpression('/pack|pause/i', $this->firstLine());
        Notification::assertSentTo($this->member, MemberNotice::class, fn (MemberNotice $notice): bool => preg_match('/pack|pause/i', $notice->text) === 0);

        app(SuspensionService::class)->suspend($this->member, 'Encore', null);
        app(SuspensionService::class)->reactivate($this->member);
        $this->assertSame(30, $this->ends($pack));
    }

    public function test_without_a_pack_nothing_is_said(): void
    {
        $this->pack(-60, -21);
        $this->suspendedFor(20);
        app(SuspensionService::class)->reactivate($this->member);
        $this->assertSame('Votre compte est de nouveau actif. Merci de respecter les règles de Stay.', $this->lastLine());
    }

    public function test_the_back_office_says_paused_and_reactivates_without_a_choice(): void
    {
        $pack = $this->pack(-40, 10);
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->country->getKey()]);
        $purchase = UserSubscription::factory()->for($pack, 'pack')->create(['subscription_id' => $plan->getKey(), 'status' => SubscriptionStatusEnum::VALIDATED]);
        $this->suspendedFor(1);
        Auth::shouldUse('web');
        $this->actingAsSuperAdmin();

        Livewire::test(ListUserSubscriptions::class)->filterTable('status', null)->assertSee('En pause');
        Livewire::test(ViewUserSubscription::class, ['record' => $purchase->getKey()])->assertSee('En pause');
        Livewire::test(EditUser::class, ['record' => $this->member->getKey()])->callAction('reactivate')->assertHasNoActionErrors();
        $this->assertSame(11, $this->ends($pack));
        Livewire::test(ViewUserSubscription::class, ['record' => $purchase->getKey()])->assertDontSee('En pause');
    }

    public function test_the_back_office_shows_the_new_end_on_the_last_purchase_only(): void
    {
        $pack = $this->pack(-40, 10);
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->country->getKey()]);
        $purchase = fn (array $values): UserSubscription => UserSubscription::factory()->for($pack, 'pack')->create(['subscription_id' => $plan->getKey(), 'status' => SubscriptionStatusEnum::VALIDATED, 'starts_at' => today()->subDays(40), ...$values]);
        $first = $purchase(['expires_at' => today()->subDays(20)]);
        $last = $purchase(['expires_at' => today()->addDays(10)]);
        $awaiting = $purchase(['status' => SubscriptionStatusEnum::PENDING, 'starts_at' => null, 'expires_at' => null]);
        $label = fn (UserSubscription $record): ?string => $record->fresh()->extendedUntilLabel('fr');
        // Le premier achat est dépassé par le suivant, pas par une suspension.
        $this->assertSame([null, null, null], array_map($label, [$first, $last, $awaiting]));

        $this->suspendedFor(20);
        $this->assertNull($label($last));
        app(SuspensionService::class)->reactivate($this->member);
        $text = "Prolongé jusqu'au ".today()->addDays(30)->locale('fr')->isoFormat('ll');
        $this->assertSame([null, $text, null], array_map($label, [$first, $last, $awaiting]));

        Auth::shouldUse('web');
        $this->actingAsSuperAdmin();
        Livewire::test(ListUserSubscriptions::class)->filterTable('status', null)
            ->assertTableColumnHasDescription('expires_at', $text, $last)
            ->assertTableColumnDoesNotHaveDescription('expires_at', $text, $first);
        Livewire::test(ViewUserSubscription::class, ['record' => $last->getKey()])->assertSee($text);
        Livewire::test(ViewUserSubscription::class, ['record' => $first->getKey()])->assertDontSee('Prolongé jusqu');
    }
}
