<?php

namespace Modules\Subscription\Tests\Feature;

use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Location\Models\Country;
use Modules\Partner\Enums\PartnerStatusEnum;
use Modules\Partner\Models\Partner;
use Modules\Subscription\Enums\PaymentMethodEnum;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Filament\Resources\SubscriptionResource;
use Modules\Subscription\Filament\Resources\SubscriptionResource\Pages\ListSubscriptions;
use Modules\Subscription\Models\Subscription;
use Modules\Subscription\Notifications\SubscriptionNotification;

/**
 * Les abonnements au back-office (décision 2026-12-03-abonnements) : les voir (`subscriptions.view`), valider ou refuser
 * un paiement en attente (`subscriptions.update`).
 */
class SubscriptionResourceTest extends AuthFilamentTestCase
{
    /** Un abonnement en attente pour un partenaire qui finit dans 2 jours, son administrateur prévenu. */
    private function pending(): Subscription
    {
        $partner = Partner::factory()->for(Country::factory()->create(['currency' => 'XAF']))->create(['status' => PartnerStatusEnum::PUBLISHED, 'starts_at' => today()->subMonth(), 'expires_at' => today()->addDays(2)]);
        $partner->users()->attach(User::factory()->create(['locale' => 'fr'])->getKey(), ['is_admin' => true]);

        return Subscription::factory()->for($partner, 'subscribable')->create(['days' => 90, 'amount' => 10000, 'currency' => 'XAF']);
    }

    public function test_the_list_needs_the_view_permission_and_shows_the_pending_ones(): void
    {
        $this->actingAsUserWith();
        $this->get(SubscriptionResource::getUrl())->assertForbidden();

        $subscription = $this->pending();
        $done = Subscription::factory()->for($subscription->subscribable, 'subscribable')->create(['status' => SubscriptionStatusEnum::VALIDATED]);
        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS);
        $this->get(SubscriptionResource::getUrl())->assertOk();
        // En attente d'abord (le filtre par défaut) ; ni valider ni refuser sans `subscriptions.update`.
        Livewire::test(ListSubscriptions::class)
            ->assertCanSeeTableRecords([$subscription])
            ->assertCanNotSeeTableRecords([$done])
            ->assertActionHidden(TestAction::make('validate')->table($subscription))
            ->assertActionHidden(TestAction::make('refuse')->table($subscription));
        $this->assertSame('1', SubscriptionResource::getNavigationBadge());
    }

    public function test_validating_extends_and_refusing_needs_a_reason(): void
    {
        $this->actingAsUserWith(PermissionEnum::VIEW_SUBSCRIPTIONS, PermissionEnum::UPDATE_SUBSCRIPTIONS);
        $subscription = $this->pending();
        /** @var Partner $partner */
        $partner = $subscription->subscribable;

        Livewire::test(ListSubscriptions::class)
            ->callAction(TestAction::make('validate')->table($subscription), ['payment_method' => PaymentMethodEnum::MTN_MOMO->value, 'payment_reference' => 'TX-998877'])
            ->assertHasNoFormErrors();
        $subscription->refresh();
        $this->assertSame([SubscriptionStatusEnum::VALIDATED, PaymentMethodEnum::MTN_MOMO, 'TX-998877'], [$subscription->status, $subscription->payment_method, $subscription->payment_reference]);
        $this->assertSame(today()->addDays(92)->toDateString(), $partner->fresh()->expires_at->toDateString());
        $this->assertSame(1, $partner->users()->first()->notifications()->where('type', SubscriptionNotification::class)->count());

        // Refuser : le motif est obligatoire.
        $other = $this->pending();
        Livewire::test(ListSubscriptions::class)
            ->callAction(TestAction::make('refuse')->table($other), ['refusal_reason' => ''])
            ->assertHasFormErrors(['refusal_reason' => 'required']);
        Livewire::test(ListSubscriptions::class)
            ->callAction(TestAction::make('refuse')->table($other), ['refusal_reason' => 'Aucun paiement reçu.']);
        $this->assertSame([SubscriptionStatusEnum::REFUSED, 'Aucun paiement reçu.'], [$other->fresh()->status, $other->fresh()->refusal_reason]);
    }
}
