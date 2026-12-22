<?php

namespace Modules\Subscription\Tests\Feature;

use Filament\Facades\Filament;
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
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;

/** Les packs d'un compte suspendu courent ; l'équipe peut en rendre les jours (contrat 2026-12-22-suspension-et-packs). */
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

    public function test_the_lost_days_are_given_back_to_the_packs_that_ran(): void
    {
        $running = $this->pack(-40, 10);
        $endedMeanwhile = $this->pack(-50, -15, 'offer_boosted');
        $endedBefore = $this->pack(-60, -21);
        $lastDay = $this->pack(-60, -20);
        $partner = $this->pack(-40, 10, 'partner');
        $awaiting = $this->pack(null, null);
        $plan = Subscription::factory()->create(['type' => 'offer', 'country_id' => $this->country->getKey()]);
        $purchase = UserSubscription::factory()->for($running, 'pack')->create(['subscription_id' => $plan->getKey(), 'starts_at' => today()->subDays(40), 'expires_at' => today()->addDays(10)]);
        $this->suspendedFor(20);

        $this->assertSame('3 packs seront prolongés de 20 jours.', SuspensionService::lostTime($this->member));
        app(SuspensionService::class)->reactivate($this->member, restoreTime: true);

        // Il restait 5 jours à celui qui a fini entre-temps, son dernier jour au suivant.
        $this->assertSame([30, 5, -21, 0, 10, null], array_map($this->ends(...), [$running, $endedMeanwhile, $endedBefore, $lastDay, $partner, $awaiting]));
        $this->assertTrue($endedMeanwhile->fresh()->isRunning());
        $this->assertTrue($purchase->fresh()->expires_at->isSameDay(today()->addDays(10)));
        $text = 'Votre compte est de nouveau actif. Vos packs sont prolongés de 20 jours. Merci de respecter les règles de Stay.';
        $this->assertSame($text, $this->lastLine());
        Notification::assertSentTo($this->member, MemberNotice::class, fn (MemberNotice $notice): bool => $notice->text === $text);
        $this->assertFalse($this->member->fresh()->isSuspended());
    }

    public function test_a_pack_started_during_the_suspension_gets_its_own_days(): void
    {
        $started = $this->pack(-3, 27);
        $this->suspendedFor(20);
        $this->assertSame('1 pack sera prolongé de 3 jours.', SuspensionService::lostTime($this->member));

        $running = $this->pack(-40, 1);
        $this->assertSame('2 packs seront prolongés de 20 jours au plus.', SuspensionService::lostTime($this->member));
        app(SuspensionService::class)->reactivate($this->member, restoreTime: true);

        $this->assertSame([30, 21], [$this->ends($started), $this->ends($running)]);
        $this->assertStringContainsString('Vos packs sont prolongés de 20 jours au plus.', $this->lastLine());
    }

    public function test_the_team_decides_with_a_box_unchecked_by_default(): void
    {
        $pack = $this->pack(-40, 10);
        $this->suspendedFor(1);
        Auth::shouldUse('web');
        Filament::setServingStatus();
        $this->actingAsSuperAdmin();
        $page = fn () => Livewire::test(EditUser::class, ['record' => $this->member->getKey()]);

        $page()->mountAction('reactivate')->assertMountedActionModalSee(['Rendre les jours de suspension à ses packs', '1 pack sera prolongé de 1 jour.']);
        $page()->callAction('reactivate')->assertHasNoActionErrors();
        $this->assertSame(10, $this->ends($pack));
        $this->assertSame('Votre compte est de nouveau actif. Merci de respecter les règles de Stay.', $this->lastLine());

        $this->member->refresh()->forceFill(['suspended_at' => today()->subDay()])->save();
        $page()->callAction('reactivate', data: ['restore_time' => true])->assertHasNoActionErrors();
        $this->assertSame(11, $this->ends($pack));

        // Suspendu le jour même : rien à rendre, pas de case.
        $this->member->refresh()->forceFill(['suspended_at' => now()])->save();
        $page()->mountAction('reactivate')->assertMountedActionModalDontSee('Rendre les jours de suspension à ses packs');
    }
}
